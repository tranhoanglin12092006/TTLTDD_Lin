<!-- TAB: SETTINGS, AUDIT LOGS & LOGIN HISTORIES -->
<section v-if="activeTab === 'settings'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-6">
        <div class="flex flex-wrap items-center gap-2">
            <button @click="settingsSubTab = 'config'"
                    :class="settingsSubTab === 'config' ? 'bg-amber-600 text-white' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                    class="px-4 py-2 rounded-2xl text-xs font-bold cursor-pointer">
                <i class="fa-solid fa-sliders mr-1.5"></i> Cấu Hình Hệ Thống
            </button>
            <button @click="settingsSubTab = 'audit'; fetchAuditLogs()"
                    :class="settingsSubTab === 'audit' ? 'bg-amber-600 text-white' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                    class="px-4 py-2 rounded-2xl text-xs font-bold cursor-pointer">
                <i class="fa-solid fa-clock-rotate-left mr-1.5"></i> Nhật Ký Audit Log
            </button>
            <button @click="settingsSubTab = 'logins'; fetchLoginHistories()"
                    :class="settingsSubTab === 'logins' ? 'bg-amber-600 text-white' : (isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700')"
                    class="px-4 py-2 rounded-2xl text-xs font-bold cursor-pointer">
                <i class="fa-solid fa-shield-halved mr-1.5"></i> Lịch Sử Đăng Nhập
            </button>
        </div>

        <!-- CONFIG FORM -->
        <form v-if="settingsSubTab === 'config'" @submit.prevent="saveSettings" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="st in systemSettings" :key="st.key"
                     :class="isDark ? 'bg-zinc-800/50 border-zinc-700' : 'bg-amber-50/30 border-amber-900/10'"
                     class="p-4 rounded-2xl border">
                    <label class="block text-xs font-bold text-amber-500 mb-1">@{{ st.label || st.key }}</label>
                    <select v-if="st.key === 'dispatch_mode'" v-model="st.value"
                            :class="isDark ? 'bg-zinc-900 border-zinc-700 text-white' : 'bg-white border-stone-200 text-stone-900'"
                            class="w-full px-3 py-2 rounded-xl border text-xs font-bold">
                        <option value="auto">Tự động phát đơn (Auto 60s)</option>
                        <option value="manual">Gán thủ công (Manual)</option>
                    </select>
                    <input v-else v-model="st.value" type="text"
                           :class="isDark ? 'bg-zinc-900 border-zinc-700 text-white' : 'bg-white border-stone-200 text-stone-900'"
                           class="w-full px-3 py-2 rounded-xl border text-xs font-mono font-bold">
                    <span class="text-[10px] opacity-50 font-mono mt-1 block">key: @{{ st.key }}</span>
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-2xl text-xs font-bold shadow-lg cursor-pointer">
                    Lưu Cấu Hình Hệ Thống
                </button>
            </div>
        </form>

        <!-- AUDIT LOGS -->
        <div v-if="settingsSubTab === 'audit'" class="space-y-4">
            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
                <table class="w-full text-left text-xs">
                    <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'" class="uppercase font-bold border-b">
                        <tr>
                            <th class="px-4 py-3">Thời gian</th>
                            <th class="px-4 py-3">Người thực hiện</th>
                            <th class="px-4 py-3">Hành động</th>
                            <th class="px-4 py-3">Đối tượng</th>
                            <th class="px-4 py-3">Chi tiết thay đổi</th>
                        </tr>
                    </thead>
                    <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                        <tr v-for="al in auditLogs" :key="al.id">
                            <td class="px-4 py-3 font-mono whitespace-nowrap">@{{ formatDate(al.created_at) }}</td>
                            <td class="px-4 py-3 font-bold">@{{ al.user?.name || 'System' }}</td>
                            <td class="px-4 py-3 font-mono text-amber-500 font-bold">@{{ al.action }}</td>
                            <td class="px-4 py-3 font-mono">@{{ al.target_type }} #@{{ al.target_id }}</td>
                            <td class="px-4 py-3 font-mono opacity-80 max-w-md truncate">@{{ JSON.stringify(al.new_values || al.old_values) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('admin.components.pagination', ['metaVar' => 'auditMeta', 'fetchFn' => 'fetchAuditLogs'])
        </div>

        <!-- LOGIN HISTORIES -->
        <div v-if="settingsSubTab === 'logins'" class="space-y-4">
            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
                <table class="w-full text-left text-xs">
                    <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'" class="uppercase font-bold border-b">
                        <tr>
                            <th class="px-4 py-3">Thời gian</th>
                            <th class="px-4 py-3">Tài khoản</th>
                            <th class="px-4 py-3">IP</th>
                            <th class="px-4 py-3">Kết quả</th>
                        </tr>
                    </thead>
                    <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                        <tr v-for="lh in loginHistories" :key="lh.id">
                            <td class="px-4 py-3 font-mono">@{{ formatDate(lh.logged_in_at) }}</td>
                            <td class="px-4 py-3 font-bold">@{{ lh.user?.name || lh.email }}</td>
                            <td class="px-4 py-3 font-mono">@{{ lh.ip_address }}</td>
                            <td class="px-4 py-3">
                                <span :class="lh.status === 'success' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500'"
                                      class="px-2 py-0.5 rounded-full font-bold uppercase">@{{ lh.status }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @include('admin.components.pagination', ['metaVar' => 'loginMeta', 'fetchFn' => 'fetchLoginHistories'])
        </div>
    </div>
</section>
