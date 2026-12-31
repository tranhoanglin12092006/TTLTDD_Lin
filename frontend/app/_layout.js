import React from 'react';
import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from '../src/context/AuthContext';
import { CartProvider } from '../src/context/CartContext';
import { AppDataProvider } from '../src/context/AppDataContext';
import { ThemeProvider, useTheme } from '../src/theme';

export const unstable_settings = {
  anchor: 'index',
};

function RootNavigator() {
  const { isDark } = useTheme();
  return (
    <>
      <StatusBar style={isDark ? 'light' : 'dark'} />
      <Stack screenOptions={{ headerShown: false, animation: 'slide_from_right' }}>
        <Stack.Screen name="index" />
        <Stack.Screen name="onboarding" />
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="admin" />
        <Stack.Screen name="shipper" />
        <Stack.Screen name="(auth)" />
        <Stack.Screen name="product/[id]" />
        <Stack.Screen name="order/[id]" />
        <Stack.Screen name="order/success" />
        <Stack.Screen name="payment/[orderId]" />
        <Stack.Screen name="favorites" />
        <Stack.Screen name="vouchers" />
        <Stack.Screen name="addresses" />
        <Stack.Screen name="notifications" />
        <Stack.Screen name="change-password" />
        <Stack.Screen name="support-chat" />
      </Stack>
    </>
  );
}

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <ThemeProvider>
        <AuthProvider>
          <AppDataProvider>
            <CartProvider>
              <RootNavigator />
            </CartProvider>
          </AppDataProvider>
        </AuthProvider>
      </ThemeProvider>
    </SafeAreaProvider>
  );
}
