<!-- TAB: REVIEWS (ĐÁNH GIÁ & PHẢN HỒI HƯƠNG VỊ TỪ KHÁCH HÀNG) -->
<section v-if="activeTab === 'reviews'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl transition-colors duration-300">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div class="flex flex-wrap flex-1 items-center gap-3">
                <div class="relative min-w-[240px] flex-1 max-w-sm">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-amber-500/70 text-sm"></i>
                    <input v-model="reviewFilter.search" @input="debounceSearchReviews" type="text" placeholder="Tìm theo tên món, khách hàng, bình luận..."
                           :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100 placeholder-zinc-500' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                           class="w-full pl-9 pr-4 py-2.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 transition">
                </div>
                <select v-model="reviewFilter.rating" @change="reviewMeta.current_page = 1; fetchReviews()"
                        :class="isDark ? 'bg-zinc-800/80 border-zinc-700 text-zinc-100' : 'bg-amber-50/30 border-amber-900/15 text-stone-800'"
                        class="py-2.5 px-3.5 text-sm border rounded-2xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 cursor-pointer">
                    <option value="all">-- Tất cả số sao --</option>
                    <option value="5">5 Sao (Xuất sắc)</option>
                    <option value="4">4 Sao (Hài lòng)</option>
                    <option value="3">3 Sao (Bình thường)</option>
                    <option value="2">2 Sao (Cần cải thiện)</option>
                    <option value="1">1 Sao (Không hài lòng)</option>
                </select>
            </div>
            <div class="flex items-center space-x-2 px-4 py-2 rounded-2xl bg-amber-500/15 border border-amber-500/25 text-amber-500 text-xs font-bold">
                <i class="fa-solid fa-star"></i>
                <span>Điểm trung bình toàn quán: <strong class="font-mono text-sm">@{{ stats.average_rating || '5.0' }} / 5.0</strong></span>
            </div>
        </div>

        <div :class="isDark ? 'border-zinc-800 bg-zinc-950/40' : 'border-amber-900/10 bg-white'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-gradient-to-r from-amber-50/90 to-orange-50/50 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold tracking-wider border-b">
                    <tr>
                        <th class="px-5 py-4">Đồ uống</th>
                        <th class="px-5 py-4">Khách hàng</th>
                        <th class="px-5 py-4">Số sao</th>
                        <th class="px-5 py-4">Nội dung nhận xét</th>
                        <th class="px-5 py-4">Hiển thị</th>
                        <th class="px-5 py-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    @include('admin.components.skeleton', ['cols' => 6, 'loadingVar' => 'loadingReviews'])

                    <tr v-if="!loadingReviews" v-for="rv in reviews" :key="rv.id"
                        :class="isDark ? 'hover:bg-zinc-800/50' : 'hover:bg-amber-50/40'" class="transition">
                        <td class="px-5 py-4">
                            <div class="flex items-center space-x-3">
                                <img v-if="rv.product?.image_url" :src="rv.product.image_url" class="w-10 h-10 rounded-xl object-cover border border-amber-500/20" onerror="this.src='https://placehold.co/80x80?text=Cup'">
                                <span :class="isDark ? 'text-white' : 'text-stone-900'" class="font-bold text-xs">@{{ rv.product?.name || ('Món #' + rv.product_id) }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <div :class="isDark ? 'text-zinc-200' : 'text-stone-800'" class="font-semibold text-xs">@{{ rv.user?.name || 'Khách hàng ẩn danh' }}</div>
                            <div class="text-[11px] opacity-50">@{{ formatDate(rv.created_at) }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="flex items-center space-x-0.5 text-amber-400 text-xs">
                                <i v-for="n in 5" :key="n" :class="n <= rv.rating ? 'fa-solid fa-star' : 'fa-regular fa-star opacity-30'"></i>
                            </div>
                        </td>
                        <td class="px-5 py-4 max-w-sm">
                            <p :class="isDark ? 'text-zinc-300' : 'text-stone-700'" class="text-xs leading-relaxed">
                                @{{ rv.comment || 'Không có lời bình.' }}
                            </p>
                        </td>
                        <td class="px-5 py-4">
                            <button @click="toggleReviewStatus(rv)"
                                    :class="rv.status ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/25' : 'bg-stone-500/15 text-stone-500 border-stone-500/25'"
                                    class="text-xs font-bold px-3 py-1 rounded-full border cursor-pointer transition">
                                @{{ rv.status ? 'Đang hiển thị' : 'Đã ẩn' }}
                            </button>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <button @click="deleteReview(rv)" class="p-2 text-stone-400 hover:text-rose-500 rounded-xl hover:bg-rose-500/10 transition cursor-pointer" title="Xóa đánh giá">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </td>
                    </tr>
                    <tr v-if="!loadingReviews && reviews.length === 0">
                        <td colspan="6" class="px-5 py-12 text-center text-stone-400">Chưa có đánh giá nào phù hợp.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar -->
        @include('admin.components.pagination', ['metaVar' => 'reviewMeta', 'fetchFn' => 'fetchReviews'])
    </div>
</section>
