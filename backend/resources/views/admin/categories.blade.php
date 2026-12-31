<!-- TAB: CATEGORIES (DANH MỤC ĐỒ UỐNG) -->
<section v-if="activeTab === 'categories'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="relative max-w-sm flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                <input v-model="categorySearch" @input="debounceSearchCategories" type="text" placeholder="Tìm kiếm nhóm đồ uống..."
                       :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                       class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition">
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button @click="categoryTrashMode = !categoryTrashMode; categoryMeta.current_page = 1; fetchCategories()"
                        :class="categoryTrashMode
                            ? 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-600/20'
                            : (isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-stone-100 border-stone-200 text-stone-700 hover:bg-stone-200')"
                        class="px-4 py-2.5 rounded-2xl border text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                    <i class="fa-solid fa-trash-can-arrow-up"></i>
                    <span>@{{ categoryTrashMode ? 'Quay lại Danh mục' : `Thùng rác (${stats.trash_counts?.categories || 0})` }}</span>
                </button>
                <button v-if="!categoryTrashMode" @click="openCategoryModal()"
                        class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-amber-600/25 transition active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm Nhóm Mới</span>
                </button>
            </div>
        </div>

        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-3.5">ID</th>
                        <th class="px-5 py-3.5">Ảnh</th>
                        <th class="px-5 py-3.5">Tên danh mục</th>
                        <th class="px-5 py-3.5">Đường dẫn (Slug)</th>
                        <th class="px-5 py-3.5">Danh mục cha</th>
                        <th class="px-5 py-3.5">Trạng thái</th>
                        <th class="px-5 py-3.5 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 7, 'loadingVar' => 'loadingCategories'])

                    <tr v-if="!loadingCategories" v-for="c in categories" :key="c.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-3.5 font-mono text-amber-500 font-bold">#@{{ c.id }}</td>
                        <td class="px-5 py-3.5">
                            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shadow-xs">
                                <img v-if="c.image_url && c.image" :src="c.image_url" :alt="c.name" class="w-full h-full object-cover">
                                <div v-else class="w-full h-full flex items-center justify-center bg-amber-500/15 text-amber-500 font-black text-xs uppercase">
                                    @{{ c.name.substring(0, 2) }}
                                </div>
                            </div>
                        </td>
                        <td :class="isDark ? 'text-white' : 'text-stone-900'" class="px-5 py-3.5 font-bold">@{{ c.name }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-amber-500/80">@{{ c.slug }}</td>
                        <td class="px-5 py-3.5">
                            <span v-if="c.parent" :class="isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700'" class="px-2.5 py-1 rounded-lg text-xs font-semibold">@{{ c.parent.name }}</span>
                            <span v-else class="text-xs opacity-50 font-medium">— (Danh mục gốc)</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span v-if="categoryTrashMode" class="text-xs font-bold px-2.5 py-1 rounded-full border bg-rose-500/15 text-rose-500 border-rose-500/25">Đã xóa mềm</span>
                            <span v-else :class="c.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-stone-500/15 text-stone-500 border-stone-500/25'"
                                  class="text-xs font-semibold px-2.5 py-1 rounded-full border">
                                @{{ c.status ? 'Hoạt động' : 'Ẩn' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1">
                            <template v-if="categoryTrashMode">
                                <button @click="restoreCategory(c)" class="px-3 py-1.5 bg-emerald-500/15 text-emerald-500 hover:bg-emerald-500 hover:text-white rounded-xl text-xs font-bold transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Khôi phục
                                </button>
                                <button @click="forceDeleteCategory(c)" class="p-2 text-rose-500 hover:bg-rose-500/15 rounded-xl transition cursor-pointer" title="Xóa vĩnh viễn">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                            <template v-else>
                                <button @click="editCategory(c)" class="p-2 text-stone-400 hover:text-amber-500 rounded-xl hover:bg-amber-500/10 transition cursor-pointer" title="Sửa">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button @click="deleteCategory(c)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="!loadingCategories && categories.length === 0">
                        <td colspan="7" class="px-5 py-12 text-center text-stone-400">Không tìm thấy danh mục nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'categoryMeta', 'fetchFn' => 'fetchCategories'])
    </div>
</section>

<!-- MODAL DANH MỤC (ADD / EDIT) -->
<div v-if="showCategoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-amber-50 to-orange-50/40 border-amber-900/10'"
             class="px-6 py-5 border-b flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <h3 class="text-base font-bold">@{{ isEditingCategory ? 'Chỉnh sửa nhóm đồ uống' : 'Thêm nhóm đồ uống mới' }}</h3>
            </div>
            <button @click="showCategoryModal = false" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <form @submit.prevent="saveCategory" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold mb-1.5">Tên nhóm đồ uống *</label>
                <input v-model="categoryForm.name" @input="generateCategorySlug" type="text" required placeholder="Cà Phê Pha Máy, Trà Sữa..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Đường dẫn (Slug) *</label>
                <input v-model="categoryForm.slug" type="text" required
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Danh mục cha (Tùy chọn)</label>
                <select v-model="categoryForm.parent_id"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none">
                    <option :value="null">-- Không có (Danh mục gốc) --</option>
                    <option v-for="cat in allCategories.filter(c => c.id !== categoryForm.id)" :key="cat.id" :value="cat.id">@{{ cat.name }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Hình ảnh danh mục</label>
                <div :class="isDark ? 'border-zinc-700 bg-zinc-800/40' : 'border-amber-900/20 bg-amber-50/20'"
                     class="flex items-center space-x-4 p-3 border border-dashed rounded-2xl">
                    <div class="w-14 h-14 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shrink-0">
                        <img v-if="categoryImagePreview" :src="categoryImagePreview" class="w-full h-full object-cover">
                        <img v-else-if="categoryForm.image_url" :src="categoryForm.image_url" class="w-full h-full object-cover">
                        <i v-else class="fa-solid fa-mug-hot text-amber-400 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <input type="file" ref="categoryFileInput" @change="onCategoryImageChange" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" id="categoryImageInput">
                        <label for="categoryImageInput"
                               :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-white border-stone-200 text-stone-700'"
                               class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer shadow-xs transition">
                            <i class="fa-solid fa-arrow-up-from-bracket text-xs text-amber-500"></i>
                            <span>@{{ categoryImageFile ? 'Chọn ảnh khác' : (categoryForm.image ? 'Thay đổi ảnh' : 'Tải ảnh lên') }}</span>
                        </label>
                        <button v-if="categoryImageFile" type="button" @click="clearCategoryImage" class="ml-2 text-xs text-rose-500 font-semibold cursor-pointer">Hủy</button>
                        <p class="text-[11px] opacity-60 mt-1">Hỗ trợ JPG, PNG, WEBP tối đa 4MB.</p>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Danh sách Topping thuộc danh mục này (@{{ (categoryForm.topping_ids || []).length }} đã chọn)</label>
                <div class="grid grid-cols-2 gap-1.5 max-h-36 overflow-y-auto">
                    <label v-for="top in allToppings" :key="top.id"
                           :class="(categoryForm.topping_ids || []).includes(top.id) ? 'border-amber-500 bg-amber-500/10' : (isDark ? 'border-zinc-700 bg-zinc-800/50' : 'border-stone-200 bg-stone-50')"
                           class="flex items-center justify-between px-2.5 py-1.5 rounded-xl border text-xs cursor-pointer">
                        <div class="flex items-center space-x-1.5 min-w-0">
                            <input type="checkbox" :value="top.id" v-model="categoryForm.topping_ids" class="w-3.5 h-3.5 accent-amber-600 rounded">
                            <span class="truncate font-semibold">@{{ top.name }}</span>
                        </div>
                        <span class="font-mono text-[10px] text-amber-500 shrink-0 ml-1">+@{{ formatVND(top.price) }}</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Trạng thái</label>
                <select v-model="categoryForm.status"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none">
                    <option :value="true">Hiển thị trong menu</option>
                    <option :value="false">Tạm ẩn</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showCategoryModal = false" class="px-4 py-2.5 text-sm font-semibold opacity-70 hover:opacity-100 rounded-xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 rounded-xl shadow-lg shadow-amber-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu danh mục' }}
                </button>
            </div>
        </form>
    </div>
</div>
