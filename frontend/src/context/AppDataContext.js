import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';

const FAVORITES_KEY = '@brew_atelier_favorites_v1';
const ADDRESSES_KEY = '@brew_atelier_addresses_v1';

const AppDataContext = createContext(null);

export function AppDataProvider({ children }) {
  const [favorites, setFavorites] = useState([]);
  const [addresses, setAddresses] = useState([
    {
      id: 'default_1',
      label: 'Nhà riêng',
      receiver_name: 'Trần Linh Đan',
      phone: '0912345678',
      address: 'Landmark 81, Bình Thạnh, TP.HCM',
      is_default: true,
    },
  ]);

  // Nạp dữ liệu cục bộ từ AsyncStorage khi mở app
  useEffect(() => {
    Promise.all([
      AsyncStorage.getItem(FAVORITES_KEY),
      AsyncStorage.getItem(ADDRESSES_KEY),
    ])
      .then(([favRaw, addrRaw]) => {
        if (favRaw) {
          const parsedFav = JSON.parse(favRaw);
          if (Array.isArray(parsedFav)) setFavorites(parsedFav);
        }
        if (addrRaw) {
          const parsedAddr = JSON.parse(addrRaw);
          if (Array.isArray(parsedAddr) && parsedAddr.length > 0) setAddresses(parsedAddr);
        }
      })
      .catch(() => {});
  }, []);

  const toggleFavorite = useCallback((product) => {
    if (!product?.id) return;
    setFavorites((prev) => {
      const exists = prev.some((p) => p.id === product.id);
      const next = exists
        ? prev.filter((p) => p.id !== product.id)
        : [
            {
              id: product.id,
              name: product.name,
              price: product.price,
              sale_price: product.sale_price,
              image_url: product.image_url,
              category: product.category,
              is_best_seller: product.is_best_seller,
            },
            ...prev,
          ];
      AsyncStorage.setItem(FAVORITES_KEY, JSON.stringify(next)).catch(() => {});
      return next;
    });
  }, []);

  const isFavorite = useCallback(
    (productId) => favorites.some((p) => Number(p.id) === Number(productId)),
    [favorites]
  );

  const saveAddresses = useCallback((nextList) => {
    setAddresses(nextList);
    AsyncStorage.setItem(ADDRESSES_KEY, JSON.stringify(nextList)).catch(() => {});
  }, []);

  const addAddress = useCallback(
    (item) => {
      const newAddr = {
        ...item,
        id: `addr_${Date.now()}`,
        is_default: addresses.length === 0 ? true : Boolean(item.is_default),
      };
      const base = newAddr.is_default
        ? addresses.map((a) => ({ ...a, is_default: false }))
        : addresses;
      saveAddresses([newAddr, ...base]);
    },
    [addresses, saveAddresses]
  );

  const setDefaultAddress = useCallback(
    (id) => {
      const next = addresses.map((a) => ({ ...a, is_default: a.id === id }));
      saveAddresses(next);
    },
    [addresses, saveAddresses]
  );

  const removeAddress = useCallback(
    (id) => {
      const filtered = addresses.filter((a) => a.id !== id);
      if (filtered.length > 0 && !filtered.some((a) => a.is_default)) {
        filtered[0].is_default = true;
      }
      saveAddresses(filtered);
    },
    [addresses, saveAddresses]
  );

  const selectedAddress = useMemo(
    () => addresses.find((a) => a.is_default) || addresses[0] || null,
    [addresses]
  );

  return (
    <AppDataContext.Provider
      value={{
        favorites,
        toggleFavorite,
        isFavorite,
        addresses,
        selectedAddress,
        addAddress,
        setDefaultAddress,
        removeAddress,
      }}
    >
      {children}
    </AppDataContext.Provider>
  );
}

export function useAppData() {
  const ctx = useContext(AppDataContext);
  if (!ctx) {
    throw new Error('useAppData phải được sử dụng bên trong AppDataProvider');
  }
  return ctx;
}
