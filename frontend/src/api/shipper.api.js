import axiosClient from './axiosClient';

export const shipperApi = {
  // Dashboard shipper (trạng thái sẵn sàng + đơn chờ nhận)
  getDashboard(signal) {
    return axiosClient.get('/shipper/dashboard', { signal });
  },

  // Bật/tắt sẵn sàng nhận đơn
  toggleWorkStatus(payload) {
    return axiosClient.patch('/shipper/work-status', payload);
  },

  // Cập nhật tọa độ GPS trực tiếp lên server
  updateLocation(payload) {
    return axiosClient.post('/shipper/location', payload);
  },

  // Nhận đơn từ pool sẵn sàng
  claimOrder(orderId) {
    return axiosClient.post(`/shipper/orders/${orderId}/claim`);
  },
  acceptAssignment(assignmentId) {
    return axiosClient.post(`/shipper/assignments/${assignmentId}/accept`);
  },
  rejectAssignment(assignmentId) {
    return axiosClient.post(`/shipper/assignments/${assignmentId}/reject`);
  },

  // Danh sách đơn đang giao / lịch sử
  getOrders(params = {}, signal) {
    return axiosClient.get('/shipper/orders', { params, signal });
  },

  // Cập nhật tiến trình giao hàng (picked_up / delivering / delivered, hỗ trợ FormData proof_image)
  updateProgress(orderId, payload) {
    if (typeof FormData !== 'undefined' && payload instanceof FormData) {
      payload.append('_method', 'PATCH');
      return axiosClient.post(`/shipper/orders/${orderId}/progress`, payload, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
    }
    return axiosClient.patch(`/shipper/orders/${orderId}/progress`, payload);
  },

  // Báo giao thất bại kèm lý do (hỗ trợ FormData evidence_image)
  reportFailure(orderId, payload) {
    if (typeof FormData !== 'undefined' && payload instanceof FormData) {
      return axiosClient.post(`/shipper/orders/${orderId}/fail`, payload, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
    }
    return axiosClient.post(`/shipper/orders/${orderId}/fail`, payload);
  },

  // Thu nhập shipper
  getEarnings(params = {}, signal) {
    return axiosClient.get('/shipper/earnings', { params, signal });
  },

  // Lịch sử COD đã thu
  getCodHistory(signal) {
    return axiosClient.get('/shipper/cod', { signal });
  },

  // Đánh giá từ khách hàng
  getReviews(signal) {
    return axiosClient.get('/shipper/reviews', { signal });
  },

  // Thông báo điều phối của shipper
  getNotifications(markRead = false, signal) {
    return axiosClient.get('/shipper/notifications', {
      params: markRead ? { mark_read: 1 } : {},
      signal,
    });
  },
};
