import axios from 'axios';
import { tokenStorage } from '../utils/tokenStorage';

const BASE_URL = process.env.EXPO_PUBLIC_API_URL || 'https://viewers-scholars-mechanics-brisbane.trycloudflare.com/api';

let unauthorizedHandler = null;

/**
 * Đăng ký callback chuyển về màn hình đăng nhập khi gặp lỗi 401
 */
export const setUnauthorizedHandler = (handler) => {
  unauthorizedHandler = handler;
};

const axiosClient = axios.create({
  baseURL: BASE_URL,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'ngrok-skip-browser-warning': 'true',
  },
});

// Request interceptor: tự động gắn Bearer token từ expo-secure-store
axiosClient.interceptors.request.use(
  async (config) => {
    const token = await tokenStorage.getToken();
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error)
);

// Response interceptor: trả về response.data và chuẩn hóa thông báo lỗi tiếng Việt
axiosClient.interceptors.response.use(
  (response) => response.data,
  async (error) => {
    // Request bị hủy bởi AbortController khi unmount
    if (axios.isCancel(error) || error.code === 'ERR_CANCELED') {
      return Promise.reject(error);
    }

    const status = error?.response?.status;
    const serverData = error?.response?.data;
    const config = error?.config;

    // Tự động thử lại tối đa 2 lần cho GET request khi Render đang cold-start (502/503/504 hoặc timeout)
    const isTransient =
      !status || status === 502 || status === 503 || status === 504 || error.code === 'ECONNABORTED';
    if (
      config &&
      String(config.method || 'get').toLowerCase() === 'get' &&
      isTransient &&
      (config.__retryCount || 0) < 2 &&
      !config.signal?.aborted
    ) {
      config.__retryCount = (config.__retryCount || 0) + 1;
      await new Promise((resolve) => setTimeout(resolve, 2500));
      return axiosClient(config);
    }

    if (status === 401) {
      await tokenStorage.removeToken();
      if (typeof unauthorizedHandler === 'function') {
        unauthorizedHandler();
      }
    }

    let message = 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra mạng hoặc IP LAN.';
    const fieldErrors = serverData?.errors && typeof serverData.errors === 'object' ? serverData.errors : {};

    if (error.code === 'ECONNABORTED') {
      message = 'Kết nối quá thời gian (15 giây). Vui lòng thử lại.';
    } else if (status === 422) {
      message =
        Object.keys(fieldErrors).length > 0
          ? Object.values(fieldErrors).flat().join('\n')
          : serverData?.message || 'Dữ liệu nhập chưa hợp lệ.';
    } else if (serverData?.message) {
      message = serverData.message;
    } else if (status === 403) {
      message = 'Bạn không có quyền thực hiện thao tác này.';
    } else if (status === 404) {
      message = 'Không tìm thấy dữ liệu yêu cầu.';
    } else if (status === 429) {
      message = 'Thao tác quá nhanh, vui lòng thử lại sau.';
    } else if (status >= 500) {
      message = 'Máy chủ đang gặp sự cố. Vui lòng thử lại sau.';
    }

    return Promise.reject({
      status: status || 0,
      message,
      fieldErrors,
      raw: serverData,
    });
  }
);

export default axiosClient;
