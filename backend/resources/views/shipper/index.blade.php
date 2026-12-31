<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Brew Atelier Shipper — Ứng Dụng Giao Hàng Thời Gian Thực</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        [v-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen flex justify-center">
    <div id="shipper-app" v-cloak class="w-full max-w-[480px] min-h-screen bg-zinc-900 border-x border-zinc-800/80 flex flex-col relative shadow-2xl">

        <!-- TOAST -->
        <transition name="fade">
            <div v-if="toast.show"
                 :class="toast.type === 'error' ? 'bg-rose-600' : (toast.type === 'warn' ? 'bg-amber-600' : 'bg-emerald-600')"
                 class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-[90%] max-w-[430px] px-4 py-3 rounded-2xl text-white text-xs font-bold shadow-2xl flex items-center space-x-2.5">
                <i :class="toast.type === 'error' ? 'fa-solid fa-circle-xmark' : 'fa-solid fa-circle-check'" class="text-base"></i>
                <span class="flex-1">@{{ toast.message }}</span>
            </div>
        </transition>

        <!-- SCREEN 1: LOGIN -->
        <div v-if="!token" class="flex-1 flex flex-col justify-center p-6 space-y-6">
            <div class="text-center space-y-3">
                <div class="w-16 h-16 mx-auto rounded-3xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center shadow-xl shadow-amber-500/20">
                    <i class="fa-solid fa-motorcycle text-2xl text-white"></i>
                </div>
                <h1 class="text-2xl font-extrabold tracking-tight text-white">Brew Atelier <span class="text-amber-500">Shipper</span></h1>
                <p class="text-xs text-zinc-400">Đăng nhập bằng SĐT hoặc Email tài xế để nhận đơn giao</p>
            </div>

            <form @submit.prevent="login" class="space-y-4 bg-zinc-950/60 p-5 rounded-3xl border border-zinc-800">
                <div>
                    <label class="block text-xs font-bold text-zinc-300 mb-1.5">Số điện thoại / Email</label>
                    <input v-model="loginForm.identifier" type="text" required placeholder="0931000001 hoặc shipper1@gmail.com"
                           class="w-full px-4 py-3 rounded-2xl bg-zinc-900 border border-zinc-700 text-sm text-white outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-zinc-300 mb-1.5">Mật khẩu</label>
                    <input v-model="loginForm.password" type="password" required placeholder="••••••"
                           class="w-full px-4 py-3 rounded-2xl bg-zinc-900 border border-zinc-700 text-sm text-white outline-none focus:border-amber-500">
                </div>
                <button type="submit" :disabled="loading"
                        class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-400 hover:to-orange-500 text-white font-extrabold text-sm shadow-lg shadow-amber-500/25 cursor-pointer disabled:opacity-50">
                    @{{ loading ? 'Đang đăng nhập...' : 'Đăng Nhập Tài Xế' }}
                </button>
            </form>

            <!-- Demo Quick Login -->
            <div class="p-4 rounded-2xl bg-zinc-800/40 border border-zinc-800 space-y-2">
                <div class="text-[11px] font-bold uppercase text-amber-400">Tài khoản Shipper Demo (Mật khẩu: 123456)</div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="fillDemo('shipper1@gmail.com')" class="px-3 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs font-semibold text-left cursor-pointer">
                        <div class="text-white font-bold">Shipper Quận 1</div>
                        <div class="text-[10px] text-zinc-400 font-mono">0931000001</div>
                    </button>
                    <button type="button" @click="fillDemo('shipper3@gmail.com')" class="px-3 py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs font-semibold text-left cursor-pointer">
                        <div class="text-white font-bold">Shipper Thủ Đức</div>
                        <div class="text-[10px] text-zinc-400 font-mono">0931000003</div>
                    </button>
                </div>
            </div>
        </div>

        <!-- SCREEN 2: AUTHENTICATED SHIPPER APP -->
        <template v-else>
            <!-- TOP BAR -->
            <header class="sticky top-0 z-30 bg-zinc-950/95 backdrop-blur-xl border-b border-zinc-800 px-4 py-3 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center font-extrabold text-white text-sm">
                        <i class="fa-solid fa-helmet-safety"></i>
                    </div>
                    <div>
                        <div class="text-sm font-extrabold text-white leading-tight">@{{ shipper?.user?.name || 'Shipper' }}</div>
                        <div class="text-[11px] text-zinc-400 font-mono">@{{ shipper?.license_plate }} • @{{ shipper?.store?.name?.replace('Brew Atelier ', '') }}</div>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <button @click="soundEnabled = !soundEnabled" :title="soundEnabled ? 'Tắt âm báo' : 'Bật âm báo'"
                            :class="soundEnabled ? 'bg-amber-500/15 text-amber-400' : 'bg-zinc-800 text-zinc-500'"
                            class="w-9 h-9 rounded-xl flex items-center justify-center cursor-pointer">
                        <i :class="soundEnabled ? 'fa-solid fa-volume-high' : 'fa-solid fa-volume-xmark'" class="text-xs"></i>
                    </button>
                    <button @click="toggleWorkStatus()"
                            :class="shipper?.work_status === 'offline' ? 'bg-zinc-800 text-zinc-400 border-zinc-700' : 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'"
                            class="px-3 py-1.5 rounded-xl border text-xs font-extrabold flex items-center space-x-1.5 cursor-pointer">
                        <span :class="shipper?.work_status === 'offline' ? 'bg-zinc-500' : 'bg-emerald-400 animate-pulse'" class="w-2 h-2 rounded-full"></span>
                        <span>@{{ shipper?.work_status === 'offline' ? 'Nghỉ ca' : (shipper?.work_status === 'busy' ? 'Đang giao' : 'Sẵn sàng') }}</span>
                    </button>
                </div>
            </header>

            <!-- MAIN CONTENT -->
            <main class="flex-1 overflow-y-auto p-4 pb-24 space-y-4">

                <!-- TAB: HOME / ACTIVE & OFFERS -->
                <div v-if="tab === 'home'" class="space-y-4">
                    <!-- Quick KPIs -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-2xl bg-zinc-950 border border-zinc-800">
                            <span class="text-[11px] text-zinc-400 font-semibold">Thu nhập hôm nay</span>
                            <div class="text-lg font-extrabold font-mono text-emerald-400 mt-0.5">@{{ formatVND(todayEarning) }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-zinc-950 border border-zinc-800">
                            <span class="text-[11px] text-zinc-400 font-semibold">COD giữ hôm nay</span>
                            <div class="text-lg font-extrabold font-mono text-amber-400 mt-0.5">@{{ formatVND(todayCod) }}</div>
                        </div>
                    </div>

                    <!-- Auto GPS Status Bar -->
                    <div class="px-3.5 py-2.5 rounded-2xl bg-zinc-800/50 border border-zinc-800 flex items-center justify-between text-xs">
                        <div class="flex items-center space-x-2 text-zinc-300">
                            <i :class="autoGps ? 'text-emerald-400 animate-pulse' : 'text-zinc-500'" class="fa-solid fa-location-crosshairs"></i>
                            <div>
                                <div class="font-mono text-[11px]">@{{ Number(shipper?.current_lat || 10.7769).toFixed(4) }}, @{{ Number(shipper?.current_lng || 106.7009).toFixed(4) }}</div>
                                <div class="text-[10px] text-zinc-500">@{{ autoGps ? 'GPS tự động đồng bộ mỗi 8s' : 'GPS tự động đang tắt' }}</div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1.5">
                            <button @click="autoGps = !autoGps"
                                    :class="autoGps ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-zinc-800 text-zinc-400 border-zinc-700'"
                                    class="px-2.5 py-1 rounded-lg border font-bold text-[10px] cursor-pointer">
                                @{{ autoGps ? 'Auto ON' : 'Auto OFF' }}
                            </button>
                            <button @click="sendGpsPing(true)" class="px-2.5 py-1 bg-sky-500/15 text-sky-400 rounded-lg font-bold text-[10px] cursor-pointer">
                                Ping GPS
                            </button>
                        </div>
                    </div>

                    <!-- NEW OFFER ALERTS (LIVE 60s COUNTDOWN) -->
                    <div v-for="offer in offers" :key="offer.id"
                         class="p-4 rounded-3xl bg-gradient-to-br from-amber-600/20 to-orange-900/20 border-2 border-amber-500 shadow-xl space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-full bg-amber-500 text-zinc-950 text-[10px] font-extrabold uppercase animate-pulse">
                                <i class="fa-solid fa-bell mr-1"></i> Đơn mới gần bạn!
                            </span>
                            <span class="font-mono text-sm font-extrabold" :class="getCountdown(offer.expires_at) <= 15 ? 'text-rose-400 animate-pulse' : 'text-amber-400'">
                                <i class="fa-regular fa-clock mr-1"></i>@{{ getCountdown(offer.expires_at) }}s
                            </span>
                        </div>
                        <div>
                            <div class="text-sm font-extrabold text-white">@{{ offer.order?.store?.name }}</div>
                            <div class="text-xs text-zinc-300 mt-0.5"><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i>@{{ offer.order?.address }}</div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 p-2.5 rounded-2xl bg-zinc-950/70 text-center text-xs">
                            <div>
                                <div class="text-[10px] text-zinc-400">Khoảng cách</div>
                                <div class="font-mono font-bold text-white">@{{ offer.order?.delivery_distance_km || 2 }} km</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-zinc-400">Thu hộ COD</div>
                                <div class="font-mono font-bold text-amber-400">@{{ offer.order?.payment_method === 'cod' ? formatVND(offer.order?.total_amount) : '0 đ' }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-zinc-400">Thù lao</div>
                                <div class="font-mono font-bold text-emerald-400">+@{{ formatVND(offer.order?.shipper_earning || 15000) }}</div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <button @click="openRejectModal(offer)" class="py-3 rounded-2xl bg-zinc-800 hover:bg-rose-600/20 text-rose-400 font-bold text-xs cursor-pointer">
                                Từ chối
                            </button>
                            <button @click="acceptOffer(offer)" class="py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-extrabold text-xs shadow-lg cursor-pointer">
                                NHẬN ĐƠN NGAY
                            </button>
                        </div>
                    </div>

                    <!-- POOL ĐƠN SẴN SÀNG CỦA CHI NHÁNH (CHƯA CÓ SHIPPER) -->
                    <div v-if="poolOrders.length > 0" class="space-y-2.5">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-amber-400 flex items-center space-x-1.5">
                            <i class="fa-solid fa-bolt"></i>
                            <span>Đơn Sẵn Sàng Tại Chi Nhánh (@{{ poolOrders.length }})</span>
                        </h3>
                        <div v-for="po in poolOrders" :key="'pool-'+po.id" class="p-3.5 rounded-2xl bg-zinc-950 border border-amber-500/40 space-y-2">
                            <div class="flex justify-between items-center text-xs">
                                <span class="font-mono font-extrabold text-amber-400">@{{ po.order_code }}</span>
                                <span class="font-mono font-bold text-emerald-400">+@{{ formatVND(po.shipper_earning || 15000) }}</span>
                            </div>
                            <div class="text-xs text-zinc-300"><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i>@{{ po.address }}</div>
                            <div class="flex justify-between items-center pt-1">
                                <span class="text-[11px] text-zinc-400">@{{ po.payment_method === 'cod' ? ('Thu COD: ' + formatVND(po.total_amount)) : 'Đã thanh toán' }}</span>
                                <button @click="claimPoolOrder(po)" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-zinc-950 text-xs font-extrabold cursor-pointer">
                                    Nhận đơn này
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- ACTIVE DELIVERIES (MAX 3) -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-zinc-400">
                                Đơn đang phụ trách (@{{ activeOrders.length }}/@{{ maxConcurrent }}) • Tự động cập nhật 4s
                            </h3>
                            <button @click="fetchDashboard()" class="text-xs text-amber-400 font-bold cursor-pointer"><i class="fa-solid fa-rotate mr-1"></i>Làm mới</button>
                        </div>

                        <div v-if="activeOrders.length === 0 && offers.length === 0 && poolOrders.length === 0" class="p-8 rounded-3xl bg-zinc-950/60 border border-zinc-800 text-center space-y-2">
                            <i class="fa-solid fa-mug-hot text-3xl text-zinc-600"></i>
                            <div class="text-sm font-bold text-zinc-400">Hiện chưa có đơn cần giao</div>
                            <div class="text-xs text-zinc-500">Giữ trạng thái "Sẵn sàng" để hệ thống tự động phát đơn mới.</div>
                        </div>

                        <div v-for="ord in activeOrders" :key="ord.id" class="p-4 rounded-3xl bg-zinc-950 border border-zinc-800 space-y-3 shadow-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="font-mono font-extrabold text-amber-400 text-sm">@{{ ord.order_code }}</span>
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase"
                                          :class="ord.lifecycle_status === 'waiting_shipper' ? 'bg-indigo-500/20 text-indigo-400' : 'bg-sky-500/20 text-sky-400'">
                                        @{{ ord.lifecycle_status === 'waiting_shipper' ? 'Đến quán lấy hàng' : 'Đang đi giao' }}
                                    </span>
                                    <div class="text-xs font-bold text-white mt-1 flex items-center space-x-2">
                                        <span>@{{ ord.receiver_name }} • @{{ showFullPhone[ord.id] ? ord.phone : maskPhone(ord.phone) }}</span>
                                        <button @click="showFullPhone[ord.id] = !showFullPhone[ord.id]" class="text-[10px] text-amber-400 underline cursor-pointer">
                                            @{{ showFullPhone[ord.id] ? 'Ẩn' : 'Hiện SĐT' }}
                                        </button>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono font-extrabold text-sm text-amber-400">@{{ formatVND(ord.total_amount) }}</div>
                                    <div class="text-[10px] uppercase font-bold" :class="ord.payment_method === 'cod' ? 'text-rose-400' : 'text-emerald-400'">
                                        @{{ ord.payment_method === 'cod' ? 'THU COD' : 'ĐÃ THANH TOÁN' }}
                                    </div>
                                </div>
                            </div>

                            <!-- Store & Customer Addresses -->
                            <div class="p-3 rounded-2xl bg-zinc-900/90 border border-zinc-800/80 space-y-1.5 text-xs">
                                <div><span class="text-amber-400 font-bold">Lấy tại:</span> @{{ ord.store?.name }} (@{{ ord.store?.address }})</div>
                                <div><span class="text-rose-400 font-bold">Giao tới:</span> @{{ ord.address }}</div>
                                <div v-if="ord.note" class="text-sky-300 italic"><i class="fa-regular fa-note-sticky mr-1"></i>Ghi chú: @{{ ord.note }}</div>
                            </div>

                            <!-- Items checklist -->
                            <div class="space-y-1 text-xs text-zinc-300">
                                <div class="text-[11px] font-bold text-zinc-500 uppercase">Đối chiếu số món (@{{ ord.order_details?.length || 0 }})</div>
                                <div v-for="it in ord.order_details" :key="it.id" class="border-b border-zinc-800/60 pb-1 last:border-0">
                                    <div class="flex justify-between">
                                        <span class="font-semibold">@{{ it.quantity }}x @{{ it.product?.name }} (Size @{{ it.size }})</span>
                                        <span class="text-zinc-500">@{{ it.sugar_level }} / @{{ it.ice_level }}</span>
                                    </div>
                                    <div v-if="it.toppings?.length" class="text-[10px] text-purple-400">
                                        Topping: <span v-for="t in it.toppings" :key="t.name" class="mr-1">+@{{ t.name }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Call, SMS & Map -->
                            <div class="grid grid-cols-3 gap-2">
                                <a :href="'tel:' + ord.phone" class="py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-center text-xs font-bold text-white">
                                    <i class="fa-solid fa-phone text-emerald-400 mr-1"></i>Gọi
                                </a>
                                <a :href="'sms:' + ord.phone" class="py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-center text-xs font-bold text-white">
                                    <i class="fa-solid fa-comment-sms text-amber-400 mr-1"></i>Nhắn tin
                                </a>
                                <a :href="mapsUrl(ord)" target="_blank" class="py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-center text-xs font-bold text-white">
                                    <i class="fa-solid fa-diamond-turn-right text-sky-400 mr-1"></i>Chỉ đường
                                </a>
                            </div>

                            <!-- Step Action Buttons -->
                            <div class="pt-1 flex gap-2">
                                <button v-if="ord.lifecycle_status === 'waiting_shipper'" @click="markPickedUp(ord)"
                                        class="flex-1 py-3 rounded-2xl bg-sky-500 hover:bg-sky-400 text-zinc-950 font-extrabold text-xs cursor-pointer">
                                    <i class="fa-solid fa-box-open mr-1"></i> Đã Lấy Đủ Món & Bắt Đầu Giao
                                </button>
                                <template v-if="ord.lifecycle_status === 'delivering'">
                                    <button @click="openFailModal(ord)" class="px-4 py-3 rounded-2xl bg-rose-500/15 hover:bg-rose-500/30 text-rose-400 font-bold text-xs cursor-pointer">
                                        Thất bại
                                    </button>
                                    <button @click="openCompleteModal(ord)" class="flex-1 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-extrabold text-xs cursor-pointer">
                                        <i class="fa-solid fa-check-double mr-1"></i> Giao Thành Công
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB: MY ORDERS HISTORY -->
                <div v-if="tab === 'orders'" class="space-y-4">
                    <div class="flex gap-2">
                        <button @click="ordersGroup = 'active'; fetchMyOrders()" :class="ordersGroup === 'active' ? 'bg-amber-500 text-zinc-950' : 'bg-zinc-800 text-zinc-300'" class="flex-1 py-2 rounded-xl text-xs font-bold cursor-pointer">Đang giao</button>
                        <button @click="ordersGroup = 'done'; fetchMyOrders()" :class="ordersGroup === 'done' ? 'bg-amber-500 text-zinc-950' : 'bg-zinc-800 text-zinc-300'" class="flex-1 py-2 rounded-xl text-xs font-bold cursor-pointer">Đã giao</button>
                        <button @click="ordersGroup = 'failed'; fetchMyOrders()" :class="ordersGroup === 'failed' ? 'bg-amber-500 text-zinc-950' : 'bg-zinc-800 text-zinc-300'" class="flex-1 py-2 rounded-xl text-xs font-bold cursor-pointer">Hủy / Lỗi</button>
                    </div>
                    <div v-for="o in myOrders" :key="o.id" class="p-4 rounded-2xl bg-zinc-950 border border-zinc-800 space-y-1.5 text-xs">
                        <div class="flex justify-between font-bold">
                            <span class="font-mono text-amber-400">@{{ o.order_code }}</span>
                            <span class="font-mono text-emerald-400">+@{{ formatVND(o.shipper_earning) }}</span>
                        </div>
                        <div class="text-zinc-300">@{{ o.receiver_name }} — @{{ o.address }}</div>
                        <div class="flex justify-between text-[11px] text-zinc-500">
                            <span class="uppercase font-semibold">@{{ o.lifecycle_status }}</span>
                            <span>Tổng đơn: @{{ formatVND(o.total_amount) }}</span>
                        </div>
                    </div>
                    <div v-if="myOrders.length === 0" class="py-12 text-center text-xs text-zinc-500">Không có đơn hàng nào trong mục này.</div>
                </div>

                <!-- TAB: EARNINGS & COD -->
                <div v-if="tab === 'wallet'" class="space-y-4">
                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 text-center">
                            <div class="text-[10px] text-zinc-400">Hôm nay</div>
                            <div class="font-mono font-extrabold text-emerald-400 text-xs mt-1">@{{ formatVND(earningsData.summary?.today) }}</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 text-center">
                            <div class="text-[10px] text-zinc-400">Tuần này</div>
                            <div class="font-mono font-extrabold text-amber-400 text-xs mt-1">@{{ formatVND(earningsData.summary?.week) }}</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 text-center">
                            <div class="text-[10px] text-zinc-400">Tháng này</div>
                            <div class="font-mono font-extrabold text-sky-400 text-xs mt-1">@{{ formatVND(earningsData.summary?.month) }}</div>
                        </div>
                    </div>

                    <!-- COD Balance -->
                    <div class="p-4 rounded-3xl bg-rose-500/10 border border-rose-500/30 space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-rose-400">Tiền COD Cần Nộp Về Quán</span>
                            <span class="font-mono font-extrabold text-lg text-rose-400">@{{ formatVND(codData.summary?.total_balance_due) }}</span>
                        </div>
                        <div class="flex justify-between text-[11px] text-zinc-400">
                            <span>Đã thu: @{{ formatVND(codData.summary?.total_collected) }}</span>
                            <span>Đã nộp: @{{ formatVND(codData.summary?.total_settled) }}</span>
                        </div>
                    </div>

                    <!-- Lịch sử đối soát COD -->
                    <div class="space-y-2" v-if="codData.data?.length">
                        <h4 class="text-xs font-extrabold uppercase text-zinc-400">Lịch sử đối soát COD</h4>
                        <div v-for="cs in codData.data" :key="cs.id" class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-mono font-bold text-white">@{{ cs.settlement_date?.substring(0, 10) }}</div>
                                <div class="text-[10px] text-zinc-500">Thu: @{{ formatVND(cs.total_cod_collected) }} • Đã nộp: @{{ formatVND(cs.total_settled) }}</div>
                            </div>
                            <span :class="cs.status === 'settled' ? 'text-emerald-400' : 'text-rose-400'" class="font-mono font-bold">
                                @{{ cs.status === 'settled' ? 'Đã tất toán' : ('Nợ ' + formatVND(cs.balance_due)) }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold uppercase text-zinc-400">Lịch sử thu nhập từng đơn</h4>
                        <div v-for="e in earningsData.data" :key="e.id" class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-mono font-bold text-white">@{{ e.order?.order_code || ('Đơn #' + e.order_id) }}</div>
                                <div class="text-[10px] text-zinc-500">Cơ bản @{{ formatVND(e.base_fee) }} + Km @{{ formatVND(e.distance_bonus) }}</div>
                            </div>
                            <span class="font-mono font-extrabold text-emerald-400">+@{{ formatVND(e.total_earning) }}</span>
                        </div>
                    </div>
                </div>

                <!-- TAB: ACCOUNT, PROFILE EDIT, PASSWORD, REVIEWS & NOTIFICATIONS -->
                <div v-if="tab === 'account'" class="space-y-4">
                    <div class="p-4 rounded-3xl bg-zinc-950 border border-zinc-800 space-y-2 text-xs">
                        <div class="flex justify-between"><span class="text-zinc-400">Họ tên:</span><strong>@{{ shipper?.user?.name }}</strong></div>
                        <div class="flex justify-between"><span class="text-zinc-400">SĐT:</span><strong class="font-mono">@{{ shipper?.user?.phone }}</strong></div>
                        <div class="flex justify-between"><span class="text-zinc-400">Phương tiện:</span><strong>@{{ shipper?.vehicle_type }} (@{{ shipper?.license_plate }})</strong></div>
                        <div class="flex justify-between"><span class="text-zinc-400">Đánh giá TB:</span><strong class="text-amber-400">@{{ shipper?.rating_avg }} ★ (@{{ shipper?.total_deliveries }} đơn)</strong></div>
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <button @click="openProfileModal()" class="py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs font-bold text-amber-400 cursor-pointer">
                                <i class="fa-solid fa-user-pen mr-1"></i> Sửa hồ sơ
                            </button>
                            <button @click="showPasswordModal = true" class="py-2 rounded-xl bg-zinc-800 hover:bg-zinc-700 text-xs font-bold text-sky-400 cursor-pointer">
                                <i class="fa-solid fa-key mr-1"></i> Đổi mật khẩu
                            </button>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold uppercase text-zinc-400">Thông báo từ hệ thống</h4>
                        <div v-for="n in notifications" :key="n.id" class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 text-xs space-y-1">
                            <div class="font-bold text-amber-400">@{{ n.title }}</div>
                            <div class="text-zinc-300">@{{ n.body }}</div>
                        </div>
                        <div v-if="notifications.length === 0" class="text-xs text-zinc-500">Chưa có thông báo mới.</div>
                    </div>

                    <!-- Reviews -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold uppercase text-zinc-400">Đánh giá từ khách hàng</h4>
                        <div v-for="rv in shipperReviews" :key="rv.id" class="p-3 rounded-2xl bg-zinc-950 border border-zinc-800 text-xs space-y-1">
                            <div class="flex justify-between"><strong class="text-white">@{{ rv.user?.name }}</strong><span class="text-amber-400">@{{ rv.rating }} ★</span></div>
                            <div class="text-zinc-400">@{{ rv.comment }}</div>
                        </div>
                        <div v-if="shipperReviews.length === 0" class="text-xs text-zinc-500">Chưa có đánh giá nào.</div>
                    </div>

                    <button @click="logout" class="w-full py-3 rounded-2xl bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white font-bold text-xs cursor-pointer transition">
                        <i class="fa-solid fa-right-from-bracket mr-1.5"></i> Đăng Xuất Tài Khoản
                    </button>
                </div>
            </main>

            <!-- BOTTOM NAVIGATION -->
            <nav class="fixed bottom-0 w-full max-w-[480px] bg-zinc-950/95 backdrop-blur-xl border-t border-zinc-800 grid grid-cols-4 py-2 z-30">
                <button @click="tab = 'home'; fetchDashboard()" :class="tab === 'home' ? 'text-amber-400' : 'text-zinc-500'" class="flex flex-col items-center space-y-1 cursor-pointer relative">
                    <i class="fa-solid fa-motorcycle text-base"></i>
                    <span class="text-[10px] font-bold">Nhận đơn</span>
                    <span v-if="offers.length > 0" class="absolute top-0 right-5 w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                </button>
                <button @click="tab = 'orders'; fetchMyOrders()" :class="tab === 'orders' ? 'text-amber-400' : 'text-zinc-500'" class="flex flex-col items-center space-y-1 cursor-pointer">
                    <i class="fa-solid fa-box text-base"></i>
                    <span class="text-[10px] font-bold">Đơn của tôi</span>
                </button>
                <button @click="tab = 'wallet'; fetchWallet()" :class="tab === 'wallet' ? 'text-amber-400' : 'text-zinc-500'" class="flex flex-col items-center space-y-1 cursor-pointer">
                    <i class="fa-solid fa-wallet text-base"></i>
                    <span class="text-[10px] font-bold">Thu nhập & COD</span>
                </button>
                <button @click="tab = 'account'; fetchAccountExtras()" :class="tab === 'account' ? 'text-amber-400' : 'text-zinc-500'" class="flex flex-col items-center space-y-1 cursor-pointer relative">
                    <i class="fa-solid fa-user text-base"></i>
                    <span class="text-[10px] font-bold">Tài khoản</span>
                    <span v-if="unreadCount > 0" class="absolute top-0 right-6 w-2 h-2 rounded-full bg-rose-500"></span>
                </button>
            </nav>

            <!-- MODAL REJECT OFFER -->
            <div v-if="showRejectModal && rejectTargetOffer" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-4">
                <div class="w-full max-w-[440px] rounded-3xl bg-zinc-900 border border-zinc-800 p-5 space-y-4">
                    <h3 class="text-base font-extrabold text-rose-400">Từ chối đơn @{{ rejectTargetOffer.order?.order_code }}</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" v-for="r in ['Đang kẹt xe / mưa lớn', 'Xe đang gặp sự cố', 'Khoảng cách quá xa', 'Đang bận việc cá nhân']" :key="r"
                                @click="rejectReason = r"
                                :class="rejectReason === r ? 'bg-amber-500 text-zinc-950 font-bold' : 'bg-zinc-800 text-zinc-300'"
                                class="px-3 py-2 rounded-xl text-[11px] text-left cursor-pointer">@{{ r }}</button>
                    </div>
                    <input v-model="rejectReason" type="text" placeholder="Hoặc nhập lý do khác..." class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    <div class="flex gap-2">
                        <button @click="showRejectModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-800 text-xs font-bold cursor-pointer">Đóng</button>
                        <button @click="confirmRejectOffer()" class="flex-1 py-2.5 rounded-xl bg-rose-600 text-white text-xs font-extrabold cursor-pointer">Xác nhận từ chối</button>
                    </div>
                </div>
            </div>

            <!-- MODAL COMPLETE DELIVERY -->
            <div v-if="showCompleteModal && actionOrder" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-4">
                <div class="w-full max-w-[440px] rounded-3xl bg-zinc-900 border border-zinc-800 p-5 space-y-4">
                    <h3 class="text-base font-extrabold text-white">Xác nhận giao thành công @{{ actionOrder.order_code }}</h3>
                    <div v-if="actionOrder.payment_method === 'cod'" class="p-3 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-400">Đã thu tiền mặt COD (@{{ formatVND(actionOrder.total_amount) }})?</span>
                        <input v-model="completeForm.cod_collected" type="checkbox" class="w-5 h-5 accent-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Mã xác nhận giao hàng / OTP (nếu khách có)</label>
                        <input v-model="completeForm.delivery_otp" type="text" placeholder="Ví dụ: 4829..." class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1.5">Ảnh bằng chứng giao hàng (tùy chọn)</label>
                        <input type="file" accept="image/*" @change="e => completeForm.proof_image = e.target.files[0]" class="w-full text-xs text-zinc-300">
                    </div>
                    <div class="flex gap-2">
                        <button @click="showCompleteModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-800 text-xs font-bold cursor-pointer">Hủy</button>
                        <button @click="submitCompleteDelivery()" class="flex-1 py-2.5 rounded-xl bg-emerald-500 text-zinc-950 text-xs font-extrabold cursor-pointer">Hoàn Tất Giao</button>
                    </div>
                </div>
            </div>

            <!-- MODAL REPORT FAILURE -->
            <div v-if="showFailModal && actionOrder" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-4">
                <div class="w-full max-w-[440px] rounded-3xl bg-zinc-900 border border-zinc-800 p-5 space-y-4">
                    <h3 class="text-base font-extrabold text-rose-400">Báo cáo giao thất bại @{{ actionOrder.order_code }}</h3>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Lý do thất bại *</label>
                        <select v-model="failForm.reason_code" class="w-full px-3 py-2.5 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                            <option value="unreachable">Không liên lạc được khách hàng</option>
                            <option value="customer_refused">Khách hàng từ chối nhận đơn</option>
                            <option value="wrong_address">Sai địa chỉ / Không tìm thấy nhà</option>
                            <option value="other">Lý do khác</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Ghi chú chi tiết</label>
                        <textarea v-model="failForm.note" rows="2" placeholder="Đã gọi 3 cuộc không nghe máy..." class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Ảnh bằng chứng (tùy chọn)</label>
                        <input type="file" accept="image/*" @change="e => failForm.evidence_image = e.target.files[0]" class="w-full text-xs text-zinc-300">
                    </div>
                    <div class="flex gap-2">
                        <button @click="showFailModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-800 text-xs font-bold cursor-pointer">Đóng</button>
                        <button @click="submitFailDelivery()" class="flex-1 py-2.5 rounded-xl bg-rose-600 text-white text-xs font-extrabold cursor-pointer">Gửi Báo Cáo</button>
                    </div>
                </div>
            </div>

            <!-- MODAL EDIT PROFILE -->
            <div v-if="showProfileModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-4">
                <form @submit.prevent="submitProfile" class="w-full max-w-[440px] rounded-3xl bg-zinc-900 border border-zinc-800 p-5 space-y-3">
                    <h3 class="text-base font-extrabold text-white">Cập nhật hồ sơ Shipper</h3>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Họ tên *</label>
                        <input v-model="profileForm.name" type="text" required class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Số điện thoại</label>
                        <input v-model="profileForm.phone" type="text" class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Địa chỉ liên hệ</label>
                        <input v-model="profileForm.address" type="text" class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="showProfileModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-800 text-xs font-bold cursor-pointer">Hủy</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-amber-500 text-zinc-950 text-xs font-extrabold cursor-pointer">Lưu hồ sơ</button>
                    </div>
                </form>
            </div>

            <!-- MODAL CHANGE PASSWORD -->
            <div v-if="showPasswordModal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-4">
                <form @submit.prevent="submitChangePassword" class="w-full max-w-[440px] rounded-3xl bg-zinc-900 border border-zinc-800 p-5 space-y-3">
                    <h3 class="text-base font-extrabold text-white">Đổi mật khẩu tài khoản</h3>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Mật khẩu hiện tại *</label>
                        <input v-model="passwordForm.current_password" type="password" required class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
                        <input v-model="passwordForm.new_password" type="password" required minlength="6" class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-400 mb-1">Xác nhận mật khẩu mới *</label>
                        <input v-model="passwordForm.new_password_confirmation" type="password" required minlength="6" class="w-full px-3 py-2 rounded-xl bg-zinc-800 border border-zinc-700 text-xs text-white">
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="button" @click="showPasswordModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-800 text-xs font-bold cursor-pointer">Hủy</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-sky-500 text-zinc-950 text-xs font-extrabold cursor-pointer">Đổi mật khẩu</button>
                    </div>
                </form>
            </div>
        </template>
    </div>

    <script>
        const { createApp, ref, onMounted } = Vue;
        createApp({
            setup() {
                const token = ref(localStorage.getItem('shipper_token') || '');
                const tab = ref('home');
                const loading = ref(false);
                const soundEnabled = ref(true);
                const autoGps = ref(true);
                const nowTs = ref(Date.now());
                const showFullPhone = ref({});
                const loginForm = ref({ identifier: '', password: '' });

                const shipper = ref(null);
                const offers = ref([]);
                const poolOrders = ref([]);
                const activeOrders = ref([]);
                const todayEarning = ref(0);
                const todayCod = ref(0);
                const maxConcurrent = ref(3);
                const unreadCount = ref(0);

                const ordersGroup = ref('active');
                const myOrders = ref([]);
                const earningsData = ref({ summary: {}, data: [] });
                const codData = ref({ summary: {}, data: [] });
                const notifications = ref([]);
                const shipperReviews = ref([]);

                const showCompleteModal = ref(false);
                const showFailModal = ref(false);
                const showRejectModal = ref(false);
                const rejectTargetOffer = ref(null);
                const rejectReason = ref('Đang kẹt xe / mưa lớn');
                const actionOrder = ref(null);
                const completeForm = ref({ cod_collected: true, delivery_otp: '', proof_image: null });
                const failForm = ref({ reason_code: 'unreachable', note: '', evidence_image: null });

                const showProfileModal = ref(false);
                const profileForm = ref({ name: '', phone: '', address: '' });
                const showPasswordModal = ref(false);
                const passwordForm = ref({ current_password: '', new_password: '', new_password_confirmation: '' });

                const toast = ref({ show: false, message: '', type: 'success' });
                const showToast = (message, type = 'success') => {
                    toast.value = { show: true, message, type };
                    setTimeout(() => toast.value.show = false, 3200);
                };

                const playChime = () => {
                    if (!soundEnabled.value) return;
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, ctx.currentTime);
                        gain.gain.setValueAtTime(0.15, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + 0.35);
                    } catch (e) {}
                };

                const authHeaders = () => ({
                    'Authorization': 'Bearer ' + token.value,
                    'Accept': 'application/json'
                });

                const apiFetch = async (url, options = {}) => {
                    const res = await fetch(url, {
                        ...options,
                        headers: { ...authHeaders(), ...(options.headers || {}) }
                    });
                    if (res.status === 401) {
                        token.value = '';
                        localStorage.removeItem('shipper_token');
                    }
                    return res;
                };

                const formatVND = (v) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(v || 0);
                const maskPhone = (p) => p && p.length >= 7 ? p.slice(0, 4) + '***' + p.slice(-3) : (p || '');
                const mapsUrl = (ord) => ord.customer_lat && ord.customer_lng
                    ? `https://www.google.com/maps/dir/?api=1&destination=${ord.customer_lat},${ord.customer_lng}`
                    : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(ord.address || '')}`;
                const getCountdown = (expiresAt) => {
                    if (!expiresAt) return 60;
                    return Math.max(0, Math.floor((new Date(expiresAt).getTime() - nowTs.value) / 1000));
                };

                const fillDemo = (email) => {
                    loginForm.value.identifier = email;
                    loginForm.value.password = '123456';
                };

                const login = async () => {
                    loading.value = true;
                    try {
                        const res = await fetch('/api/auth/login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(loginForm.value)
                        });
                        const data = await res.json();
                        if (res.ok && data.access_token) {
                            if (data.user?.role !== 'shipper' && data.user?.role !== 'admin') {
                                return showToast('Tài khoản này không có quyền Shipper', 'error');
                            }
                            token.value = data.access_token;
                            localStorage.setItem('shipper_token', token.value);
                            showToast('Đăng nhập thành công!');
                            fetchDashboard();
                        } else {
                            showToast(data.message || 'Đăng nhập thất bại', 'error');
                        }
                    } finally { loading.value = false; }
                };

                const logout = async () => {
                    await apiFetch('/api/auth/logout', { method: 'POST' });
                    token.value = '';
                    localStorage.removeItem('shipper_token');
                };

                let lastOfferIds = new Set();
                const fetchDashboard = async () => {
                    if (!token.value) return;
                    const res = await apiFetch('/api/shipper/dashboard');
                    if (res.ok) {
                        const d = await res.json();
                        shipper.value = d.shipper;
                        offers.value = d.offers || [];
                        poolOrders.value = d.pool_orders || [];
                        activeOrders.value = d.active_orders || [];
                        todayEarning.value = d.today_earning || 0;
                        todayCod.value = d.today_cod_collected || 0;
                        maxConcurrent.value = d.max_concurrent_orders || 3;
                        unreadCount.value = d.unread_notifications || 0;

                        const hasNew = offers.value.some(o => !lastOfferIds.has(o.id));
                        if (hasNew) playChime();
                        lastOfferIds = new Set(offers.value.map(o => o.id));
                    }
                };

                const toggleWorkStatus = async () => {
                    const next = shipper.value?.work_status === 'offline' ? 'idle' : 'offline';
                    const res = await apiFetch('/api/shipper/work-status', {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ work_status: next })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDashboard(); }
                    else showToast(data.message || 'Không thể đổi trạng thái', 'error');
                };

                const postCoordinates = async (lat, lng, manual = false) => {
                    const res = await apiFetch('/api/shipper/location', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ latitude: lat, longitude: lng })
                    });
                    if (res.ok) {
                        if (shipper.value) {
                            shipper.value.current_lat = lat;
                            shipper.value.current_lng = lng;
                        }
                        if (manual) showToast('Đã cập nhật tọa độ GPS lên bản đồ Admin');
                    }
                };

                const sendGpsPing = async (manual = false) => {
                    if (!token.value) return;
                    if (!manual && shipper.value?.work_status === 'offline') return;
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            (pos) => postCoordinates(pos.coords.latitude, pos.coords.longitude, manual),
                            () => {
                                const baseLat = parseFloat(shipper.value?.current_lat || 10.7769);
                                const baseLng = parseFloat(shipper.value?.current_lng || 106.7009);
                                postCoordinates(baseLat + (Math.random() - 0.5) * 0.0012, baseLng + (Math.random() - 0.5) * 0.0012, manual);
                            },
                            { timeout: 3000 }
                        );
                    } else {
                        const baseLat = parseFloat(shipper.value?.current_lat || 10.7769);
                        const baseLng = parseFloat(shipper.value?.current_lng || 106.7009);
                        postCoordinates(baseLat + (Math.random() - 0.5) * 0.0012, baseLng + (Math.random() - 0.5) * 0.0012, manual);
                    }
                };

                const acceptOffer = async (offer) => {
                    const res = await apiFetch(`/api/shipper/assignments/${offer.id}/accept`, { method: 'POST' });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDashboard(); }
                    else showToast(data.message || 'Không thể nhận đơn', 'error');
                };

                const claimPoolOrder = async (po) => {
                    const res = await apiFetch(`/api/shipper/orders/${po.id}/claim`, { method: 'POST' });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDashboard(); }
                    else showToast(data.message || 'Không thể nhận đơn', 'error');
                };

                const openRejectModal = (offer) => {
                    rejectTargetOffer.value = offer;
                    rejectReason.value = 'Đang kẹt xe / mưa lớn';
                    showRejectModal.value = true;
                };
                const confirmRejectOffer = async () => {
                    if (!rejectTargetOffer.value) return;
                    const res = await apiFetch(`/api/shipper/assignments/${rejectTargetOffer.value.id}/reject`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ reason: rejectReason.value || 'Shipper đang bận' })
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.warning || data.message, data.warning ? 'warn' : 'success');
                        showRejectModal.value = false;
                        fetchDashboard();
                    }
                };

                const markPickedUp = async (ord) => {
                    const res = await apiFetch(`/api/shipper/orders/${ord.id}/progress`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ step: 'picked_up' })
                    });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); fetchDashboard(); }
                    else showToast(data.message, 'error');
                };

                const openCompleteModal = (ord) => {
                    actionOrder.value = ord;
                    completeForm.value = { cod_collected: true, delivery_otp: '', proof_image: null };
                    showCompleteModal.value = true;
                };
                const submitCompleteDelivery = async () => {
                    const fd = new FormData();
                    fd.append('_method', 'PATCH');
                    fd.append('step', 'delivered');
                    fd.append('cod_collected', completeForm.value.cod_collected ? '1' : '0');
                    if (completeForm.value.delivery_otp) fd.append('delivery_otp', completeForm.value.delivery_otp);
                    if (completeForm.value.proof_image) fd.append('proof_image', completeForm.value.proof_image);
                    const res = await apiFetch(`/api/shipper/orders/${actionOrder.value.id}/progress`, { method: 'POST', body: fd });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message); showCompleteModal.value = false; fetchDashboard(); }
                    else showToast(data.message, 'error');
                };

                const openFailModal = (ord) => {
                    actionOrder.value = ord;
                    failForm.value = { reason_code: 'unreachable', note: '', evidence_image: null };
                    showFailModal.value = true;
                };
                const submitFailDelivery = async () => {
                    const fd = new FormData();
                    fd.append('reason_code', failForm.value.reason_code);
                    fd.append('note', failForm.value.note || '');
                    if (failForm.value.evidence_image) fd.append('evidence_image', failForm.value.evidence_image);
                    const res = await apiFetch(`/api/shipper/orders/${actionOrder.value.id}/fail`, { method: 'POST', body: fd });
                    const data = await res.json();
                    if (res.ok) { showToast(data.message, 'warn'); showFailModal.value = false; fetchDashboard(); }
                    else showToast(data.message, 'error');
                };

                const fetchMyOrders = async () => {
                    const res = await apiFetch(`/api/shipper/orders?group=${ordersGroup.value}`);
                    if (res.ok) myOrders.value = (await res.json()).data || [];
                };
                const fetchWallet = async () => {
                    const [eRes, cRes] = await Promise.all([apiFetch('/api/shipper/earnings'), apiFetch('/api/shipper/cod')]);
                    if (eRes.ok) earningsData.value = await eRes.json();
                    if (cRes.ok) codData.value = await cRes.json();
                };
                const fetchAccountExtras = async () => {
                    const [nRes, rRes] = await Promise.all([apiFetch('/api/shipper/notifications?mark_read=1'), apiFetch('/api/shipper/reviews')]);
                    if (nRes.ok) { notifications.value = (await nRes.json()).data || []; unreadCount.value = 0; }
                    if (rRes.ok) shipperReviews.value = (await rRes.json()).data || [];
                };

                const openProfileModal = () => {
                    profileForm.value = {
                        name: shipper.value?.user?.name || '',
                        phone: shipper.value?.user?.phone || '',
                        address: shipper.value?.user?.address || '',
                    };
                    showProfileModal.value = true;
                };
                const submitProfile = async () => {
                    const res = await apiFetch('/api/profile', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(profileForm.value)
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.message || 'Cập nhật hồ sơ thành công');
                        showProfileModal.value = false;
                        fetchDashboard();
                    } else showToast(data.message || 'Cập nhật thất bại', 'error');
                };

                const submitChangePassword = async () => {
                    const res = await apiFetch('/api/auth/change-password', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(passwordForm.value)
                    });
                    const data = await res.json();
                    if (res.ok) {
                        showToast(data.message || 'Đổi mật khẩu thành công');
                        showPasswordModal.value = false;
                        passwordForm.value = { current_password: '', new_password: '', new_password_confirmation: '' };
                    } else {
                        showToast(data.errors ? Object.values(data.errors).flat().join(', ') : (data.message || 'Đổi mật khẩu thất bại'), 'error');
                    }
                };

                onMounted(() => {
                    if (token.value) fetchDashboard();

                    // Live 1s countdown clock for 60s offers
                    setInterval(() => {
                        nowTs.value = Date.now();
                    }, 1000);

                    // Auto-refresh active screen every 4s (home) / 8s (other tabs)
                    setInterval(() => {
                        if (!token.value) return;
                        if (tab.value === 'home') fetchDashboard();
                        else if (tab.value === 'orders') fetchMyOrders();
                        else if (tab.value === 'wallet') fetchWallet();
                    }, 4000);

                    // Auto GPS sync every 8s when online
                    setInterval(() => {
                        if (token.value && autoGps.value) sendGpsPing(false);
                    }, 8000);

                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden && token.value) fetchDashboard();
                    });
                });

                return {
                    token, tab, loading, soundEnabled, autoGps, showFullPhone, loginForm, toast,
                    shipper, offers, poolOrders, activeOrders, todayEarning, todayCod, maxConcurrent, unreadCount,
                    ordersGroup, myOrders, earningsData, codData, notifications, shipperReviews,
                    showCompleteModal, showFailModal, showRejectModal, rejectTargetOffer, rejectReason, actionOrder, completeForm, failForm,
                    showProfileModal, profileForm, showPasswordModal, passwordForm,
                    formatVND, maskPhone, mapsUrl, getCountdown,
                    fillDemo, login, logout, fetchDashboard, toggleWorkStatus, sendGpsPing,
                    acceptOffer, claimPoolOrder, openRejectModal, confirmRejectOffer, markPickedUp,
                    openCompleteModal, submitCompleteDelivery, openFailModal, submitFailDelivery,
                    fetchMyOrders, fetchWallet, fetchAccountExtras,
                    openProfileModal, submitProfile, submitChangePassword,
                };
            }
        }).mount('#shipper-app');
    </script>
</body>
</html>
