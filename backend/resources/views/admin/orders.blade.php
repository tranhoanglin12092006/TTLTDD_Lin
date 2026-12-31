<!-- TAB: ORDERS (QUẢN LÝ ĐƠN HÀNG: BẢNG + KANBAN 10 TRẠNG THÁI + TẠO ĐƠN POS) -->
<section v-if="activeTab === 'orders'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300 space-y-5">
        <!-- Header Actions & View Switcher -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <button @click="orderViewMode = 'table'"
                        :class="orderViewMode === 'table' ? 'bg-amber-600 text-white shadow-md' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                        class="px-3.5 py-2 rounded-2xl text-xs font-bold cursor-pointer transition">
                    <i class="fa-solid fa-table-list mr-1.5"></i> Dạng Bảng
                </button>
                <button @click="orderViewMode = 'kanban'"
                        :class="orderViewMode === 'kanban' ? 'bg-amber-600 text-white shadow-md' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                        class="px-3.5 py-2 rounded-2xl text-xs font-bold cursor-pointer transition">
                    <i class="fa-solid fa-columns mr-1.5"></i> Bảng Kanban
                </button>
                <button @click="openPosModal()"
                        class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white rounded-2xl text-xs font-bold shadow-lg shadow-emerald-600/20 cursor-pointer transition active:scale-95">
                    <i class="fa-solid fa-cash-register mr-1.5"></i> Tạo Đơn Tại Quầy (POS)
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select v-model="orderFilter.store_id" @change="orderMeta.current_page = 1; fetchOrders()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15'"
                        class="py-2 px-3 text-xs font-bold border rounded-2xl cursor-pointer">
                    <option value="">-- Tất cả chi nhánh --</option>
                    <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                </select>
                <select v-model="orderFilter.order_type" @change="orderMeta.current_page = 1; fetchOrders()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15'"
                        class="py-2 px-3 text-xs font-bold border rounded-2xl cursor-pointer">
                    <option value="">-- Tất cả hình thức --</option>
                    <option value="pickup">Lấy tại quầy</option>
                    <option value="delivery">Giao tận nơi</option>
                </select>
                <div class="relative w-full sm:w-56">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-2.5 text-amber-500/70 text-xs"></i>
                    <input v-model="orderFilter.search" @input="debounceSearchOrders"
                           type="text" placeholder="Mã đơn, tên khách, SĐT..."
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15'"
                           class="w-full pl-9 pr-3 py-2 text-xs border rounded-2xl outline-none">
                </div>
            </div>
        </div>

        <!-- Lifecycle Status Filter Pills -->
        <div class="flex flex-wrap items-center gap-1.5">
            <button v-for="st in lifecycleFilterPills" :key="st.value"
                    @click="orderFilter.lifecycle_status = st.value; orderMeta.current_page = 1; fetchOrders()"
                    :class="orderFilter.lifecycle_status === st.value
                        ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-sm'
                        : (isDark ? 'bg-zinc-800 text-zinc-300 border-zinc-700' : 'bg-amber-50/60 text-amber-900 border-amber-900/10')"
                    class="px-3 py-1.5 rounded-xl border text-[11px] font-semibold cursor-pointer transition">
                @{{ st.label }}
            </button>
        </div>

        <!-- VIEW 1: TABLE -->
        <div v-if="orderViewMode === 'table'" class="space-y-4">
            <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
                <table class="w-full text-left text-sm">
                    <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                           class="text-xs uppercase font-bold tracking-wider border-b">
                        <tr>
                            <th class="px-4 py-3.5">Mã đơn & Giờ</th>
                            <th class="px-4 py-3.5">Khách hàng</th>
                            <th class="px-4 py-3.5">Hình thức & Quán</th>
                            <th class="px-4 py-3.5">Tổng tiền & TT</th>
                            <th class="px-4 py-3.5">Vòng đời & Shipper</th>
                            <th class="px-4 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                        @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingOrders'])

                        <tr v-if="!loadingOrders" v-for="o in orders" :key="o.id"
                            :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                            <td class="px-4 py-3.5">
                                <button @click="viewOrderDetail(o)" class="font-mono font-extrabold text-amber-500 hover:underline flex items-center space-x-1 cursor-pointer text-xs">
                                    <span>@{{ o.order_code }}</span>
                                    <span v-if="o.is_manual_pos" class="px-1.5 py-0.5 bg-emerald-500/15 text-emerald-500 rounded text-[9px]">POS</span>
                                </button>
                                <div class="text-[11px] opacity-60 mt-0.5">@{{ formatDate(o.created_at) }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-xs">@{{ o.receiver_name }}</div>
                                <div class="text-[11px] opacity-70 font-mono">@{{ o.phone }}</div>
                            </td>
                            <td class="px-4 py-3.5 space-y-1 text-xs">
                                <span :class="o.order_type === 'pickup' ? 'bg-orange-500/15 text-orange-500' : 'bg-blue-500/15 text-blue-500'"
                                      class="px-2 py-0.5 rounded-lg font-bold text-[10px]">
                                    @{{ o.order_type === 'pickup' ? 'Tại quầy' : 'Giao tận nơi' }}
                                </span>
                                <div v-if="o.store" class="text-[11px] opacity-75">@{{ o.store.name }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-mono font-extrabold text-sm">@{{ formatVND(o.total_amount) }}</div>
                                <div class="text-[10px] uppercase font-bold mt-0.5" :class="o.payment_status === 'paid' ? 'text-emerald-500' : 'text-amber-500'">
                                    @{{ o.payment_method }} • @{{ o.payment_status }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 space-y-1">
                                <span :class="getLifecycleBadgeClass(o.lifecycle_status)" class="text-[11px] font-bold px-2.5 py-1 rounded-full border inline-block">
                                    @{{ getLifecycleLabel(o.lifecycle_status) }}
                                </span>
                                <div v-if="o.shipper" class="text-[11px] text-sky-500 font-semibold">
                                    <i class="fa-solid fa-motorcycle mr-1"></i>@{{ o.shipper.user?.name }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right space-x-1">
                                <button @click="viewOrderDetail(o)" class="p-2 text-stone-400 hover:text-amber-500 cursor-pointer" title="Chi tiết & Chuyển bước"><i class="fa-solid fa-eye"></i></button>
                                <button v-if="getNextLifecycleStep(o)" @click="transitionOrderLifecycle(o, getNextLifecycleStep(o))"
                                        class="px-2.5 py-1 bg-amber-500/15 hover:bg-amber-500 hover:text-white text-amber-500 rounded-xl text-[11px] font-bold cursor-pointer transition">
                                    → @{{ getLifecycleLabel(getNextLifecycleStep(o)) }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('admin.components.pagination', ['metaVar' => 'orderMeta', 'fetchFn' => 'fetchOrders'])
        </div>

        <!-- VIEW 2: KANBAN BOARD -->
        <div v-if="orderViewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-4">
            <div v-for="col in kanbanColumns" :key="col.key"
                 :class="isDark ? 'bg-zinc-950/60 border-zinc-800' : 'bg-amber-50/40 border-amber-900/10'"
                 class="min-w-[270px] w-72 rounded-2xl border p-3 flex flex-col space-y-3 shrink-0">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-extrabold uppercase">@{{ col.label }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-500/20 text-amber-500">
                        @{{ orders.filter(x => x.lifecycle_status === col.key).length }}
                    </span>
                </div>
                <div class="space-y-2.5 max-h-[55vh] overflow-y-auto">
                    <div v-for="ko in orders.filter(x => x.lifecycle_status === col.key)" :key="ko.id"
                         @click="viewOrderDetail(ko)"
                         :class="isDark ? 'bg-zinc-900 border-zinc-800 hover:border-amber-500/40' : 'bg-white border-stone-200 hover:border-amber-500'"
                         class="p-3 rounded-xl border cursor-pointer transition space-y-1.5 shadow-xs">
                        <div class="flex justify-between items-center">
                            <span class="font-mono font-extrabold text-amber-500 text-xs">@{{ ko.order_code }}</span>
                            <span class="font-mono font-bold text-xs">@{{ formatVND(ko.total_amount) }}</span>
                        </div>
                        <div class="text-xs font-bold truncate">@{{ ko.receiver_name }} • @{{ ko.order_details?.length || 0 }} món</div>
                        <div class="text-[10px] opacity-70 truncate">@{{ ko.store?.name }}</div>
                        <div v-if="getNextLifecycleStep(ko)" class="pt-1">
                            <button @click.stop="transitionOrderLifecycle(ko, getNextLifecycleStep(ko))"
                                    class="w-full py-1 bg-amber-500/15 hover:bg-amber-500 hover:text-white text-amber-500 rounded-lg text-[10px] font-bold transition cursor-pointer">
                                Chuyển → @{{ getLifecycleLabel(getNextLifecycleStep(ko)) }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MODAL CHI TIẾT ĐƠN HÀNG + VÒNG ĐỜI + LỊCH SỬ TRẠNG THÁI -->
<div v-if="showOrderModal && selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-3xl w-full max-h-[92vh] flex flex-col shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-amber-50/80 border-amber-900/10'"
             class="p-5 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-amber-500 uppercase">Phiếu Pha Chế & Điều Phối</span>
                <h3 class="text-lg font-mono font-extrabold">@{{ selectedOrder.order_code }} — @{{ getLifecycleLabel(selectedOrder.lifecycle_status) }}</h3>
            </div>
            <div class="flex items-center space-x-2">
                <button @click="printOrderReceipt(selectedOrder)" class="px-3 py-1.5 rounded-xl bg-amber-500/15 text-amber-500 text-xs font-bold cursor-pointer">
                    <i class="fa-solid fa-print mr-1"></i> In Bill & Tem
                </button>
                <button @click="showOrderModal = false" class="p-2 rounded-xl cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="p-6 overflow-y-auto space-y-5">
            <!-- Customer & Store Meta -->
            <div :class="isDark ? 'bg-zinc-800/50 border-zinc-700' : 'bg-amber-50/40 border-amber-900/10'" class="grid grid-cols-2 gap-3 p-4 rounded-2xl border text-xs">
                <div><span class="opacity-60 block">Khách nhận:</span><strong>@{{ selectedOrder.receiver_name }}</strong> (@{{ selectedOrder.phone }})</div>
                <div><span class="opacity-60 block">Chi nhánh:</span><strong class="text-amber-500">@{{ selectedOrder.store?.name || 'Mặc định' }}</strong></div>
                <div class="col-span-2"><span class="opacity-60 block">Địa chỉ:</span>@{{ selectedOrder.address }}</div>
                <div v-if="selectedOrder.shipper"><span class="opacity-60 block">Shipper giao:</span><strong class="text-sky-500">@{{ selectedOrder.shipper.user?.name }} (@{{ selectedOrder.shipper.license_plate }})</strong></div>
                <div v-if="selectedOrder.cancel_reason" class="col-span-2 text-rose-500 font-bold">Lý do hủy: @{{ selectedOrder.cancel_reason }}</div>
            </div>

            <!-- Items -->
            <div class="space-y-2">
                <h4 class="text-xs font-bold uppercase text-amber-500">Chi tiết món (@{{ selectedOrder.order_details?.length || 0 }})</h4>
                <div v-for="item in selectedOrder.order_details" :key="item.id" :class="isDark ? 'bg-zinc-800/40 border-zinc-700' : 'bg-stone-50 border-stone-200'"
                     class="p-3 rounded-xl border flex justify-between items-center text-xs">
                    <div>
                        <div class="font-bold">@{{ item.quantity }}x @{{ item.product?.name }} (Size @{{ item.size }})</div>
                        <div class="opacity-70">Đường: @{{ item.sugar_level }} • Đá: @{{ item.ice_level }}</div>
                        <div v-if="item.toppings?.length" class="text-purple-500 font-semibold">
                            Topping: <span v-for="t in item.toppings" :key="t.name" class="mr-1.5">+@{{ t.name }}</span>
                        </div>
                    </div>
                    <div class="font-mono font-extrabold text-amber-500">@{{ formatVND(item.price * item.quantity) }}</div>
                </div>
            </div>

            <!-- Status History Timeline -->
            <div v-if="selectedOrder.status_histories?.length" class="space-y-2">
                <h4 class="text-xs font-bold uppercase text-amber-500">Lịch sử thay đổi trạng thái</h4>
                <div class="space-y-1.5 text-xs">
                    <div v-for="sh in selectedOrder.status_histories" :key="sh.id" class="flex justify-between opacity-85 border-l-2 border-amber-500 pl-3 py-0.5">
                        <div>
                            <strong class="text-amber-500">@{{ getLifecycleLabel(sh.to_status) }}</strong> — @{{ sh.note }}
                            <span v-if="sh.actor" class="opacity-60"> (bởi @{{ sh.actor.name }})</span>
                        </div>
                        <span class="font-mono opacity-60">@{{ formatDate(sh.created_at) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lifecycle Action Footer -->
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="p-4 border-t flex flex-wrap justify-between items-center gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <button v-if="getNextLifecycleStep(selectedOrder)"
                        @click="transitionOrderLifecycle(selectedOrder, getNextLifecycleStep(selectedOrder))"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold cursor-pointer">
                    Chuyển → @{{ getLifecycleLabel(getNextLifecycleStep(selectedOrder)) }}
                </button>
                <button v-if="!['completed','cancelled'].includes(selectedOrder.lifecycle_status)"
                        @click="cancelOrderWithReason(selectedOrder)"
                        class="px-3.5 py-2 bg-rose-600/15 hover:bg-rose-600 hover:text-white text-rose-500 rounded-xl text-xs font-bold cursor-pointer transition">
                    Hủy / Từ chối đơn
                </button>
                <button v-if="selectedOrder.payment_status === 'paid' && selectedOrder.lifecycle_status !== 'cancelled'"
                        @click="refundOrder(selectedOrder)"
                        class="px-3.5 py-2 bg-purple-600/15 hover:bg-purple-600 hover:text-white text-purple-500 rounded-xl text-xs font-bold cursor-pointer transition">
                    Hoàn tiền
                </button>
            </div>
            <button @click="showOrderModal = false" class="px-4 py-2 bg-stone-500/20 rounded-xl text-xs font-bold cursor-pointer">Đóng</button>
        </div>
    </div>
</div>

<!-- MODAL TẠO ĐƠN THỦ CÔNG TẠI QUẦY (POS) -->
<div v-if="showPosModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/75 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-4xl w-full max-h-[92vh] flex flex-col shadow-2xl border overflow-hidden">
        <div class="p-5 bg-gradient-to-r from-emerald-600 to-teal-700 text-white flex justify-between items-center">
            <h3 class="text-base font-extrabold"><i class="fa-solid fa-cash-register mr-2"></i> Tạo Đơn Hàng Tại Quầy (POS)</h3>
            <button @click="showPosModal = false" class="p-1.5 cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <form @submit.prevent="submitPosOrder" class="p-6 overflow-y-auto grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left: Customer & Store Info -->
            <div class="space-y-3">
                <h4 class="text-xs font-extrabold uppercase text-amber-500">1. Thông tin khách & Hình thức</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Chi nhánh *</label>
                        <select v-model="posForm.store_id" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                            <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Hình thức *</label>
                        <select v-model="posForm.order_type" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                            <option value="pickup">Uống tại quán / Mang đi (Pickup)</option>
                            <option value="delivery">Giao tận nơi (Delivery)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-bold mb-1">Tên khách *</label><input v-model="posForm.receiver_name" required type="text" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs"></div>
                    <div><label class="block text-xs font-bold mb-1">SĐT *</label><input v-model="posForm.phone" required type="text" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs"></div>
                </div>
                <div v-if="posForm.order_type === 'delivery'" class="space-y-2">
                    <div>
                        <label class="block text-xs font-bold mb-1">Chọn nhanh địa điểm TP.HCM (có tọa độ GPS thật)</label>
                        <select @change="applyPosPresetAddress($event.target.value)" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                            <option value="">-- Hoặc tự nhập địa chỉ bên dưới --</option>
                            <option v-for="(loc, i) in posAddressPresets" :key="i" :value="i">@{{ loc.addr }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Địa chỉ giao hàng *</label>
                        <input v-model="posForm.address" required type="text" placeholder="Số nhà, đường, quận..." :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                    </div>
                    <label class="flex items-center space-x-2 text-xs font-bold text-emerald-500 cursor-pointer">
                        <input v-model="posForm.auto_dispatch_now" type="checkbox" class="w-4 h-4 accent-emerald-500">
                        <span>Phát đơn ngay cho Shipper (Sẵn sàng giao & Tự động mời 60s)</span>
                    </label>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Thanh toán</label>
                        <select v-model="posForm.payment_method" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                            <option value="cash">Tiền mặt tại quầy</option>
                            <option value="qr">Chuyển khoản QR</option>
                            <option value="cod">COD (Thu khi giao)</option>
                            <option value="momo">Ví MoMo</option>
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold mb-1">Mã Voucher</label><input v-model="posForm.voucher_code" type="text" placeholder="CHAOBANMOI..." :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs uppercase font-mono"></div>
                </div>

                <!-- Add Item Picker -->
                <div :class="isDark ? 'bg-zinc-800/50 border-zinc-700' : 'bg-amber-50/40 border-amber-900/10'" class="p-3.5 rounded-2xl border space-y-2.5">
                    <h4 class="text-xs font-extrabold uppercase text-amber-500">2. Thêm món vào bill</h4>
                    <select v-model="posDraftItem.product_id" @change="onPosProductChange()" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="w-full px-3 py-2 rounded-xl border text-xs">
                        <option v-for="p in allProductsForPos" :key="p.id" :value="p.id">@{{ p.name }} (@{{ formatVND(p.sale_price || p.price) }})</option>
                    </select>

                    <!-- Tùy chọn cho Bánh Ngọt -->
                    <div v-if="isPosSelectedBakery" class="grid grid-cols-3 gap-2">
                        <select v-model="posDraftItem.sugar_level" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs">
                            <option v-for="sg in posSugarOptions" :key="sg" :value="sg">@{{ sg }}</option>
                        </select>
                        <select v-model="posDraftItem.ice_level" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs">
                            <option v-for="srv in posServingOptions" :key="srv" :value="srv">@{{ srv }}</option>
                        </select>
                        <input v-model.number="posDraftItem.quantity" type="number" min="1" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs font-mono">
                    </div>

                    <!-- Tùy chọn cho Trà sữa / Cà phê / Trà -->
                    <div v-else class="grid grid-cols-4 gap-2">
                        <select v-model="posDraftItem.size" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs">
                            <option value="S">Size S</option><option value="M">Size M</option><option value="L">Size L</option>
                        </select>
                        <select v-model="posDraftItem.sugar_level" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs">
                            <option v-for="sg in posSugarOptions" :key="sg" :value="sg">@{{ sg }} Đường</option>
                        </select>
                        <select v-model="posDraftItem.ice_level" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs">
                            <option v-for="ic in posIceOptions" :key="ic" :value="ic">@{{ ic === 'Nóng' ? 'Nóng' : (ic + ' Đá') }}</option>
                        </select>
                        <input v-model.number="posDraftItem.quantity" type="number" min="1" :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200'" class="px-2 py-1.5 rounded-xl border text-xs font-mono">
                    </div>

                    <!-- Topping được phép gắn cho món đang chọn (ẩn với Bánh ngọt) -->
                    <div v-if="!isPosSelectedBakery && posAvailableToppings.length > 0" class="space-y-1.5 pt-1">
                        <div class="text-[11px] font-bold opacity-75">Chọn Topping (tối đa @{{ selectedPosProduct?.max_toppings ?? 5 }}):</div>
                        <div class="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto">
                            <label v-for="top in posAvailableToppings" :key="top.id"
                                   :class="posDraftItem.toppings.some(t => t.id === top.id) ? 'bg-amber-600 text-white border-amber-600' : (isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-stone-200')"
                                   class="px-2.5 py-1 rounded-xl border text-[11px] font-semibold cursor-pointer flex items-center space-x-1">
                                <input type="checkbox" :checked="posDraftItem.toppings.some(t => t.id === top.id)" @change="togglePosTopping(top)" class="hidden">
                                <span>+@{{ top.name }} (@{{ formatVND(top.price) }})</span>
                            </label>
                        </div>
                    </div>

                    <button type="button" @click="addPosItem()" class="w-full py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold cursor-pointer">
                        + Thêm món này vào giỏ (@{{ formatVND(posDraftUnitPrice) }})
                    </button>
                </div>
            </div>

            <!-- Right: Cart & Total -->
            <div class="flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <h4 class="text-xs font-extrabold uppercase text-amber-500">3. Danh sách món đã chọn (@{{ posForm.items.length }})</h4>
                    <div class="space-y-2 max-h-64 overflow-y-auto">
                        <div v-for="(it, idx) in posForm.items" :key="idx" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'"
                             class="p-3 rounded-xl border flex justify-between items-center text-xs">
                            <div>
                                <div class="font-bold">@{{ it.quantity }}x @{{ it.name }} (Size @{{ it.size }})</div>
                                <div class="opacity-70">@{{ it.sugar_level }} • @{{ it.ice_level }}</div>
                                <div v-if="it.toppings?.length" class="text-[11px] text-purple-500 font-semibold">
                                    Topping: <span v-for="t in it.toppings" :key="t.id" class="mr-1.5">+@{{ t.name }}</span>
                                </div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <span class="font-mono font-bold text-amber-500">@{{ formatVND(it.unit_price * it.quantity) }}</span>
                                <button type="button" @click="posForm.items.splice(idx, 1)" class="text-rose-500 cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        </div>
                        <div v-if="posForm.items.length === 0" class="py-10 text-center text-xs opacity-50">Chưa có món nào trong giỏ POS.</div>
                    </div>
                </div>

                <div class="space-y-2 pt-4 border-t border-stone-500/15">
                    <div class="flex justify-between text-xs opacity-80">
                        <span>Tạm tính món (đã gồm Size + Topping):</span>
                        <span class="font-mono font-bold">@{{ formatVND(posSubtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-xs opacity-80">
                        <span>Phí giao hàng dự kiến:</span>
                        <span class="font-mono font-bold">@{{ posEstimatedShipping === 0 ? 'Miễn phí (0 đ)' : formatVND(posEstimatedShipping) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-extrabold pt-1 border-t border-stone-500/10">
                        <span>Tổng thanh toán dự kiến:</span>
                        <span class="font-mono text-lg text-emerald-500">@{{ formatVND(posSubtotal + posEstimatedShipping) }}</span>
                    </div>
                    <button type="submit" :disabled="saving || posForm.items.length === 0"
                            class="w-full py-3 bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-2xl text-sm font-extrabold shadow-lg cursor-pointer disabled:opacity-50">
                        @{{ saving ? 'Đang tạo đơn...' : 'Xác Nhận Tạo Đơn POS' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
