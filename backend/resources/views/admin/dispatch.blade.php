<!-- TAB: DISPATCH (ĐIỀU PHỐI GIAO HÀNG & LIVE MAP THỜI GIAN THỰC) -->
<section v-if="activeTab === 'dispatch'" class="space-y-6">
    <!-- Late Order Alert Banner -->
    <div v-if="dispatchData.late_orders && dispatchData.late_orders.length > 0"
         class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center space-x-3 text-rose-500">
            <div class="w-10 h-10 rounded-xl bg-rose-500/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-lg animate-pulse"></i>
            </div>
            <div>
                <h4 class="text-sm font-extrabold">Cảnh báo @{{ dispatchData.late_orders.length }} đơn trễ quá @{{ dispatchData.late_threshold_minutes }} phút!</h4>
                <p class="text-xs opacity-80">
                    Mã đơn: <span v-for="(lo, idx) in dispatchData.late_orders" :key="lo.id" class="font-mono font-bold mr-2">@{{ lo.order_code }}</span>
                </p>
            </div>
        </div>
        <button @click="runDispatchTick()" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold cursor-pointer shrink-0">
            Quét Offer 60s & Đơn Quá Hạn
        </button>
    </div>

    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-6">
        <!-- Header & Controls -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-lg font-extrabold flex items-center space-x-2">
                    <i class="fa-solid fa-route text-amber-500"></i>
                    <span>Trung Tâm Điều Phối Shipper Thời Gian Thực</span>
                </h3>
                <p class="text-xs opacity-70 mt-0.5">
                    Chế độ hiện tại: <strong class="text-amber-500 uppercase">@{{ dispatchData.dispatch_mode === 'auto' ? 'Tự động (60s)' : 'Gán thủ công' }}</strong>
                    • Tự động làm mới mỗi 10s
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <select v-model="dispatchStoreFilter" @change="fetchDispatchBoard()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-100' : 'bg-amber-50/40 border-amber-900/15 text-stone-800'"
                        class="py-2 px-3.5 text-xs font-bold border rounded-2xl cursor-pointer">
                    <option value="">-- Tất cả chi nhánh --</option>
                    <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                </select>
                <button @click="runDispatchTick()"
                        class="px-4 py-2 bg-amber-500/15 hover:bg-amber-500 hover:text-white text-amber-500 border border-amber-500/30 rounded-2xl text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-bolt mr-1"></i> Xoay Offer 60s
                </button>
                <button @click="fetchDispatchBoard()"
                        class="px-4 py-2 bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-2xl text-xs font-bold shadow-md cursor-pointer">
                    <i class="fa-solid fa-rotate mr-1"></i> Cập nhật Map
                </button>
            </div>
        </div>

        <!-- Grid: Live Leaflet Real Map + Active Shippers -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Live Leaflet Map -->
            <div :class="isDark ? 'bg-zinc-950 border-zinc-800' : 'bg-white border-amber-900/15'"
                 class="lg:col-span-2 rounded-3xl border p-4 relative overflow-hidden space-y-3 shadow-inner">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-500 flex items-center space-x-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>Bản Đồ Đường Phố Thời Gian Thực (TP.HCM)</span>
                    </span>
                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                        <span class="flex items-center space-x-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span><span>Quán</span></span>
                        <span class="flex items-center space-x-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span><span>Rảnh</span></span>
                        <span class="flex items-center space-x-1"><span class="w-2.5 h-2.5 rounded-full bg-sky-500 inline-block"></span><span>Đang giao</span></span>
                        <span class="flex items-center space-x-1"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span><span>Khách</span></span>
                        <button @click="toggleMapTileStyle()"
                                :class="isDark ? 'bg-zinc-800 text-zinc-200 border-zinc-700' : 'bg-stone-100 text-stone-700 border-stone-200'"
                                class="px-2.5 py-1 rounded-xl border font-bold cursor-pointer">
                            <i class="fa-solid fa-layer-group mr-1"></i>@{{ mapTileStyle === 'dark' ? 'Nền Tối' : 'Đường Phố' }}
                        </button>
                        <button @click="fitDispatchMap()"
                                class="px-2.5 py-1 rounded-xl bg-amber-500/15 text-amber-500 border border-amber-500/30 font-bold cursor-pointer">
                            <i class="fa-solid fa-expand mr-1"></i>Toàn Cảnh
                        </button>
                    </div>
                </div>

                <!-- Real Leaflet Map Container -->
                <div class="relative">
                    <div id="dispatch-leaflet-map" class="w-full h-[440px] rounded-2xl border border-stone-500/20 z-10 overflow-hidden shadow-lg"></div>
                    <!-- Floating Live Stats Pill -->
                    <div class="absolute bottom-3 left-3 z-[400] flex flex-wrap gap-1.5 pointer-events-none">
                        <span class="px-2.5 py-1 rounded-xl bg-zinc-950/85 backdrop-blur-md text-white text-[11px] font-bold border border-white/10">
                            <i class="fa-solid fa-store text-amber-400 mr-1"></i>@{{ allStores.length }} Quán
                        </span>
                        <span class="px-2.5 py-1 rounded-xl bg-zinc-950/85 backdrop-blur-md text-emerald-400 text-[11px] font-bold border border-white/10">
                            <i class="fa-solid fa-motorcycle mr-1"></i>@{{ (dispatchData.shippers || []).filter(s => s.work_status === 'idle').length }} Rảnh
                        </span>
                        <span class="px-2.5 py-1 rounded-xl bg-zinc-950/85 backdrop-blur-md text-sky-400 text-[11px] font-bold border border-white/10">
                            <i class="fa-solid fa-route mr-1"></i>@{{ (dispatchData.orders || []).filter(o => o.lifecycle_status === 'delivering').length }} Đang giao
                        </span>
                        <span class="px-2.5 py-1 rounded-xl bg-zinc-950/85 backdrop-blur-md text-rose-400 text-[11px] font-bold border border-white/10">
                            <i class="fa-solid fa-clock mr-1"></i>@{{ (dispatchData.orders || []).filter(o => ['ready','waiting_shipper'].includes(o.lifecycle_status)).length }} Chờ Shipper
                        </span>
                    </div>
                </div>
            </div>

            <!-- Live Shippers Roster (Click to fly on map) -->
            <div :class="isDark ? 'bg-zinc-800/40 border-zinc-700' : 'bg-amber-50/30 border-amber-900/10'"
                 class="rounded-3xl border p-4 space-y-3 max-h-[450px] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-amber-500">Đội ngũ Shipper (@{{ dispatchData.shippers?.length || 0 }})</h4>
                    <span class="text-[10px] opacity-60">Bấm để định vị</span>
                </div>
                <div v-for="sh in dispatchData.shippers" :key="sh.id"
                     @click="focusMapPoint(sh.current_lat, sh.current_lng)"
                     :class="isDark ? 'bg-zinc-900 border-zinc-800 hover:border-amber-500/50' : 'bg-white border-stone-200 hover:border-amber-500'"
                     class="p-3 rounded-2xl border flex items-center justify-between gap-2 cursor-pointer transition">
                    <div class="min-w-0">
                        <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-xs font-bold truncate flex items-center space-x-1.5">
                            <i class="fa-solid fa-location-crosshairs text-sky-400 text-[10px]"></i>
                            <span>@{{ sh.user?.name }}</span>
                        </div>
                        <div class="text-[11px] opacity-70 font-mono">@{{ sh.user?.phone }} • @{{ sh.license_plate }}</div>
                        <div class="text-[10px] text-amber-500 font-semibold">@{{ sh.store?.name }}</div>
                    </div>
                    <div class="text-right shrink-0">
                        <span :class="sh.work_status === 'idle' ? 'bg-emerald-500/15 text-emerald-500' : (sh.work_status === 'busy' ? 'bg-sky-500/15 text-sky-500' : 'bg-stone-500/15 text-stone-400')"
                              class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase">
                            @{{ sh.work_status }}
                        </span>
                        <div class="text-[10px] opacity-60 font-mono mt-1">Đang giữ: @{{ sh.active_orders_count || 0 }}/3</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders Dispatch Queue -->
        <div class="space-y-3">
            <h4 class="text-xs font-extrabold uppercase tracking-wider text-amber-500">
                Đơn Chờ Điều Phối / Đang Giao / Giao Thất Bại (@{{ dispatchData.orders?.length || 0 }})
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div v-for="ord in dispatchData.orders" :key="ord.id"
                     :class="isDark ? 'bg-zinc-800/50 border-zinc-700' : 'bg-amber-50/20 border-amber-900/10'"
                     class="p-4 rounded-2xl border space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="font-mono font-extrabold text-amber-500 text-sm">@{{ ord.order_code }}</span>
                                <span :class="getLifecycleBadgeClass(ord.lifecycle_status)" class="text-[10px] font-bold px-2.5 py-0.5 rounded-full border uppercase">
                                    @{{ getLifecycleLabel(ord.lifecycle_status) }}
                                </span>
                            </div>
                            <div class="text-xs font-bold mt-1">@{{ ord.receiver_name }} — <span class="font-mono">@{{ ord.phone }}</span></div>
                            <div class="text-[11px] opacity-70">@{{ ord.address }}</div>
                            <div class="text-[11px] text-amber-500 font-semibold mt-0.5">
                                Quán: @{{ ord.store?.name }} • @{{ ord.delivery_distance_km }}km • Shipper nhận: @{{ formatVND(ord.shipper_earning) }}
                            </div>
                        </div>
                        <div class="text-right font-mono font-extrabold text-sm">@{{ formatVND(ord.total_amount) }}</div>
                    </div>

                    <!-- Assigned Shipper or Assign Controls -->
                    <div class="pt-2 border-t border-stone-500/15 flex flex-wrap items-center justify-between gap-2">
                        <div v-if="ord.shipper" class="text-xs flex items-center space-x-2">
                            <i class="fa-solid fa-motorcycle text-sky-500"></i>
                            <span>Shipper: <strong>@{{ ord.shipper.user?.name }}</strong></span>
                        </div>
                        <div v-else-if="(ord.delivery_assignments || []).find(a => a.status === 'offered')" class="text-xs flex items-center space-x-1.5 text-amber-500 font-bold">
                            <i class="fa-solid fa-bell animate-pulse"></i>
                            <span>Đang mời 60s: @{{ (ord.delivery_assignments || []).find(a => a.status === 'offered')?.shipper?.user?.name || 'Shipper' }}</span>
                        </div>
                        <div v-else class="text-xs opacity-60 italic">Chưa có shipper nhận đơn</div>

                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Ready or waiting without shipper -->
                            <template v-if="ord.lifecycle_status === 'ready' || ord.lifecycle_status === 'waiting_shipper'">
                                <select v-model="manualAssignShipper[ord.id]"
                                        :class="isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-200' : 'bg-white border-stone-300 text-stone-800'"
                                        class="px-2.5 py-1.5 rounded-xl border text-xs font-semibold">
                                    <option value="">-- Chọn shipper --</option>
                                    <option v-for="sh in dispatchData.shippers.filter(s => s.work_status === 'idle' || s.work_status === 'busy')" :key="sh.id" :value="sh.id">
                                        @{{ sh.user?.name }} (@{{ sh.work_status }})
                                    </option>
                                </select>
                                <button @click="assignDispatch(ord.id, 'manual')" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold cursor-pointer">
                                    Gán tay
                                </button>
                                <button v-if="!ord.shipper_id" @click="assignDispatch(ord.id, 'auto')" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold cursor-pointer">
                                    Phát tự động (60s)
                                </button>
                            </template>

                            <!-- Reassign mid-way -->
                            <button v-if="ord.shipper_id && (ord.lifecycle_status === 'waiting_shipper' || ord.lifecycle_status === 'delivering')"
                                    @click="openReassignModal(ord)"
                                    class="px-3 py-1.5 bg-indigo-500/15 hover:bg-indigo-500 hover:text-white text-indigo-500 rounded-xl text-xs font-bold cursor-pointer transition">
                                Đổi Shipper
                            </button>

                            <!-- Failed delivery resolution -->
                            <template v-if="ord.lifecycle_status === 'failed'">
                                <button @click="resolveDeliveryFailure(ord.id, 'retry')" class="px-3 py-1.5 bg-emerald-600 text-white rounded-xl text-xs font-bold cursor-pointer">
                                    Cho giao lại
                                </button>
                                <button @click="resolveDeliveryFailure(ord.id, 'cancel')" class="px-3 py-1.5 bg-rose-600 text-white rounded-xl text-xs font-bold cursor-pointer">
                                    Hủy đơn
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- MODAL ĐỔI SHIPPER GIỮA CHỪNG -->
<div v-if="showReassignModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border p-6 space-y-4">
        <h3 class="text-lg font-bold">Đổi Shipper cho đơn @{{ reassignForm.order_code }}</h3>
        <div>
            <label class="block text-xs font-bold mb-1.5">Chọn Shipper thay thế *</label>
            <select v-model="reassignForm.shipper_id"
                    :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                    class="w-full px-4 py-2.5 rounded-xl border text-sm">
                <option value="">-- Chọn shipper --</option>
                <option v-for="sh in dispatchData.shippers" :key="sh.id" :value="sh.id">@{{ sh.user?.name }} (@{{ sh.work_status }})</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1.5">Lý do đổi shipper (Bắt buộc) *</label>
            <textarea v-model="reassignForm.reason" rows="2" placeholder="Ví dụ: Shipper cũ hỏng xe, quá tải..."
                      :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                      class="w-full px-4 py-2.5 rounded-xl border text-sm"></textarea>
        </div>
        <div class="flex justify-end space-x-2 pt-2">
            <button @click="showReassignModal = false" class="px-4 py-2 text-xs font-bold opacity-70 cursor-pointer">Hủy</button>
            <button @click="submitReassign()" class="px-5 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold cursor-pointer">Xác nhận đổi</button>
        </div>
    </div>
</div>
