<!-- TAB: STAFF & SHIPPERS (QUẢN LÝ NHÂN VIÊN QUẦY & ĐỘI NGŨ SHIPPER) -->
<section v-if="activeTab === 'staff'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-6">
        <!-- Sub-Tab Switcher -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center space-x-2">
                <button @click="staffSubTab = 'shippers'"
                        :class="staffSubTab === 'shippers' ? 'bg-amber-600 text-white shadow-md' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                        class="px-4 py-2 rounded-2xl text-xs font-bold cursor-pointer transition">
                    <i class="fa-solid fa-motorcycle mr-1.5"></i> Đội Ngũ Shipper
                </button>
                <button @click="staffSubTab = 'employees'"
                        :class="staffSubTab === 'employees' ? 'bg-amber-600 text-white shadow-md' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                        class="px-4 py-2 rounded-2xl text-xs font-bold cursor-pointer transition">
                    <i class="fa-solid fa-user-tie mr-1.5"></i> Nhân Viên & Quản Lý Chi Nhánh
                </button>
            </div>
            <button @click="staffSubTab === 'shippers' ? openShipperModal() : openStaffModal()"
                    class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-2xl text-xs font-bold shadow-lg cursor-pointer">
                <i class="fa-solid fa-plus mr-1"></i>
                @{{ staffSubTab === 'shippers' ? 'Thêm Shipper Mới' : 'Thêm Nhân Viên Mới' }}
            </button>
        </div>

        <!-- SHIPPERS SUB-TAB -->
        <div v-if="staffSubTab === 'shippers'" class="space-y-4">
            <div class="flex flex-wrap gap-3">
                <input v-model="shipperSearch" @input="debounceSearchShippers" type="text" placeholder="Tìm tên, SĐT, biển số xe..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'"
                       class="px-4 py-2 rounded-2xl border text-xs flex-1 max-w-xs outline-none">
                <select v-model="shipperStatusFilter" @change="shipperMeta.current_page = 1; fetchShippers()"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'"
                        class="px-3.5 py-2 rounded-2xl border text-xs font-bold">
                    <option value="all">Tất cả trạng thái</option>
                    <option value="idle">Đang rảnh (Idle)</option>
                    <option value="busy">Đang giao (Busy)</option>
                    <option value="offline">Nghỉ ca (Offline)</option>
                    <option value="locked">Bị khóa</option>
                </select>
            </div>

            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
                <table class="w-full text-left text-sm">
                    <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'"
                           class="text-xs uppercase font-bold border-b">
                        <tr>
                            <th class="px-5 py-3.5">Shipper & SĐT</th>
                            <th class="px-5 py-3.5">Xe & Biển Số</th>
                            <th class="px-5 py-3.5">Chi nhánh</th>
                            <th class="px-5 py-3.5">Trạng thái</th>
                            <th class="px-5 py-3.5">Hiệu suất & Thu nhập</th>
                            <th class="px-5 py-3.5">Nợ COD</th>
                            <th class="px-5 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                        <tr v-for="sh in shippersList" :key="sh.id">
                            <td class="px-5 py-3.5">
                                <div class="font-bold">@{{ sh.user?.name }}</div>
                                <div class="text-xs opacity-60 font-mono">@{{ sh.user?.phone }} • CCCD: @{{ sh.cccd || 'N/A' }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div>@{{ sh.vehicle_type }}</div>
                                <div class="font-mono font-bold text-amber-500">@{{ sh.license_plate }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">@{{ sh.store?.name || 'Toàn hệ thống' }}</td>
                            <td class="px-5 py-3.5">
                                <span :class="sh.work_status === 'idle' ? 'bg-emerald-500/15 text-emerald-500' : (sh.work_status === 'busy' ? 'bg-sky-500/15 text-sky-500' : (sh.work_status === 'locked' ? 'bg-rose-500/15 text-rose-500' : 'bg-stone-500/15 text-stone-400'))"
                                      class="text-xs font-bold px-2.5 py-1 rounded-full uppercase">
                                    @{{ sh.work_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-bold">@{{ sh.total_deliveries }} đơn • @{{ sh.rating_avg }}★</div>
                                <div class="font-mono text-emerald-500 font-bold">@{{ formatVND(sh.total_earnings || 0) }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-rose-500">@{{ formatVND(sh.cod_balance_due || 0) }}</td>
                            <td class="px-5 py-3.5 text-right space-x-1">
                                <button @click="editShipper(sh)" class="p-2 text-stone-400 hover:text-amber-500 cursor-pointer"><i class="fa-solid fa-pen-to-square"></i></button>
                                <button @click="deleteShipper(sh)" class="p-2 text-stone-400 hover:text-rose-500 cursor-pointer"><i class="fa-solid fa-trash-can"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('admin.components.pagination', ['metaVar' => 'shipperMeta', 'fetchFn' => 'fetchShippers'])
        </div>

        <!-- EMPLOYEES SUB-TAB -->
        <div v-if="staffSubTab === 'employees'" class="space-y-4">
            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
                <table class="w-full text-left text-sm">
                    <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'"
                           class="text-xs uppercase font-bold border-b">
                        <tr>
                            <th class="px-5 py-3.5">Họ tên & Liên hệ</th>
                            <th class="px-5 py-3.5">Vai trò & Chức vụ</th>
                            <th class="px-5 py-3.5">Chi nhánh</th>
                            <th class="px-5 py-3.5">Lương cơ bản</th>
                            <th class="px-5 py-3.5">Trạng thái</th>
                            <th class="px-5 py-3.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                        <tr v-for="em in staffList" :key="em.id">
                            <td class="px-5 py-3.5">
                                <div class="font-bold">@{{ em.user?.name }}</div>
                                <div class="text-xs opacity-60 font-mono">@{{ em.user?.email }} • @{{ em.user?.phone }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded-lg bg-amber-500/15 text-amber-500 font-bold uppercase mr-1">@{{ em.user?.role }}</span>
                                <span>@{{ em.position }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs">@{{ em.store?.name || 'Toàn hệ thống' }}</td>
                            <td class="px-5 py-3.5 font-mono font-bold">@{{ formatVND(em.salary) }}</td>
                            <td class="px-5 py-3.5">
                                <span :class="em.status === 'active' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500'"
                                      class="text-xs font-bold px-2.5 py-1 rounded-full uppercase">@{{ em.status }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1">
                                <button @click="editStaff(em)" class="p-2 text-stone-400 hover:text-amber-500 cursor-pointer"><i class="fa-solid fa-pen-to-square"></i></button>
                                <button @click="deleteStaff(em)" class="p-2 text-stone-400 hover:text-rose-500 cursor-pointer"><i class="fa-solid fa-trash-can"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('admin.components.pagination', ['metaVar' => 'staffMeta', 'fetchFn' => 'fetchStaff'])
        </div>
    </div>
</section>

<!-- MODAL SHIPPER -->
<div v-if="showShipperModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-lg w-full shadow-2xl border p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-lg font-bold">@{{ isEditingShipper ? 'Cập nhật hồ sơ Shipper' : 'Thêm Shipper Mới' }}</h3>
        <form @submit.prevent="saveShipper" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1">Họ tên *</label>
                    <input v-model="shipperForm.name" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">SĐT *</label>
                    <input v-model="shipperForm.phone" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div v-if="!isEditingShipper">
                    <label class="block text-xs font-bold mb-1">Email *</label>
                    <input v-model="shipperForm.email" type="email" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div v-if="!isEditingShipper">
                    <label class="block text-xs font-bold mb-1">Mật khẩu *</label>
                    <input v-model="shipperForm.password" type="password" required minlength="6" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">CCCD</label>
                    <input v-model="shipperForm.cccd" type="text" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Chi nhánh trực thuộc</label>
                    <select v-model="shipperForm.store_id" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                        <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Loại xe *</label>
                    <input v-model="shipperForm.vehicle_type" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Biển số xe *</label>
                    <input v-model="shipperForm.license_plate" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm uppercase font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Thù lao cơ bản/đơn</label>
                    <input v-model.number="shipperForm.base_commission" type="number" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm font-mono">
                </div>
                <div v-if="isEditingShipper">
                    <label class="block text-xs font-bold mb-1">Trạng thái làm việc</label>
                    <select v-model="shipperForm.work_status" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                        <option value="idle">Đang rảnh (idle)</option>
                        <option value="busy">Đang giao (busy)</option>
                        <option value="offline">Nghỉ ca (offline)</option>
                        <option value="locked">Khóa tài khoản (locked)</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end space-x-2 pt-3">
                <button type="button" @click="showShipperModal = false" class="px-4 py-2 text-xs font-bold opacity-70 cursor-pointer">Hủy</button>
                <button type="submit" class="px-5 py-2 bg-amber-600 text-white rounded-xl text-xs font-bold cursor-pointer">Lưu Shipper</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL STAFF -->
<div v-if="showStaffModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-lg w-full shadow-2xl border p-6 space-y-4">
        <h3 class="text-lg font-bold">@{{ isEditingStaff ? 'Cập nhật Nhân viên' : 'Thêm Nhân viên / Quản lý Chi nhánh' }}</h3>
        <form @submit.prevent="saveStaff" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-bold mb-1">Họ tên *</label><input v-model="staffForm.name" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm"></div>
                <div><label class="block text-xs font-bold mb-1">SĐT *</label><input v-model="staffForm.phone" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm"></div>
                <div v-if="!isEditingStaff"><label class="block text-xs font-bold mb-1">Email *</label><input v-model="staffForm.email" type="email" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm"></div>
                <div v-if="!isEditingStaff"><label class="block text-xs font-bold mb-1">Mật khẩu *</label><input v-model="staffForm.password" type="password" required minlength="6" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm"></div>
                <div>
                    <label class="block text-xs font-bold mb-1">Vai trò RBAC *</label>
                    <select v-model="staffForm.role" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                        <option value="staff">Nhân viên quầy / Pha chế</option>
                        <option value="branch_manager">Quản lý chi nhánh</option>
                        <option value="admin">Super Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Chi nhánh</label>
                    <select v-model="staffForm.store_id" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm">
                        <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                    </select>
                </div>
                <div><label class="block text-xs font-bold mb-1">Chức vụ *</label><input v-model="staffForm.position" type="text" required :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm"></div>
                <div><label class="block text-xs font-bold mb-1">Lương (VNĐ)</label><input v-model.number="staffForm.salary" type="number" :class="isDark ? 'bg-zinc-800 border-zinc-700' : 'bg-stone-50 border-stone-200'" class="w-full px-3.5 py-2 rounded-xl border text-sm font-mono"></div>
            </div>
            <div class="flex justify-end space-x-2 pt-3">
                <button type="button" @click="showStaffModal = false" class="px-4 py-2 text-xs font-bold opacity-70 cursor-pointer">Hủy</button>
                <button type="submit" class="px-5 py-2 bg-amber-600 text-white rounded-xl text-xs font-bold cursor-pointer">Lưu Nhân Viên</button>
            </div>
        </form>
    </div>
</div>
