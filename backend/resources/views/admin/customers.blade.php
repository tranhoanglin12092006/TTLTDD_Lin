<!-- TAB: CUSTOMERS & LOYALTY (KHÁCH HÀNG & HẠNG THÀNH VIÊN) -->
<section v-if="activeTab === 'customers'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <input v-model="customerSearch" @input="debounceSearchCustomers" type="text" placeholder="Tìm khách hàng (tên, SĐT, email)..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'"
                       class="px-4 py-2.5 rounded-2xl border text-sm flex-1 max-w-sm outline-none">
                <select v-model="customerTierFilter" @change="customerMeta.current_page = 1; fetchCustomers()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'"
                        class="px-3.5 py-2.5 rounded-2xl border text-xs font-bold">
                    <option value="all">-- Tất cả hạng --</option>
                    <option value="bronze">Hạng Đồng (Bronze)</option>
                    <option value="silver">Hạng Bạc (Silver)</option>
                    <option value="gold">Hạng Vàng (Gold)</option>
                    <option value="diamond">Hạng Kim Cương (Diamond)</option>
                </select>
            </div>
            <div class="text-xs opacity-75">Quy đổi tích điểm: <strong class="text-amber-500">10.000đ = 1 điểm</strong></div>
        </div>

        <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold border-b">
                    <tr>
                        <th class="px-5 py-3.5">Khách hàng</th>
                        <th class="px-5 py-3.5">Hạng thành viên</th>
                        <th class="px-5 py-3.5">Điểm tích lũy</th>
                        <th class="px-5 py-3.5">Tổng chi tiêu</th>
                        <th class="px-5 py-3.5">Số đơn</th>
                        <th class="px-5 py-3.5">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    <tr v-for="c in customersList" :key="c.id">
                        <td class="px-5 py-3.5">
                            <div class="font-bold">@{{ c.name }}</div>
                            <div class="text-xs opacity-60 font-mono">@{{ c.phone || 'Chưa có SĐT' }} • @{{ c.email }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span :class="c.loyalty_tier === 'diamond' ? 'bg-cyan-500/15 text-cyan-400 border-cyan-500/30' : (c.loyalty_tier === 'gold' ? 'bg-amber-500/15 text-amber-500 border-amber-500/30' : (c.loyalty_tier === 'silver' ? 'bg-slate-400/20 text-slate-300 border-slate-400/30' : 'bg-orange-800/20 text-orange-400 border-orange-500/20'))"
                                  class="text-xs font-extrabold px-3 py-1 rounded-full border uppercase">
                                @{{ c.loyalty_tier || 'bronze' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 font-mono font-extrabold text-amber-500">@{{ c.loyalty_points || 0 }} điểm</td>
                        <td class="px-5 py-3.5 font-mono font-bold">@{{ formatVND(c.total_spent || 0) }}</td>
                        <td class="px-5 py-3.5 font-mono">@{{ c.orders_count || 0 }} đơn</td>
                        <td class="px-5 py-3.5">
                            <span :class="c.status ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500'"
                                  class="text-xs font-bold px-2.5 py-1 rounded-full">
                                @{{ c.status ? 'Hoạt động' : 'Bị khóa' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1">
                            <button @click="viewCustomerHistory(c)" class="px-2.5 py-1.5 bg-amber-500/15 text-amber-500 rounded-xl text-xs font-bold cursor-pointer">Lịch sử</button>
                            <button @click="openAdjustPointsModal(c)" class="px-2.5 py-1.5 bg-emerald-500/15 text-emerald-500 rounded-xl text-xs font-bold cursor-pointer">+/- Điểm</button>
                            <button @click="toggleUserLock(c).then(fetchCustomers)" class="p-2 text-stone-400 hover:text-rose-500 cursor-pointer" title="Khóa/Mở"><i class="fa-solid fa-lock"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        @include('admin.components.pagination', ['metaVar' => 'customerMeta', 'fetchFn' => 'fetchCustomers'])
    </div>
</section>

<!-- MODAL ĐIỀU CHỈNH ĐIỂM THÀNH VIÊN -->
<div v-if="showAdjustPointsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border p-6 space-y-4">
        <h3 class="text-lg font-bold">Điều chỉnh điểm cho @{{ adjustPointsForm.name }}</h3>
        <div class="text-xs opacity-70">Điểm hiện tại: <strong class="text-amber-500 font-mono">@{{ adjustPointsForm.current_points }} điểm</strong></div>
        <div>
            <label class="block text-xs font-bold mb-1">Số điểm cộng / trừ (vd: 20 hoặc -10) *</label>
            <input v-model.number="adjustPointsForm.points_change" type="number" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-4 py-2 rounded-xl border text-sm font-mono">
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Lý do điều chỉnh (Ghi Audit Log) *</label>
            <input v-model="adjustPointsForm.reason" type="text" placeholder="Ví dụ: Bù điểm sinh nhật / Hoàn trả sai sót..." :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-4 py-2 rounded-xl border text-sm">
        </div>
        <div class="flex justify-end space-x-2 pt-2">
            <button @click="showAdjustPointsModal = false" class="px-4 py-2 text-xs font-bold opacity-70 cursor-pointer">Hủy</button>
            <button @click="submitAdjustPoints()" class="px-5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold cursor-pointer">Lưu điểm</button>
        </div>
    </div>
</div>

<!-- MODAL LỊCH SỬ KHÁCH HÀNG -->
<div v-if="showCustomerHistoryModal && selectedCustomerDetail" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-2xl w-full shadow-2xl border p-6 space-y-4 max-h-[85vh] overflow-y-auto">
        <div class="flex justify-between items-center border-b border-stone-500/15 pb-3">
            <h3 class="text-lg font-bold">Hồ sơ thành viên: @{{ selectedCustomerDetail.name }}</h3>
            <button @click="showCustomerHistoryModal = false" class="p-2 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="space-y-3">
            <h4 class="text-xs font-extrabold uppercase text-amber-500">Lịch sử giao dịch điểm</h4>
            <div v-for="lt in selectedCustomerDetail.loyalty_transactions" :key="lt.id" class="p-3 rounded-xl border border-stone-500/15 flex justify-between text-xs">
                <div><strong>@{{ lt.reason }}</strong> <span class="opacity-60">(@{{ formatDate(lt.created_at) }})</span></div>
                <span :class="lt.points_change > 0 ? 'text-emerald-500' : 'text-rose-500'" class="font-mono font-bold">
                    @{{ lt.points_change > 0 ? '+' : '' }}@{{ lt.points_change }} điểm
                </span>
            </div>
        </div>
    </div>
</div>
