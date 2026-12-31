<!-- TAB: BANNERS (BANNER QUẢNG CÁO SLIDER MOBILE APP) -->
<section v-if="activeTab === 'banners'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="relative max-w-sm flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                <input v-model="bannerSearch" @input="debounceSearchBanners" type="text" placeholder="Tìm tiêu đề banner khuyến mãi..."
                       :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                       class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 transition">
            </div>
            <button @click="openBannerModal()"
                    class="px-4 py-2.5 bg-gradient-to-r from-amber-600 to-orange-600 hover:from-amber-500 hover:to-orange-500 text-white rounded-2xl text-xs font-bold flex items-center space-x-2 shadow-lg shadow-amber-600/25 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm Banner Mới</span>
            </button>
        </div>

        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">Thứ tự</th>
                        <th class="px-5 py-4">Ảnh Banner</th>
                        <th class="px-5 py-4">Tiêu đề & Thông điệp</th>
                        <th class="px-5 py-4">Điều hướng App</th>
                        <th class="px-5 py-4">Trạng thái</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingBanners'])

                    <tr v-if="!loadingBanners" v-for="bn in banners" :key="bn.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-4 font-mono font-extrabold text-amber-500">#@{{ bn.sort_order }}</td>
                        <td class="px-5 py-4">
                            <div class="w-28 h-14 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shadow-xs">
                                <img v-if="bn.image_url && bn.image" :src="bn.image_url" :alt="bn.title" class="w-full h-full object-cover">
                                <i v-else class="fa-solid fa-panorama text-amber-500 text-xl"></i>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold">@{{ bn.title }}</div>
                            <div class="text-xs opacity-70 mt-0.5">@{{ bn.subtitle || 'Không có mô tả phụ' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <span :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-stone-100 border-stone-200 text-stone-700'"
                                  class="text-xs font-bold px-2.5 py-1 rounded-xl border uppercase">
                                @{{ bn.link_type }} <span v-if="bn.link_value" class="font-mono text-amber-500">→ @{{ bn.link_value }}</span>
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span :class="bn.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-stone-500/15 text-stone-500 border-stone-500/25'"
                                  class="text-xs font-bold px-3 py-1 rounded-full border">
                                @{{ bn.status ? 'Đang hiển thị' : 'Đang ẩn' }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right space-x-1">
                            <button @click="editBanner(bn)" class="p-2 text-stone-400 hover:text-amber-500 rounded-xl hover:bg-amber-500/10 transition cursor-pointer" title="Sửa">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <button @click="deleteBanner(bn)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!loadingBanners && banners.length === 0">
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">Chưa có banner nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'bannerMeta', 'fetchFn' => 'fetchBanners'])
    </div>
</section>

<!-- MODAL BANNER -->
<div v-if="showBannerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-950/70 backdrop-blur-sm">
    <div :class="isDark ? 'bg-zinc-900 border-zinc-800 text-zinc-100' : 'bg-white border-amber-900/10 text-stone-900'"
         class="rounded-3xl max-w-lg w-full shadow-2xl border overflow-hidden">
        <div :class="isDark ? 'bg-zinc-800/80 border-zinc-700' : 'bg-gradient-to-r from-amber-50/80 to-orange-50/40 border-amber-900/10'"
             class="p-6 border-b flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold text-amber-500 uppercase tracking-wider">Quảng Bá Trên Mobile App</span>
                <h3 class="text-lg font-bold">@{{ isEditingBanner ? 'Chỉnh sửa Banner' : 'Thêm Banner Mới' }}</h3>
            </div>
            <button @click="showBannerModal = false" class="p-2 rounded-xl hover:bg-stone-500/10 transition cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form @submit.prevent="saveBanner" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
            <div>
                <label class="block text-xs font-bold mb-1.5">Tiêu đề Banner *</label>
                <input v-model="bannerForm.title" type="text" required placeholder="Cà Phê Muối Cốm — Giảm 30%"
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Mô tả ngắn / Phụ đề</label>
                <input v-model="bannerForm.subtitle" type="text" placeholder="Nhập mã CHAOBANMOI khi thanh toán..."
                       :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                       class="w-full px-4 py-2.5 text-sm border rounded-2xl focus:ring-2 focus:ring-amber-500/30 outline-none">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold mb-1.5">Loại liên kết</label>
                    <select v-model="bannerForm.link_type"
                            :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                            class="w-full px-3 py-2.5 text-sm border rounded-2xl outline-none">
                        <option value="none">Không dẫn link</option>
                        <option value="voucher">Mã Voucher</option>
                        <option value="category">Danh mục</option>
                        <option value="product">Sản phẩm</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Giá trị đích</label>
                    <input v-model="bannerForm.link_value" type="text" placeholder="CHAOBANMOI"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3 py-2.5 text-sm border rounded-2xl font-mono outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1.5">Thứ tự</label>
                    <input v-model="bannerForm.sort_order" type="number" min="0"
                           :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                           class="w-full px-3 py-2.5 text-sm border rounded-2xl font-mono outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Ảnh Banner (Tỷ lệ ngang 16:9)</label>
                <div :class="isDark ? 'border-zinc-700 bg-zinc-800/40' : 'border-amber-900/20 bg-amber-50/20'"
                     class="flex items-center space-x-4 p-3.5 border border-dashed rounded-2xl">
                    <div class="w-24 h-14 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center overflow-hidden shrink-0">
                        <img v-if="bannerImagePreview" :src="bannerImagePreview" class="w-full h-full object-cover">
                        <img v-else-if="bannerForm.image_url" :src="bannerForm.image_url" class="w-full h-full object-cover">
                        <i v-else class="fa-solid fa-panorama text-amber-400 text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <input type="file" ref="bannerFileInput" @change="onBannerImageChange" accept="image/*" class="hidden" id="bannerImageInput">
                        <label for="bannerImageInput"
                               :class="isDark ? 'bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-white border-stone-200 text-stone-700'"
                               class="inline-flex items-center space-x-2 px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer shadow-xs">
                            <i class="fa-solid fa-arrow-up-from-bracket text-xs text-amber-500"></i>
                            <span>@{{ bannerImageFile ? 'Chọn ảnh khác' : 'Tải ảnh banner' }}</span>
                        </label>
                        <button v-if="bannerImageFile" type="button" @click="clearBannerImage" class="ml-2 text-xs text-rose-500 font-bold cursor-pointer">Hủy</button>
                    </div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold mb-1.5">Trạng thái</label>
                <select v-model="bannerForm.status"
                        :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-stone-50 border-stone-200 text-stone-900'"
                        class="w-full px-4 py-2.5 text-sm border rounded-2xl outline-none">
                    <option :value="true">Hiển thị trên App</option>
                    <option :value="false">Tạm ẩn</option>
                </select>
            </div>
            <div class="pt-4 border-t border-stone-500/15 flex justify-end space-x-3">
                <button type="button" @click="showBannerModal = false" class="px-4 py-2 text-sm font-semibold opacity-70 hover:opacity-100 rounded-2xl cursor-pointer">Hủy</button>
                <button type="submit" :disabled="saving" class="px-5 py-2.5 text-sm font-bold text-white bg-gradient-to-r from-amber-600 to-orange-600 rounded-2xl shadow-lg shadow-amber-600/25 transition cursor-pointer">
                    @{{ saving ? 'Đang lưu...' : 'Lưu Banner' }}
                </button>
            </div>
        </form>
    </div>
</div>
