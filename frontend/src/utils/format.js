/**
 * Định dạng tiền tệ VNĐ
 */
export const formatVND = (amount) => {
  const num = Number(amount || 0);
  return `${num.toLocaleString('vi-VN')} đ`;
};

/**
 * Định dạng ngày giờ tiếng Việt
 */
export const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  if (Number.isNaN(d.getTime())) return '';
  return `${d.toLocaleDateString('vi-VN')} ${d.toLocaleTimeString('vi-VN', {
    hour: '2-digit',
    minute: '2-digit',
  })}`;
};

/**
 * Nhãn & màu trạng thái vòng đời đơn hàng
 */
export const getOrderStatusInfo = (lifecycleStatus) => {
  const map = {
    pending: { label: 'Chờ xác nhận', color: '#D97706', bg: '#FEF3C7' },
    confirmed: { label: 'Đã xác nhận', color: '#0284C7', bg: '#E0F2FE' },
    preparing: { label: 'Đang pha chế', color: '#2563EB', bg: '#DBEAFE' },
    ready: { label: 'Chờ giao', color: '#0D9488', bg: '#CCFBF1' },
    waiting_shipper: { label: 'Chờ giao', color: '#4F46E5', bg: '#E0E7FF' },
    delivering: { label: 'Đang giao', color: '#7C3AED', bg: '#EDE9FE' },
    delivered: { label: 'Đã giao', color: '#059669', bg: '#D1FAE5' },
    completed: { label: 'Hoàn thành', color: '#047857', bg: '#A7F3D0' },
    failed: { label: 'Giao thất bại', color: '#EA580C', bg: '#FFEDD5' },
    cancelled: { label: 'Đã hủy', color: '#E11D48', bg: '#FFE4E6' },
  };
  return map[lifecycleStatus] || { label: 'Đang xử lý', color: '#57534E', bg: '#F5F5F4' };
};

/**
 * Chọn icon MaterialCommunityIcons & nền trong suốt tinh tế cho từng danh mục
 */
export const getCategoryIcon = (cat) => {
  const key = `${cat?.slug || ''} ${cat?.name || ''}`.toLowerCase();
  if (key.includes('cold-brew') || key.includes('ủ lạnh')) {
    return { icon: 'glass-cocktail', color: '#0369A1', bg: 'rgba(14, 165, 233, 0.12)', border: 'rgba(14, 165, 233, 0.25)' };
  }
  if (key.includes('kem-cheese') || key.includes('macchiato')) {
    return { icon: 'cup-water', color: '#9333EA', bg: 'rgba(168, 85, 247, 0.12)', border: 'rgba(168, 85, 247, 0.25)' };
  }
  if (key.includes('croissant') || key.includes('nướng')) {
    return { icon: 'croissant', color: '#C2410C', bg: 'rgba(234, 88, 12, 0.12)', border: 'rgba(234, 88, 12, 0.25)' };
  }
  if (key.includes('combo')) {
    return { icon: 'food', color: '#047857', bg: 'rgba(16, 185, 129, 0.12)', border: 'rgba(16, 185, 129, 0.25)' };
  }
  if (key.includes('ca-phe') || key.includes('cà phê') || key.includes('coffee')) {
    return { icon: 'coffee', color: '#92400E', bg: 'rgba(217, 119, 6, 0.12)', border: 'rgba(217, 119, 6, 0.25)' };
  }
  if (key.includes('tra-sua') || key.includes('trà sữa') || key.includes('milk')) {
    return { icon: 'cup', color: '#7E22CE', bg: 'rgba(147, 51, 234, 0.12)', border: 'rgba(147, 51, 234, 0.25)' };
  }
  if (key.includes('banh') || key.includes('bánh') || key.includes('bakery')) {
    return { icon: 'cake-variant', color: '#BE123C', bg: 'rgba(225, 29, 72, 0.12)', border: 'rgba(225, 29, 72, 0.25)' };
  }
  return { icon: 'coffee-outline', color: '#B45309', bg: 'rgba(217, 119, 6, 0.12)', border: 'rgba(217, 119, 6, 0.25)' };
};

const STICKER_COFFEE = require('../../assets/categories/cat_coffee.jpg');
const STICKER_MILK_TEA = require('../../assets/categories/cat_milk_tea.jpg');
const STICKER_COLD_BREW = require('../../assets/categories/cat_cold_brew.jpg');
const STICKER_CAKE = require('../../assets/categories/cat_cake.jpg');
const STICKER_CROISSANT = require('../../assets/categories/cat_croissant.jpg');
const STICKER_MATCHA = require('../../assets/categories/cat_matcha.jpg');
const STICKER_FRUIT_TEA = require('../../assets/categories/cat_fruit_tea.jpg');
const STICKER_COMBO = require('../../assets/categories/cat_combo.jpg');

/**
 * Trả về ảnh sticker minh họa dễ thương cho từng danh mục
 */
export const getCategorySticker = (cat) => {
  const key = `${cat?.slug || ''} ${cat?.name || ''}`.toLowerCase();
  if (key.includes('combo')) return STICKER_COMBO;
  if (key.includes('cold-brew') || key.includes('ủ lạnh')) return STICKER_COLD_BREW;
  if (key.includes('matcha') || key.includes('đá xay') || key.includes('da-xay')) return STICKER_MATCHA;
  if (key.includes('trai-cay') || key.includes('trái cây') || key.includes('fruit')) return STICKER_FRUIT_TEA;
  if (key.includes('tra-sua') || key.includes('trà sữa') || key.includes('kem-cheese') || key.includes('milk')) {
    return STICKER_MILK_TEA;
  }
  if (key.includes('croissant') || key.includes('nướng')) return STICKER_CROISSANT;
  if (key.includes('banh') || key.includes('bánh') || key.includes('bakery')) return STICKER_CAKE;
  return STICKER_COFFEE;
};

/**
 * Trả về sticker minh họa cho trạng thái trống (EmptyState)
 */
export const getEmptySticker = (icon) => {
  if (icon === 'cart-outline' || icon === 'bag-outline' || icon === 'bag-handle-outline') return STICKER_COMBO;
  if (icon === 'heart-outline') return STICKER_MILK_TEA;
  if (icon === 'receipt-outline') return STICKER_COFFEE;
  if (icon === 'cafe-outline') return STICKER_CROISSANT;
  return null;
};
