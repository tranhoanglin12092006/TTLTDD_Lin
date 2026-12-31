import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { useRouter } from 'expo-router';
import { authApi } from '../api/auth.api';
import { setUnauthorizedHandler } from '../api/axiosClient';
import { tokenStorage } from '../utils/tokenStorage';

const AuthContext = createContext(null);

export const getHomeRouteByRole = (role) => {
  if (role === 'admin' || role === 'staff') return '/admin';
  if (role === 'shipper') return '/shipper';
  return '/(tabs)';
};

export function AuthProvider({ children }) {
  const router = useRouter();
  const [user, setUser] = useState(null);
  const [token, setToken] = useState(null);
  const [isInitializing, setIsInitializing] = useState(true);

  // Khi interceptor gặp 401 -> xóa session và chuyển về màn hình đăng nhập
  useEffect(() => {
    setUnauthorizedHandler(() => {
      setToken(null);
      setUser(null);
      router.replace('/(auth)/login');
    });
  }, [router]);

  // Khôi phục phiên đăng nhập khi mở app
  useEffect(() => {
    const controller = new AbortController();
    const bootstrap = async () => {
      try {
        const savedToken = await tokenStorage.getToken();
        if (savedToken) {
          setToken(savedToken);
          const res = await authApi.getProfile(controller.signal);
          setUser(res?.user || null);
        }
      } catch {
        await tokenStorage.removeToken();
        setToken(null);
        setUser(null);
      } finally {
        setIsInitializing(false);
      }
    };
    bootstrap();
    return () => controller.abort();
  }, []);

  const login = useCallback(async ({ identifier, password }) => {
    const res = await authApi.login({ identifier, password });
    if (res?.access_token) {
      await tokenStorage.setToken(res.access_token);
      setToken(res.access_token);
      setUser(res.user || null);
    }
    return res;
  }, []);

  const loginWithGoogle = useCallback(async ({ id_token, access_token }) => {
    const res = await authApi.googleLogin({ id_token, access_token });
    if (res?.access_token) {
      await tokenStorage.setToken(res.access_token);
      setToken(res.access_token);
      setUser(res.user || null);
    }
    return res;
  }, []);

  const loginWithToken = useCallback(async (accessToken) => {
    await tokenStorage.setToken(accessToken);
    setToken(accessToken);
    const res = await authApi.getProfile();
    const profileUser = res?.user || res?.data || null;
    if (profileUser) setUser(profileUser);
    return profileUser;
  }, []);

  const register = useCallback(async (payload) => {
    const res = await authApi.register(payload);
    if (res?.access_token) {
      await tokenStorage.setToken(res.access_token);
      setToken(res.access_token);
      setUser(res.user || null);
    }
    return res;
  }, []);

  const refreshProfile = useCallback(async () => {
    const res = await authApi.getProfile();
    if (res?.user) {
      setUser(res.user);
    }
    return res?.user;
  }, []);

  const logout = useCallback(async () => {
    try {
      await authApi.logout();
    } catch {
      // Bỏ qua lỗi mạng khi đăng xuất
    } finally {
      await tokenStorage.removeToken();
      setToken(null);
      setUser(null);
      router.replace('/(auth)/login');
    }
  }, [router]);

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        role: user?.role || 'customer',
        homeRoute: getHomeRouteByRole(user?.role),
        isAuthenticated: Boolean(token),
        isInitializing,
        login,
        loginWithGoogle,
        loginWithToken,
        register,
        logout,
        refreshProfile,
        setUser,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth phải được sử dụng bên trong AuthProvider');
  }
  return ctx;
}
