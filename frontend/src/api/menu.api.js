import axiosClient from './axiosClient';

export const menuApi = {
  /**
   * Tải gộp dữ liệu Trang chủ trong 1 request duy nhất
   * GET /api/home-bundle
   */
  getHomeBundle(signal) {
    return axiosClient.get('/home-bundle', { signal });
  },

  /**
   * Lấy danh sách banner quảng cáo đang bật
   * GET /api/banners?active_only=1&all=1
   */
  getBanners(signal) {
    return axiosClient.get('/banners', {
      params: { active_only: 1, all: 1 },
      signal,
    });
  },

  /**
   * Lấy danh sách danh mục đồ uống & bánh ngọt
   * GET /api/categories?active_only=1&per_page=50
   */
  getCategories(signal) {
    return axiosClient.get('/categories', {
      params: { active_only: 1, per_page: 50 },
      signal,
    });
  },

  /**
   * Lấy danh sách sản phẩm có phân trang, tìm kiếm và lọc danh mục
   * GET /api/products?active_only=1&page=&category_id=&search=
   */
  getProducts({ page = 1, per_page = 10, category_id = '', search = '' } = {}, signal) {
    const params = { active_only: 1, page, per_page };
    if (category_id) params.category_id = category_id;
    if (search) params.search = search;
    return axiosClient.get('/products', { params, signal });
  },

  /**
   * Xem chi tiết một sản phẩm (kèm sizes, allowed_toppings, option_config)
   * GET /api/products/:id
   */
  getProductDetail(id, signal) {
    return axiosClient.get(`/products/${id}`, { signal });
  },

  /**
   * Lấy danh sách topping đang phục vụ
   * GET /api/toppings?active_only=1&all=1
   */
  getToppings(signal) {
    return axiosClient.get('/toppings', {
      params: { active_only: 1, all: 1 },
      signal,
    });
  },

  /**
   * Lấy danh sách chi nhánh quán đang mở
   * GET /api/stores?active_only=1&all=1
   */
  getStores(signal) {
    return axiosClient.get('/stores', {
      params: { active_only: 1, all: 1 },
      signal,
    });
  },

  /**
   * Lấy danh sách voucher khuyến mãi đang hoạt động
   * GET /api/vouchers?active_only=1&all=1
   */
  getVouchers(signal) {
    return axiosClient.get('/vouchers', {
      params: { active_only: 1, all: 1 },
      signal,
    });
  },

  /**
   * Lấy đánh giá của sản phẩm
   * GET /api/reviews?active_only=1&product_id=
   */
  getReviews({ product_id, page = 1 } = {}, signal) {
    const params = { active_only: 1, page, per_page: 20 };
    if (product_id) params.product_id = product_id;
    return axiosClient.get('/reviews', { params, signal });
  },

  /**
   * Gửi đánh giá món sau khi nhận hàng
   * POST /api/reviews
   */
  createReview(payload, signal) {
    return axiosClient.post('/reviews', payload, { signal });
  },

  /**
   * Đánh giá Shipper sau khi nhận hàng
   * POST /api/shippers/{id}/reviews
   */
  reviewShipper(shipperId, payload, signal) {
    return axiosClient.post(`/shippers/${shipperId}/reviews`, payload, { signal });
  },

  /**
   * Đổi điểm tích lũy lấy voucher
   * POST /api/loyalty/redeem
   */
  redeemLoyalty(rewardId, signal) {
    return axiosClient.post('/loyalty/redeem', { reward_id: rewardId }, { signal });
  },
};
