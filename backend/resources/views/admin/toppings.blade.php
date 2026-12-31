<!-- TAB: TOPPINGS (TOPPING CÀ PHÊ & TRÀ SỮA) -->
<section v-if="activeTab === 'toppings'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <!-- Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <div class="relative max-w-xs flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                    <input v-model="toppingSearch" @input="debounceSearchToppings" type="text" placeholder="Tìm kiếm topping (trân châu, kem cheese...)"
                           :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition">
                </div>
                <select v-model="toppingCategoryFilter" @change="toppingMeta.current_page = 1; fetchToppings()"
                        :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                        class="py-2.5 px-3.5 text-xs font-bold border rounded-2xl cursor-pointer">
                    <option value="">-- Tất cả phân loại danh mục --</option>
                    <option v-for="cat in allCategories" :key="cat.id" :value="cat.id">@{{ cat.name }}</option>
                </select>
            </div>
            <button @click="openToppingModal()"
                    class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-amber-600/25 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm Topping Mới</span>
            </button>
        </div>

        <!-- Toppings Table -->
        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">ID</th>
                        <th class="px-5 py-4">Hình ảnh</th>
                        <th class="px-5 py-4">Tên Topping</th>
                        <th class="px-5 py-4">Giá thêm</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingToppings'])

                    <tr v-if="!loadingToppings" v-for="t in toppings" :key="t.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-4 font-mono text-amber-500 font-bold">#@{{ t.id }}</td>
                        <td class="px-5 py-4">
                            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shadow-xs">
                                <img v-if="t.image_url && t.image" :src="t.image_url" :alt="t.name" class="w-full h-full object-cover">
                                <div v-else class="w-full h-full flex items-center justify-center bg-gradient-to-tr from-amber-600 to-orange-400 text-white font-bold text-xs">
                                    <i class="fa-solid fa-cookie-bite text-base"></i>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold">@{{ t.name }}</div>
                            <div class="flex flex-wrap gap-1 mt-1">
                                <span v-for="c in (t.categories || [])" :key="c.id" class="px-2 py-0.5 rounded-lg bg-amber-500/15 text-amber-500 text-[10px] font-bold">
                                    @{{ c.name }}
                                </span>
                                <span v-if="!t.categories || t.categories.length === 0" class="text-[11px] opacity-55">Chưa gán phân loại danh mục</span>
                            </div>
                        </td>
                        <td class="px-5 py-4 font-bold text-amber-500 font-mono text-base">
                            +@{{ formatVND(t.price) }}
                        </td>
                        <td class="px-5 py-4">
                            <span :class="t.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-stone-500/15 text-stone-500 border-stone-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ t.status ? 'Có sẵn phục vụ' : 'Hết hàng' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-1">
                            <button @click="editTopping(t)" class="p-2 text-stone-400 hover:text-amber-500 rounded-xl hover:bg-amber-500/10 transition cursor-pointer" title="Chỉnh sửa">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button @click="deleteTopping(t)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!loadingToppings && toppings.length === 0">
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">Không tìm thấy topping nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'toppingMeta', 'fetchFn' => 'fetchToppings'])
    </div>
</section>

<!-- MODAL TOPPING (ADD / EDIT) -->
<div v-if="showToppingModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-md w-full shadow-2xl border flex flex-col overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-amber-50/80 to-orange-50/40 border-amber-900/10'"
             class="p-6 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-amber-500 uppercase tracking-wider">Pha Chế & Tùy Chọn</span>
                <h3 class="text-lg font-bold">@{{ isEditingTopping ? 'Chỉnh sửa Topping' : 'Thêm Topping Mới' }}</h3>
            </div>
            <button @click="showToppingModal = false" class="p-2 rounded-xl hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form @submit.prevent="saveTopping" class="p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold mb-1.5">Tên Topping *</label>
                <input v-model="toppingForm.name" type="text" required placeholder="Trân châu hoàng kim, Kem cheese..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Giá thêm vào ly (VNĐ) *</label>
                <input v-model="toppingForm.price" type="number" step="1000" min="0" required placeholder="10000"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
            </div>
            <!-- Image Upload -->
            <div>
                <label class="block text-xs font-bold mb-1.5">Hình ảnh Topping (Tùy chọn)</label>
                <div :class="isDark ? 'border-zinc-700 bg-zinc-800/40' : 'border-amber-900/20 bg-amber-50/20'"
                     class="flex items-center space-x-4 p-3.5 border border-dashed rounded-2xl">
                    <div class="w-14 h-14 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shrink-0">
                        <img v-if="toppingImagePreview" :src="toppingImagePreview" class="w-full h-full object-cover">
                        <img v-else-if="toppingForm.image_url" :src="toppingForm.image_url" class="w-full h-full object-cover">
                        <i v-else class="fa-solid fa-cookie-bite text-amber-400 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <input type="file" ref="toppingFileInput" @change="onToppingImageChange" accept="image/*" class="hidden" id="toppingImageInput">
                        <label for="toppingImageInput"
                               :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-white border-stone-200 text-stone-700'"
                               class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer shadow-xs transition">
                            <i class="fa-solid fa-arrow-up-from-bracket text-xs text-amber-500"></i>
                            <span>@{{ toppingImageFile ? 'Chọn ảnh khác' : (toppingForm.image ? 'Thay đổi ảnh' : 'Tải ảnh lên') }}</span>
                        </label>
                        <button v-if="toppingImageFile" type="button" @click="clearToppingImage" class="ml-2 text-xs text-rose-500 font-bold cursor-pointer">Hủy</button>
                        <p class="text-[11px] opacity-60 mt-1">Định dạng JPG, PNG, WEBP tối đa 4MB.</p>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Thuộc phân loại danh mục (@{{ (toppingForm.category_ids || []).length }} đã chọn)</label>
                <div class="grid grid-cols-2 gap-1.5 max-h-32 overflow-y-auto">
                    <label v-for="cat in allCategories" :key="cat.id"
                           :class="(toppingForm.category_ids || []).includes(cat.id) ? 'border-amber-500 bg-amber-500/10' : (isDark ? 'border-zinc-700 bg-zinc-800/50' : 'border-stone-200 bg-stone-50')"
                           class="flex items-center space-x-2 px-2.5 py-1.5 rounded-xl border text-xs cursor-pointer">
                        <input type="checkbox" :value="cat.id" v-model="toppingForm.category_ids" class="w-3.5 h-3.5 accent-amber-600 rounded">
                        <span class="truncate font-semibold">@{{ cat.name }}</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Trạng thái phục vụ</label>
                <select v-model="toppingForm.status"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
                    <option :value="true">Có sẵn phục vụ</option>
                    <option :value="false">Tạm hết nguyên liệu</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showToppingModal = false" class="px-4 py-2 text-sm font-semibold opacity-70 hover:opacity-100 rounded-2xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 rounded-2xl shadow-lg shadow-amber-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu Topping' }}
                </button>
            </div>
        </form>
    </div>
</div>
