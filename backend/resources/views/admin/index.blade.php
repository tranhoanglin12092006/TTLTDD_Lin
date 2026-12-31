<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artisan Brew Atelier Pro Max — Quản Trị Cà Phê & Trà Sữa Di Động</title>

    <!-- Google Fonts: Plus Jakarta Sans & Inter (Hỗ trợ tiếng Việt hoàn hảo) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet Real Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Vue 3 CDN -->
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                        heading: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
                    }
                }
            }
        }
    </script>

    <style>
        [v-cloak] { display: none; }
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: 'Plus Jakarta Sans', sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(217, 119, 6, 0.35); border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(217, 119, 6, 0.65); }

        /* 3D Tilt perspective */
        .tilt-card-container { perspective: 1000px; }
        .tilt-card {
            transform-style: preserve-3d;
            transition: transform 0.16s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease;
        }

        /* Aurora Slow Ambient Float */
        @keyframes auroraFloat {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            50% { transform: translate3d(24px, -18px, 0) scale(1.06); }
        }
        .aurora-blob {
            animation: auroraFloat 18s ease-in-out infinite;
            will-change: transform;
        }
    </style>
</head>
<body class="antialiased overflow-hidden selection:bg-amber-600 selection:text-white">
    <div id="app" v-cloak
         :class="isDark ? 'bg-[#09090B] text-zinc-100' : 'bg-[#FAF6EF] text-stone-800'"
         class="flex h-screen overflow-hidden transition-colors duration-300 relative">

        <!-- SIDEBAR (DEEP ROAST ESPRESSO PRO MAX) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
               class="fixed md:static inset-y-0 left-0 z-40 w-72 bg-[#110D0A] text-stone-300 flex flex-col transition-all duration-300 ease-in-out shadow-2xl border-r border-amber-500/15 shrink-0">
            <!-- Brand Logo & Atelier Identity -->
            <div class="h-20 flex items-center justify-between px-6 border-b border-amber-900/30 bg-gradient-to-r from-[#18120E] to-[#110D0A]">
                <a href="/admin" @click.prevent="switchTab('dashboard')" class="flex items-center space-x-3.5 group">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-amber-600 via-amber-500 to-yellow-400 flex items-center justify-center text-stone-950 shadow-lg shadow-amber-500/25 transition duration-200">
                        <i class="fa-solid fa-mug-hot text-xl"></i>
                    </div>
                    <div>
                        <span class="text-base font-extrabold text-white tracking-wide font-heading flex items-center space-x-1.5">
                            <span>BREW ATELIER</span>
                        </span>
                        <span class="block text-[10px] text-amber-400/90 font-bold uppercase tracking-widest mt-0.5">Pro Max Admin</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="md:hidden text-stone-400 hover:text-white p-2 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Navigation Links (Toàn diện F&B: 11 Chức năng chuyên sâu) -->
            <div class="flex-1 overflow-y-auto px-4 py-5 space-y-1">
                <p class="px-3 text-[10px] font-extrabold text-amber-500/75 uppercase tracking-widest mb-2 font-heading">
                    Điều Hành Quầy Bar
                </p>

                <!-- 1. Dashboard -->
                <a href="/admin/dashboard" @click.prevent="switchTab('dashboard')"
                   :class="activeTab === 'dashboard' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-gauge-high text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'dashboard' ? 'text-white' : ''"></i>
                    <span>Tổng Quan & Analytics</span>
                </a>

                <!-- 2. Orders -->
                <a href="/admin/orders" @click.prevent="switchTab('orders')"
                   :class="activeTab === 'orders' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-receipt text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'orders' ? 'text-white' : ''"></i>
                        <span>Đơn Đặt & Pha Chế</span>
                    </div>
                    <span class="text-[10px] bg-amber-400 text-stone-950 font-extrabold px-2 py-0.5 rounded-full" v-if="stats.orders_by_status?.pending">@{{ stats.orders_by_status?.pending }} mới</span>
                </a>

                <p class="px-3 text-[10px] font-extrabold text-amber-500/75 uppercase tracking-widest pt-4 mb-2 font-heading">
                    Thực Đơn & Nguyên Liệu
                </p>

                <!-- 3. Products -->
                <a href="/admin/products" @click.prevent="switchTab('products')"
                   :class="activeTab === 'products' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-mug-saucer text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'products' ? 'text-white' : ''"></i>
                        <span>Menu Cà Phê & Trà Sữa</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_products">@{{ stats.total_products }}</span>
                </a>

                <!-- 4. Toppings -->
                <a href="/admin/toppings" @click.prevent="switchTab('toppings')"
                   :class="activeTab === 'toppings' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-cookie-bite text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'toppings' ? 'text-white' : ''"></i>
                        <span>Topping Thạch / Trân Châu</span>
                    </div>
                    <span class="text-[10px] bg-amber-500/20 text-amber-300 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_toppings">@{{ stats.total_toppings }}</span>
                </a>

                <!-- 5. Categories -->
                <a href="/admin/categories" @click.prevent="switchTab('categories')"
                   :class="activeTab === 'categories' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-layer-group text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'categories' ? 'text-white' : ''"></i>
                        <span>Nhóm Danh Mục Món</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_categories">@{{ stats.total_categories }}</span>
                </a>

                <!-- 6. Brands -->
                <a href="/admin/brands" @click.prevent="switchTab('brands')"
                   :class="activeTab === 'brands' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-award text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'brands' ? 'text-white' : ''"></i>
                        <span>Thương Hiệu Đối Tác</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_brands">@{{ stats.total_brands }}</span>
                </a>

                <p class="px-3 text-[10px] font-extrabold text-amber-500/75 uppercase tracking-widest pt-4 mb-2 font-heading">
                    Khuyến Mãi & Vận Hành App
                </p>

                <!-- 7. Vouchers -->
                <a href="/admin/vouchers" @click.prevent="switchTab('vouchers')"
                   :class="activeTab === 'vouchers' ? 'bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-bold shadow-lg shadow-emerald-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-ticket text-sm w-5 text-center group-hover:text-emerald-400 transition" :class="activeTab === 'vouchers' ? 'text-white' : ''"></i>
                        <span>Mã Voucher & Ưu Đãi</span>
                    </div>
                    <span class="text-[10px] bg-emerald-500/20 text-emerald-300 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_vouchers">@{{ stats.total_vouchers }}</span>
                </a>

                <!-- 8. Stores -->
                <a href="/admin/stores" @click.prevent="switchTab('stores')"
                   :class="activeTab === 'stores' ? 'bg-gradient-to-r from-teal-600 to-emerald-700 text-white font-bold shadow-lg shadow-teal-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-store text-sm w-5 text-center group-hover:text-teal-400 transition" :class="activeTab === 'stores' ? 'text-white' : ''"></i>
                        <span>Chi Nhánh Cửa Hàng</span>
                    </div>
                    <span class="text-[10px] bg-teal-500/20 text-teal-300 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_stores">@{{ stats.total_stores }}</span>
                </a>

                <!-- 9. Banners -->
                <a href="/admin/banners" @click.prevent="switchTab('banners')"
                   :class="activeTab === 'banners' ? 'bg-gradient-to-r from-amber-600 to-orange-600 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-panorama text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'banners' ? 'text-white' : ''"></i>
                        <span>Banner Mobile App</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_banners">@{{ stats.total_banners }}</span>
                </a>

                <!-- 10. Reviews -->
                <a href="/admin/reviews" @click.prevent="switchTab('reviews')"
                   :class="activeTab === 'reviews' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-star text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'reviews' ? 'text-white' : ''"></i>
                        <span>Đánh Giá Đồ Uống</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_reviews">@{{ stats.total_reviews }}</span>
                </a>

                <!-- 11. Users -->
                <a href="/admin/users" @click.prevent="switchTab('users')"
                   :class="activeTab === 'users' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-users text-sm w-5 text-center group-hover:text-amber-400 transition" :class="activeTab === 'users' ? 'text-white' : ''"></i>
                        <span>Tài Khoản Hệ Thống</span>
                    </div>
                    <span class="text-[10px] bg-white/10 px-2 py-0.5 rounded-full font-mono font-bold" v-if="stats.total_users">@{{ stats.total_users }}</span>
                </a>

                <p class="px-3 text-[10px] font-extrabold text-amber-500/75 uppercase tracking-widest pt-4 mb-2 font-heading">
                    Điều Phối, COD & Quản Trị
                </p>

                <!-- 12. Dispatch -->
                <a href="/admin/dispatch" @click.prevent="switchTab('dispatch')"
                   :class="activeTab === 'dispatch' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-route text-sm w-5 text-center group-hover:text-amber-400 transition"></i>
                    <span>Điều Phối & Live Map</span>
                </a>

                <!-- 13. COD Settlement -->
                <a href="/admin/cod" @click.prevent="switchTab('cod')"
                   :class="activeTab === 'cod' ? 'bg-gradient-to-r from-emerald-600 to-teal-700 text-white font-bold shadow-lg shadow-emerald-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-money-bill-transfer text-sm w-5 text-center group-hover:text-emerald-400 transition"></i>
                    <span>Đối Soát COD Shipper</span>
                </a>

                <!-- 14. Staff & Shippers -->
                <a href="/admin/staff" @click.prevent="switchTab('staff')"
                   :class="activeTab === 'staff' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-motorcycle text-sm w-5 text-center group-hover:text-amber-400 transition"></i>
                    <span>Nhân Viên & Shipper</span>
                </a>

                <!-- 15. Customers Loyalty -->
                <a href="/admin/customers" @click.prevent="switchTab('customers')"
                   :class="activeTab === 'customers' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-crown text-sm w-5 text-center group-hover:text-amber-400 transition"></i>
                    <span>Khách Hàng & Loyalty</span>
                </a>

                <!-- 16. Reports -->
                <a href="/admin/reports" @click.prevent="switchTab('reports')"
                   :class="activeTab === 'reports' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-chart-column text-sm w-5 text-center group-hover:text-amber-400 transition"></i>
                    <span>Báo Cáo & Xuất Excel</span>
                </a>

                <!-- 17. Settings & Audit -->
                <a href="/admin/settings" @click.prevent="switchTab('settings')"
                   :class="activeTab === 'settings' ? 'bg-gradient-to-r from-amber-600 to-amber-700 text-white font-bold shadow-lg shadow-amber-600/25' : 'hover:bg-white/5 text-stone-400 hover:text-stone-100'"
                   class="flex items-center space-x-3 px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition group">
                    <i class="fa-solid fa-sliders text-sm w-5 text-center group-hover:text-amber-400 transition"></i>
                    <span>Cài Đặt & Audit Log</span>
                </a>

                <!-- Link to Shipper App -->
                <a href="/shipper" target="_blank"
                   class="mt-3 flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-bold bg-sky-500/15 text-sky-400 border border-sky-500/30 hover:bg-sky-500 hover:text-white transition">
                    <div class="flex items-center space-x-2.5">
                        <i class="fa-solid fa-mobile-screen-button text-sm w-5 text-center"></i>
                        <span>Mở App Shipper</span>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>

            <!-- Footer User Profile Badge -->
            <div class="p-4 border-t border-amber-900/30 bg-[#16100C]">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-amber-500 to-amber-700 flex items-center justify-center text-stone-950 font-extrabold text-sm border border-amber-400/30 shadow-md">
                        BM
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-white truncate font-heading">Barista Manager</p>
                        <p class="text-[10px] text-amber-400/80 truncate">admin@gmail.com</p>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                </div>
            </div>
        </aside>

        <!-- MAIN VIEWPORT WITH AURORA MESH -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative">
            <!-- Aurora Ambient Mesh Background (GPU Accelerated) -->
            <div class="pointer-events-none absolute inset-0 overflow-hidden z-0">
                <div :class="isDark ? 'bg-amber-600/15' : 'bg-amber-400/15'"
                     class="aurora-blob absolute -top-32 right-1/4 w-96 h-96 rounded-full blur-[110px]"></div>
                <div :class="isDark ? 'bg-emerald-600/10' : 'bg-orange-300/15'"
                     class="aurora-blob absolute bottom-0 left-1/3 w-[28rem] h-[28rem] rounded-full blur-[120px]" style="animation-delay: 6s;"></div>
            </div>

            <!-- TOP FLOATING NAVBAR -->
            <header :class="isDark ? 'bg-zinc-950/75 border-zinc-800/80' : 'bg-white/75 border-amber-900/10'"
                    class="h-20 backdrop-blur-xl border-b px-6 md:px-8 flex items-center justify-between shrink-0 shadow-xs z-30 transition-colors duration-300">
                <div class="flex items-center space-x-4">
                    <button @click="sidebarOpen = !sidebarOpen"
                            :class="isDark ? 'text-zinc-300 hover:bg-zinc-800' : 'text-stone-600 hover:bg-stone-100'"
                            class="md:hidden p-2 rounded-xl cursor-pointer">
                        <i class="fa-solid fa-bars-staggered text-lg"></i>
                    </button>
                    <div>
                        <h1 :class="isDark ? 'text-white' : 'text-stone-900'" class="text-lg md:text-xl font-extrabold flex items-center space-x-2 font-heading">
                            <span>@{{ activeTabTitle }}</span>
                        </h1>
                        <span :class="isDark ? 'text-zinc-400' : 'text-stone-500'" class="text-[11px] hidden sm:inline-block">
                            Hệ thống điều hành đặt Cà phê & Trà sữa di động chuẩn Pro Max
                        </span>
                    </div>
                </div>

                <div class="flex items-center space-x-3">
                    <!-- Dark / Light Mode Toggle -->
                    <button @click="toggleTheme()"
                            :class="isDark ? 'bg-zinc-900 border-zinc-700 text-amber-400 hover:bg-zinc-800' : 'bg-amber-50 border-amber-200 text-amber-800 hover:bg-amber-100'"
                            class="w-10 h-10 rounded-2xl border flex items-center justify-center transition active:scale-95 cursor-pointer"
                            :title="isDark ? 'Chuyển sang Giao diện Sáng (Cream)' : 'Chuyển sang Giao diện Tối (Espresso)'">
                        <i :class="isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon'"></i>
                    </button>

                    <!-- Refresh Button -->
                    <button @click="refreshCurrentTab()"
                            :class="isDark ? 'bg-zinc-900 border-zinc-700 text-zinc-200 hover:bg-zinc-800' : 'bg-white border-amber-900/15 text-stone-700 hover:bg-amber-50'"
                            class="px-3.5 py-2.5 rounded-2xl border text-xs font-bold flex items-center space-x-2 shadow-xs transition active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-arrows-rotate text-xs" :class="{'fa-spin': loading}"></i>
                        <span class="hidden sm:inline">Làm mới</span>
                    </button>

                    <div :class="isDark ? 'bg-zinc-800' : 'bg-stone-200'" class="h-6 w-px hidden sm:block"></div>

                    <div :class="isDark ? 'bg-zinc-900 border-zinc-700 text-amber-400' : 'bg-amber-100/50 border-amber-200 text-amber-900'"
                         class="hidden lg:flex items-center space-x-2 px-3 py-1.5 rounded-2xl border text-xs">
                        <i class="fa-solid fa-database"></i>
                        <span class="font-mono font-bold">thltdd_tranhoanglin</span>
                    </div>
                </div>
            </header>

            <!-- SCROLLABLE TAB CONTENT -->
            <main class="flex-1 overflow-y-auto p-5 md:p-8 relative z-10">
                <div class="max-w-7xl mx-auto">
                    @include('admin.dashboard')
                    @include('admin.products')
                    @include('admin.toppings')
                    @include('admin.vouchers')
                    @include('admin.categories')
                    @include('admin.brands')
                    @include('admin.orders')
                    @include('admin.stores')
                    @include('admin.banners')
                    @include('admin.reviews')
                    @include('admin.users')
                    @include('admin.dispatch')
                    @include('admin.cod')
                    @include('admin.staff')
                    @include('admin.customers')
                    @include('admin.reports')
                    @include('admin.settings')
                </div>
            </main>
        </div>

        <!-- TOAST NOTIFICATION -->
        <div v-if="toast.show"
             :class="toast.type === 'success' ? 'bg-stone-950 text-emerald-400 border-emerald-500/40' : 'bg-rose-950 text-rose-200 border-rose-500/40'"
             class="fixed bottom-6 right-6 z-50 px-5 py-3.5 rounded-2xl shadow-2xl border flex items-center space-x-3 text-sm font-bold transition-all duration-300">
            <i :class="toast.type === 'success' ? 'fa-solid fa-circle-check text-emerald-400 text-base' : 'fa-solid fa-circle-exclamation text-rose-400 text-base'"></i>
            <span>@{{ toast.message }}</span>
        </div>
    </div>

    <!-- VUE 3 APPLICATION LOGIC -->
    <script>
        const { createApp, ref, computed, onMounted } = Vue;

        createApp({
            setup() {
                // Theme Mode (Cream Light vs Espresso Dark)
                const isDark = ref(localStorage.getItem('brew_admin_theme') === 'dark');
                const toggleTheme = () => {
                    isDark.value = !isDark.value;
                    localStorage.setItem('brew_admin_theme', isDark.value ? 'dark' : 'light');
                };

                // Tab control
                const activeTab = ref('{{ $currentTab ?? "dashboard" }}');
                const sidebarOpen = ref(false);
                const loading = ref(false);
                const saving = ref(false);

                // Per-tab loading states for Skeleton Shimmer
                const loadingProducts = ref(false);
                const loadingToppings = ref(false);
                const loadingVouchers = ref(false);
                const loadingCategories = ref(false);
                const loadingBrands = ref(false);
                const loadingOrders = ref(false);
                const loadingUsers = ref(false);
                const loadingStores = ref(false);
                const loadingBanners = ref(false);
                const loadingReviews = ref(false);

                const tabTitles = {
                    dashboard: 'Trung Tâm Điều Hành Barista & Analytics',
                    products: 'Menu Cà Phê, Trà Sữa & Bánh Ngọt',
                    toppings: 'Topping Thạch, Trân Châu & Kem Cheese',
                    vouchers: 'Mã Khuyến Mãi & Voucher Ưu Đãi',
                    categories: 'Danh Mục Nhóm Đồ Uống',
                    brands: 'Thương Hiệu Đối Tác',
                    orders: 'Quản Lý Đơn Đặt & Tiến Trình Pha Chế',
                    stores: 'Hệ Thống Chi Nhánh Cửa Hàng',
                    banners: 'Banner Quảng Cáo Mobile App',
                    reviews: 'Đánh Giá & Phản Hồi Từ Khách Hàng',
                    users: 'Tài Khoản Hệ Thống',
                    dispatch: 'Điều Phối Giao Hàng & Live Map Shipper',
                    cod: 'Đối Soát Tiền Mặt COD Shipper',
                    staff: 'Quản Lý Nhân Viên & Đội Ngũ Shipper',
                    customers: 'Khách Hàng & Hạng Thành Viên Loyalty',
                    reports: 'Báo Cáo Chuyên Sâu & Xuất Excel',
                    settings: 'Cài Đặt Hệ Thống & Audit Log'
                };
                const activeTabTitle = computed(() => tabTitles[activeTab.value] || 'Quản Trị Hệ Thống');

                // Stats & Analytics
                const stats = ref({
                    total_products: 0, total_categories: 0, total_brands: 0,
                    total_toppings: 0, total_vouchers: 0, total_orders: 0,
                    total_revenue: 0, total_cups_sold: 0, total_users: 0,
                    total_stores: 0, total_banners: 0, total_reviews: 0,
                    average_rating: 5.0,
                    orders_by_status: {},
                    trash_counts: {}
                });
                const recentOrders = ref([]);
                const revenue7Days = ref([]);
                const topProducts = ref([]);
                const hoveredDay = ref(null);

                // Chart Computations (SVG Area Spline & Donut)
                const revenueChartPoints = computed(() => {
                    const data = revenue7Days.value || [];
                    if (!data.length) return [];
                    const maxRev = Math.max(...data.map(d => d.revenue), 100000);
                    const startX = 50, endX = 650, topY = 25, bottomY = 170;
                    const stepX = data.length > 1 ? (endX - startX) / (data.length - 1) : 0;
                    return data.map((d, i) => ({
                        x: Math.round(startX + i * stepX),
                        y: Math.round(bottomY - ((d.revenue / maxRev) * (bottomY - topY))),
                        raw: d
                    }));
                });

                const revenueLinePath = computed(() => {
                    const pts = revenueChartPoints.value;
                    if (!pts.length) return '';
                    let d = `M ${pts[0].x} ${pts[0].y}`;
                    for (let i = 0; i < pts.length - 1; i++) {
                        const xc = (pts[i].x + pts[i + 1].x) / 2;
                        const yc = (pts[i].y + pts[i + 1].y) / 2;
                        d += ` Q ${pts[i].x} ${pts[i].y}, ${xc} ${yc}`;
                    }
                    const last = pts[pts.length - 1];
                    d += ` T ${last.x} ${last.y}`;
                    return d;
                });

                const revenueAreaPath = computed(() => {
                    const pts = revenueChartPoints.value;
                    if (!pts.length) return '';
                    const line = revenueLinePath.value;
                    const last = pts[pts.length - 1];
                    const first = pts[0];
                    return `${line} L ${last.x} 175 L ${first.x} 175 Z`;
                });

                const donutLegend = computed(() => {
                    const st = stats.value.orders_by_status || {};
                    return [
                        { label: 'Chờ duyệt', count: st.pending || 0, color: '#F59E0B' },
                        { label: 'Pha chế', count: st.processing || 0, color: '#3B82F6' },
                        { label: 'Đang giao', count: st.shipping || 0, color: '#6366F1' },
                        { label: 'Hoàn thành', count: st.completed || 0, color: '#10B981' },
                        { label: 'Đã hủy', count: st.cancelled || 0, color: '#F43F5E' },
                    ];
                });

                const donutSegments = computed(() => {
                    const circumference = 2 * Math.PI * 60;
                    const total = donutLegend.value.reduce((acc, item) => acc + item.count, 0);
                    if (total === 0) return [];
                    let accumulated = 0;
                    return donutLegend.value.filter(s => s.count > 0).map(s => {
                        const length = (s.count / total) * circumference;
                        const seg = {
                            color: s.color,
                            dashArray: `${length} ${circumference - length}`,
                            dashOffset: -accumulated
                        };
                        accumulated += length;
                        return seg;
                    });
                });

                // Pagination Meta factory & helper
                const makeMeta = (perPage = 10) => ({ current_page: 1, last_page: 1, per_page: perPage, total: 0, from: 0, to: 0 });
                const extractMeta = (json, defaultPerPage = 10) => {
                    const m = json.meta || json;
                    return {
                        current_page: m.current_page || 1,
                        last_page: m.last_page || 1,
                        per_page: m.per_page || defaultPerPage,
                        total: m.total || 0,
                        from: m.from || 0,
                        to: m.to || 0,
                    };
                };
                const getPageNumbers = (meta) => {
                    const cur = meta.current_page || 1;
                    const last = meta.last_page || 1;
                    if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1);
                    const pages = [1];
                    if (cur > 3) pages.push('...');
                    for (let p = Math.max(2, cur - 1); p <= Math.min(last - 1, cur + 1); p++) pages.push(p);
                    if (cur < last - 2) pages.push('...');
                    pages.push(last);
                    return pages;
                };

                // Lists & Metas
                const products = ref([]);
                const productMeta = ref(makeMeta(10));
                const productTrashMode = ref(false);

                const toppings = ref([]);
                const toppingMeta = ref(makeMeta(10));

                const vouchers = ref([]);
                const voucherMeta = ref(makeMeta(10));

                const categories = ref([]);
                const allCategories = ref([]);
                const categoryMeta = ref(makeMeta(10));
                const categoryTrashMode = ref(false);

                const brands = ref([]);
                const allBrands = ref([]);
                const brandMeta = ref(makeMeta(10));
                const brandTrashMode = ref(false);

                const orders = ref([]);
                const orderMeta = ref(makeMeta(10));

                const users = ref([]);
                const userMeta = ref(makeMeta(10));
                const userTrashMode = ref(false);
                const userRoleFilter = ref('all');

                const stores = ref([]);
                const storeMeta = ref(makeMeta(10));
                const storeTrashMode = ref(false);

                const banners = ref([]);
                const bannerMeta = ref(makeMeta(10));

                const reviews = ref([]);
                const reviewMeta = ref(makeMeta(10));

                // Filters & New Module States
                const allStores = ref([]);
                const allToppings = ref([]);
                const allProductsForPos = ref([]);
                const orderViewMode = ref('table');
                const productFilter = ref({ search: '', category_id: '', brand_id: '' });
                const categorySearch = ref('');
                const brandSearch = ref('');
                const toppingSearch = ref('');
                const toppingCategoryFilter = ref('');
                const voucherSearch = ref('');
                const orderFilter = ref({ search: '', status: '', lifecycle_status: '', order_type: '', store_id: '' });
                const userSearch = ref('');
                const storeSearch = ref('');
                const bannerSearch = ref('');
                const reviewFilter = ref({ search: '', rating: 'all' });

                const orderStatusFilters = [
                    { label: 'Tất cả đơn', value: '' },
                    { label: '0: Chờ duyệt', value: 0 },
                    { label: '1: Đang pha chế', value: 1 },
                    { label: '2: Đang giao', value: 2 },
                    { label: '3: Hoàn thành', value: 3 },
                    { label: '4: Đã hủy', value: 4 },
                ];

                const lifecycleFilterPills = [
                    { label: 'Tất cả', value: '' },
                    { label: 'Chờ xác nhận', value: 'pending' },
                    { label: 'Đã xác nhận', value: 'confirmed' },
                    { label: 'Đang pha chế', value: 'preparing' },
                    { label: 'Sẵn sàng', value: 'ready' },
                    { label: 'Chờ shipper', value: 'waiting_shipper' },
                    { label: 'Đang giao', value: 'delivering' },
                    { label: 'Đã giao', value: 'delivered' },
                    { label: 'Hoàn thành', value: 'completed' },
                    { label: 'Giao thất bại', value: 'failed' },
                    { label: 'Đã hủy', value: 'cancelled' },
                ];

                const kanbanColumns = [
                    { key: 'pending', label: 'Chờ xác nhận' },
                    { key: 'confirmed', label: 'Đã xác nhận' },
                    { key: 'preparing', label: 'Đang pha chế' },
                    { key: 'ready', label: 'Sẵn sàng' },
                    { key: 'waiting_shipper', label: 'Chờ Shipper' },
                    { key: 'delivering', label: 'Đang giao' },
                    { key: 'delivered', label: 'Đã giao' },
                    { key: 'completed', label: 'Hoàn thành' },
                    { key: 'failed', label: 'Giao thất bại' },
                ];

                // POS Manual Order States
                const showPosModal = ref(false);
                const posForm = ref({ store_id: '', order_type: 'pickup', receiver_name: '', phone: '', address: '', customer_lat: null, customer_lng: null, auto_dispatch_now: true, payment_method: 'cash', voucher_code: '', items: [] });
                const posDraftItem = ref({ product_id: '', size: 'M', sugar_level: '100%', ice_level: '100%', toppings: [], quantity: 1 });
                const posAddressPresets = [
                    { addr: '02 Công Xã Paris (Nhà Thờ Đức Bà), Q.1, TP.HCM', lat: 10.7798, lng: 106.6990 },
                    { addr: '02 Hải Triều (Bitexco Financial), Q.1, TP.HCM', lat: 10.7717, lng: 106.7044 },
                    { addr: '72 Lê Thánh Tôn (Vincom Đồng Khởi), Q.1, TP.HCM', lat: 10.7779, lng: 106.7019 },
                    { addr: '01 Công Trường Quốc Tế (Hồ Con Rùa), Q.3, TP.HCM', lat: 10.7827, lng: 106.6959 },
                    { addr: '208 Nguyễn Hữu Cảnh (Landmark 81), Bình Thạnh', lat: 10.7950, lng: 106.7218 },
                    { addr: '161 Xa Lộ Hà Nội (Vincom Thảo Điền), Thủ Đức', lat: 10.8022, lng: 106.7412 },
                ];

                // Dispatch States
                const dispatchData = ref({ orders: [], late_orders: [], late_threshold_minutes: 25, shippers: [], dispatch_mode: 'auto', offer_timeout_seconds: 60 });
                const dispatchStoreFilter = ref('');
                const manualAssignShipper = ref({});
                const showReassignModal = ref(false);
                const reassignForm = ref({ order_id: null, order_code: '', shipper_id: '', reason: '' });
                const mapTileStyle = ref('street');
                let dispatchMap = null;
                let dispatchLayerGroup = null;
                let dispatchTileLayer = null;
                let dispatchMapFitted = false;

                // COD States
                const codSummary = ref({ total_cod_collected: 0, total_settled: 0, total_balance_due: 0 });
                const codSettlements = ref([]);
                const codMeta = ref(makeMeta(10));
                const codFilter = ref({ status: 'all' });
                const showCodModal = ref(false);
                const codForm = ref({ id: null, shipper_name: '', balance_due: 0, amount: 0, note: '' });

                // Staff & Shippers States
                const staffSubTab = ref('shippers');
                const shippersList = ref([]);
                const shipperMeta = ref(makeMeta(10));
                const shipperSearch = ref('');
                const shipperStatusFilter = ref('all');
                const showShipperModal = ref(false);
                const isEditingShipper = ref(false);
                const shipperForm = ref({ id: null, name: '', phone: '', email: '', password: '', cccd: '', store_id: '', vehicle_type: 'Xe máy', license_plate: '', base_commission: 15000, work_status: 'idle' });

                const staffList = ref([]);
                const staffMeta = ref(makeMeta(10));
                const showStaffModal = ref(false);
                const isEditingStaff = ref(false);
                const staffForm = ref({ id: null, name: '', phone: '', email: '', password: '', role: 'staff', store_id: '', position: 'Barista', salary: 8500000, status: 'active' });

                // Customers & Loyalty States
                const customersList = ref([]);
                const customerMeta = ref(makeMeta(10));
                const customerSearch = ref('');
                const customerTierFilter = ref('all');
                const showAdjustPointsModal = ref(false);
                const adjustPointsForm = ref({ id: null, name: '', current_points: 0, points_change: 0, reason: '' });
                const showCustomerHistoryModal = ref(false);
                const selectedCustomerDetail = ref(null);

                // Reports States
                const reportFilter = ref({
                    date_from: new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10),
                    date_to: new Date().toISOString().slice(0, 10),
                    store_id: ''
                });
                const reportData = ref({ summary: {}, by_branch: [], by_category: [], shipper_report: [], voucher_report: {} });

                // Settings, Audit Log & Login History States
                const settingsSubTab = ref('config');
                const systemSettings = ref([]);
                const auditLogs = ref([]);
                const auditMeta = ref(makeMeta(15));
                const loginHistories = ref([]);
                const loginMeta = ref(makeMeta(15));

                // Modals & Forms
                const showProductModal = ref(false);
                const isEditingProduct = ref(false);
                const productForm = ref({
                    id: null, name: '', slug: '', category_id: '', brand_id: '', price: '', sale_price: '', size_up_price: 6000,
                    is_customizable: true, is_best_seller: false, max_toppings: 5, topping_ids: [],
                    option_config: {
                        item_type: 'beverage',
                        sugar_options: ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)'],
                        ice_options: ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)'],
                        serving_options: []
                    },
                    stock: 100, description: '', image: '', image_url: '', status: true
                });

                const showCategoryModal = ref(false);
                const isEditingCategory = ref(false);
                const categoryForm = ref({ id: null, name: '', slug: '', parent_id: null, image: '', image_url: '', status: true });

                const showBrandModal = ref(false);
                const isEditingBrand = ref(false);
                const brandForm = ref({ id: null, name: '', slug: '', image: '', image_url: '', status: true });

                const showToppingModal = ref(false);
                const isEditingTopping = ref(false);
                const toppingForm = ref({ id: null, name: '', price: '', image: '', image_url: '', status: true });

                const showVoucherModal = ref(false);
                const isEditingVoucher = ref(false);
                const voucherForm = ref({ id: null, code: '', name: '', discount_type: 'fixed', discount_value: '', min_order_amount: 0, max_discount_amount: null, start_date: '', end_date: '', usage_limit: 100, status: true });

                const showStoreModal = ref(false);
                const isEditingStore = ref(false);
                const storeForm = ref({ id: null, name: '', address: '', phone: '', open_time: '07:00', close_time: '22:30', image: '', image_url: '', status: true });

                const showBannerModal = ref(false);
                const isEditingBanner = ref(false);
                const bannerForm = ref({ id: null, title: '', subtitle: '', link_type: 'none', link_value: '', sort_order: 0, image: '', image_url: '', status: true });

                const showUserModal = ref(false);
                const userForm = ref({ name: '', email: '', password: '', phone: '', address: '', role: 'member' });

                const showOrderModal = ref(false);
                const selectedOrder = ref(null);

                // Image Upload States & Previews
                const productImageFile = ref(null); const productImagePreview = ref(null); const productFileInput = ref(null);
                const categoryImageFile = ref(null); const categoryImagePreview = ref(null); const categoryFileInput = ref(null);
                const brandImageFile = ref(null); const brandImagePreview = ref(null); const brandFileInput = ref(null);
                const toppingImageFile = ref(null); const toppingImagePreview = ref(null); const toppingFileInput = ref(null);
                const storeImageFile = ref(null); const storeImagePreview = ref(null); const storeFileInput = ref(null);
                const bannerImageFile = ref(null); const bannerImagePreview = ref(null); const bannerFileInput = ref(null);

                const makeImageHandlers = (fileRef, previewRef, inputRef) => ({
                    onChange: (e) => {
                        const file = e.target.files && e.target.files[0];
                        if (file) {
                            fileRef.value = file;
                            previewRef.value = URL.createObjectURL(file);
                        }
                    },
                    clear: () => {
                        fileRef.value = null;
                        previewRef.value = null;
                        if (inputRef.value) inputRef.value.value = '';
                    }
                });

                const prodImg = makeImageHandlers(productImageFile, productImagePreview, productFileInput);
                const catImg = makeImageHandlers(categoryImageFile, categoryImagePreview, categoryFileInput);
                const brdImg = makeImageHandlers(brandImageFile, brandImagePreview, brandFileInput);
                const topImg = makeImageHandlers(toppingImageFile, toppingImagePreview, toppingFileInput);
                const strImg = makeImageHandlers(storeImageFile, storeImagePreview, storeFileInput);
                const bnrImg = makeImageHandlers(bannerImageFile, bannerImagePreview, bannerFileInput);

                // Toast
                const toast = ref({ show: false, message: '', type: 'success' });
                const showToast = (message, type = 'success') => {
                    toast.value = { show: true, message, type };
                    setTimeout(() => { toast.value.show = false; }, 3200);
                };

                // Helper Formatters
                const formatVND = (value) => {
                    if (!value && value !== 0) return '0 đ';
                    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value);
                };

                const formatDate = (dateString) => {
                    if (!dateString) return '';
                    const d = new Date(dateString);
                    return d.toLocaleDateString('vi-VN') + ' ' + d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
                };

                const getStatusText = (status) => ({
                    0: 'Chờ tiếp nhận',
                    1: 'Barista đang pha chế',
                    2: 'Shipper đang giao',
                    3: 'Đã giao thành công',
                    4: 'Đã hủy'
                }[status] ?? 'Không xác định');

                const getStatusBadgeClass = (status) => ({
                    0: 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                    1: 'bg-blue-500/15 text-blue-500 border-blue-500/30',
                    2: 'bg-indigo-500/15 text-indigo-500 border-indigo-500/30',
                    3: 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30',
                    4: 'bg-rose-500/15 text-rose-500 border-rose-500/30'
                }[status] || 'bg-stone-500/15 text-stone-500 border-stone-500/30');

                const getStatusSelectClass = (status) => ({
                    0: 'bg-amber-500/15 text-amber-600 border-amber-500/30',
                    1: 'bg-blue-500/15 text-blue-600 border-blue-500/30',
                    2: 'bg-indigo-500/15 text-indigo-600 border-indigo-500/30',
                    3: 'bg-emerald-500/15 text-emerald-600 border-emerald-500/30',
                    4: 'bg-rose-500/15 text-rose-600 border-rose-500/30'
                }[status] || 'bg-stone-100 text-stone-800');

                // Slug Generator
                const slugify = (text) => text.toString().toLowerCase().trim()
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .replace(/[đĐ]/g, 'd')
                    .replace(/[^a-z0-9 -]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');

                const generateProductSlug = () => { if (!isEditingProduct.value) productForm.value.slug = slugify(productForm.value.name); };
                const generateCategorySlug = () => { if (!isEditingCategory.value) categoryForm.value.slug = slugify(categoryForm.value.name); };
                const generateBrandSlug = () => { if (!isEditingBrand.value) brandForm.value.slug = slugify(brandForm.value.name); };

                // --- FETCH APIS WITH PAGINATION ---
                const fetchStats = async () => {
                    try {
                        const res = await fetch('/admin-api/dashboard/stats');
                        if (res.ok) {
                            const data = await res.json();
                            stats.value = data.stats;
                            recentOrders.value = data.recent_orders || [];
                            revenue7Days.value = data.revenue_7_days || [];
                            topProducts.value = data.top_products || [];
                        }
                    } catch (e) { console.error(e); }
                };

                const fetchAllDropdowns = async () => {
                    try {
                        const [cRes, bRes, sRes, pRes, tRes] = await Promise.all([
                            fetch('/api/categories?per_page=100'),
                            fetch('/api/brands?per_page=100'),
                            fetch('/api/stores?per_page=100'),
                            fetch('/api/products?per_page=100'),
                            fetch('/api/toppings?per_page=100')
                        ]);
                        if (cRes.ok) allCategories.value = (await cRes.json()).data || [];
                        if (bRes.ok) allBrands.value = (await bRes.json()).data || [];
                        if (sRes.ok) allStores.value = (await sRes.json()).data || [];
                        if (pRes.ok) allProductsForPos.value = (await pRes.json()).data || [];
                        if (tRes.ok) allToppings.value = (await tRes.json()).data || [];
                    } catch (e) { console.error(e); }
                };

                const fetchProducts = async () => {
                    try {
                        loadingProducts.value = true;
                        let url = `/api/products?page=${productMeta.value.current_page}&per_page=${productMeta.value.per_page}`;
                        if (productTrashMode.value) url += '&trashed=1';
                        if (productFilter.value.search) url += `&search=${encodeURIComponent(productFilter.value.search)}`;
                        if (productFilter.value.category_id) url += `&category_id=${productFilter.value.category_id}`;
                        if (productFilter.value.brand_id) url += `&brand_id=${productFilter.value.brand_id}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            products.value = json.data || [];
                            productMeta.value = extractMeta(json, productMeta.value.per_page);
                        }
                    } catch (e) { showToast('Lỗi tải danh sách món', 'error'); }
                    finally { loadingProducts.value = false; }
                };

                const fetchToppings = async () => {
                    try {
                        loadingToppings.value = true;
                        let url = `/api/toppings?page=${toppingMeta.value.current_page}&per_page=${toppingMeta.value.per_page}`;
                        if (toppingSearch.value) url += `&search=${encodeURIComponent(toppingSearch.value)}`;
                        if (toppingCategoryFilter.value) url += `&category_id=${toppingCategoryFilter.value}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            toppings.value = json.data || [];
                            toppingMeta.value = extractMeta(json, toppingMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingToppings.value = false; }
                };

                const fetchVouchers = async () => {
                    try {
                        loadingVouchers.value = true;
                        let url = `/api/vouchers?page=${voucherMeta.value.current_page}&per_page=${voucherMeta.value.per_page}`;
                        if (voucherSearch.value) url += `&search=${encodeURIComponent(voucherSearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            vouchers.value = json.data || [];
                            voucherMeta.value = extractMeta(json, voucherMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingVouchers.value = false; }
                };

                const fetchCategories = async () => {
                    try {
                        loadingCategories.value = true;
                        let url = `/api/categories?page=${categoryMeta.value.current_page}&per_page=${categoryMeta.value.per_page}`;
                        if (categoryTrashMode.value) url += '&trashed=1';
                        if (categorySearch.value) url += `&search=${encodeURIComponent(categorySearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            categories.value = json.data || [];
                            categoryMeta.value = extractMeta(json, categoryMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingCategories.value = false; }
                };

                const fetchBrands = async () => {
                    try {
                        loadingBrands.value = true;
                        let url = `/api/brands?page=${brandMeta.value.current_page}&per_page=${brandMeta.value.per_page}`;
                        if (brandTrashMode.value) url += '&trashed=1';
                        if (brandSearch.value) url += `&search=${encodeURIComponent(brandSearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            brands.value = json.data || [];
                            brandMeta.value = extractMeta(json, brandMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingBrands.value = false; }
                };

                const fetchOrders = async () => {
                    try {
                        loadingOrders.value = true;
                        const perPage = orderViewMode.value === 'kanban' ? 50 : orderMeta.value.per_page;
                        let url = `/admin-api/orders?page=${orderMeta.value.current_page}&per_page=${perPage}`;
                        if (orderFilter.value.status !== '') url += `&status=${orderFilter.value.status}`;
                        if (orderFilter.value.lifecycle_status) url += `&lifecycle_status=${encodeURIComponent(orderFilter.value.lifecycle_status)}`;
                        if (orderFilter.value.store_id) url += `&store_id=${orderFilter.value.store_id}`;
                        if (orderFilter.value.order_type) url += `&order_type=${orderFilter.value.order_type}`;
                        if (orderFilter.value.search) url += `&search=${encodeURIComponent(orderFilter.value.search)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            orders.value = json.data || [];
                            orderMeta.value = extractMeta(json, orderMeta.value.per_page);
                        }
                    } catch (e) { showToast('Lỗi tải đơn hàng', 'error'); }
                    finally { loadingOrders.value = false; }
                };

                const fetchUsers = async () => {
                    try {
                        loadingUsers.value = true;
                        let url = `/api/users?page=${userMeta.value.current_page}&per_page=${userMeta.value.per_page}`;
                        if (userTrashMode.value) url += '&trashed=1';
                        if (userRoleFilter.value !== 'all') url += `&role=${userRoleFilter.value}`;
                        if (userSearch.value) url += `&search=${encodeURIComponent(userSearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            users.value = json.data || [];
                            userMeta.value = extractMeta(json, userMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingUsers.value = false; }
                };

                const fetchStores = async () => {
                    try {
                        loadingStores.value = true;
                        let url = `/api/stores?page=${storeMeta.value.current_page}&per_page=${storeMeta.value.per_page}`;
                        if (storeTrashMode.value) url += '&trashed=1';
                        if (storeSearch.value) url += `&search=${encodeURIComponent(storeSearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            stores.value = json.data || [];
                            storeMeta.value = extractMeta(json, storeMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingStores.value = false; }
                };

                const fetchBanners = async () => {
                    try {
                        loadingBanners.value = true;
                        let url = `/api/banners?page=${bannerMeta.value.current_page}&per_page=${bannerMeta.value.per_page}`;
                        if (bannerSearch.value) url += `&search=${encodeURIComponent(bannerSearch.value)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            banners.value = json.data || [];
                            bannerMeta.value = extractMeta(json, bannerMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingBanners.value = false; }
                };

                const fetchReviews = async () => {
                    try {
                        loadingReviews.value = true;
                        let url = `/api/reviews?page=${reviewMeta.value.current_page}&per_page=${reviewMeta.value.per_page}`;
                        if (reviewFilter.value.rating !== 'all') url += `&rating=${reviewFilter.value.rating}`;
                        if (reviewFilter.value.search) url += `&search=${encodeURIComponent(reviewFilter.value.search)}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            const json = await res.json();
                            reviews.value = json.data || [];
                            reviewMeta.value = extractMeta(json, reviewMeta.value.per_page);
                        }
                    } catch (e) { console.error(e); }
                    finally { loadingReviews.value = false; }
                };

                // Debounce helpers (auto reset to page 1)
                let searchTimer;
                const makeDebounce = (metaRef, fn) => () => {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => { metaRef.value.current_page = 1; fn(); }, 300);
                };
                const debounceSearchProducts = makeDebounce(productMeta, fetchProducts);
                const debounceSearchToppings = makeDebounce(toppingMeta, fetchToppings);
                const debounceSearchVouchers = makeDebounce(voucherMeta, fetchVouchers);
                const debounceSearchCategories = makeDebounce(categoryMeta, fetchCategories);
                const debounceSearchBrands = makeDebounce(brandMeta, fetchBrands);
                const debounceSearchOrders = makeDebounce(orderMeta, fetchOrders);
                const debounceSearchUsers = makeDebounce(userMeta, fetchUsers);
                const debounceSearchStores = makeDebounce(storeMeta, fetchStores);
                const debounceSearchBanners = makeDebounce(bannerMeta, fetchBanners);
                const debounceSearchReviews = makeDebounce(reviewMeta, fetchReviews);
                const debounceSearchShippers = () => {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => { shipperMeta.value.current_page = 1; fetchShippers(); }, 300);
                };
                const debounceSearchCustomers = () => {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => { customerMeta.value.current_page = 1; fetchCustomers(); }, 300);
                };

                // --- PRODUCT ACTIONS + CATEGORY-AWARE OPTIONS + TRASH ---
                const detectCategoryKind = (categoryId) => {
                    const cat = allCategories.value.find(c => Number(c.id) === Number(categoryId));
                    const text = ((cat?.name || '') + ' ' + (cat?.slug || '')).toLowerCase();
                    if (text.includes('bánh') || text.includes('banh') || text.includes('bakery') || text.includes('cake')) return 'bakery';
                    if (text.includes('trà sữa') || text.includes('tra-sua') || text.includes('milk tea')) return 'milk_tea';
                    return 'beverage';
                };
                const selectedProductKind = computed(() => detectCategoryKind(productForm.value.category_id));
                const productSizeLPreview = computed(() => {
                    const price = Number(productForm.value.price || 0);
                    const sale = Number(productForm.value.sale_price || 0);
                    const base = (sale > 0 && sale < price) ? sale : price;
                    return base + Number(productForm.value.size_up_price || 0);
                });
                const productSelectedToppingsTotal = computed(() => {
                    const ids = productForm.value.topping_ids || [];
                    return allToppings.value
                        .filter(t => ids.includes(t.id))
                        .reduce((sum, t) => sum + Number(t.price || 0), 0);
                });
                const toggleOptionValue = (arr, val) => {
                    if (!Array.isArray(arr)) return;
                    const idx = arr.indexOf(val);
                    if (idx >= 0) arr.splice(idx, 1);
                    else arr.push(val);
                };
                const applyCategoryOptionDefaults = () => {
                    const kind = selectedProductKind.value;
                    const cat = allCategories.value.find(c => Number(c.id) === Number(productForm.value.category_id));
                    const catToppingIds = (cat?.toppings || []).map(t => t.id);
                    if (kind === 'bakery') {
                        productForm.value.option_config = {
                            item_type: 'bakery',
                            default_sugar: 'Vừa phải',
                            default_serving: 'Để nguội nguyên hộp',
                            sugar_options: ['Ít ngọt', 'Vừa phải', 'Nhiều ngọt'],
                            ice_options: [],
                            serving_options: ['Hâm nóng tại quầy', 'Để nguội nguyên hộp']
                        };
                        productForm.value.max_toppings = 0;
                        productForm.value.topping_ids = [];
                    } else if (kind === 'milk_tea') {
                        productForm.value.option_config = {
                            item_type: 'milk_tea',
                            default_sugar: '50% (Vừa)',
                            default_ice: '100% (Đá bình thường)',
                            sugar_options: ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)'],
                            ice_options: ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)'],
                            serving_options: []
                        };
                        productForm.value.max_toppings = 5;
                        productForm.value.topping_ids = catToppingIds.length > 0 ? catToppingIds : allToppings.value.slice(0, 6).map(t => t.id);
                    } else {
                        productForm.value.option_config = {
                            item_type: 'beverage',
                            default_sugar: '50% (Vừa)',
                            default_ice: '100% (Đá bình thường)',
                            sugar_options: ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)'],
                            ice_options: ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)', 'Nóng'],
                            serving_options: []
                        };
                        productForm.value.max_toppings = 4;
                        productForm.value.topping_ids = catToppingIds.length > 0 ? catToppingIds : allToppings.value.slice(0, 4).map(t => t.id);
                    }
                };
                const clearCategoryOptions = () => {
                    if (!productForm.value.option_config) return;
                    productForm.value.option_config.sugar_options = [];
                    productForm.value.option_config.ice_options = [];
                    productForm.value.option_config.serving_options = [];
                    productForm.value.topping_ids = [];
                };
                const onProductCategoryChange = () => {
                    if (!isEditingProduct.value) {
                        applyCategoryOptionDefaults();
                    } else if (productForm.value.option_config) {
                        productForm.value.option_config.item_type = selectedProductKind.value;
                        if (selectedProductKind.value === 'bakery') {
                            productForm.value.topping_ids = [];
                            productForm.value.max_toppings = 0;
                        }
                    }
                };

                const openProductModal = () => {
                    isEditingProduct.value = false; prodImg.clear();
                    const firstCatId = allCategories.value[0]?.id || '';
                    productForm.value = {
                        id: null, name: '', slug: '', category_id: firstCatId, brand_id: allBrands.value[0]?.id || '',
                        price: '', sale_price: '', size_up_price: 6000, is_customizable: true, is_best_seller: false,
                        max_toppings: 5, topping_ids: [],
                        option_config: { item_type: 'beverage', sugar_options: [], ice_options: [], serving_options: [] },
                        stock: 100, description: '', image: '', image_url: '', status: true
                    };
                    applyCategoryOptionDefaults();
                    showProductModal.value = true;
                };
                const editProduct = (p) => {
                    isEditingProduct.value = true; prodImg.clear();
                    const kind = detectCategoryKind(p.category_id);
                    const cfg = p.option_config || (kind === 'bakery'
                        ? { item_type: 'bakery', sugar_options: ['Ít ngọt', 'Vừa phải', 'Nhiều ngọt'], ice_options: [], serving_options: ['Hâm nóng tại quầy', 'Để nguội nguyên hộp'] }
                        : { item_type: kind, sugar_options: ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)'], ice_options: ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)'], serving_options: [] });
                    productForm.value = {
                        ...p,
                        size_up_price: p.size_up_price ?? 6000,
                        is_customizable: p.is_customizable ?? true,
                        is_best_seller: p.is_best_seller ?? false,
                        max_toppings: p.max_toppings ?? 5,
                        topping_ids: (p.allowed_toppings || []).map(t => t.id),
                        option_config: {
                            item_type: cfg.item_type || kind,
                            default_sugar: cfg.default_sugar || (kind === 'bakery' ? 'Vừa phải' : '50% (Vừa)'),
                            default_ice: cfg.default_ice || '100% (Đá bình thường)',
                            default_serving: cfg.default_serving || 'Để nguội nguyên hộp',
                            sugar_options: [...(cfg.sugar_options || [])],
                            ice_options: [...(cfg.ice_options || [])],
                            serving_options: [...(cfg.serving_options || [])]
                        }
                    };
                    showProductModal.value = true;
                };
                const saveProduct = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingProduct.value ? `/api/products/${productForm.value.id}` : '/api/products';
                        const fd = new FormData();
                        fd.append('name', productForm.value.name || '');
                        fd.append('slug', productForm.value.slug || '');
                        fd.append('category_id', productForm.value.category_id || '');
                        fd.append('brand_id', productForm.value.brand_id || '');
                        fd.append('price', productForm.value.price || 0);
                        if (productForm.value.sale_price) fd.append('sale_price', productForm.value.sale_price);
                        fd.append('size_up_price', productForm.value.size_up_price ?? 6000);
                        fd.append('is_customizable', productForm.value.is_customizable ? '1' : '0');
                        fd.append('is_best_seller', productForm.value.is_best_seller ? '1' : '0');
                        fd.append('max_toppings', productForm.value.max_toppings ?? 5);
                        fd.append('option_config', JSON.stringify(productForm.value.option_config || {}));
                        (productForm.value.topping_ids || []).forEach(tid => fd.append('topping_ids[]', tid));
                        fd.append('stock', productForm.value.stock ?? 0);
                        fd.append('description', productForm.value.description || '');
                        fd.append('status', productForm.value.status ? '1' : '0');
                        if (productImageFile.value) fd.append('image', productImageFile.value);
                        if (isEditingProduct.value) fd.append('_method', 'PUT');

                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) {
                            showToast(data.message || 'Lưu món thành công!');
                            showProductModal.value = false; prodImg.clear();
                            fetchProducts(); fetchAllDropdowns(); fetchStats();
                        } else {
                            showToast(data.errors ? Object.values(data.errors).flat().join(', ') : (data.message || 'Lỗi'), 'error');
                        }
                    } catch (e) { showToast('Lỗi: ' + e.message, 'error'); }
                    finally { saving.value = false; }
                };
                const deleteProduct = async (p) => {
                    if (!confirm(`Đưa món "${p.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/products/${p.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchProducts(); fetchStats(); }
                    else showToast(data.message || 'Không thể xóa', 'error');
                };
                const restoreProduct = async (p) => {
                    const res = await fetch(`/api/products/${p.id}/restore`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchProducts(); fetchStats(); }
                };
                const forceDeleteProduct = async (p) => {
                    if (!confirm(`Xóa VĨNH VIỄN "${p.name}"? Hành động này không thể hoàn tác!`)) return;
                    const res = await fetch(`/api/products/${p.id}/force`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchProducts(); fetchStats(); }
                };

                // --- TOPPING ACTIONS ---
                const openToppingModal = () => {
                    isEditingTopping.value = false; topImg.clear();
                    toppingForm.value = { id: null, name: '', price: '', image: '', image_url: '', category_ids: [], status: true };
                    showToppingModal.value = true;
                };
                const editTopping = (t) => {
                    isEditingTopping.value = true; topImg.clear();
                    toppingForm.value = { ...t, category_ids: (t.categories || []).map(c => c.id) };
                    showToppingModal.value = true;
                };
                const saveTopping = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingTopping.value ? `/api/toppings/${toppingForm.value.id}` : '/api/toppings';
                        const fd = new FormData();
                        fd.append('name', toppingForm.value.name || '');
                        fd.append('price', toppingForm.value.price || 0);
                        fd.append('status', toppingForm.value.status ? '1' : '0');
                        (toppingForm.value.category_ids || []).forEach(cid => fd.append('category_ids[]', cid));
                        if (toppingImageFile.value) fd.append('image', toppingImageFile.value);
                        if (isEditingTopping.value) fd.append('_method', 'PUT');
                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showToppingModal.value = false; topImg.clear(); fetchToppings(); fetchAllDropdowns(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteTopping = async (t) => {
                    if (!confirm(`Xóa topping "${t.name}"?`)) return;
                    const res = await fetch(`/api/toppings/${t.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa topping'); fetchToppings(); fetchStats(); }
                };

                // --- VOUCHER ACTIONS ---
                const openVoucherModal = () => {
                    isEditingVoucher.value = false;
                    voucherForm.value = { id: null, code: '', name: '', discount_type: 'fixed', discount_value: '', min_order_amount: 0, max_discount_amount: null, start_date: '', end_date: '', usage_limit: 100, status: true };
                    showVoucherModal.value = true;
                };
                const editVoucher = (v) => {
                    isEditingVoucher.value = true;
                    voucherForm.value = { ...v, start_date: v.start_date ? v.start_date.substring(0, 16) : '', end_date: v.end_date ? v.end_date.substring(0, 16) : '' };
                    showVoucherModal.value = true;
                };
                const saveVoucher = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingVoucher.value ? `/api/vouchers/${voucherForm.value.id}` : '/api/vouchers';
                        const res = await fetch(url, {
                            method: isEditingVoucher.value ? 'PUT' : 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(voucherForm.value)
                        });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showVoucherModal.value = false; fetchVouchers(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteVoucher = async (v) => {
                    if (!confirm(`Xóa voucher "${v.code}"?`)) return;
                    const res = await fetch(`/api/vouchers/${v.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa voucher'); fetchVouchers(); fetchStats(); }
                };

                // --- CATEGORY ACTIONS + TRASH ---
                const openCategoryModal = () => {
                    isEditingCategory.value = false; catImg.clear();
                    categoryForm.value = { id: null, name: '', slug: '', parent_id: null, image: '', image_url: '', topping_ids: [], status: true };
                    showCategoryModal.value = true;
                };
                const editCategory = (c) => {
                    isEditingCategory.value = true; catImg.clear();
                    categoryForm.value = { ...c, topping_ids: (c.toppings || []).map(t => t.id) };
                    showCategoryModal.value = true;
                };
                const saveCategory = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingCategory.value ? `/api/categories/${categoryForm.value.id}` : '/api/categories';
                        const fd = new FormData();
                        fd.append('name', categoryForm.value.name || '');
                        fd.append('slug', categoryForm.value.slug || '');
                        if (categoryForm.value.parent_id) fd.append('parent_id', categoryForm.value.parent_id);
                        fd.append('status', categoryForm.value.status ? '1' : '0');
                        (categoryForm.value.topping_ids || []).forEach(tid => fd.append('topping_ids[]', tid));
                        if (categoryImageFile.value) fd.append('image', categoryImageFile.value);
                        if (isEditingCategory.value) fd.append('_method', 'PUT');
                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showCategoryModal.value = false; catImg.clear(); fetchCategories(); fetchAllDropdowns(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteCategory = async (c) => {
                    if (!confirm(`Đưa danh mục "${c.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/categories/${c.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchCategories(); fetchAllDropdowns(); fetchStats(); }
                    else showToast(data.message, 'error');
                };
                const restoreCategory = async (c) => {
                    const res = await fetch(`/api/categories/${c.id}/restore`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Khôi phục danh mục thành công'); fetchCategories(); fetchAllDropdowns(); fetchStats(); }
                };
                const forceDeleteCategory = async (c) => {
                    if (!confirm(`Xóa vĩnh viễn danh mục "${c.name}"?`)) return;
                    const res = await fetch(`/api/categories/${c.id}/force`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa vĩnh viễn'); fetchCategories(); fetchStats(); }
                };

                // --- BRAND ACTIONS + TRASH ---
                const openBrandModal = () => {
                    isEditingBrand.value = false; brdImg.clear();
                    brandForm.value = { id: null, name: '', slug: '', image: '', image_url: '', status: true };
                    showBrandModal.value = true;
                };
                const editBrand = (b) => { isEditingBrand.value = true; brdImg.clear(); brandForm.value = { ...b }; showBrandModal.value = true; };
                const saveBrand = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingBrand.value ? `/api/brands/${brandForm.value.id}` : '/api/brands';
                        const fd = new FormData();
                        fd.append('name', brandForm.value.name || '');
                        fd.append('slug', brandForm.value.slug || '');
                        fd.append('status', brandForm.value.status ? '1' : '0');
                        if (brandImageFile.value) fd.append('image', brandImageFile.value);
                        if (isEditingBrand.value) fd.append('_method', 'PUT');
                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showBrandModal.value = false; brdImg.clear(); fetchBrands(); fetchAllDropdowns(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteBrand = async (b) => {
                    if (!confirm(`Đưa thương hiệu "${b.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/brands/${b.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchBrands(); fetchAllDropdowns(); fetchStats(); }
                    else showToast(data.message, 'error');
                };
                const restoreBrand = async (b) => {
                    const res = await fetch(`/api/brands/${b.id}/restore`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Khôi phục thương hiệu thành công'); fetchBrands(); fetchAllDropdowns(); fetchStats(); }
                };
                const forceDeleteBrand = async (b) => {
                    if (!confirm(`Xóa vĩnh viễn thương hiệu "${b.name}"?`)) return;
                    const res = await fetch(`/api/brands/${b.id}/force`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa vĩnh viễn'); fetchBrands(); fetchStats(); }
                };

                // --- STORE ACTIONS + TRASH ---
                const openStoreModal = () => {
                    isEditingStore.value = false; strImg.clear();
                    storeForm.value = { id: null, name: '', address: '', phone: '', open_time: '07:00', close_time: '22:30', image: '', image_url: '', status: true };
                    showStoreModal.value = true;
                };
                const editStore = (s) => { isEditingStore.value = true; strImg.clear(); storeForm.value = { ...s }; showStoreModal.value = true; };
                const saveStore = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingStore.value ? `/api/stores/${storeForm.value.id}` : '/api/stores';
                        const fd = new FormData();
                        fd.append('name', storeForm.value.name || '');
                        fd.append('address', storeForm.value.address || '');
                        fd.append('phone', storeForm.value.phone || '');
                        fd.append('open_time', storeForm.value.open_time || '07:00');
                        fd.append('close_time', storeForm.value.close_time || '22:30');
                        fd.append('status', storeForm.value.status ? '1' : '0');
                        if (storeImageFile.value) fd.append('image', storeImageFile.value);
                        if (isEditingStore.value) fd.append('_method', 'PUT');
                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showStoreModal.value = false; strImg.clear(); fetchStores(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteStore = async (s) => {
                    if (!confirm(`Đưa chi nhánh "${s.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/stores/${s.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã đưa vào thùng rác'); fetchStores(); fetchStats(); }
                };
                const restoreStore = async (s) => {
                    const res = await fetch(`/api/stores/${s.id}/restore`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Khôi phục chi nhánh thành công'); fetchStores(); fetchStats(); }
                };
                const forceDeleteStore = async (s) => {
                    if (!confirm(`Xóa vĩnh viễn chi nhánh "${s.name}"?`)) return;
                    const res = await fetch(`/api/stores/${s.id}/force`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa vĩnh viễn'); fetchStores(); fetchStats(); }
                };

                // --- BANNER ACTIONS ---
                const openBannerModal = () => {
                    isEditingBanner.value = false; bnrImg.clear();
                    bannerForm.value = { id: null, title: '', subtitle: '', link_type: 'none', link_value: '', sort_order: 0, image: '', image_url: '', status: true };
                    showBannerModal.value = true;
                };
                const editBanner = (bn) => { isEditingBanner.value = true; bnrImg.clear(); bannerForm.value = { ...bn }; showBannerModal.value = true; };
                const saveBanner = async () => {
                    try {
                        saving.value = true;
                        const url = isEditingBanner.value ? `/api/banners/${bannerForm.value.id}` : '/api/banners';
                        const fd = new FormData();
                        fd.append('title', bannerForm.value.title || '');
                        fd.append('subtitle', bannerForm.value.subtitle || '');
                        fd.append('link_type', bannerForm.value.link_type || 'none');
                        fd.append('link_value', bannerForm.value.link_value || '');
                        fd.append('sort_order', bannerForm.value.sort_order ?? 0);
                        fd.append('status', bannerForm.value.status ? '1' : '0');
                        if (bannerImageFile.value) fd.append('image', bannerImageFile.value);
                        if (isEditingBanner.value) fd.append('_method', 'PUT');
                        const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showBannerModal.value = false; bnrImg.clear(); fetchBanners(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const deleteBanner = async (bn) => {
                    if (!confirm(`Xóa banner "${bn.title}"?`)) return;
                    const res = await fetch(`/api/banners/${bn.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa banner'); fetchBanners(); fetchStats(); }
                };

                // --- REVIEW ACTIONS ---
                const toggleReviewStatus = async (rv) => {
                    const res = await fetch(`/api/reviews/${rv.id}/toggle`, { method: 'PATCH', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { rv.status = !rv.status; showToast(data.message); fetchStats(); }
                };
                const deleteReview = async (rv) => {
                    if (!confirm('Xóa đánh giá này?')) return;
                    const res = await fetch(`/api/reviews/${rv.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa đánh giá'); fetchReviews(); fetchStats(); }
                };

                // --- USER ACTIONS + TRASH ---
                const openUserModal = () => { userForm.value = { name: '', email: '', password: '', phone: '', address: '', role: 'member' }; showUserModal.value = true; };
                const saveUser = async () => {
                    try {
                        saving.value = true;
                        const res = await fetch('/api/users', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(userForm.value)
                        });
                        const data = await res.json();
                        if (res.ok) { showToast(data.message); showUserModal.value = false; fetchUsers(); fetchStats(); }
                        else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                    } finally { saving.value = false; }
                };
                const toggleUserLock = async (u) => {
                    const res = await fetch(`/api/users/${u.id}/toggle-lock`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchUsers(); }
                };
                const deleteUser = async (u) => {
                    if (!confirm(`Đưa tài khoản "${u.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/users/${u.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã đưa tài khoản vào thùng rác'); fetchUsers(); fetchStats(); }
                };
                const restoreUser = async (u) => {
                    const res = await fetch(`/api/users/${u.id}/restore`, { method: 'PUT', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Khôi phục tài khoản thành công'); fetchUsers(); fetchStats(); }
                };
                const forceDeleteUser = async (u) => {
                    if (!confirm(`Xóa vĩnh viễn tài khoản "${u.name}"?`)) return;
                    const res = await fetch(`/api/users/${u.id}/force`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa vĩnh viễn'); fetchUsers(); fetchStats(); }
                };

                // --- ORDER ACTIONS & PRINT BARISTA RECEIPT ---
                const viewOrderDetail = (order) => { selectedOrder.value = order; showOrderModal.value = true; };
                const changeOrderStatus = async (order, newStatus) => {
                    const res = await fetch(`/admin-api/orders/${order.id}/status`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ status: parseInt(newStatus) })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); order.status = parseInt(newStatus); fetchStats(); }
                    else showToast(data.message || 'Cập nhật thất bại', 'error');
                };
                const deleteOrder = async (order) => {
                    if (!confirm(`Xóa đơn hàng ${order.order_code}?`)) return;
                    const res = await fetch(`/admin-api/orders/${order.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã xóa đơn hàng'); fetchOrders(); fetchStats(); }
                };
                const printOrderReceipt = (order) => {
                    const w = window.open('', '_blank', 'width=420,height=680');
                    const itemsHtml = (order.order_details || []).map(it => {
                        const tops = (it.toppings || []).map(t => `+ ${t.name}`).join(', ');
                        return `
                            <div style="border-bottom:1px dashed #999; padding:8px 0;">
                                <div style="font-weight:700;">${it.quantity}x ${it.product?.name || 'Món #' + it.product_id} (${it.size || 'M'})</div>
                                <div style="font-size:12px;">Đường: ${it.sugar_level || '100%'} | Đá: ${it.ice_level || '100%'}</div>
                                ${tops ? `<div style="font-size:11px;font-style:italic;">Topping: ${tops}</div>` : ''}
                                ${it.note ? `<div style="font-size:11px;">Ghi chú: ${it.note}</div>` : ''}
                            </div>
                        `;
                    }).join('');
                    w.document.write(`
                        <html><head><title>Bill ${order.order_code}</title></head>
                        <body style="font-family:monospace;padding:16px;max-width:340px;margin:auto;">
                            <h2 style="text-align:center;margin:0;">BREW ATELIER</h2>
                            <p style="text-align:center;font-size:12px;margin:4px 0 12px;">PHIẾU PHA CHẾ BARISTA & TEM LY</p>
                            <div style="border-top:2px solid #000;border-bottom:2px solid #000;padding:8px 0;font-size:12px;">
                                <div>Mã đơn: <strong>${order.order_code}</strong></div>
                                <div>Khách: ${order.receiver_name} (${order.phone})</div>
                                <div>Loại: ${order.order_type === 'pickup' ? 'LẤY TẠI QUẦY' : 'GIAO TẬN NƠI'}</div>
                            </div>
                            ${itemsHtml}
                            <div style="margin-top:12px;font-size:14px;text-align:right;">
                                Tổng thanh toán: <strong>${formatVND(order.total_amount)}</strong>
                            </div>
                            <script>window.print();<\/script>
                        </body></html>
                    `);
                    w.document.close();
                };

                // --- LIFECYCLE & POS ORDER ACTIONS ---
                const lifecycleMetaMap = {
                    pending: { label: 'Chờ xác nhận', badge: 'bg-amber-500/15 text-amber-500 border-amber-500/30', next: 'confirmed' },
                    confirmed: { label: 'Đã xác nhận', badge: 'bg-sky-500/15 text-sky-500 border-sky-500/30', next: 'preparing' },
                    preparing: { label: 'Đang pha chế', badge: 'bg-blue-500/15 text-blue-500 border-blue-500/30', next: 'ready' },
                    ready: { label: 'Sẵn sàng', badge: 'bg-teal-500/15 text-teal-500 border-teal-500/30', next: 'waiting_shipper' },
                    waiting_shipper: { label: 'Chờ Shipper', badge: 'bg-indigo-500/15 text-indigo-500 border-indigo-500/30', next: 'delivering' },
                    delivering: { label: 'Đang giao', badge: 'bg-violet-500/15 text-violet-500 border-violet-500/30', next: 'delivered' },
                    delivered: { label: 'Đã giao', badge: 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30', next: 'completed' },
                    completed: { label: 'Hoàn thành', badge: 'bg-emerald-600/20 text-emerald-500 border-emerald-600/30', next: null },
                    failed: { label: 'Giao thất bại', badge: 'bg-orange-500/15 text-orange-500 border-orange-500/30', next: null },
                    cancelled: { label: 'Đã hủy', badge: 'bg-rose-500/15 text-rose-500 border-rose-500/30', next: null },
                };
                const getLifecycleLabel = (s) => lifecycleMetaMap[s]?.label || 'Chờ xử lý';
                const getLifecycleBadgeClass = (s) => lifecycleMetaMap[s]?.badge || 'bg-stone-500/15 text-stone-500 border-stone-500/30';
                const getNextLifecycleStep = (o) => {
                    if (!o) return null;
                    if (o.lifecycle_status === 'ready' && o.order_type === 'pickup') return 'completed';
                    return lifecycleMetaMap[o.lifecycle_status]?.next || null;
                };
                const transitionOrderLifecycle = async (order, toStatus) => {
                    const res = await fetch(`/admin-api/orders/${order.id}/lifecycle`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ lifecycle_status: toStatus })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.message);
                        if (selectedOrder.value && selectedOrder.value.id === order.id && data.data) {
                            selectedOrder.value = data.data;
                        }
                        fetchOrders(); fetchStats();
                    } else {
                        showToast(data.message || 'Không thể chuyển trạng thái', 'error');
                    }
                };
                const cancelOrderWithReason = async (order) => {
                    const reason = prompt(`Nhập lý do hủy / từ chối đơn ${order.order_code}:`);
                    if (!reason || !reason.trim()) return;
                    const res = await fetch(`/admin-api/orders/${order.id}/lifecycle`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ lifecycle_status: 'cancelled', reason: reason.trim() })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.message);
                        showOrderModal.value = false;
                        fetchOrders(); fetchStats();
                    } else showToast(data.message || 'Hủy đơn thất bại', 'error');
                };
                const refundOrder = async (order) => {
                    const reason = prompt(`Nhập lý do hoàn tiền đơn ${order.order_code}:`);
                    if (!reason || !reason.trim()) return;
                    const res = await fetch(`/admin-api/orders/${order.id}/refund`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ reason: reason.trim() })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.message);
                        showOrderModal.value = false;
                        fetchOrders(); fetchStats();
                    } else showToast(data.message || 'Hoàn tiền thất bại', 'error');
                };

                const selectedPosProduct = computed(() => allProductsForPos.value.find(p => Number(p.id) === Number(posDraftItem.value.product_id)) || null);
                const isPosSelectedBakery = computed(() => {
                    const p = selectedPosProduct.value;
                    if (!p) return false;
                    if (p.option_config?.item_type === 'bakery') return true;
                    return detectCategoryKind(p.category_id) === 'bakery';
                });
                const posSugarOptions = computed(() => {
                    const opts = selectedPosProduct.value?.option_config?.sugar_options;
                    if (Array.isArray(opts) && opts.length > 0) return opts;
                    return isPosSelectedBakery.value ? ['Ít ngọt', 'Vừa phải', 'Nhiều ngọt'] : ['100%', '70%', '50%', '30%', '0%'];
                });
                const posIceOptions = computed(() => {
                    const opts = selectedPosProduct.value?.option_config?.ice_options;
                    if (Array.isArray(opts) && opts.length > 0) return opts;
                    return ['100%', '70%', '50%', '30%', '0%', 'Nóng'];
                });
                const posServingOptions = computed(() => {
                    const opts = selectedPosProduct.value?.option_config?.serving_options;
                    if (Array.isArray(opts) && opts.length > 0) return opts;
                    return ['Hâm nóng tại quầy', 'Để nguội nguyên hộp'];
                });
                const posAvailableToppings = computed(() => {
                    const p = selectedPosProduct.value;
                    if (!p) return [];
                    if (Array.isArray(p.allowed_toppings) && p.allowed_toppings.length > 0) return p.allowed_toppings;
                    return isPosSelectedBakery.value ? [] : allToppings.value;
                });
                const posDraftUnitPrice = computed(() => {
                    const prod = selectedPosProduct.value;
                    if (!prod) return 0;
                    const price = Number(prod.price || 0);
                    const sale = Number(prod.sale_price || 0);
                    const base = (sale > 0 && sale < price) ? sale : price;
                    const extra = isPosSelectedBakery.value ? 0 : (posDraftItem.value.size === 'L' ? Number(prod.size_up_price || 6000) : (posDraftItem.value.size === 'S' ? -4000 : 0));
                    const topTotal = (posDraftItem.value.toppings || []).reduce((s, t) => s + Number(t.price || 0), 0);
                    return Math.max(0, base + extra + topTotal);
                });
                const onPosProductChange = () => {
                    const cfg = selectedPosProduct.value?.option_config || {};
                    posDraftItem.value.toppings = [];
                    posDraftItem.value.sugar_level = cfg.default_sugar || posSugarOptions.value[0] || '50% (Vừa)';
                    posDraftItem.value.ice_level = isPosSelectedBakery.value
                        ? (cfg.default_serving || posServingOptions.value[0] || 'Để nguội nguyên hộp')
                        : (cfg.default_ice || posIceOptions.value[0] || '100% (Đá bình thường)');
                    posDraftItem.value.size = isPosSelectedBakery.value ? 'Standard' : 'M';
                };
                const togglePosTopping = (top) => {
                    const list = posDraftItem.value.toppings || [];
                    const idx = list.findIndex(t => t.id === top.id);
                    if (idx >= 0) {
                        list.splice(idx, 1);
                    } else {
                        const max = selectedPosProduct.value?.max_toppings ?? 5;
                        if (list.length >= max) return showToast(`Món này chỉ được chọn tối đa ${max} topping`, 'error');
                        list.push({ id: top.id, name: top.name, price: Number(top.price || 0) });
                    }
                    posDraftItem.value.toppings = list;
                };

                const openPosModal = () => {
                    posForm.value = {
                        store_id: allStores.value[0]?.id || '',
                        order_type: 'delivery',
                        receiver_name: 'Khách Đặt Giao Hàng',
                        phone: '0909123456',
                        address: posAddressPresets[0].addr,
                        customer_lat: posAddressPresets[0].lat,
                        customer_lng: posAddressPresets[0].lng,
                        auto_dispatch_now: true,
                        payment_method: 'cod',
                        voucher_code: '',
                        items: []
                    };
                    posDraftItem.value = {
                        product_id: allProductsForPos.value[0]?.id || '',
                        size: 'M',
                        sugar_level: '100%',
                        ice_level: '100%',
                        toppings: [],
                        quantity: 1
                    };
                    onPosProductChange();
                    showPosModal.value = true;
                };
                const applyPosPresetAddress = (idx) => {
                    if (idx === '' || idx === null || !posAddressPresets[idx]) return;
                    const p = posAddressPresets[idx];
                    posForm.value.address = p.addr;
                    posForm.value.customer_lat = p.lat;
                    posForm.value.customer_lng = p.lng;
                };
                const addPosItem = () => {
                    const prod = selectedPosProduct.value;
                    if (!prod) return showToast('Vui lòng chọn món', 'error');
                    const price = Number(prod.price || 0);
                    const sale = Number(prod.sale_price || 0);
                    const base = (sale > 0 && sale < price) ? sale : price;
                    const extra = isPosSelectedBakery.value ? 0 : (posDraftItem.value.size === 'L' ? Number(prod.size_up_price || 6000) : (posDraftItem.value.size === 'S' ? -4000 : 0));
                    const tops = (posDraftItem.value.toppings || []).map(t => ({ id: t.id, name: t.name, price: Number(t.price || 0) }));
                    const topTotal = tops.reduce((s, t) => s + t.price, 0);
                    posForm.value.items.push({
                        product_id: prod.id,
                        name: prod.name,
                        size: isPosSelectedBakery.value ? 'Standard' : posDraftItem.value.size,
                        sugar_level: posDraftItem.value.sugar_level,
                        ice_level: posDraftItem.value.ice_level,
                        toppings: tops,
                        quantity: Math.max(1, Number(posDraftItem.value.quantity || 1)),
                        unit_price: Math.max(0, base + extra + topTotal),
                    });
                };
                const posSubtotal = computed(() => posForm.value.items.reduce((sum, it) => sum + (it.unit_price * it.quantity), 0));
                const posEstimatedShipping = computed(() => {
                    if (posForm.value.order_type !== 'delivery' || posForm.value.items.length === 0) return 0;
                    if (posSubtotal.value >= 150000) return 0;
                    const st = allStores.value.find(s => Number(s.id) === Number(posForm.value.store_id));
                    if (!st?.latitude || !posForm.value.customer_lat) return 15000;
                    const toRad = (deg) => deg * Math.PI / 180;
                    const dLat = toRad(Number(posForm.value.customer_lat) - Number(st.latitude));
                    const dLng = toRad(Number(posForm.value.customer_lng) - Number(st.longitude));
                    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(Number(st.latitude))) * Math.cos(toRad(Number(posForm.value.customer_lat))) * Math.sin(dLng / 2) ** 2;
                    const km = 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return km <= 2 ? 15000 : 15000 + Math.ceil(km - 2) * 5000;
                });
                const submitPosOrder = async () => {
                    if (posForm.value.items.length === 0) return;
                    try {
                        saving.value = true;
                        const payload = { ...posForm.value, is_manual_pos: true };
                        const res = await fetch('/admin-api/orders', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (res.ok) {
                            showToast(data.message || 'Tạo đơn POS thành công!');
                            showPosModal.value = false;
                            fetchOrders(); fetchStats(); fetchDispatchBoard();
                        } else {
                            showToast(data.errors ? Object.values(data.errors).flat().join(', ') : (data.message || 'Lỗi tạo đơn POS'), 'error');
                        }
                    } finally { saving.value = false; }
                };

                // --- DISPATCH CENTER & LEAFLET REAL MAP ---
                const getTileUrl = (style) => style === 'dark'
                    ? 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'
                    : 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png';

                const initDispatchMap = () => {
                    if (typeof L === 'undefined') return;
                    const el = document.getElementById('dispatch-leaflet-map');
                    if (!el) return;
                    if (!dispatchMap) {
                        dispatchMap = L.map(el, { zoomControl: true }).setView([10.779, 106.704], 13);
                        dispatchTileLayer = L.tileLayer(getTileUrl(mapTileStyle.value), {
                            attribution: '&copy; OpenStreetMap & CARTO',
                            maxZoom: 19
                        }).addTo(dispatchMap);
                        dispatchLayerGroup = L.layerGroup().addTo(dispatchMap);
                        dispatchMapFitted = false;
                    } else {
                        setTimeout(() => dispatchMap.invalidateSize(), 120);
                    }
                    renderDispatchMap();
                };

                const toggleMapTileStyle = () => {
                    mapTileStyle.value = mapTileStyle.value === 'dark' ? 'street' : 'dark';
                    if (dispatchMap && dispatchTileLayer) {
                        dispatchMap.removeLayer(dispatchTileLayer);
                        dispatchTileLayer = L.tileLayer(getTileUrl(mapTileStyle.value), {
                            attribution: '&copy; OpenStreetMap & CARTO',
                            maxZoom: 19
                        }).addTo(dispatchMap);
                    }
                };

                const renderDispatchMap = () => {
                    if (!dispatchMap || !dispatchLayerGroup || typeof L === 'undefined') return;
                    dispatchLayerGroup.clearLayers();
                    const bounds = [];

                    // 1. Stores + Delivery Radius Circles
                    (allStores.value || []).forEach(st => {
                        const lat = parseFloat(st.latitude);
                        const lng = parseFloat(st.longitude);
                        if (!lat || !lng) return;
                        bounds.push([lat, lng]);
                        const radiusMeters = (parseFloat(st.delivery_radius_km) || 5) * 1000;
                        L.circle([lat, lng], {
                            radius: radiusMeters,
                            color: '#F59E0B',
                            weight: 1.5,
                            dashArray: '5, 6',
                            fillColor: '#F59E0B',
                            fillOpacity: 0.06
                        }).addTo(dispatchLayerGroup);

                        const storeIcon = L.divIcon({
                            className: 'custom-map-pin',
                            html: `<div style="width:34px;height:34px;border-radius:12px;background:linear-gradient(135deg,#F59E0B,#D97706);border:2px solid #fff;box-shadow:0 4px 12px rgba(245,158,11,0.5);display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;"><i class="fa-solid fa-mug-hot"></i></div>`,
                            iconSize: [34, 34],
                            iconAnchor: [17, 17]
                        });
                        L.marker([lat, lng], { icon: storeIcon })
                            .bindTooltip(st.name.replace('Brew Atelier ', ''), { direction: 'top', offset: [0, -14] })
                            .bindPopup(`<div style="font-family:Inter,sans-serif;min-width:190px;"><strong style="color:#D97706;">${st.name}</strong><div style="font-size:11px;margin-top:4px;">${st.address || ''}</div><div style="font-size:11px;margin-top:4px;font-weight:700;">Bán kính giao: ${st.delivery_radius_km || 5} km</div></div>`)
                            .addTo(dispatchLayerGroup);
                    });

                    // 2. Delivery Orders + Route Polylines
                    (dispatchData.value.orders || []).forEach(ord => {
                        const clat = parseFloat(ord.customer_lat);
                        const clng = parseFloat(ord.customer_lng);
                        if (!clat || !clng) return;
                        bounds.push([clat, clng]);

                        const ordIcon = L.divIcon({
                            className: 'custom-map-pin',
                            html: `<div style="width:26px;height:26px;border-radius:999px;background:#FB7185;border:2px solid #fff;box-shadow:0 3px 10px rgba(251,113,133,0.55);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;"><i class="fa-solid fa-location-dot"></i></div>`,
                            iconSize: [26, 26],
                            iconAnchor: [13, 13]
                        });
                        L.marker([clat, clng], { icon: ordIcon })
                            .bindTooltip(`${ord.order_code} • ${ord.receiver_name}`, { direction: 'top', offset: [0, -10] })
                            .bindPopup(`<div style="font-family:Inter,sans-serif;min-width:200px;"><strong style="color:#E11D48;">${ord.order_code}</strong><div style="font-size:12px;font-weight:700;">${ord.receiver_name} (${ord.phone})</div><div style="font-size:11px;color:#555;">${ord.address}</div><div style="font-size:11px;margin-top:4px;">Thu hộ: <strong>${formatVND(ord.total_amount)}</strong></div></div>`)
                            .addTo(dispatchLayerGroup);

                        // Route line from Store -> Shipper -> Customer
                        const routePts = [];
                        if (ord.store?.latitude && ord.store?.longitude) {
                            routePts.push([parseFloat(ord.store.latitude), parseFloat(ord.store.longitude)]);
                        }
                        if (ord.shipper?.current_lat && ord.shipper?.current_lng) {
                            routePts.push([parseFloat(ord.shipper.current_lat), parseFloat(ord.shipper.current_lng)]);
                        }
                        routePts.push([clat, clng]);
                        if (routePts.length >= 2) {
                            L.polyline(routePts, {
                                color: ord.shipper_id ? '#38BDF8' : '#FB7185',
                                weight: 2.5,
                                opacity: 0.75,
                                dashArray: '6, 6'
                            }).addTo(dispatchLayerGroup);
                        }
                    });

                    // 3. Shippers Live Positions
                    (dispatchData.value.shippers || []).forEach(sh => {
                        const slat = parseFloat(sh.current_lat);
                        const slng = parseFloat(sh.current_lng);
                        if (!slat || !slng) return;
                        bounds.push([slat, slng]);

                        const bg = sh.work_status === 'idle' ? '#10B981' : (sh.work_status === 'busy' ? '#0EA5E9' : '#71717A');
                        const shIcon = L.divIcon({
                            className: 'custom-map-pin',
                            html: `<div style="width:32px;height:32px;border-radius:999px;background:${bg};border:2.5px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;"><i class="fa-solid fa-motorcycle"></i></div>`,
                            iconSize: [32, 32],
                            iconAnchor: [16, 16]
                        });
                        L.marker([slat, slng], { icon: shIcon })
                            .bindTooltip(`${sh.user?.name || 'Shipper'} (${sh.active_orders_count || 0}/3)`, { direction: 'top', offset: [0, -14] })
                            .bindPopup(`<div style="font-family:Inter,sans-serif;min-width:190px;"><strong style="color:${bg};">${sh.user?.name || 'Shipper'}</strong><div style="font-size:11px;">${sh.user?.phone || ''} • ${sh.license_plate || ''}</div><div style="font-size:11px;margin-top:4px;">Trạng thái: <strong>${sh.work_status}</strong> • Đang giữ: <strong>${sh.active_orders_count || 0}/3</strong></div></div>`)
                            .addTo(dispatchLayerGroup);
                    });

                    if (!dispatchMapFitted && bounds.length > 0) {
                        dispatchMap.fitBounds(bounds, { padding: [36, 36], maxZoom: 14 });
                        dispatchMapFitted = true;
                    }
                };

                const fitDispatchMap = () => {
                    dispatchMapFitted = false;
                    renderDispatchMap();
                };

                const focusMapPoint = (lat, lng) => {
                    if (!dispatchMap || !lat || !lng) return;
                    dispatchMap.flyTo([parseFloat(lat), parseFloat(lng)], 15, { duration: 0.7 });
                };

                const fetchDispatchBoard = async () => {
                    try {
                        let url = '/api/dispatch/board';
                        if (dispatchStoreFilter.value) url += `?store_id=${dispatchStoreFilter.value}`;
                        const res = await fetch(url);
                        if (res.ok) {
                            dispatchData.value = await res.json();
                            if (activeTab.value === 'dispatch') {
                                Vue.nextTick(() => initDispatchMap());
                            }
                        }
                    } catch (e) { console.error(e); }
                };
                const runDispatchTick = async () => {
                    const res = await fetch('/api/dispatch/tick', { method: 'POST', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(`Đã xoay ${data.rotated_offers || 0} offer quá 60s, hủy ${data.cancelled_unpaid_online || 0} đơn online quá hạn.`);
                        fetchDispatchBoard(); fetchOrders();
                    }
                };
                const assignDispatch = async (orderId, mode) => {
                    const body = { mode };
                    if (mode === 'manual') {
                        const shipperId = manualAssignShipper.value[orderId];
                        if (!shipperId) return showToast('Vui lòng chọn shipper trước khi gán tay', 'error');
                        body.shipper_id = shipperId;
                    }
                    const res = await fetch(`/api/dispatch/${orderId}/assign`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(body)
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDispatchBoard(); fetchOrders(); }
                    else showToast(data.message || 'Điều phối thất bại', 'error');
                };
                const openReassignModal = (ord) => {
                    reassignForm.value = { order_id: ord.id, order_code: ord.order_code, shipper_id: '', reason: '' };
                    showReassignModal.value = true;
                };
                const submitReassign = async () => {
                    if (!reassignForm.value.shipper_id || !reassignForm.value.reason.trim()) {
                        return showToast('Vui lòng chọn shipper mới và nhập lý do đổi', 'error');
                    }
                    const res = await fetch(`/api/dispatch/${reassignForm.value.order_id}/reassign`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ shipper_id: reassignForm.value.shipper_id, reason: reassignForm.value.reason.trim() })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showReassignModal.value = false; fetchDispatchBoard(); fetchOrders(); }
                    else showToast(data.message || 'Đổi shipper thất bại', 'error');
                };
                const resolveDeliveryFailure = async (orderId, resolution) => {
                    const note = prompt(resolution === 'retry' ? 'Ghi chú điều phối giao lại:' : 'Lý do đóng & hủy đơn thất bại:');
                    if (note === null) return;
                    const res = await fetch(`/api/dispatch/${orderId}/resolve-failure`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ resolution, note })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDispatchBoard(); fetchOrders(); }
                    else showToast(data.message || 'Xử lý thất bại', 'error');
                };

                // --- COD SETTLEMENT ---
                const fetchCodSettlements = async () => {
                    let url = `/api/cod-settlements?page=${codMeta.value.current_page}&per_page=${codMeta.value.per_page}`;
                    if (codFilter.value.status !== 'all') url += `&status=${codFilter.value.status}`;
                    const res = await fetch(url);
                    if (res.ok) {
                        const json = await res.json();
                        codSummary.value = json.summary || codSummary.value;
                        codSettlements.value = json.data || [];
                        codMeta.value = extractMeta(json, codMeta.value.per_page);
                    }
                };
                const openCodConfirmModal = (cs) => {
                    codForm.value = { id: cs.id, shipper_name: cs.shipper?.user?.name || 'Shipper', balance_due: cs.balance_due, amount: cs.balance_due, note: '' };
                    showCodModal.value = true;
                };
                const confirmCodSettlement = async () => {
                    const res = await fetch(`/api/cod-settlements/${codForm.value.id}/confirm`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ amount: codForm.value.amount, note: codForm.value.note })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showCodModal.value = false; fetchCodSettlements(); }
                    else showToast(data.message || 'Đối soát thất bại', 'error');
                };

                // --- STAFF & SHIPPERS ---
                const fetchShippers = async () => {
                    let url = `/api/shippers?page=${shipperMeta.value.current_page}&per_page=${shipperMeta.value.per_page}`;
                    if (shipperStatusFilter.value !== 'all') url += `&work_status=${shipperStatusFilter.value}`;
                    if (shipperSearch.value) url += `&search=${encodeURIComponent(shipperSearch.value)}`;
                    const res = await fetch(url);
                    if (res.ok) {
                        const json = await res.json();
                        shippersList.value = json.data || [];
                        shipperMeta.value = extractMeta(json, shipperMeta.value.per_page);
                    }
                };
                const openShipperModal = () => {
                    isEditingShipper.value = false;
                    shipperForm.value = { id: null, name: '', phone: '', email: '', password: '', cccd: '', store_id: allStores.value[0]?.id || '', vehicle_type: 'Xe máy', license_plate: '', base_commission: 15000, work_status: 'idle' };
                    showShipperModal.value = true;
                };
                const editShipper = (sh) => {
                    isEditingShipper.value = true;
                    shipperForm.value = { id: sh.id, name: sh.user?.name || '', phone: sh.user?.phone || '', email: sh.user?.email || '', password: '', cccd: sh.cccd || '', store_id: sh.store_id || '', vehicle_type: sh.vehicle_type, license_plate: sh.license_plate, base_commission: sh.base_commission, work_status: sh.work_status };
                    showShipperModal.value = true;
                };
                const saveShipper = async () => {
                    const url = isEditingShipper.value ? `/api/shippers/${shipperForm.value.id}` : '/api/shippers';
                    const res = await fetch(url, {
                        method: isEditingShipper.value ? 'PUT' : 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(shipperForm.value)
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showShipperModal.value = false; fetchShippers(); }
                    else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                };
                const deleteShipper = async (sh) => {
                    if (!confirm(`Đưa Shipper "${sh.user?.name}" vào thùng rác?`)) return;
                    const res = await fetch(`/api/shippers/${sh.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã ẩn hồ sơ Shipper'); fetchShippers(); }
                };

                const fetchStaff = async () => {
                    const res = await fetch(`/api/staff?page=${staffMeta.value.current_page}&per_page=${staffMeta.value.per_page}`);
                    if (res.ok) {
                        const json = await res.json();
                        staffList.value = json.data || [];
                        staffMeta.value = extractMeta(json, staffMeta.value.per_page);
                    }
                };
                const openStaffModal = () => {
                    isEditingStaff.value = false;
                    staffForm.value = { id: null, name: '', phone: '', email: '', password: '', role: 'staff', store_id: allStores.value[0]?.id || '', position: 'Barista', salary: 8500000, status: 'active' };
                    showStaffModal.value = true;
                };
                const editStaff = (em) => {
                    isEditingStaff.value = true;
                    staffForm.value = { id: em.id, name: em.user?.name || '', phone: em.user?.phone || '', email: em.user?.email || '', password: '', role: em.user?.role || 'staff', store_id: em.store_id || '', position: em.position, salary: em.salary, status: em.status || 'active' };
                    showStaffModal.value = true;
                };
                const saveStaff = async () => {
                    const url = isEditingStaff.value ? `/api/staff/${staffForm.value.id}` : '/api/staff';
                    const res = await fetch(url, {
                        method: isEditingStaff.value ? 'PUT' : 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify(staffForm.value)
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showStaffModal.value = false; fetchStaff(); }
                    else showToast(data.errors ? Object.values(data.errors).flat().join(', ') : data.message, 'error');
                };
                const deleteStaff = async (em) => {
                    if (!confirm(`Xóa nhân viên "${em.user?.name}"?`)) return;
                    const res = await fetch(`/api/staff/${em.id}`, { method: 'DELETE', headers: { 'Accept': 'application/json' } });
                    if (res.ok) { showToast('Đã ẩn nhân viên'); fetchStaff(); }
                };

                // --- CUSTOMERS & LOYALTY ---
                const fetchCustomers = async () => {
                    let url = `/api/customers?page=${customerMeta.value.current_page}&per_page=${customerMeta.value.per_page}`;
                    if (customerTierFilter.value !== 'all') url += `&tier=${customerTierFilter.value}`;
                    if (customerSearch.value) url += `&search=${encodeURIComponent(customerSearch.value)}`;
                    const res = await fetch(url);
                    if (res.ok) {
                        const json = await res.json();
                        customersList.value = json.data || [];
                        customerMeta.value = extractMeta(json, customerMeta.value.per_page);
                    }
                };
                const openAdjustPointsModal = (c) => {
                    adjustPointsForm.value = { id: c.id, name: c.name, current_points: c.loyalty_points || 0, points_change: 10, reason: '' };
                    showAdjustPointsModal.value = true;
                };
                const submitAdjustPoints = async () => {
                    if (!adjustPointsForm.value.reason.trim()) return showToast('Vui lòng nhập lý do điều chỉnh điểm', 'error');
                    const res = await fetch(`/api/customers/${adjustPointsForm.value.id}/adjust-points`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ points_change: adjustPointsForm.value.points_change, reason: adjustPointsForm.value.reason.trim() })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showAdjustPointsModal.value = false; fetchCustomers(); }
                    else showToast(data.message || 'Điều chỉnh điểm thất bại', 'error');
                };
                const viewCustomerHistory = async (c) => {
                    const res = await fetch(`/api/customers/${c.id}`);
                    if (res.ok) {
                        selectedCustomerDetail.value = (await res.json()).data;
                        showCustomerHistoryModal.value = true;
                    }
                };

                // --- REPORTS ---
                const fetchReports = async () => {
                    let url = `/api/reports/overview?date_from=${reportFilter.value.date_from}&date_to=${reportFilter.value.date_to}`;
                    if (reportFilter.value.store_id) url += `&store_id=${reportFilter.value.store_id}`;
                    const res = await fetch(url);
                    if (res.ok) reportData.value = await res.json();
                };

                // --- SETTINGS, AUDIT LOGS & LOGIN HISTORIES ---
                const fetchSettings = async () => {
                    const res = await fetch('/api/settings');
                    if (res.ok) systemSettings.value = (await res.json()).data || [];
                };
                const saveSettings = async () => {
                    const res = await fetch('/api/settings', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ settings: systemSettings.value })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); systemSettings.value = data.data || systemSettings.value; }
                    else showToast(data.message || 'Lưu cấu hình thất bại', 'error');
                };
                const fetchAuditLogs = async () => {
                    const res = await fetch(`/api/audit-logs?page=${auditMeta.value.current_page}&per_page=${auditMeta.value.per_page}`);
                    if (res.ok) {
                        const json = await res.json();
                        auditLogs.value = json.data || [];
                        auditMeta.value = extractMeta(json, auditMeta.value.per_page);
                    }
                };
                const fetchLoginHistories = async () => {
                    const res = await fetch(`/api/auth/login-histories?page=${loginMeta.value.current_page}&per_page=${loginMeta.value.per_page}`);
                    if (res.ok) {
                        const json = await res.json();
                        loginHistories.value = json.data || [];
                        loginMeta.value = extractMeta(json, loginMeta.value.per_page);
                    }
                };

                // Tab Switcher
                const switchTab = (tab) => {
                    activeTab.value = tab;
                    sidebarOpen.value = false;
                    window.history.pushState({}, '', `/admin/${tab}`);
                    if (tab === 'dispatch') Vue.nextTick(() => { initDispatchMap(); fetchDispatchBoard(); });
                    if (tab === 'cod') fetchCodSettlements();
                    if (tab === 'staff') { fetchShippers(); fetchStaff(); }
                    if (tab === 'customers') fetchCustomers();
                    if (tab === 'reports') fetchReports();
                    if (tab === 'settings') fetchSettings();
                };

                const refreshCurrentTab = async () => {
                    loading.value = true;
                    await Promise.all([
                        fetchStats(), fetchAllDropdowns(), fetchProducts(),
                        fetchToppings(), fetchVouchers(), fetchCategories(),
                        fetchBrands(), fetchOrders(), fetchStores(),
                        fetchBanners(), fetchReviews(), fetchUsers(),
                        fetchDispatchBoard(), fetchCodSettlements(),
                        fetchShippers(), fetchStaff(), fetchCustomers(),
                        fetchReports(), fetchSettings()
                    ]);
                    loading.value = false;
                    showToast('Đã đồng bộ dữ liệu toàn hệ thống');
                };

                onMounted(() => {
                    refreshCurrentTab();
                    setInterval(() => {
                        if (activeTab.value === 'dispatch') fetchDispatchBoard();
                        if (activeTab.value === 'orders') fetchOrders();
                    }, 5000);

                    // Event-Delegated 3D Tilt + Glare with requestAnimationFrame (60 FPS even across tab switches)
                    let rafId = null;
                    document.addEventListener('mousemove', (e) => {
                        const container = e.target.closest('.tilt-card-container');
                        if (!container) return;
                        const card = container.querySelector('.tilt-card');
                        const glare = container.querySelector('.glare-effect');
                        if (!card) return;

                        if (rafId) cancelAnimationFrame(rafId);
                        rafId = requestAnimationFrame(() => {
                            const rect = container.getBoundingClientRect();
                            const x = e.clientX - rect.left;
                            const y = e.clientY - rect.top;
                            const rotateX = ((y - rect.height / 2) / (rect.height / 2)) * -10;
                            const rotateY = ((x - rect.width / 2) / (rect.width / 2)) * 10;
                            card.style.transform = `rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02, 1.02, 1.02)`;
                            if (glare) {
                                glare.style.opacity = '1';
                                glare.style.background = `radial-gradient(circle at ${x}px ${y}px, rgba(245, 158, 11, 0.22) 0%, transparent 62%)`;
                            }
                        });
                    });

                    document.addEventListener('mouseout', (e) => {
                        const container = e.target.closest('.tilt-card-container');
                        if (!container || container.contains(e.relatedTarget)) return;
                        const card = container.querySelector('.tilt-card');
                        const glare = container.querySelector('.glare-effect');
                        if (card) card.style.transform = 'rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
                        if (glare) glare.style.opacity = '0';
                    });
                });

                return {
                    isDark, toggleTheme,
                    activeTab, activeTabTitle, sidebarOpen, loading, saving,
                    loadingProducts, loadingToppings, loadingVouchers, loadingCategories,
                    loadingBrands, loadingOrders, loadingUsers, loadingStores, loadingBanners, loadingReviews,
                    stats, recentOrders, revenue7Days, topProducts, hoveredDay,
                    revenueChartPoints, revenueLinePath, revenueAreaPath, donutSegments, donutLegend,
                    // Lists & Metas
                    products, productMeta, productTrashMode,
                    toppings, toppingMeta,
                    vouchers, voucherMeta,
                    categories, allCategories, categoryMeta, categoryTrashMode,
                    brands, allBrands, brandMeta, brandTrashMode,
                    orders, orderMeta,
                    users, userMeta, userTrashMode, userRoleFilter,
                    stores, storeMeta, storeTrashMode,
                    banners, bannerMeta,
                    reviews, reviewMeta,
                    // Filters & Shared Lists
                    allStores, allToppings, allProductsForPos, orderViewMode,
                    productFilter, categorySearch, brandSearch, toppingSearch, toppingCategoryFilter, voucherSearch,
                    orderFilter, userSearch, storeSearch, bannerSearch, reviewFilter,
                    orderStatusFilters, lifecycleFilterPills, kanbanColumns,
                    // Pagination Helper
                    getPageNumbers,
                    // Product
                    showProductModal, isEditingProduct, productForm, productImageFile, productImagePreview, productFileInput,
                    selectedProductKind, productSizeLPreview, productSelectedToppingsTotal, toggleOptionValue, applyCategoryOptionDefaults, clearCategoryOptions, onProductCategoryChange,
                    onProductImageChange: prodImg.onChange, clearProductImage: prodImg.clear,
                    openProductModal, editProduct, saveProduct, deleteProduct, restoreProduct, forceDeleteProduct, generateProductSlug,
                    // Category
                    showCategoryModal, isEditingCategory, categoryForm, categoryImageFile, categoryImagePreview, categoryFileInput,
                    onCategoryImageChange: catImg.onChange, clearCategoryImage: catImg.clear,
                    openCategoryModal, editCategory, saveCategory, deleteCategory, restoreCategory, forceDeleteCategory, generateCategorySlug,
                    // Brand
                    showBrandModal, isEditingBrand, brandForm, brandImageFile, brandImagePreview, brandFileInput,
                    onBrandImageChange: brdImg.onChange, clearBrandImage: brdImg.clear,
                    openBrandModal, editBrand, saveBrand, deleteBrand, restoreBrand, forceDeleteBrand, generateBrandSlug,
                    // Topping
                    showToppingModal, isEditingTopping, toppingForm, toppingImageFile, toppingImagePreview, toppingFileInput,
                    onToppingImageChange: topImg.onChange, clearToppingImage: topImg.clear,
                    openToppingModal, editTopping, saveTopping, deleteTopping,
                    // Voucher
                    showVoucherModal, isEditingVoucher, voucherForm, openVoucherModal, editVoucher, saveVoucher, deleteVoucher,
                    // Store
                    showStoreModal, isEditingStore, storeForm, storeImageFile, storeImagePreview, storeFileInput,
                    onStoreImageChange: strImg.onChange, clearStoreImage: strImg.clear,
                    openStoreModal, editStore, saveStore, deleteStore, restoreStore, forceDeleteStore,
                    // Banner
                    showBannerModal, isEditingBanner, bannerForm, bannerImageFile, bannerImagePreview, bannerFileInput,
                    onBannerImageChange: bnrImg.onChange, clearBannerImage: bnrImg.clear,
                    openBannerModal, editBanner, saveBanner, deleteBanner,
                    // Review
                    toggleReviewStatus, deleteReview,
                    // User
                    showUserModal, userForm, openUserModal, saveUser, toggleUserLock, deleteUser, restoreUser, forceDeleteUser,
                    // Order & POS
                    showOrderModal, selectedOrder, viewOrderDetail, changeOrderStatus, deleteOrder, printOrderReceipt,
                    getLifecycleLabel, getLifecycleBadgeClass, getNextLifecycleStep, transitionOrderLifecycle, cancelOrderWithReason, refundOrder,
                    showPosModal, posForm, posDraftItem, posSubtotal, posEstimatedShipping, posAddressPresets, applyPosPresetAddress, openPosModal, addPosItem, submitPosOrder,
                    selectedPosProduct, isPosSelectedBakery, posSugarOptions, posIceOptions, posServingOptions, posAvailableToppings, posDraftUnitPrice, onPosProductChange, togglePosTopping,
                    // Dispatch
                    dispatchData, dispatchStoreFilter, manualAssignShipper, showReassignModal, reassignForm, mapTileStyle,
                    fetchDispatchBoard, runDispatchTick, assignDispatch, openReassignModal, submitReassign, resolveDeliveryFailure,
                    initDispatchMap, toggleMapTileStyle, fitDispatchMap, focusMapPoint,
                    // COD
                    codSummary, codSettlements, codMeta, codFilter, showCodModal, codForm,
                    fetchCodSettlements, openCodConfirmModal, confirmCodSettlement,
                    // Staff & Shippers
                    staffSubTab, shippersList, shipperMeta, shipperSearch, shipperStatusFilter, showShipperModal, isEditingShipper, shipperForm,
                    fetchShippers, openShipperModal, editShipper, saveShipper, deleteShipper, debounceSearchShippers,
                    staffList, staffMeta, showStaffModal, isEditingStaff, staffForm,
                    fetchStaff, openStaffModal, editStaff, saveStaff, deleteStaff,
                    // Customers
                    customersList, customerMeta, customerSearch, customerTierFilter, showAdjustPointsModal, adjustPointsForm,
                    showCustomerHistoryModal, selectedCustomerDetail,
                    fetchCustomers, debounceSearchCustomers, openAdjustPointsModal, submitAdjustPoints, viewCustomerHistory,
                    // Reports
                    reportFilter, reportData, fetchReports,
                    // Settings & Audit & Logins
                    settingsSubTab, systemSettings, auditLogs, auditMeta, loginHistories, loginMeta,
                    fetchSettings, saveSettings, fetchAuditLogs, fetchLoginHistories,
                    // Helpers & Fetchers
                    toast, formatVND, formatDate, getStatusText, getStatusBadgeClass, getStatusSelectClass,
                    fetchProducts, fetchToppings, fetchVouchers, fetchCategories, fetchBrands, fetchOrders, fetchUsers, fetchStores, fetchBanners, fetchReviews,
                    debounceSearchProducts, debounceSearchToppings, debounceSearchVouchers, debounceSearchCategories, debounceSearchBrands,
                    debounceSearchOrders, debounceSearchUsers, debounceSearchStores, debounceSearchBanners, debounceSearchReviews,
                    refreshCurrentTab, switchTab,
                };
            }
        }).mount('#app');
    </script>
</body>
</html>
