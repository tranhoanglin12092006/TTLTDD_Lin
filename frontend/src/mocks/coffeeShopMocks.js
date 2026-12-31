// Dữ liệu giả lập cục bộ cho các tính năng chưa có endpoint backend riêng

export const MOCK_ONBOARDING_SLIDES = [
  {
    id: 'slide-1',
    title: 'Hương vị rang xay nguyên bản',
    subtitle: 'Chọn nhanh Cà phê muối, Cold Brew ủ lạnh, Trà sữa thủ công pha mới mỗi ly.',
    tag: 'Thủ công mỗi ngày',
    accent: '#6F4E37',
  },
  {
    id: 'slide-2',
    title: 'Tùy biến ly nước đúng gu',
    subtitle: 'Tùy chỉnh Size S/M/L, % đường, % đá, tối đa 5 loại topping & ghi chú cho Barista.',
    tag: 'Cá nhân hóa 100%',
    accent: '#C68B59',
  },
  {
    id: 'slide-3',
    title: 'Giao nhanh & tích điểm đổi quà',
    subtitle: 'Theo dõi tiến trình pha chế theo thời gian thực, nhận ưu đãi theo hạng Đồng/Bạc/Vàng.',
    tag: 'Đồng bộ 3 vai trò',
    accent: '#7BA05B',
  },
];

export const MOCK_LOYALTY_REWARDS = [
  {
    id: 'rw-1',
    title: 'Giảm 15.000đ đơn từ 60.000đ',
    pointsCost: 120,
    code: 'BREW15K',
    tag: 'Phổ biến',
  },
  {
    id: 'rw-2',
    title: 'Miễn phí 1 phần Topping bất kỳ',
    pointsCost: 80,
    code: 'FREETOPPING',
    tag: 'Tiết kiệm',
  },
  {
    id: 'rw-3',
    title: 'Nâng Size M lên L miễn phí',
    pointsCost: 100,
    code: 'FREEUPSIZE',
    tag: 'Thành viên Bạc+',
  },
];

export const MOCK_INGREDIENTS_INVENTORY = [
  { id: 'ing-1', name: 'Hạt Cà phê Arabica Cầu Đất', unit: 'kg', stock: 18.5, minThreshold: 5 },
  { id: 'ing-2', name: 'Trân châu đường đen', unit: 'kg', stock: 3.2, minThreshold: 5 },
  { id: 'ing-3', name: 'Bột Matcha Uji Nhật Bản', unit: 'hộp', stock: 2.0, minThreshold: 4 },
  { id: 'ing-4', name: 'Sữa tươi thanh trùng', unit: 'lít', stock: 24.0, minThreshold: 10 },
  { id: 'ing-5', name: 'Kem Cheese Whipping', unit: 'hộp', stock: 4.0, minThreshold: 6 },
];

export const MOCK_PEAK_HOURS = [
  { hour: '08:00', orders: 18 },
  { hour: '10:00', orders: 26 },
  { hour: '12:00', orders: 34 },
  { hour: '14:00', orders: 22 },
  { hour: '16:00', orders: 31 },
  { hour: '19:00', orders: 28 },
];

export const MOCK_PAYMENT_QR = {
  bankName: 'Vietcombank · Brew Atelier',
  accountNumber: '1029384756',
  accountName: 'BREW ATELIER COFFEE CO',
  notePrefix: 'THANHTOAN',
};

export const MOCK_ADMIN_REVIEWS = [
  {
    id: 'rev-1',
    customer: 'Nguyễn Hoàng Nam',
    product: 'Cà Phê Muối Cốm Cổ Truyền',
    rating: 5,
    comment: 'Kem muối béo thơm, giao nhanh còn nguyên đá.',
    createdAt: 'Hôm nay, 10:15',
  },
  {
    id: 'rev-2',
    customer: 'Lê Minh Anh',
    product: 'Trà Sữa Ô Long Nướng Khói',
    rating: 5,
    comment: 'Vị trà đậm, trân châu mềm dẻo rất vừa miệng.',
    createdAt: 'Hôm nay, 09:40',
  },
  {
    id: 'rev-3',
    customer: 'Trần Quốc Bảo',
    product: 'Trà Đào Cam Sả Tươi',
    rating: 4,
    comment: 'Đào giòn ngọt, đóng gói cẩn thận.',
    createdAt: 'Hôm qua, 16:20',
  },
];

export const MOCK_BANNERS = [
  { id: 'bn-1', title: 'Ưu đãi hôm nay giảm 30%', active: true },
  { id: 'bn-2', title: 'Freeship đơn từ 150.000đ', active: true },
  { id: 'bn-3', title: 'Combo Sáng Cà Phê + Croissant', active: false },
];
