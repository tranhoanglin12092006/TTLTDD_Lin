<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminChatController extends Controller
{
    /**
     * Thống kê nhanh hỗ trợ khách hàng hôm nay
     * GET /api/admin/chat/stats
     */
    public function stats(): JsonResponse
    {
        $todayStart = now()->startOfDay();
        $todayTotal = ChatConversation::where('created_at', '>=', $todayStart)->count();
        $waitingStaff = ChatConversation::where('status', 'waiting_staff')->count();
        $botHandledToday = ChatConversation::where('created_at', '>=', $todayStart)
            ->where('status', '!=', 'waiting_staff')
            ->count();

        $botRate = $todayTotal > 0 ? (int) round(($botHandledToday / $todayTotal) * 100) : 100;

        return response()->json([
            'data' => [
                'today_conversations' => $todayTotal,
                'waiting_staff_count' => $waitingStaff,
                'bot_resolution_rate' => $botRate,
            ],
        ]);
    }

    /**
     * Danh sách hội thoại hỗ trợ khách (ưu tiên waiting_staff lên đầu)
     * GET /api/admin/chat/conversations
     */
    public function conversations(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $query = ChatConversation::with(['user:id,name,phone', 'staff:id,name'])
            ->orderByRaw("CASE WHEN status = 'waiting_staff' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at');

        if ($status && in_array($status, ['bot', 'waiting_staff', 'resolved'], true)) {
            $query->where('status', $status);
        }

        $items = $query->limit(50)->get()->map(function ($c) {
            $last = $c->messages()->orderByDesc('id')->first();
            return [
                'id' => $c->id,
                'status' => $c->status,
                'unread_count' => (int) $c->unread_count,
                'handoff_summary' => $c->handoff_summary,
                'user' => $c->user ? [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'phone' => $c->user->phone,
                ] : null,
                'staff_name' => $c->staff?->name,
                'last_message' => $last?->content,
                'updated_at' => $c->updated_at?->toIso8601String(),
            ];
        });

        return response()->json(['data' => $items]);
    }

    /**
     * Xem toàn bộ lịch sử chat của một hội thoại & xóa đếm chưa đọc
     * GET /api/admin/chat/conversations/{id}/messages
     */
    public function messages(int $id): JsonResponse
    {
        $conv = ChatConversation::with('user:id,name,phone')->find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }

        if ($conv->unread_count > 0) {
            $conv->update(['unread_count' => 0]);
        }

        $msgs = $conv->messages()->get()->map(fn($m) => [
            'id' => $m->id,
            'role' => $m->role,
            'content' => $m->content,
            'handoff' => (bool) $m->handoff,
            'created_at' => $m->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'data' => [
                'conversation' => [
                    'id' => $conv->id,
                    'status' => $conv->status,
                    'handoff_summary' => $conv->handoff_summary,
                    'user' => $conv->user,
                ],
                'messages' => $msgs,
            ],
        ]);
    }

    /**
     * Nhân viên tiếp nhận hội thoại
     * POST /api/admin/chat/conversations/{id}/claim
     */
    public function claim(Request $request, int $id): JsonResponse
    {
        $conv = ChatConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }

        $conv->update([
            'staff_id' => $request->user()->id,
            'status' => 'waiting_staff',
            'unread_count' => 0,
        ]);

        return response()->json([
            'message' => 'Đã tiếp nhận hội thoại.',
            'data' => $conv,
        ]);
    }

    /**
     * Nhân viên gửi tin nhắn trả lời khách (role: staff)
     * POST /api/admin/chat/conversations/{id}/reply
     */
    public function reply(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $conv = ChatConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }

        $clean = trim($validated['message']);
        if ($clean === '') {
            return response()->json(['message' => 'Nội dung trả lời không được để trống.'], 422);
        }

        $msg = ChatMessage::create([
            'conversation_id' => $conv->id,
            'role' => 'staff',
            'content' => $clean,
            'handoff' => false,
        ]);

        $conv->update([
            'staff_id' => $request->user()->id,
            'unread_count' => 0,
        ]);

        return response()->json([
            'message' => 'Đã gửi phản hồi.',
            'data' => [
                'id' => $msg->id,
                'role' => $msg->role,
                'content' => $msg->content,
                'created_at' => $msg->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Đánh dấu đã xử lý & trả hội thoại về cho bot
     * POST /api/admin/chat/conversations/{id}/resolve
     */
    public function resolve(int $id): JsonResponse
    {
        $conv = ChatConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Không tìm thấy hội thoại.'], 404);
        }

        $conv->update([
            'status' => 'bot',
            'staff_id' => null,
            'unread_count' => 0,
            'handoff_summary' => null,
        ]);

        return response()->json([
            'message' => 'Đã xử lý xong và trả hội thoại về cho trợ lý ảo.',
            'data' => $conv,
        ]);
    }
}
