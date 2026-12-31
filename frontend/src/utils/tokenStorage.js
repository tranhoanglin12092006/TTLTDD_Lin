import * as SecureStore from 'expo-secure-store';

const TOKEN_KEY = 'brew_atelier_access_token';

/**
 * Lưu / đọc / xóa access token an toàn bằng expo-secure-store
 */
export const tokenStorage = {
  async getToken() {
    try {
      return await SecureStore.getItemAsync(TOKEN_KEY);
    } catch {
      return null;
    }
  },
  async setToken(token) {
    if (!token) return;
    await SecureStore.setItemAsync(TOKEN_KEY, token);
  },
  async removeToken() {
    try {
      await SecureStore.deleteItemAsync(TOKEN_KEY);
    } catch {
      // Bỏ qua nếu không tồn tại
    }
  },
};
