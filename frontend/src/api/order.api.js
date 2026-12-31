import axiosClient from './axiosClient';

export const orderApi = {
  /**
   * Kiểm tra và áp dụng mã giảm giá
   * POST /api/vouchers/apply
   */
  applyVoucher({ code, order_amount }, signal) {
    return axiosClient.post('/vouchers/apply', { code, order_amount }, { signal });
  },

  /**
   * Tạo đơn hàng mới
   * POST /api/orders
   */
  createOrder(payload, signal) {
    return axiosClient.post('/orders', payload, { signal });
  },

  /**
   * Lấy danh sách đơn hàng của tài khoản đang đăng nhập
   * GET /api/orders/my?page=
   */
  getMyOrders({ page = 1, per_page = 10 } = {}, signal) {
    return axiosClient.get('/orders/my', {
      params: { page, per_page },
      signal,
    });
  },

  /**
   * Xem chi tiết đơn hàng
   * GET /api/orders/:id
   */
  getOrderDetail(id, signal) {
    return axiosClient.get(`/orders/${id}`, { signal });
  },

  /**
   * Khách hàng hủy đơn (khi đơn còn ở trạng thái chờ xác nhận / đã xác nhận)
   * PATCH /api/orders/:id/cancel
   */
  cancelOrder(id, reason, signal) {
    return axiosClient.patch(`/orders/${id}/cancel`, { reason }, { signal });
  },

  /**
   * Khởi tạo thanh toán online thật (VNPay / MoMo / VietQR)
   * POST /api/payments/create
   */
  createPayment({ order_id, provider }, signal) {
    return axiosClient.post('/payments/create', { order_id, provider }, { signal });
  },

  /**
   * Kiểm tra trạng thái thanh toán của đơn hàng
   * GET /api/payments/orders/:id/status
   */
  getPaymentStatus(orderId, signal) {
    return axiosClient.get(`/payments/orders/${orderId}/status`, { signal });
  },
};
