<!-- TAB: REPORTS (BÁO CÁO CHUYÊN SÂU & XUẤT EXCEL CSV) -->
<section v-if="activeTab === 'reports'" class="space-y-6">
    <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
         class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-6">
        <!-- Filters & Export -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <input v-model="reportFilter.date_from" type="date" :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'" class="px-3 py-2 rounded-xl border text-xs font-mono">
                <span class="text-xs opacity-60">→</span>
                <input v-model="reportFilter.date_to" type="date" :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'" class="px-3 py-2 rounded-xl border text-xs font-mono">
                <select v-model="reportFilter.store_id" :class="isDark ? 'bg-zinc-800 border-zinc-700 text-white' : 'bg-amber-50/30 border-amber-900/15'" class="px-3 py-2 rounded-xl border text-xs font-bold">
                    <option value="">Tất cả chi nhánh</option>
                    <option v-for="st in allStores" :key="st.id" :value="st.id">@{{ st.name }}</option>
                </select>
                <button @click="fetchReports()" class="px-4 py-2 bg-amber-600 text-white rounded-xl text-xs font-bold cursor-pointer">Xem Báo Cáo</button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="/api/reports/export?type=orders" target="_blank" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center space-x-1.5">
                    <i class="fa-solid fa-file-excel"></i><span>Xuất Excel Đơn hàng</span>
                </a>
                <a href="/api/reports/export?type=products" target="_blank" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold flex items-center space-x-1.5">
                    <i class="fa-solid fa-file-csv"></i><span>Xuất Excel Sản phẩm</span>
                </a>
                <a href="/api/reports/export?type=shippers" target="_blank" class="px-3.5 py-2 bg-purple-600 hover:bg-purple-500 text-white rounded-xl text-xs font-bold flex items-center space-x-1.5">
                    <i class="fa-solid fa-motorcycle"></i><span>Xuất Excel Shipper</span>
                </a>
            </div>
        </div>

        <!-- Summary Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div :class="isDark ? 'bg-zinc-800/60 border-zinc-700' : 'bg-amber-50/50 border-amber-900/10'" class="p-4 rounded-2xl border">
                <span class="text-xs opacity-70 font-bold">Doanh thu kỳ báo cáo</span>
                <div class="text-xl font-extrabold font-mono text-amber-500 mt-1">@{{ formatVND(reportData.summary?.total_revenue || 0) }}</div>
            </div>
            <div :class="isDark ? 'bg-zinc-800/60 border-zinc-700' : 'bg-amber-50/50 border-amber-900/10'" class="p-4 rounded-2xl border">
                <span class="text-xs opacity-70 font-bold">Tổng số đơn</span>
                <div class="text-xl font-extrabold font-mono mt-1">@{{ reportData.summary?.total_orders || 0 }} đơn</div>
            </div>
            <div :class="isDark ? 'bg-zinc-800/60 border-zinc-700' : 'bg-amber-50/50 border-amber-900/10'" class="p-4 rounded-2xl border">
                <span class="text-xs opacity-70 font-bold">Giá trị đơn TB</span>
                <div class="text-xl font-extrabold font-mono text-emerald-500 mt-1">@{{ formatVND(reportData.summary?.avg_order_value || 0) }}</div>
            </div>
            <div :class="isDark ? 'bg-zinc-800/60 border-zinc-700' : 'bg-amber-50/50 border-amber-900/10'" class="p-4 rounded-2xl border">
                <span class="text-xs opacity-70 font-bold">Tỉ lệ hủy / thất bại</span>
                <div class="text-xl font-extrabold font-mono text-rose-500 mt-1">@{{ reportData.summary?.cancelled_rate || 0 }}%</div>
            </div>
        </div>

        <!-- Branch & Category Revenue -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="rounded-2xl border p-4 space-y-3">
                <h4 class="text-xs font-extrabold uppercase text-amber-500">Doanh Thu Theo Chi Nhánh</h4>
                <div v-for="b in reportData.by_branch" :key="b.store_name" class="flex justify-between text-xs py-2 border-b border-stone-500/10">
                    <span class="font-bold">@{{ b.store_name }} (@{{ b.orders_count }} đơn)</span>
                    <span class="font-mono font-extrabold text-amber-500">@{{ formatVND(b.revenue) }}</span>
                </div>
            </div>
            <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="rounded-2xl border p-4 space-y-3">
                <h4 class="text-xs font-extrabold uppercase text-amber-500">Doanh Thu Theo Danh Mục</h4>
                <div v-for="c in reportData.by_category" :key="c.category_name" class="flex justify-between text-xs py-2 border-b border-stone-500/10">
                    <span class="font-bold">@{{ c.category_name }} (@{{ c.cups }} ly)</span>
                    <span class="font-mono font-extrabold text-emerald-500">@{{ formatVND(c.revenue) }}</span>
                </div>
            </div>
        </div>

        <!-- Shipper Performance & COD Report -->
        <div :class="isDark ? 'border-zinc-800' : 'border-amber-900/10'" class="overflow-x-auto rounded-2xl border">
            <table class="w-full text-left text-sm">
                <thead :class="isDark ? 'bg-zinc-800/80 text-amber-300 border-zinc-700' : 'bg-amber-50/90 text-amber-950 border-amber-900/10'"
                       class="text-xs uppercase font-bold border-b">
                    <tr>
                        <th class="px-5 py-3.5">Shipper</th>
                        <th class="px-5 py-3.5">Chi nhánh</th>
                        <th class="px-5 py-3.5">Giao thành công</th>
                        <th class="px-5 py-3.5">Thất bại</th>
                        <th class="px-5 py-3.5">Đánh giá</th>
                        <th class="px-5 py-3.5">Thu nhập</th>
                        <th class="px-5 py-3.5">COD cần nộp</th>
                    </tr>
                </thead>
                <tbody :class="isDark ? 'divide-zinc-800' : 'divide-amber-900/5'" class="divide-y">
                    <tr v-for="sr in reportData.shipper_report" :key="sr.id">
                        <td class="px-5 py-3.5 font-bold">@{{ sr.name }}</td>
                        <td class="px-5 py-3.5 text-xs">@{{ sr.store }}</td>
                        <td class="px-5 py-3.5 font-mono text-emerald-500 font-bold">@{{ sr.delivered_count }}</td>
                        <td class="px-5 py-3.5 font-mono text-rose-500 font-bold">@{{ sr.failed_count }}</td>
                        <td class="px-5 py-3.5 font-mono">@{{ sr.rating_avg }}★</td>
                        <td class="px-5 py-3.5 font-mono font-bold text-amber-500">@{{ formatVND(sr.total_earning) }}</td>
                        <td class="px-5 py-3.5 font-mono font-bold text-rose-500">@{{ formatVND(sr.cod_due) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
