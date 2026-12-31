<!-- TAB: COD SETTLEMENTS (ĐỐI SOÁT TIỀN MẶT SHIPPER) -->
<section v-if="activeTab === 'cod'" class="space-y-6">
    <!-- Summary Bento -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div :class="isDark ? 'bg-zinc-900 border-zinc-800' : 'bg-white border-amber-900/10'" class="p-5 rounded-3xl border shadow-lg">
            <span class="text-xs font-bold uppercase opacity-60">Tổng COD Shipper Đã Thu</span>
            <div class="text-2xl font-extrabold font-mono text-amber-500 mt-2">@{{ formatVND(codSummary.total_cod_collected) }}</div>
        </div>
        <div :class="isDark ? 'bg-zinc-900 border-zinc-800' : 'bg-white border-amber-900/10'" class="p-5 rounded-3xl border shadow-lg">
            <span class="text-xs font-bold uppercase opacity-60">Đã Nộp Về Quán</span>
            <div class="text-2xl font-extrabold font-mono text-emerald-500 mt-2">@{{ formatVND(codSummary.total_settled) }}</div>
        </div>
        <div :class="isDark ? 'bg-zinc-900 border-zinc-800' : 'bg-white border-amber-900/10'" class="p-5 rounded-3xl border shadow-lg">
            <span class="text-xs font-bold uppercase opacity-60">Shipper Còn Phải Nộp</span>
            <div class="text-2xl font-extrabold font-mono text-rose-500 mt-2">@{{ formatVND(codSummary.total_balance_due) }}</div>
        </div>
    </div>

    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-base font-extrabold">Bảng Đối Soát COD Theo Ca / Ngày</h3>
            <div class="flex items-center gap-2">
                <select v-model="codFilter.status" @change="codMeta.current_page = 1; fetchCodSettlements()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15'"
                        class="py-2 px-3.5 text-xs font-bold border rounded-2xl">
                    <option value="all">Tất cả trạng thái</option>
                    <option value="pending">Chưa nộp đủ</option>
                    <option value="settled">Đã đối soát xong</option>
                </select>
            </div>
        </div>

        <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold border-b">
                    <tr>
                        <th class="px-5 py-4">Ngày</th>
                        <th class="px-5 py-4">Shipper</th>
                        <th class="px-5 py-4">Chi nhánh</th>
                        <th class="px-5 py-4">Đã thu COD</th>
                        <th class="px-5 py-4">Đã nộp</th>
                        <th class="px-5 py-4">Còn nợ</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    <tr v-for="cs in codSettlements" :key="cs.id" class="transition">
                        <td class="px-5 py-4 font-mono text-xs">@{{ cs.settlement_date?.substring(0, 10) }}</td>
                        <td class="px-5 py-4 font-bold">@{{ cs.shipper?.user?.name || 'Shipper' }}</td>
                        <td class="px-5 py-4 text-xs opacity-80">@{{ cs.store?.name || 'N/A' }}</td>
                        <td class="px-5 py-4 font-mono font-bold">@{{ formatVND(cs.total_cod_collected) }}</td>
                        <td class="px-5 py-4 font-mono text-emerald-500 font-bold">@{{ formatVND(cs.total_settled) }}</td>
                        <td class="px-5 py-4 font-mono text-rose-500 font-extrabold">@{{ formatVND(cs.balance_due) }}</td>
                        <td class="px-5 py-4">
                            <span :class="cs.status === 'settled' ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-amber-500/15 text-amber-500 border-amber-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ cs.status === 'settled' ? 'Đã tất toán' : 'Chờ thu tiền' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <button v-if="cs.balance_due > 0" @click="openCodConfirmModal(cs)"
                                    class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold cursor-pointer">
                                Xác nhận thu tiền
                            </button>
                            <span v-else class="text-xs opacity-60">Đã xong</span>
                        </td>
                    </tr>
                    <tr v-if="codSettlements.length === 0">
                        <td colspan="8" class="px-5 py-12 text-center text-stone-400">Chưa có dữ liệu đối soát COD.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        @include('admin.components.pagination', ['metaVar' => 'codMeta', 'fetchFn' => 'fetchCodSettlements'])
    </div>
</section>

<!-- MODAL XÁC NHẬN THU TIỀN COD -->
<div v-if="showCodModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border p-6 space-y-4">
        <h3 class="text-lg font-bold">Xác nhận thu tiền COD từ @{{ codForm.shipper_name }}</h3>
        <div class="text-xs opacity-80">Số tiền còn phải thu: <strong class="text-rose-500 font-mono text-sm">@{{ formatVND(codForm.balance_due) }}</strong></div>
        <div>
            <label class="block text-xs font-bold mb-1.5">Số tiền thực nhận (VNĐ) *</label>
            <input v-model.number="codForm.amount" type="number" min="0"
                   :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                   class="w-full px-4 py-2.5 rounded-xl border text-sm font-mono font-bold">
        </div>
        <div>
            <label class="block text-xs font-bold mb-1.5">Ghi chú đối soát (chênh lệch nếu có)</label>
            <textarea v-model="codForm.note" rows="2" placeholder="Đã kiểm đếm đủ tiền mặt ca tối..."
                      :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                      class="w-full px-4 py-2.5 rounded-xl border text-sm"></textarea>
        </div>
        <div class="flex justify-end space-x-2 pt-2">
            <button @click="showCodModal = false" class="px-4 py-2 text-xs font-bold opacity-70 cursor-pointer">Hủy</button>
            <button @click="confirmCodSettlement()" class="px-5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold cursor-pointer">Xác nhận đã thu</button>
        </div>
    </div>
</div>
