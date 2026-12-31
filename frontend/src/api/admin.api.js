import axiosClient from './axiosClient';

/**
 * API dành riêng cho vai trò Admin (/api/admin/*)
 * Đã tách biệt hoàn toàn với API của User/Khách hàng
 */
export const adminApi = {
  // Dashboard tổng quan
  getDashboard(params = {}, signal) {
    return axiosClient.get('/admin/dashboard', { params, signal });
  },

  // Quản lý đơn hàng
  getOrders(params = {}, signal) {
    return axiosClient.get('/admin/orders', { params, signal });
  },
  getOrderDetail(id, signal) {
    return axiosClient.get(`/admin/orders/${id}`, { signal });
  },
  transitionLifecycle(id, payload) {
    return axiosClient.patch(`/admin/orders/${id}/lifecycle`, payload);
  },
  confirmPayment(id) {
    return axiosClient.post(`/admin/orders/${id}/confirm-payment`);
  },
  assignShipper(orderId, payload) {
    return axiosClient.post(`/admin/dispatch/${orderId}/assign`, payload);
  },

  // Quản lý sản phẩm
  getProducts(params = {}, signal) {
    return axiosClient.get('/admin/products', { params, signal });
  },
  createProduct(payload) {
    return axiosClient.post('/admin/products', payload);
  },
  updateProduct(id, payload) {
    return axiosClient.put(`/admin/products/${id}`, payload);
  },
  deleteProduct(id) {
    return axiosClient.delete(`/admin/products/${id}`);
  },
  getCategories(signal) {
    return axiosClient.get('/admin/categories', { params: { per_page: 50 }, signal });
  },
  getToppings(signal) {
    return axiosClient.get('/admin/toppings', { signal });
  },
  updateTopping(id, payload) {
    return axiosClient.put(`/admin/toppings/${id}`, payload);
  },

  // Quản lý khuyến mãi
  getVouchers(signal) {
    return axiosClient.get('/admin/vouchers', { params: { all: 1 }, signal });
  },
  createVoucher(payload) {
    return axiosClient.post('/admin/vouchers', payload);
  },
  updateVoucher(id, payload) {
    return axiosClient.put(`/admin/vouchers/${id}`, payload);
  },

  // Quản lý shipper
  getShippers(signal) {
    return axiosClient.get('/admin/shippers', { signal });
  },
  toggleUserLock(userId) {
    return axiosClient.put(`/admin/users/${userId}/toggle-lock`);
  },

  // Báo cáo & Công nợ COD
  getReportsOverview(params = {}, signal) {
    return axiosClient.get('/admin/reports/overview', { params, signal });
  },
  getPeakHours(params = {}, signal) {
    return axiosClient.get('/admin/reports/peak-hours', { params, signal });
  },
  getIngredients(signal) {
    return axiosClient.get('/admin/ingredients', { signal });
  },
  getBanners(signal) {
    return axiosClient.get('/admin/banners', { signal });
  },
  toggleBanner(id) {
    return axiosClient.put(`/admin/banners/${id}/toggle`);
  },
  getReviews(signal) {
    return axiosClient.get('/admin/reviews', { signal });
  },
  getCodSettlements(params = {}, signal) {
    return axiosClient.get('/admin/cod-settlements', { params, signal });
  },
  confirmCodSettlement(id) {
    return axiosClient.post(`/admin/cod-settlements/${id}/confirm`);
  },

  // Hỗ trợ khách hàng (AI Chat & Handoff)
  getChatStats(signal) {
    return axiosClient.get('/admin/chat/stats', { signal });
  },
  getChatConversations(params = {}, signal) {
    return axiosClient.get('/admin/chat/conversations', { params, signal });
  },
  getChatMessages(id, signal) {
    return axiosClient.get(`/admin/chat/conversations/${id}/messages`, { signal });
  },
  claimChatConversation(id) {
    return axiosClient.post(`/admin/chat/conversations/${id}/claim`);
  },
  replyChatConversation(id, message) {
    return axiosClient.post(`/admin/chat/conversations/${id}/reply`, { message });
  },
  resolveChatConversation(id) {
    return axiosClient.post(`/admin/chat/conversations/${id}/resolve`);
  },
};
