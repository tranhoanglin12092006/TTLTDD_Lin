<!-- TAB: USERS (QUẢN TRỊ TÀI KHOẢN KHÁCH HÀNG & NHÂN VIÊN) -->
<section v-if="activeTab === 'users'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
            <div class="flex flex-wrap flex-1 items-center gap-3">
                <div class="relative min-w-[230px] flex-1 max-w-sm">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                    <input v-model="userSearch" @input="debounceSearchUsers"
                           type="text" placeholder="Tìm tên, email, số điện thoại..."
                           :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition">
                </div>
                <select v-model="userRoleFilter" @change="userMeta.current_page = 1; fetchUsers()"
                        :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                        class="py-2.5 px-3.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 cursor-pointer">
                    <option value="all">-- Tất cả vai trò --</option>
                    <option value="member">Khách Thân Thiết (Member)</option>
                    <option value="admin">Quản Lý Bar (Admin)</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button @click="userTrashMode = !userTrashMode; userMeta.current_page = 1; fetchUsers()"
                        :class="userTrashMode
                            ? 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-600/20'
                            : (isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-stone-100 border-stone-200 text-stone-700 hover:bg-stone-200')"
                        class="px-4 py-2.5 rounded-2xl border text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                    <i class="fa-solid fa-trash-can-arrow-up"></i>
                    <span>@{{ userTrashMode ? 'Quay lại Tài khoản' : `Thùng rác (${stats.trash_counts?.users || 0})` }}</span>
                </button>
                <button v-if="!userTrashMode" @click="openUserModal()"
                        class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-amber-600/25 transition active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Thêm Tài Khoản</span>
                </button>
            </div>
        </div>

        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-3.5">Họ tên & Email</th>
                        <th class="px-5 py-3.5">Số điện thoại</th>
                        <th class="px-5 py-3.5">Địa chỉ</th>
                        <th class="px-5 py-3.5">Vai trò</th>
                        <th class="px-5 py-3.5">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingUsers'])

                    <tr v-if="!loadingUsers" v-for="u in users" :key="u.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 rounded-full bg-amber-500/15 text-amber-500 border border-amber-500/20 flex items-center justify-center font-bold text-xs uppercase shrink-0">
                                    @{{ u.name.substring(0, 2) }}
                                </div>
                                <div>
                                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold">@{{ u.name }}</div>
                                    <div class="text-xs opacity-60 font-mono">@{{ u.email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs font-mono font-medium">@{{ u.phone || 'Chưa cập nhật' }}</td>
                        <td class="px-5 py-3.5 text-xs opacity-70 max-w-xs truncate">@{{ u.address || 'Chưa cập nhật' }}</td>
                        <td class="px-5 py-3.5">
                            <span :class="u.role === 'admin' ? 'bg-amber-500/15 text-amber-500 border-amber-500/30 font-bold' : 'bg-stone-500/10 text-stone-500 border-stone-500/20'"
                                  class="text-xs px-2.5 py-1 rounded-full border inline-flex items-center space-x-1">
                                <i :class="u.role === 'admin' ? 'fa-solid fa-shield text-[10px]' : 'fa-solid fa-mug-saucer text-[10px]'"></i>
                                <span>@{{ u.role === 'admin' ? 'Quản lý Bar' : 'Khách Thân Thiết' }}</span>
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span v-if="userTrashMode" class="text-xs font-bold px-2.5 py-1 rounded-full border bg-rose-500/15 text-rose-500 border-rose-500/25">Đã xóa mềm</span>
                            <span v-else :class="u.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-rose-500/15 text-rose-500 border-rose-500/25'"
                                  class="text-xs font-semibold px-2.5 py-1 rounded-full border">
                                @{{ u.status ? 'Đang hoạt động' : 'Tạm khóa' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1">
                            <template v-if="userTrashMode">
                                <button @click="restoreUser(u)" class="px-3 py-1.5 bg-emerald-500/15 text-emerald-500 hover:bg-emerald-500 hover:text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Khôi phục
                                </button>
                                <button @click="forceDeleteUser(u)" class="p-2 text-rose-500 hover:bg-rose-500/15 rounded-xl transition cursor-pointer" title="Xóa vĩnh viễn">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                            <template v-else>
                                <button @click="toggleUserLock(u)" :title="u.status ? 'Khóa tài khoản' : 'Mở khóa tài khoản'"
                                        :class="u.status ? 'text-amber-500 hover:bg-amber-500/10' : 'text-emerald-500 hover:bg-emerald-500/10'"
                                        class="p-2 rounded-xl transition cursor-pointer">
                                    <i :class="u.status ? 'fa-solid fa-lock' : 'fa-solid fa-lock-open'"></i>
                                </button>
                                <button @click="deleteUser(u)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="!loadingUsers && users.length === 0">
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">Không có tài khoản nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'userMeta', 'fetchFn' => 'fetchUsers'])
    </div>
</section>

<!-- MODAL NGƯỜI DÙNG (ADD) -->
<div v-if="showUserModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-amber-50 to-orange-50/40 border-amber-900/10'"
             class="px-6 py-5 border-b flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <h3 class="text-base font-bold">Thêm tài khoản người dùng</h3>
            </div>
            <button @click="showUserModal = false" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <form @submit.prevent="saveUser" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold mb-1.5">Họ tên *</label>
                <input v-model="userForm.name" type="text" required placeholder="Nguyễn Văn A"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Email đăng nhập *</label>
                <input v-model="userForm.email" type="email" required placeholder="khachhang@example.com"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Mật khẩu *</label>
                <input v-model="userForm.password" type="password" minlength="6" required placeholder="Tối thiểu 6 ký tự"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Số điện thoại</label>
                <input v-model="userForm.phone" type="text" placeholder="0901234567"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Vai trò hệ thống</label>
                <select v-model="userForm.role"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none">
                    <option value="member">Khách hàng đặt món (Member)</option>
                    <option value="admin">Quản trị viên / Barista Master (Admin)</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showUserModal = false" class="px-4 py-2.5 text-sm font-semibold opacity-70 hover:opacity-100 rounded-xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 rounded-xl shadow-lg shadow-amber-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Tạo tài khoản' }}
                </button>
            </div>
        </form>
    </div>
</div>
