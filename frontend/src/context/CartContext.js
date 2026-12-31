import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useAuth } from './AuthContext';

const CART_STORAGE_PREFIX = '@brew_atelier_cart_v1_';
const CartContext = createContext(null);

export function CartProvider({ children }) {
  const { user } = useAuth();
  const storageKey = `${CART_STORAGE_PREFIX}${user?.id || 'guest'}`;
  const [items, setItems] = useState([]);
  const [hydrated, setHydrated] = useState(false);

  // Khôi phục giỏ hàng theo tài khoản từ AsyncStorage khi mở lại app
  useEffect(() => {
    setHydrated(false);
    AsyncStorage.getItem(storageKey)
      .then((raw) => {
        if (raw) {
          const parsed = JSON.parse(raw);
          setItems(Array.isArray(parsed) ? parsed : []);
        } else {
          setItems([]);
        }
      })
      .catch(() => setItems([]))
      .finally(() => setHydrated(true));
  }, [storageKey]);

  // Tự động lưu giỏ hàng vào AsyncStorage mỗi khi thay đổi
  useEffect(() => {
    if (!hydrated) return;
    AsyncStorage.setItem(storageKey, JSON.stringify(items)).catch(() => {});
  }, [items, hydrated, storageKey]);

  const addItem = useCallback((newItem) => {
    setItems((prev) => {
      const topKey = (newItem.toppings || [])
        .map((t) => t.id)
        .sort()
        .join(',');
      const noteKey = (newItem.note || '').trim();
      const key = `${newItem.product_id}_${newItem.size}_${newItem.sugar_level}_${newItem.ice_level}_${topKey}_${noteKey}`;

      const existingIdx = prev.findIndex((it) => it.cartKey === key);
      if (existingIdx >= 0) {
        const updated = [...prev];
        updated[existingIdx] = {
          ...updated[existingIdx],
          quantity: Math.min(20, updated[existingIdx].quantity + (newItem.quantity || 1)),
        };
        return updated;
      }

      return [...prev, { ...newItem, cartKey: key, quantity: Math.min(20, newItem.quantity || 1) }];
    });
  }, []);

  // Đặt lại toàn bộ món từ đơn hàng cũ
  const reorderItems = useCallback((orderDetails = []) => {
    orderDetails.forEach((d) => {
      addItem({
        product_id: d.product_id,
        name: d.product?.name || `Món #${d.product_id}`,
        image_url: d.product?.image_url || '',
        size: d.size || 'M',
        sugar_level: d.sugar_level || '50% (Vừa)',
        ice_level: d.ice_level || '100% (Đá bình thường)',
        toppings: Array.isArray(d.toppings) ? d.toppings : [],
        note: d.note || '',
        quantity: d.quantity || 1,
        unit_price: Number(d.price || 0),
      });
    });
  }, [addItem]);

  const updateQuantity = useCallback((cartKey, delta) => {
    setItems((prev) =>
      prev
        .map((it) =>
          it.cartKey === cartKey ? { ...it, quantity: Math.min(20, it.quantity + delta) } : it
        )
        .filter((it) => it.quantity > 0)
    );
  }, []);

  // Sửa thông tin món (size, đường, đá, ghi chú, số lượng, đơn giá) ngay trong giỏ hàng
  const updateItem = useCallback((oldCartKey, updates) => {
    setItems((prev) => {
      const target = prev.find((it) => it.cartKey === oldCartKey);
      if (!target) return prev;
      const merged = { ...target, ...updates };
      const topKey = (merged.toppings || [])
        .map((t) => t.id)
        .sort()
        .join(',');
      const noteKey = (merged.note || '').trim();
      const newKey = `${merged.product_id}_${merged.size}_${merged.sugar_level}_${merged.ice_level}_${topKey}_${noteKey}`;
      const qty = Math.max(1, Math.min(20, Number(merged.quantity || 1)));

      const remaining = prev.filter((it) => it.cartKey !== oldCartKey);
      const dupIdx = remaining.findIndex((it) => it.cartKey === newKey);
      if (dupIdx >= 0) {
        remaining[dupIdx] = {
          ...remaining[dupIdx],
          quantity: Math.min(20, remaining[dupIdx].quantity + qty),
        };
        return remaining;
      }
      const nextList = [...prev];
      const origIdx = nextList.findIndex((it) => it.cartKey === oldCartKey);
      nextList[origIdx] = { ...merged, cartKey: newKey, quantity: qty };
      return nextList;
    });
  }, []);

  const removeItem = useCallback((cartKey) => {
    setItems((prev) => prev.filter((it) => it.cartKey !== cartKey));
  }, []);

  const clearCart = useCallback(() => {
    setItems([]);
  }, []);

  const subtotal = useMemo(
    () => items.reduce((sum, it) => sum + Number(it.unit_price || 0) * it.quantity, 0),
    [items]
  );

  const totalCount = useMemo(
    () => items.reduce((sum, it) => sum + it.quantity, 0),
    [items]
  );

  return (
    <CartContext.Provider
      value={{
        items,
        addItem,
        reorderItems,
        updateItem,
        updateQuantity,
        removeItem,
        clearCart,
        subtotal,
        totalCount,
      }}
    >
      {children}
    </CartContext.Provider>
  );
}

export function useCart() {
  const ctx = useContext(CartContext);
  if (!ctx) {
    throw new Error('useCart phải được sử dụng bên trong CartProvider');
  }
  return ctx;
}
