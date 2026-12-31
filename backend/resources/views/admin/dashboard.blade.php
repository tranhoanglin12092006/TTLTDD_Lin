<!-- TAB 1: DASHBOARD (TRUNG TÂM ĐIỀU HÀNH BARISTA & ANALYTICS PRO MAX) -->
<section v-if="activeTab === 'dashboard'" class="space-y-6">
    <!-- HERO BARISTA GREETING & LIVE STATS -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#1A120E] via-[#241711] to-[#3B2314] text-white p-7 md:p-8 shadow-2xl border border-amber-500/20">
        <!-- Ambient Glowing Aura -->
        <div class="absolute -top-24 -right-24 w-80 h-80 bg-amber-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2.5">
                <div class="inline-flex items-center space-x-2 px-3.5 py-1 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-300 text-xs font-bold tracking-wider uppercase">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                    </span>
                    <span>Brew Atelier Live Operations — Mobile Coffee & Tea</span>
                </div>
                <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white flex items-center space-x-3">
                    <span>Chào mừng trở lại, <span class="bg-gradient-to-r from-amber-300 via-orange-200 to-yellow-300 bg-clip-text text-transparent">Barista Master</span></span>
                    <i class="fa-solid fa-mug-hot text-amber-400 text-2xl"></i>
                </h2>
                <p class="text-amber-100/75 text-sm max-w-2xl leading-relaxed">
                    Hiện có <strong class="text-white font-bold">@{{ stats.orders_by_status?.pending || 0 }} đơn chờ tiếp nhận</strong>,
                    <strong class="text-amber-300 font-bold">@{{ stats.orders_by_status?.processing || 0 }} đơn đang pha chế</strong>
                    và điểm hài lòng khách hàng đạt <strong class="text-emerald-300 font-bold">@{{ stats.average_rating || '5.0' }}/5.0 sao</strong> trên toàn chuỗi <strong class="text-white">@{{ stats.total_stores || 0 }} chi nhánh</strong>.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button @click="switchTab('orders')" class="px-5 py-2.5 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-stone-950 text-xs font-extrabold rounded-2xl shadow-lg shadow-amber-500/25 transition active:scale-95 flex items-center space-x-2 cursor-pointer">
                    <i class="fa-solid fa-fire-burner"></i>
                    <span>Hàng Đợi Pha Chế</span>
                </button>
                <button @click="openProductModal()" class="px-5 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-2xl border border-white/15 backdrop-blur-md transition active:scale-95 flex items-center space-x-2 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Thêm Món Mới</span>
                </button>
            </div>
        </div>
    </div>

    <!-- BENTO GRID KPI METRICS (3D TILT + GLARE EFFECT) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <!-- 1. Doanh thu -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Doanh Thu</span>
                    <div class="w-9 h-9 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center border border-amber-500/20">
                        <i class="fa-solid fa-coins text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-lg font-extrabold font-mono tracking-tight">@{{ formatVND(stats.total_revenue) }}</div>
                    <span class="text-[11px] text-emerald-500 font-bold flex items-center space-x-1 mt-1">
                        <i class="fa-solid fa-arrow-trend-up text-[10px]"></i>
                        <span>@{{ stats.total_cups_sold || 0 }} ly đã bán</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- 2. Đơn hàng -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Tổng Đơn Hàng</span>
                    <div class="w-9 h-9 rounded-2xl bg-blue-500/15 text-blue-500 flex items-center justify-center border border-blue-500/20">
                        <i class="fa-solid fa-bag-shopping text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-extrabold font-mono">@{{ stats.total_orders || 0 }}</div>
                    <span class="text-[11px] text-amber-500 font-bold">@{{ stats.orders_by_status?.pending || 0 }} đơn chờ duyệt</span>
                </div>
            </div>
        </div>

        <!-- 3. Menu Đồ Uống -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Menu Đồ Uống</span>
                    <div class="w-9 h-9 rounded-2xl bg-orange-500/15 text-orange-500 flex items-center justify-center border border-orange-500/20">
                        <i class="fa-solid fa-mug-saucer text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-extrabold font-mono">@{{ stats.total_products || 0 }}</div>
                    <span class="text-[11px] text-emerald-500 font-bold">@{{ stats.total_toppings || 0 }} topping kèm</span>
                </div>
            </div>
        </div>

        <!-- 4. Chi nhánh & Banner -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Chi Nhánh Quán</span>
                    <div class="w-9 h-9 rounded-2xl bg-teal-500/15 text-teal-500 flex items-center justify-center border border-teal-500/20">
                        <i class="fa-solid fa-store text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-extrabold font-mono">@{{ stats.total_stores || 0 }}</div>
                    <span class="text-[11px] text-teal-500 font-bold">@{{ stats.total_banners || 0 }} banner chạy App</span>
                </div>
            </div>
        </div>

        <!-- 5. Voucher -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Mã Khuyến Mãi</span>
                    <div class="w-9 h-9 rounded-2xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center border border-emerald-500/20">
                        <i class="fa-solid fa-ticket text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-extrabold font-mono">@{{ stats.total_vouchers || 0 }}</div>
                    <span class="text-[11px] text-emerald-500 font-bold">Voucher kích hoạt</span>
                </div>
            </div>
        </div>

        <!-- 6. Đánh giá & Thành viên -->
        <div class="tilt-card-container group" style="perspective: 1000px;">
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800 shadow-black/40' : 'bg-white/90 border-amber-900/10 shadow-amber-950/5'"
                 class="tilt-card relative backdrop-blur-xl p-5 rounded-3xl border shadow-lg flex flex-col justify-between transition-transform duration-200 ease-out will-change-transform overflow-hidden h-full">
                <div class="glare-effect pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-300 rounded-3xl"></div>
                <div class="flex items-center justify-between relative z-10">
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] font-bold uppercase tracking-wider">Khách & Đánh Giá</span>
                    <div class="w-9 h-9 rounded-2xl bg-rose-500/15 text-rose-500 flex items-center justify-center border border-rose-500/20">
                        <i class="fa-solid fa-star text-sm"></i>
                    </div>
                </div>
                <div class="mt-4 relative z-10">
                    <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-extrabold font-mono flex items-center space-x-1.5">
                        <span>@{{ stats.average_rating || '5.0' }}</span>
                        <i class="fa-solid fa-star text-amber-400 text-base"></i>
                    </div>
                    <span class="text-[11px] text-rose-500 font-bold">@{{ stats.total_users || 0 }} thành viên (@{{ stats.total_reviews || 0 }} reviews)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ANALYTICS CHARTS: AREA REVENUE 7 DAYS + DONUT ORDER DISTRIBUTION -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- SVG Area Spline Chart (7 Days Revenue) -->
        <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
             class="lg:col-span-2 backdrop-blur-xl p-6 rounded-3xl border shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                <div>
                    <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-base font-extrabold flex items-center space-x-2">
                        <i class="fa-solid fa-chart-area text-amber-500"></i>
                        <span>Biểu Đồ Doanh Thu 7 Ngày Gần Nhất</span>
                    </h3>
                    <p :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-xs mt-0.5">Theo dõi dòng tiền và số lượng đơn đặt qua Mobile App</p>
                </div>
                <div v-if="hoveredDay"
                     :class="isDark ? 'bg-zinc-800 border-zinc-700 text-amber-300' : 'bg-amber-50 border-amber-200 text-amber-900'"
                     class="px-3.5 py-1.5 rounded-2xl border text-xs font-bold flex items-center space-x-2">
                    <span>@{{ hoveredDay.label }}:</span>
                    <span class="font-mono">@{{ formatVND(hoveredDay.revenue) }}</span>
                    <span class="opacity-70">(@{{ hoveredDay.orders }} đơn)</span>
                </div>
            </div>

            <!-- Interactive SVG Spline Area Chart -->
            <div class="relative w-full h-56 select-none" v-if="revenueChartPoints.length > 0">
                <svg viewBox="0 0 700 200" class="w-full h-full overflow-visible">
                    <defs>
                        <linearGradient id="amberAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#D97706" stop-opacity="0.38"/>
                            <stop offset="100%" stop-color="#D97706" stop-opacity="0.0"/>
                        </linearGradient>
                        <filter id="glowLine" x="-10%" y="-10%" width="120%" height="120%">
                            <feGaussianBlur stdDeviation="3" result="blur" />
                            <feComposite in="SourceGraphic" in2="blur" operator="over" />
                        </filter>
                    </defs>

                    <!-- Horizontal Grid Lines -->
                    <line v-for="g in [30, 80, 130, 175]" :key="'g-'+g" x1="30" :y1="g" x2="670" :y2="g"
                          :stroke="isDark ? '#27272A' : '#F3ECE2'" stroke-dasharray="4 4" stroke-width="1"/>

                    <!-- Area Fill -->
                    <path :d="revenueAreaPath" fill="url(#amberAreaGrad)" />

                    <!-- Smooth Spline Line -->
                    <path :d="revenueLinePath" fill="none" stroke="#F59E0B" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" filter="url(#glowLine)" />

                    <!-- Interactive Nodes & Labels -->
                    <g v-for="(pt, idx) in revenueChartPoints" :key="'pt-'+idx"
                       @mouseenter="hoveredDay = pt.raw"
                       @mouseleave="hoveredDay = null"
                       class="cursor-pointer group">
                        <!-- Hover target vertical bar -->
                        <rect :x="pt.x - 30" y="10" width="60" height="175" fill="transparent" />
                        <circle :cx="pt.x" :cy="pt.y" r="6"
                                :fill="hoveredDay?.date === pt.raw.date ? '#F59E0B' : (isDark ? '#18181B' : '#FFFFFF')"
                                stroke="#F59E0B" stroke-width="3"
                                class="transition-all duration-150" />
                        <text :x="pt.x" y="195" text-anchor="middle"
                              :fill="isDark ? '#A1A1AA' : '#78716C'"
                              class="text-[11px] font-mono font-bold">
                            @{{ pt.raw.label }}
                        </text>
                    </g>
                </svg>
            </div>
        </div>

        <!-- SVG Donut Chart: Order Status Distribution -->
        <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
             class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl flex flex-col justify-between">
            <div>
                <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-base font-extrabold flex items-center space-x-2">
                    <i class="fa-solid fa-chart-pie text-amber-500"></i>
                    <span>Tỷ Trọng Trạng Thái Đơn</span>
                </h3>
                <p :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-xs mt-0.5">Phân bổ đơn theo từng khâu xử lý</p>
            </div>

            <div class="flex items-center justify-center my-4 relative">
                <svg viewBox="0 0 160 160" class="w-40 h-40 -rotate-90">
                    <circle cx="80" cy="80" r="60" fill="none" :stroke="isDark ? '#27272A' : '#F5EFE6'" stroke-width="18" />
                    <circle v-for="(seg, idx) in donutSegments" :key="'seg-'+idx"
                            cx="80" cy="80" r="60" fill="none"
                            :stroke="seg.color" stroke-width="18" stroke-linecap="butt"
                            :stroke-dasharray="seg.dashArray"
                            :stroke-dashoffset="seg.dashOffset"
                            class="transition-all duration-500" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span :class="isDark ? 'text-white' : 'text-stone-900'" class="text-2xl font-black font-mono">@{{ stats.total_orders || 0 }}</span>
                    <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[10px] font-bold uppercase">Tổng đơn</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 text-xs">
                <div v-for="seg in donutLegend" :key="seg.label" class="flex items-center justify-between px-2.5 py-1.5 rounded-xl"
                     :class="isDark ? 'bg-zinc-800/60' : 'bg-amber-50/50'">
                    <div class="flex items-center space-x-1.5">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: seg.color }"></span>
                        <span :class="isDark ? 'text-zinc-300' : 'text-stone-700'" class="font-medium truncate">@{{ seg.label }}</span>
                    </div>
                    <strong :class="isDark ? 'text-white' : 'text-stone-900'" class="font-mono">@{{ seg.count }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- ORDER PREPARATION PIPELINE & TOP BEST SELLERS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Live Barista Pipeline -->
        <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
             class="lg:col-span-2 backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-5">
            <div class="flex items-center justify-between">
                <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-base font-extrabold flex items-center space-x-2">
                    <i class="fa-solid fa-list-check text-amber-500"></i>
                    <span>Hàng Đợi Pha Chế & Giao Nhận Trực Tiếp</span>
                </h3>
                <button @click="switchTab('orders')" class="text-xs text-amber-600 hover:text-amber-500 font-bold flex items-center space-x-1 cursor-pointer">
                    <span>Quản lý tất cả đơn</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </button>
            </div>

            <!-- Pipeline Visual Badges (No Emoji Icons) -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                <div :class="isDark ? 'bg-amber-950/30 border-amber-700/30' : 'bg-amber-50/80 border-amber-200/80'" class="p-3.5 rounded-2xl border">
                    <div class="text-[11px] font-bold text-amber-600 uppercase flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-clock"></i>
                        <span>Chờ duyệt</span>
                    </div>
                    <div :class="isDark ? 'text-amber-300' : 'text-amber-900'" class="text-2xl font-extrabold mt-1 font-mono">@{{ stats.orders_by_status?.pending || 0 }}</div>
                </div>
                <div :class="isDark ? 'bg-blue-950/30 border-blue-700/30' : 'bg-blue-50/80 border-blue-200/80'" class="p-3.5 rounded-2xl border">
                    <div class="text-[11px] font-bold text-blue-500 uppercase flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-mug-hot"></i>
                        <span>Pha chế</span>
                    </div>
                    <div :class="isDark ? 'text-blue-300' : 'text-blue-900'" class="text-2xl font-extrabold mt-1 font-mono">@{{ stats.orders_by_status?.processing || 0 }}</div>
                </div>
                <div :class="isDark ? 'bg-indigo-950/30 border-indigo-700/30' : 'bg-indigo-50/80 border-indigo-200/80'" class="p-3.5 rounded-2xl border">
                    <div class="text-[11px] font-bold text-indigo-500 uppercase flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-motorcycle"></i>
                        <span>Đang giao</span>
                    </div>
                    <div :class="isDark ? 'text-indigo-300' : 'text-indigo-900'" class="text-2xl font-extrabold mt-1 font-mono">@{{ stats.orders_by_status?.shipping || 0 }}</div>
                </div>
                <div :class="isDark ? 'bg-emerald-950/30 border-emerald-700/30' : 'bg-emerald-50/80 border-emerald-200/80'" class="p-3.5 rounded-2xl border">
                    <div class="text-[11px] font-bold text-emerald-500 uppercase flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Hoàn thành</span>
                    </div>
                    <div :class="isDark ? 'text-emerald-300' : 'text-emerald-900'" class="text-2xl font-extrabold mt-1 font-mono">@{{ stats.orders_by_status?.completed || 0 }}</div>
                </div>
                <div :class="isDark ? 'bg-rose-950/30 border-rose-700/30' : 'bg-rose-50/80 border-rose-200/80'" class="p-3.5 rounded-2xl border">
                    <div class="text-[11px] font-bold text-rose-500 uppercase flex items-center justify-center space-x-1">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span>Đã hủy</span>
                    </div>
                    <div :class="isDark ? 'text-rose-300' : 'text-rose-900'" class="text-2xl font-extrabold mt-1 font-mono">@{{ stats.orders_by_status?.cancelled || 0 }}</div>
                </div>
            </div>

            <!-- Recent Orders Queue -->
            <div class="space-y-2.5">
                <div v-for="ro in recentOrders" :key="ro.id"
                     :class="isDark ? 'bg-zinc-800/60 border-zinc-700/60 hover:bg-zinc-800' : 'bg-amber-50/30 border-amber-900/10 hover:bg-amber-50/60'"
                     class="p-4 rounded-2xl border flex items-center justify-between transition">
                    <div class="flex items-center space-x-3.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-500 flex items-center justify-center font-bold border border-amber-500/20">
                            <i class="fa-solid fa-mug-saucer"></i>
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <span :class="isDark ? 'text-white' : 'text-stone-900'" class="font-mono font-bold text-sm">@{{ ro.order_code }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                                      :class="ro.order_type === 'pickup' ? 'bg-orange-500/15 text-orange-500' : 'bg-blue-500/15 text-blue-500'">
                                    @{{ ro.order_type === 'pickup' ? 'Lấy tại quầy' : 'Giao tận nơi' }}
                                </span>
                            </div>
                            <div :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-xs mt-0.5">
                                @{{ ro.receiver_name }} • @{{ ro.order_details?.length || 0 }} món
                                <span v-if="ro.store" class="text-amber-500 font-semibold">• @{{ ro.store.name }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <div class="font-mono font-extrabold text-sm text-amber-500">@{{ formatVND(ro.total_amount) }}</div>
                            <span :class="getStatusBadgeClass(ro.status)" class="text-[10px] font-bold px-2 py-0.5 rounded-full border inline-block mt-0.5">
                                @{{ getStatusText(ro.status) }}
                            </span>
                        </div>
                        <button @click="viewOrderDetail(ro)"
                                :class="isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-300 hover:text-amber-400' : 'bg-white border-stone-200 text-stone-700 hover:border-amber-500 hover:text-amber-600'"
                                class="p-2.5 rounded-xl border transition shadow-xs cursor-pointer" title="Xem phiếu pha chế">
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>
                <div v-if="recentOrders.length === 0" class="py-10 text-center text-stone-400 text-sm">
                    Chưa có đơn hàng nào hôm nay.
                </div>
            </div>
        </div>

        <!-- Top 5 Best Selling Drinks + Quick Actions -->
        <div class="space-y-6">
            <!-- Top Best Sellers -->
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
                 class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-base font-extrabold flex items-center space-x-2">
                        <i class="fa-solid fa-crown text-amber-500"></i>
                        <span>Top Đồ Uống Bán Chạy</span>
                    </h3>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-500 uppercase">Hot</span>
                </div>
                <div class="space-y-3">
                    <div v-for="(tp, idx) in topProducts" :key="tp.id"
                         :class="isDark ? 'bg-zinc-800/50 border-zinc-700/50' : 'bg-amber-50/30 border-amber-900/10'"
                         class="flex items-center justify-between p-3 rounded-2xl border">
                        <div class="flex items-center space-x-3 min-w-0">
                            <span :class="idx === 0 ? 'bg-amber-500 text-stone-950' : (isDark ? 'bg-zinc-700 text-zinc-300' : 'bg-stone-200 text-stone-700')"
                                  class="w-6 h-6 rounded-lg flex items-center justify-center font-mono font-extrabold text-xs shrink-0">
                                @{{ idx + 1 }}
                            </span>
                            <img :src="tp.image_url" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-amber-500/20" onerror="this.src='https://placehold.co/80x80?text=Cup'">
                            <div class="min-w-0">
                                <div :class="isDark ? 'text-white' : 'text-stone-900'" class="text-xs font-bold truncate">@{{ tp.name }}</div>
                                <div :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] truncate">@{{ tp.category }}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0 ml-2">
                            <div class="text-xs font-extrabold text-amber-500 font-mono">@{{ tp.total_sold }} ly</div>
                            <div :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[10px] font-mono">@{{ formatVND(tp.total_revenue) }}</div>
                        </div>
                    </div>
                    <div v-if="topProducts.length === 0" class="py-6 text-center text-xs text-stone-400">
                        Chưa có dữ liệu đồ uống bán ra.
                    </div>
                </div>
            </div>

            <!-- Quick Shortcuts -->
            <div :class="isDark ? 'bg-zinc-900/90 border-zinc-800' : 'bg-white/90 border-amber-900/10'"
                 class="backdrop-blur-xl p-6 rounded-3xl border shadow-xl space-y-3">
                <h3 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-sm font-extrabold flex items-center space-x-2">
                    <i class="fa-solid fa-bolt text-amber-500"></i>
                    <span>Thao Tác Nhanh</span>
                </h3>
                <button @click="openToppingModal()"
                        :class="isDark ? 'bg-zinc-800/70 hover:bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-amber-50/50 hover:bg-amber-100/70 border-amber-200/70 text-stone-800'"
                        class="w-full p-3.5 rounded-2xl border flex items-center justify-between transition cursor-pointer group">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-xl bg-purple-500/15 text-purple-500 flex items-center justify-center"><i class="fa-solid fa-cookie-bite text-xs"></i></div>
                        <span class="text-xs font-bold">Thêm Topping Thạch / Trân Châu</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] opacity-50 group-hover:translate-x-0.5 transition"></i>
                </button>
                <button @click="openVoucherModal()"
                        :class="isDark ? 'bg-zinc-800/70 hover:bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-emerald-50/50 hover:bg-emerald-100/70 border-emerald-200/70 text-stone-800'"
                        class="w-full p-3.5 rounded-2xl border flex items-center justify-between transition cursor-pointer group">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-500 flex items-center justify-center"><i class="fa-solid fa-ticket text-xs"></i></div>
                        <span class="text-xs font-bold">Phát Hành Mã Voucher Mới</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] opacity-50 group-hover:translate-x-0.5 transition"></i>
                </button>
                <button @click="openStoreModal()"
                        :class="isDark ? 'bg-zinc-800/70 hover:bg-zinc-800 border-zinc-700 text-zinc-200' : 'bg-teal-50/50 hover:bg-teal-100/70 border-teal-200/70 text-stone-800'"
                        class="w-full p-3.5 rounded-2xl border flex items-center justify-between transition cursor-pointer group">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-xl bg-teal-500/15 text-teal-500 flex items-center justify-center"><i class="fa-solid fa-store text-xs"></i></div>
                        <span class="text-xs font-bold">Mở Chi Nhánh Quán Mới</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] opacity-50 group-hover:translate-x-0.5 transition"></i>
                </button>
            </div>
        </div>
    </div>
</section>