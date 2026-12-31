<!-- TAB 2: PRODUCTS (MENU ĐỒ UỐNG: CÀ PHÊ & TRÀ SỮA) -->
<section v-if="activeTab === 'products'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <!-- Action Bar & Trash Switcher -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
            <div class="flex flex-1 flex-wrap items-center gap-3">
                <div class="relative min-w-[230px] flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                    <input v-model="productFilter.search" @input="debounceSearchProducts"
                           type="text" placeholder="Tìm món (cà phê, trà sữa, bánh ngọt...)"
                           :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition">
                </div>
                <select v-model="productFilter.category_id" @change="productMeta.current_page = 1; fetchProducts()"
                        :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                        class="py-2.5 px-3.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition cursor-pointer">
                    <option value="">-- Tất cả nhóm món --</option>
                    <option v-for="cat in allCategories" :key="cat.id" :value="cat.id">@{{ cat.name }}</option>
                </select>
                <select v-model="productFilter.brand_id" @change="productMeta.current_page = 1; fetchProducts()"
                        :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                        class="py-2.5 px-3.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 transition cursor-pointer">
                    <option value="">-- Tất cả chuỗi --</option>
                    <option v-for="b in allBrands" :key="b.id" :value="b.id">@{{ b.name }}</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Toggle Trash Mode -->
                <button @click="productTrashMode = !productTrashMode; productMeta.current_page = 1; fetchProducts()"
                        :class="productTrashMode
                            ? 'bg-rose-600 text-white border-rose-600 shadow-md shadow-rose-600/20'
                            : (isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-300 hover:bg-zinc-700' : 'bg-stone-100 border-stone-200 text-stone-700 hover:bg-stone-200')"
                        class="px-4 py-2.5 rounded-2xl border text-xs font-bold flex items-center space-x-2 transition cursor-pointer">
                    <i class="fa-solid fa-trash-can-arrow-up"></i>
                    <span>@{{ productTrashMode ? 'Quay lại Menu' : `Thùng rác (${stats.trash_counts?.products || 0})` }}</span>
                </button>
                <button v-if="!productTrashMode" @click="openProductModal()"
                        class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-amber-600/25 transition active:scale-95 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm Món Mới</span>
                </button>
            </div>
        </div>

        <!-- Products Table -->
        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">Hình ảnh</th>
                        <th class="px-5 py-4">Tên Món & Đặc tính F&B</th>
                        <th class="px-5 py-4">Nhóm / Chuỗi</th>
                        <th class="px-5 py-4">Giá & Size L</th>
                        <th class="px-5 py-4">Tồn kho</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 7, 'loadingVar' => 'loadingProducts'])

                    <tr v-if="!loadingProducts" v-for="p in products" :key="p.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-4">
                            <div class="relative w-14 h-14 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shadow-xs">
                                <img :src="p.image_url" :alt="p.name" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/100x100?text=Coffee'">
                                <span v-if="p.is_best_seller" class="absolute top-0.5 right-0.5 w-4 h-4 rounded-full bg-amber-500 text-stone-950 flex items-center justify-center shadow-xs" title="Best Seller">
                                    <i class="fa-solid fa-crown text-[8px]"></i>
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center space-x-2">
                                <span :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold text-sm">@{{ p.name }}</span>
                                <span v-if="p.is_best_seller" class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-500 border border-amber-500/30 text-[10px] font-extrabold uppercase">Best Seller</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span :class="isDark ? 'text-zinc-500' : 'text-amber-900/60'" class="text-[11px] font-mono">@{{ p.slug }}</span>
                                <span :class="p.is_customizable ? 'bg-blue-500/10 text-blue-500 border-blue-500/20' : 'bg-stone-500/10 text-stone-500 border-stone-500/20'"
                                      class="text-[10px] font-bold px-2 py-0.5 rounded-md border">
                                    @{{ p.is_customizable ? 'Đồ uống (Chọn Đá/Đường)' : 'Bánh / Đồ ăn sẵn' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex flex-col gap-1">
                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-lg bg-amber-500/15 text-amber-600 w-max border border-amber-500/20">
                                    @{{ p.category?.name || 'N/A' }}
                                </span>
                                <span :class="isDark ? 'bg-zinc-800 text-zinc-300' : 'bg-stone-100 text-stone-700'" class="text-[11px] font-semibold px-2 py-0.5 rounded-md w-max">
                                    @{{ p.brand?.name || 'N/A' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-amber-400' : 'text-amber-900'" class="font-extrabold font-mono text-base">@{{ formatVND(p.sale_price || p.price) }}</div>
                            <div v-if="p.sale_price && p.sale_price < p.price" class="text-xs text-stone-400 line-through font-mono">
                                @{{ formatVND(p.price) }}
                            </div>
                            <div v-if="p.is_customizable" :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] mt-0.5">
                                Size L: +@{{ formatVND(p.size_up_price || 0) }}
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <span :class="p.stock > 10 ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : (p.stock > 0 ? 'bg-amber-500/15 text-amber-500 border-amber-500/25' : 'bg-rose-500/15 text-rose-500 border-rose-500/25')"
                                  class="text-xs font-bold px-3 py-1 rounded-full border font-mono">
                                @{{ p.stock }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span v-if="productTrashMode" class="text-xs font-bold px-3 py-1 rounded-full border bg-rose-500/15 text-rose-500 border-rose-500/25">
                                Đã xóa mềm
                            </span>
                            <span v-else :class="p.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-stone-500/15 text-stone-500 border-stone-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ p.status ? 'Đang phục vụ' : 'Tạm ngưng' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-1">
                            <template v-if="productTrashMode">
                                <button @click="restoreProduct(p)" class="px-3 py-1.5 bg-emerald-500/15 text-emerald-500 hover:bg-emerald-500 hover:text-white rounded-xl text-xs font-bold transition cursor-pointer" title="Khôi phục">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Khôi phục
                                </button>
                                <button @click="forceDeleteProduct(p)" class="p-2 text-rose-500 hover:bg-rose-500/15 rounded-xl transition cursor-pointer" title="Xóa vĩnh viễn">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                            <template v-else>
                                <button @click="editProduct(p)" class="p-2.5 text-stone-400 hover:text-amber-500 rounded-xl hover:bg-amber-500/10 transition cursor-pointer" title="Chỉnh sửa món">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button @click="deleteProduct(p)" class="p-2.5 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Đưa vào thùng rác">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="!loadingProducts && products.length === 0">
                        <td colspan="7" class="px-5 py-16 text-center">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-500/10 text-amber-500 flex items-center justify-center mb-3">
                                <i class="fa-solid fa-mug-saucer text-2xl"></i>
                            </div>
                            <p :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-sm font-semibold">
                                @{{ productTrashMode ? 'Thùng rác đang trống.' : 'Không tìm thấy món đồ uống nào phù hợp.' }}
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'productMeta', 'fetchFn' => 'fetchProducts'])
    </div>
</section>

<!-- MODAL SẢN PHẨM / MÓN ĐỒ UỐNG (ADD / EDIT) -->
<div v-if="showProductModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-amber-50/80 to-orange-50/40 border-amber-900/10'"
             class="p-6 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-amber-500 uppercase tracking-wider">Thực Đơn Cà Phê & Trà Sữa</span>
                <h3 class="text-lg font-bold">@{{ isEditingProduct ? 'Chỉnh sửa món đồ uống' : 'Thêm món đồ uống mới' }}</h3>
            </div>
            <button @click="showProductModal = false" class="p-2 rounded-xl hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form @submit.prevent="saveProduct" class="p-6 overflow-y-auto space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Tên món * <span class="text-[11px] font-normal text-amber-500">(Không trùng lặp)</span></label>
                    <input v-model="productForm.name" @input="generateProductSlug" type="text" required placeholder="Cà Phê Muối Cốm, Trà Sữa Ô Long..."
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Đường dẫn (Slug) *</label>
                    <input v-model="productForm.slug" type="text" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Nhóm đồ uống *</label>
                    <select v-model="productForm.category_id" @change="onProductCategoryChange()" required
                            :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                            class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
                        <option value="">-- Chọn danh mục --</option>
                        <option v-for="cat in allCategories" :key="cat.id" :value="cat.id">@{{ cat.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Chuỗi / Thương hiệu *</label>
                    <select v-model="productForm.brand_id" required
                            :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                            class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition">
                        <option value="">-- Chọn thương hiệu --</option>
                        <option v-for="b in allBrands" :key="b.id" :value="b.id">@{{ b.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giá niêm yết Size M (VNĐ) *</label>
                    <input v-model="productForm.price" type="number" step="1000" min="0" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giá khuyến mãi (Nhỏ hơn giá gốc)</label>
                    <input v-model="productForm.sale_price" type="number" step="1000" min="0" placeholder="Để trống nếu không giảm"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Phụ thu nâng Size L (VNĐ) <span class="text-[10px] font-normal opacity-70">(Chưa gồm Topping)</span></label>
                    <input v-model="productForm.size_up_price" type="number" step="1000" min="0" placeholder="6000"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Số lượng tồn kho *</label>
                    <input v-model="productForm.stock" type="number" min="0" required
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none font-mono transition">
                </div>
            </div>

            <!-- F&B Toggle Options -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <label :class="isDark ? 'bg-zinc-800/70 border-zinc-700' : 'bg-amber-50/40 border-amber-900/10'"
                       class="flex items-center space-x-2.5 p-3 rounded-2xl border cursor-pointer">
                    <input type="checkbox" v-model="productForm.is_customizable" class="w-4 h-4 accent-amber-600 rounded">
                    <span class="text-xs font-bold">@{{ selectedProductKind === 'bakery' ? 'Cho phép chọn độ ngọt/hâm' : 'Chọn Đá/Đường/Size' }}</span>
                </label>
                <label :class="isDark ? 'bg-zinc-800/70 border-zinc-700' : 'bg-amber-50/40 border-amber-900/10'"
                       class="flex items-center space-x-2.5 p-3 rounded-2xl border cursor-pointer">
                    <input type="checkbox" v-model="productForm.is_best_seller" class="w-4 h-4 accent-amber-600 rounded">
                    <span class="text-xs font-bold">Món Best Seller</span>
                </label>
                <label :class="isDark ? 'bg-zinc-800/70 border-zinc-700' : 'bg-amber-50/40 border-amber-900/10'"
                       class="flex items-center space-x-2.5 p-3 rounded-2xl border cursor-pointer">
                    <input type="checkbox" v-model="productForm.status" class="w-4 h-4 accent-emerald-600 rounded">
                    <span class="text-xs font-bold">Đang mở bán</span>
                </label>
            </div>

            <!-- PHÂN LOẠI TÙY CHỌN THÔNG MINH THEO NHÓM (TRÀ SỮA / ĐỒ UỐNG vs BÁNH NGỌT) -->
            <div v-if="productForm.is_customizable"
                 :class="isDark ? 'bg-zinc-800/50 border-zinc-700' : 'bg-amber-50/40 border-amber-900/15'"
                 class="p-4 rounded-2xl border space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-amber-500 flex items-center space-x-1.5">
                            <i :class="selectedProductKind === 'bakery' ? 'fa-solid fa-cake-candles' : 'fa-solid fa-sliders'"></i>
                            <span>@{{ selectedProductKind === 'bakery' ? 'Tùy Chọn Mặc Định Cho Bánh Ngọt & Bakery' : (selectedProductKind === 'milk_tea' ? 'Tùy Chọn Mặc Định Trà Sữa (Đường / Đá / Topping)' : 'Tùy Chọn Mặc Định Đồ Uống (Đường / Đá / Topping)') }}</span>
                        </span>
                        <p class="text-[11px] opacity-65 mt-0.5">Chọn 1 mức mặc định ban đầu cho món này khi khách đặt</p>
                    </div>
                    <button type="button" @click="applyCategoryOptionDefaults()" class="text-[11px] font-bold text-amber-500 hover:underline cursor-pointer">
                        Khôi phục mặc định chuẩn
                    </button>
                </div>

                <!-- CASE 1: BÁNH NGỌT & BAKERY (CHỌN 1 MẶC ĐỊNH) -->
                <div v-if="selectedProductKind === 'bakery'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Mức độ ngọt mặc định của bánh *</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" v-for="opt in ['Ít ngọt', 'Vừa phải', 'Nhiều ngọt']" :key="opt"
                                    @click="productForm.option_config.default_sugar = opt"
                                    :class="productForm.option_config.default_sugar === opt ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : (isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-400' : 'bg-white border-stone-200 text-stone-600')"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition flex items-center space-x-1.5">
                                <i v-if="productForm.option_config.default_sugar === opt" class="fa-solid fa-check text-[10px]"></i>
                                <span>@{{ opt }}</span>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Cách phục vụ mặc định *</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" v-for="srv in ['Hâm nóng tại quầy', 'Để nguội nguyên hộp']" :key="srv"
                                    @click="productForm.option_config.default_serving = srv"
                                    :class="productForm.option_config.default_serving === srv ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : (isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-400' : 'bg-white border-stone-200 text-stone-600')"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition flex items-center space-x-1.5">
                                <i v-if="productForm.option_config.default_serving === srv" class="fa-solid fa-check text-[10px]"></i>
                                <span>@{{ srv }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CASE 2: TRÀ SỮA / CÀ PHÊ / TRÀ TRÁI CÂY / ĐÁ XAY (CHỌN 1 MẶC ĐỊNH) -->
                <div v-else class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Mức đường mặc định *</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" v-for="sg in ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)']" :key="sg"
                                    @click="productForm.option_config.default_sugar = sg"
                                    :class="productForm.option_config.default_sugar === sg ? 'bg-amber-600 text-white border-amber-600 shadow-xs' : (isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-400' : 'bg-white border-stone-200 text-stone-600')"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition flex items-center space-x-1.5">
                                <i v-if="productForm.option_config.default_sugar === sg" class="fa-solid fa-check text-[10px]"></i>
                                <span>@{{ sg }}</span>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1.5">Mức đá / nhiệt độ mặc định *</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" v-for="ic in ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)', 'Nóng']" :key="ic"
                                    @click="productForm.option_config.default_ice = ic"
                                    :class="productForm.option_config.default_ice === ic ? 'bg-sky-600 text-white border-sky-600 shadow-xs' : (isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-400' : 'bg-white border-stone-200 text-stone-600')"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer transition flex items-center space-x-1.5">
                                <i v-if="productForm.option_config.default_ice === ic" class="fa-solid fa-check text-[10px]"></i>
                                <span>@{{ ic }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TOPPING ĐƯỢC PHÉP GẮN (ẨN VỚI BÁNH NGỌT & BAKERY) -->
                <div v-if="selectedProductKind !== 'bakery'" class="pt-2 border-t border-stone-500/15 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold">
                            Danh sách Topping được phép gắn cho món (@{{ (productForm.topping_ids || []).length }} đã chọn)
                        </label>
                        <div class="flex items-center space-x-2">
                            <span class="text-[11px] opacity-70">Tối đa:</span>
                            <input v-model.number="productForm.max_toppings" type="number" min="0" max="10"
                                   :class="isDark ? 'bg-zinc-900 border-zinc-700 text-white' : 'bg-white border-stone-200 text-stone-900'"
                                   class="w-16 px-2 py-1 rounded-xl border text-xs font-mono font-bold text-center">
                            <button type="button" @click="productForm.topping_ids = allToppings.map(t => t.id)" class="text-[11px] font-bold text-emerald-500 cursor-pointer">Chọn hết</button>
                            <button type="button" @click="productForm.topping_ids = []" class="text-[11px] font-bold text-rose-500 cursor-pointer">Bỏ chọn</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto pr-1">
                        <label v-for="top in allToppings" :key="top.id"
                               :class="(productForm.topping_ids || []).includes(top.id) ? 'border-amber-500 bg-amber-500/10' : (isDark ? 'border-zinc-700 bg-zinc-900/70' : 'border-stone-200 bg-white')"
                               class="flex items-center justify-between px-3 py-2 rounded-xl border text-xs cursor-pointer transition">
                            <div class="flex items-center space-x-2 min-w-0">
                                <input type="checkbox" :value="top.id" v-model="productForm.topping_ids" class="w-4 h-4 accent-amber-600 rounded">
                                <span class="font-semibold truncate">@{{ top.name }}</span>
                            </div>
                            <span class="font-mono text-[11px] text-amber-500 font-bold ml-2 shrink-0">+@{{ formatVND(top.price) }}</span>
                        </label>
                    </div>

                    <!-- Bảng tính minh họa giá thực tế (Size + Topping gọi thêm) -->
                    <div :class="isDark ? 'bg-zinc-900 border-zinc-700' : 'bg-white border-amber-900/15'"
                         class="p-3 rounded-xl border text-xs space-y-1">
                        <div class="font-bold text-emerald-500 flex items-center justify-between">
                            <span><i class="fa-solid fa-calculator mr-1"></i> Tự động cộng tổng giá các Topping đã chọn:</span>
                            <span class="font-mono">Size L = @{{ formatVND(productSizeLPreview) }}</span>
                        </div>
                        <div class="opacity-80 text-[11px]">
                            Giá Size L (@{{ formatVND(productSizeLPreview) }}) + Tổng @{{ (productForm.topping_ids || []).length }} Topping đang chọn (<strong class="text-amber-500 font-mono">+@{{ formatVND(productSelectedToppingsTotal) }}</strong>)
                            = <strong class="text-emerald-500 font-mono text-xs">@{{ formatVND(productSizeLPreview + productSelectedToppingsTotal) }}</strong>.
                            <span class="opacity-70">(Khi khách đặt, chọn bao nhiêu topping thì cộng đúng tổng giá bấy nhiêu topping đó)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Image Upload -->
            <div>
                <label class="block text-xs font-bold mb-1.5">Hình ảnh ly nước</label>
                <div :class="isDark ? 'border-zinc-700 bg-zinc-800/40' : 'border-amber-900/20 bg-amber-50/20'"
                     class="flex items-center space-x-4 p-3.5 border border-dashed rounded-2xl">
                    <div class="w-16 h-16 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shrink-0">
                        <img v-if="productImagePreview" :src="productImagePreview" class="w-full h-full object-cover">
                        <img v-else-if="productForm.image_url" :src="productForm.image_url" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/100x100?text=Coffee'">
                        <i v-else class="fa-solid fa-mug-hot text-amber-500 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <input type="file" ref="productFileInput" @change="onProductImageChange" accept="image/*" class="hidden" id="productImageInput">
                        <label for="productImageInput"
                               :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200 hover:bg-zinc-700' : 'bg-white border-stone-200 text-stone-700 hover:bg-amber-50'"
                               class="inline-flex items-center space-x-2 px-3.5 py-2 rounded-xl border text-xs font-bold cursor-pointer shadow-xs transition">
                            <i class="fa-solid fa-arrow-up-from-bracket text-xs text-amber-500"></i>
                            <span>@{{ productImageFile ? 'Chọn ảnh khác' : (productForm.image ? 'Thay đổi ảnh ly' : 'Tải ảnh ly lên') }}</span>
                        </label>
                        <button v-if="productImageFile" type="button" @click="clearProductImage" class="ml-2 text-xs text-rose-500 font-bold cursor-pointer">Hủy</button>
                        <p class="text-[11px] opacity-60 mt-1">Hỗ trợ JPG, PNG, WEBP tối đa 4MB.</p>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Mô tả hương vị & thành phần</label>
                <textarea v-model="productForm.description" rows="2" placeholder="Mô tả hương vị thơm ngon..."
                          :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                          class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none transition"></textarea>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showProductModal = false" class="px-4 py-2 text-sm font-semibold opacity-70 hover:opacity-100 rounded-2xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 rounded-2xl shadow-lg shadow-amber-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu đồ uống' }}
                </button>
            </div>
        </form>
    </div>
</div>
