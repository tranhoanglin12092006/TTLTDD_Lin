<!-- TAB: STORES (CHI NHÁNH QUÁN CÀ PHÊ & TRÀ SỮA) -->
<section v-if="activeTab === 'stores'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="relative max-w-sm flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-teal-500/70 text-sm"></i>
                <input v-model="storeSearch" @input="debounceSearchStores" type="text" placeholder="Tìm tên chi nhánh, địa chỉ, SĐT..."
                       :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                       class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 transition">
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button @click="storeTrashMode = !storeTrashMode; storeMeta.current_page = 1; fetchStores()"
                        :class="storeTrashMode
                            ? 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-600/20'
                            : (isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-stone-100 border-stone-200 text-stone-700 hover:bg-stone-200')"
                        class="px-4 py-2.5 rounded-2xl border text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                    <i class="fa-solid fa-trash-can-arrow-up"></i>
                    <span>@{{ storeTrashMode ? 'Quay lại Chi nhánh' : `Thùng rác (${stats.trash_counts?.stores || 0})` }}</span>
                </button>
                <button v-if="!storeTrashMode" @click="openStoreModal()"
                        class="px-4 py-2.5 bg-gradient-to-r from-teal-600 to-emerald-700 hover:from-teal-500 hover:to-emerald-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-teal-600/25 transition active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm Chi Nhánh</span>
                </button>
            </div>
        </div>

        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-teal-300 border-zinc-700' : 'bg-gradient-to-r from-teal-50/90 to-emerald-50/50 text-teal-950 border-teal-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">Hình ảnh</th>
                        <th class="px-5 py-4">Tên Chi Nhánh & Địa Chỉ</th>
                        <th class="px-5 py-4">Hotline</th>
                        <th class="px-5 py-4">Giờ Mở Cửa</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-teal-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingStores'])

                    <tr v-if="!loadingStores" v-for="s in stores" :key="s.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-teal-50/30'" class="transition">
                        <td class="px-5 py-4">
                            <div class="w-14 h-12 rounded-xl bg-teal-500/10 border border-teal-500/20 flex items-center justify-center overflow-hidden shadow-xs">
                                <img v-if="s.image_url && s.image" :src="s.image_url" :alt="s.name" class="w-full h-full object-cover">
                                <i v-else class="fa-solid fa-store text-teal-500 text-lg"></i>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold">@{{ s.name }}</div>
                            <div class="text-xs opacity-70 mt-0.5 flex items-center space-x-1">
                                <i class="fa-solid fa-location-dot text-teal-500 text-[10px]"></i>
                                <span>@{{ s.address }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs font-bold">@{{ s.phone || 'Đang cập nhật' }}</td>
                        <td class="px-5 py-4">
                            <span :class="isDark ? 'bg-zinc-800 text-zinc-200 border-zinc-700' : 'bg-stone-100 text-stone-700 border-stone-200'"
                                  class="px-2.5 py-1 rounded-xl border font-mono text-xs font-bold">
                                @{{ s.open_time }} – @{{ s.close_time }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span v-if="storeTrashMode" class="text-xs font-bold px-2.5 py-1 rounded-full border bg-rose-500/15 text-rose-500 border-rose-500/25">Đã xóa mềm</span>
                            <span v-else :class="s.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-rose-500/15 text-rose-500 border-rose-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ s.status ? 'Đang mở cửa' : 'Tạm đóng' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-1">
                            <template v-if="storeTrashMode">
                                <button @click="restoreStore(s)" class="px-3 py-1.5 bg-emerald-500/15 text-emerald-500 hover:bg-emerald-500 hover:text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Khôi phục
                                </button>
                                <button @click="forceDeleteStore(s)" class="p-2 text-rose-500 hover:bg-rose-500/15 rounded-xl transition cursor-pointer" title="Xóa vĩnh viễn">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                            <template v-else>
                                <button @click="editStore(s)" class="p-2 text-stone-400 hover:text-teal-500 rounded-xl hover:bg-teal-500/10 transition cursor-pointer" title="Chỉnh sửa">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button @click="deleteStore(s)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="!loadingStores && stores.length === 0">
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">Chưa có chi nhánh quán nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'storeMeta', 'fetchFn' => 'fetchStores'])
    </div>
</section>

<!-- MODAL STORE (ADD / EDIT) -->
<div v-if="showStoreModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-teal-900/10 text-stone-900'"
         class="rounded-3xl max-w-lg w-full shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-teal-50/80 to-emerald-50/40 border-teal-900/10'"
             class="p-6 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-teal-500 uppercase tracking-wider">Chuỗi Cửa Hàng Pha Chế</span>
                <h3 class="text-lg font-bold">@{{ isEditingStore ? 'Chỉnh sửa Chi nhánh' : 'Thêm Chi nhánh Quán mới' }}</h3>
            </div>
            <button @click="showStoreModal = false" class="p-2 rounded-xl hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form @submit.prevent="saveStore" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
            <div>
                <label class="block text-xs font-bold mb-1.5">Tên chi nhánh quán *</label>
                <input v-model="storeForm.name" type="text" required placeholder="Brew Atelier Flagship Nguyễn Huệ"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Địa chỉ chi tiết *</label>
                <input v-model="storeForm.address" type="text" required placeholder="68 Nguyễn Huệ, Bến Nghé, Quận 1, TP.HCM"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 outline-none">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Hotline quán</label>
                    <input v-model="storeForm.phone" type="text" placeholder="028 3822 8899"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3.5 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500 outline-none font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giờ mở cửa *</label>
                    <input v-model="storeForm.open_time" type="time" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 outline-none font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giờ đóng cửa *</label>
                    <input v-model="storeForm.close_time" type="time" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 outline-none font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Ảnh không gian quán</label>
                <div :class="isDark ? 'border-zinc-700 bg-zinc-800/40' : 'border-teal-900/20 bg-teal-50/20'"
                     class="flex items-center space-x-4 p-3.5 border border-dashed rounded-2xl">
                    <div class="w-16 h-14 rounded-xl bg-teal-500/10 border border-teal-500/20 flex items-center justify-center overflow-hidden shrink-0">
                        <img v-if="storeImagePreview" :src="storeImagePreview" class="w-full h-full object-cover">
                        <img v-else-if="storeForm.image_url" :src="storeForm.image_url" class="w-full h-full object-cover">
                        <i v-else class="fa-solid fa-store text-teal-400 text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <input type="file" ref="storeFileInput" @change="onStoreImageChange" accept="image/*" class="hidden" id="storeImageInput">
                        <label for="storeImageInput"
                               :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-white border-stone-200 text-stone-700'"
                               class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer shadow-xs">
                            <i class="fa-solid fa-arrow-up-from-bracket text-xs text-teal-500"></i>
                            <span>@{{ storeImageFile ? 'Chọn ảnh khác' : 'Tải ảnh lên' }}</span>
                        </label>
                        <button v-if="storeImageFile" type="button" @click="clearStoreImage" class="ml-2 text-xs text-rose-500 font-bold cursor-pointer">Hủy</button>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Trạng thái hoạt động</label>
                <select v-model="storeForm.status"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-teal-500/30 outline-none">
                    <option :value="true">Đang mở cửa đón khách & nhận đơn</option>
                    <option :value="false">Tạm đóng cửa / Bảo trì</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showStoreModal = false" class="px-4 py-2 text-sm font-semibold opacity-70 hover:opacity-100 rounded-2xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-teal-600 to-emerald-700 rounded-2xl shadow-lg shadow-teal-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu chi nhánh' }}
                </button>
            </div>
        </form>
    </div>
</div>
