import axiosClient from './axiosClient';

export const authApi = {
  /**
   * Đăng nhập bằng email hoặc SĐT
   * POST /api/auth/login
   */
  login(payload, signal) {
    return axiosClient.post('/auth/login', payload, { signal });
  },

  /**
   * Đăng nhập bằng Google OAuth
   * POST /api/auth/google
   */
  googleLogin(payload, signal) {
    return axiosClient.post('/auth/google', payload, { signal });
  },

  /**
   * Đăng ký tài khoản khách hàng mới
   * POST /api/register
   */
  register(payload, signal) {
    return axiosClient.post('/register', payload, { signal });
  },

  /**
   * Lấy thông tin hồ sơ người dùng hiện tại
   * GET /api/profile
   */
  getProfile(signal) {
    return axiosClient.get('/profile', { signal });
  },

  /**
   * Cập nhật hồ sơ người dùng (JSON)
   * PUT /api/profile
   */
  updateProfile(payload, signal) {
    return axiosClient.put('/profile', payload, { signal });
  },

  /**
   * Upload ảnh đại diện hồ sơ (FormData multipart)
   * POST /api/profile
   */
  uploadAvatar(formData) {
    return axiosClient.post('/profile', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },

  /**
   * Đổi mật khẩu
   * POST /api/auth/change-password
   */
  changePassword(payload, signal) {
    return axiosClient.post('/auth/change-password', payload, { signal });
  },

  /**
   * Gửi yêu cầu đặt lại mật khẩu
   * POST /api/auth/forgot-password
   */
  forgotPassword(payload, signal) {
    return axiosClient.post('/auth/forgot-password', payload, { signal });
  },

  /**
   * Đăng xuất khỏi thiết bị hiện tại
   * POST /api/auth/logout
   */
  logout() {
    return axiosClient.post('/auth/logout');
  },
};
