<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Product;
use App\Services\CafeAiAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserChatController extends Controller
{
    public function __construct(private CafeAiAgentService $agent)
    {
    }

    /**
     * Lấy hội thoại hiện tại của khách hàng đang đăng nhập
     * GET /api/chat/conversations/current
     */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $conv = ChatConversation::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if (!$conv) {
            return response()->json([
                'conversation_id' => null,
                'status' => 'bot',
                'messages' => [],
            ]);
        }

        return response()->json([
            'conversation_id' => $conv->id,
            'status' => $conv->status,
            'messages' => $this->formatMessages($conv),
        ]);
    }

    /**
     * Tải lịch sử tin nhắn của một hội thoại (chỉ đúng chủ sở hữu)
     * GET /api/chat/conversations/{id}/messages
     */
    public function messages(Request $request, int $id): JsonResponse
    {
        $conv = ChatConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }
        if ((int) $conv->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Bạn không có quyền xem hội thoại này.'], 403);
        }

        return response()->json([
            'conversation_id' => $conv->id,
            'status' => $conv->status,
            'messages' => $this->formatMessages($conv),
        ]);
    }

    /**
     * Gửi tin nhắn tới AI Agent (tối đa 500 ký tự, rate limit 20 tin/phút/người)
     * POST /api/chat/messages
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
            'conversation_id' => 'nullable|integer',
        ], [
            'message.required' => 'Vui lòng nhập nội dung tin nhắn.',
            'message.max' => 'Tin nhắn tối đa 500 ký tự.',
        ]);

        $cleanText = trim(preg_replace('/\s+/', ' ', $validated['message']) ?? '');
        if ($cleanText === '') {
            return response()->json(['message' => 'Tin nhắn không được để trống.'], 422);
        }

        $user = $request->user();
        $conv = null;

        if (!empty($validated['conversation_id'])) {
            $conv = ChatConversation::find($validated['conversation_id']);
            if (!$conv || (int) $conv->user_id !== (int) $user->id) {
                return response()->json(['message' => 'Hội thoại không hợp lệ.'], 403);
            }
        } else {
            $conv = ChatConversation::where('user_id', $user->id)
                ->orderByDesc('id')
                ->first();
        }

        if (!$conv) {
            $conv = ChatConversation::create([
                'user_id' => $user->id,
                'status' => 'bot',
            ]);
        }

        ChatMessage::create([
            'conversation_id' => $conv->id,
            'role' => 'user',
            'content' => $cleanText,
            'handoff' => false,
        ]);

        // Nếu hội thoại đang chờ nhân viên thì bot ngừng tự trả lời
        if ($conv->status === 'waiting_staff') {
            $conv->increment('unread_count');
            return response()->json([
                'reply' => null,
                'conversation_id' => $conv->id,
                'status' => 'waiting_staff',
                'handoff' => true,
                'product_ids' => [],
                'products' => [],
            ]);
        }

        $result = $this->agent->reply($user, $conv, $cleanText);

        // Nếu AI lỗi / timeout > 15s: trả câu mặc định và KHÔNG lưu vào lịch sử assistant
        if (!empty($result['failed'])) {
            return response()->json([
                'reply' => $result['reply'],
                'conversation_id' => $conv->id,
                'status' => $conv->status,
                'handoff' => false,
                'product_ids' => [],
                'products' => [],
            ]);
        }

        $productIds = $result['product_ids'] ?? [];
        $handoff = (bool) ($result['handoff'] ?? false);

        ChatMessage::create([
            'conversation_id' => $conv->id,
            'role' => 'assistant',
            'content' => $result['reply'],
            'handoff' => $handoff,
            'product_ids' => $productIds,
        ]);

        if ($handoff) {
            $conv->status = 'waiting_staff';
            $conv->unread_count = (int) $conv->unread_count + 1;
            $conv->handoff_summary = $result['summary'] ?? mb_substr($cleanText, 0, 200);
            $conv->save();
        } else {
            $conv->touch();
        }

        $products = empty($productIds)
            ? []
            : Product::whereIn('id', $productIds)
                ->get(['id', 'name', 'price', 'sale_price', 'image'])
                ->map(fn($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (int) $p->price,
                    'sale_price' => $p->sale_price ? (int) $p->sale_price : null,
                    'image_url' => $p->image_url,
                ])->values()->all();

        return response()->json([
            'reply' => $result['reply'],
            'conversation_id' => $conv->id,
            'status' => $conv->status,
            'handoff' => $handoff,
            'product_ids' => $productIds,
            'products' => $products,
            'suggestions' => $result['suggestions'] ?? [],
            'order_id' => $result['order_id'] ?? null,
        ]);
    }

    /**
     * Khách hàng chủ động quay lại trò chuyện với Trợ lý AI
     * POST /api/chat/conversations/{id}/resume-bot
     */
    public function resumeBot(Request $request, int $id): JsonResponse
    {
        $conv = ChatConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }
        if ((int) $conv->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Không có quyền thao tác.'], 403);
        }

        $conv->update([
            'status' => 'bot',
            'staff_id' => null,
            'unread_count' => 0,
        ]);

        return response()->json([
            'status' => 'bot',
            'message' => 'Đã kết nối lại với Trợ lý AI.',
        ]);
    }

    private function formatMessages(ChatConversation $conv): array
    {
        $msgs = $conv->messages()->get();
        $allIds = $msgs->pluck('product_ids')->filter()->flatten()->unique()->values()->all();
        $productMap = empty($allIds)
            ? collect()
            : Product::whereIn('id', $allIds)->get(['id', 'name', 'price', 'sale_price', 'image'])->keyBy('id');

        return $msgs->map(function ($m) use ($productMap) {
            $cards = [];
            foreach ($m->product_ids ?? [] as $pid) {
                if (isset($productMap[$pid])) {
                    $p = $productMap[$pid];
                    $cards[] = [
                        'id' => $p->id,
                        'name' => $p->name,
                        'price' => (int) $p->price,
                        'sale_price' => $p->sale_price ? (int) $p->sale_price : null,
                        'image_url' => $p->image_url,
                    ];
                }
            }

            return [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'handoff' => (bool) $m->handoff,
                'product_ids' => $m->product_ids ?? [],
                'products' => $cards,
                'created_at' => $m->created_at?->toIso8601String(),
            ];
        })->values()->all();
    }
}
