<!-- TAB: VOUCHERS (MÃ GIẢM GIÁ & KHUYẾN MÃI) -->
<section v-if="activeTab === 'vouchers'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <!-- Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="relative max-w-sm flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-emerald-500/70 text-sm"></i>
                <input v-model="voucherSearch" @input="debounceSearchVouchers" type="text" placeholder="Tìm theo mã (CHAOBANMOI...) hoặc tên..."
                       :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                       class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition">
            </div>
            <button @click="openVoucherModal()"
                    class="px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-emerald-600/25 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Tạo Mã Voucher Mới</span>
            </button>
        </div>

        <!-- Vouchers Table -->
        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-emerald-300 border-zinc-700' : 'bg-gradient-to-r from-emerald-50/90 to-teal-50/50 text-emerald-950 border-emerald-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">Mã Code</th>
                        <th class="px-5 py-4">Chương trình</th>
                        <th class="px-5 py-4">Mức giảm</th>
                        <th class="px-5 py-4">Đơn tối thiểu</th>
                        <th class="px-5 py-4">Đã dùng / Giới hạn</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-emerald-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 7, 'loadingVar' => 'loadingVouchers'])

                    <tr v-if="!loadingVouchers" v-for="v in vouchers" :key="v.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-emerald-50/40'" class="transition">
                        <td class="px-5 py-4">
                            <span class="font-mono font-extrabold px-3 py-1 rounded-xl bg-emerald-500/15 text-emerald-500 text-xs border border-emerald-500/30 tracking-wider">
                                @{{ v.code }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold">@{{ v.name }}</div>
                            <div class="text-[11px] opacity-60">
                                @{{ v.start_date ? formatDate(v.start_date) : 'Bắt đầu ngay' }} – @{{ v.end_date ? formatDate(v.end_date) : 'Vô thời hạn' }}
                            </div>
                        </td>
                        <td class="px-5 py-4 font-bold text-emerald-500 font-mono text-base">
                            <span v-if="v.discount_type === 'percent'">Giảm @{{ v.discount_value }}%</span>
                            <span v-else>Giảm @{{ formatVND(v.discount_value) }}</span>
                            <div v-if="v.max_discount_amount" class="text-[11px] opacity-60 font-normal">Tối đa: @{{ formatVND(v.max_discount_amount) }}</div>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs">
                            @{{ formatVND(v.min_order_amount) }}
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-xs font-mono" :class="v.used_count >= v.usage_limit ? 'text-rose-500' : ''">
                                    @{{ v.used_count }} / @{{ v.usage_limit }}
                                </span>
                                <div :class="isDark ? 'bg-zinc-800' : 'bg-stone-100'" class="w-16 h-2 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full transition-all"
                                         :style="{ width: Math.min(100, Math.round((v.used_count / v.usage_limit) * 100)) + '%' }"></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span :class="v.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-rose-500/15 text-rose-500 border-rose-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ v.status ? 'Đang kích hoạt' : 'Tạm khóa' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-1">
                            <button @click="editVoucher(v)" class="p-2 text-stone-400 hover:text-emerald-500 rounded-xl hover:bg-emerald-500/10 transition cursor-pointer" title="Chỉnh sửa">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button @click="deleteVoucher(v)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!loadingVouchers && vouchers.length === 0">
                        <td colspan="7" class="px-5 py-12 text-center text-stone-400">Không tìm thấy mã voucher nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'voucherMeta', 'fetchFn' => 'fetchVouchers'])
    </div>
</section>

<!-- MODAL VOUCHER (ADD / EDIT) -->
<div v-if="showVoucherModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-emerald-900/10 text-stone-900'"
         class="rounded-3xl max-w-lg w-full shadow-2xl border flex flex-col overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-emerald-50/80 to-teal-50/40 border-emerald-900/10'"
             class="p-6 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-emerald-500 uppercase tracking-wider">Khuyến Mãi & Giảm Giá</span>
                <h3 class="text-lg font-bold">@{{ isEditingVoucher ? 'Chỉnh sửa Voucher' : 'Tạo Voucher Ưu Đãi Mới' }}</h3>
            </div>
            <button @click="showVoucherModal = false" class="p-2 rounded-xl hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form @submit.prevent="saveVoucher" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Mã Voucher (Code) *</label>
                    <input v-model="voucherForm.code" type="text" required placeholder="CHAOBANMOI"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm uppercase font-mono font-bold border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Loại giảm giá *</label>
                    <select v-model="voucherForm.discount_type" required
                            :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                            class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
                        <option value="fixed">Giảm số tiền cố định (VNĐ)</option>
                        <option value="percent">Giảm theo phần trăm (%)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Tên chương trình khuyến mãi *</label>
                <input v-model="voucherForm.name" type="text" required placeholder="Giảm 30% cho khách hàng mới..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giá trị giảm *</label>
                    <input v-model="voucherForm.discount_value" type="number" min="1" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giảm tối đa (VNĐ)</label>
                    <input v-model="voucherForm.max_discount_amount" type="number" min="0" placeholder="Tùy chọn"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none font-mono transition">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Đơn tối thiểu (VNĐ)</label>
                    <input v-model="voucherForm.min_order_amount" type="number" min="0" placeholder="0"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Số lượng mã phát hành *</label>
                    <input v-model="voucherForm.usage_limit" type="number" min="1" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none font-mono transition">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Ngày bắt đầu</label>
                    <input v-model="voucherForm.start_date" type="datetime-local"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3.5 py-2 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Ngày kết thúc</label>
                    <input v-model="voucherForm.end_date" type="datetime-local"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3.5 py-2 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Trạng thái phát hành</label>
                <select v-model="voucherForm.status"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 outline-none transition">
                    <option :value="true">Kích hoạt áp dụng</option>
                    <option :value="false">Tạm dừng chương trình</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showVoucherModal = false" class="px-4 py-2 text-sm font-semibold opacity-70 hover:opacity-100 rounded-2xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 rounded-2xl shadow-lg shadow-emerald-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu Voucher' }}
                </button>
            </div>
        </form>
    </div>
</div>
