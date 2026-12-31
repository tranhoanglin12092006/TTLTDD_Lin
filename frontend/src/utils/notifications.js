import { Platform } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Notifications from 'expo-notifications';

const NOTIF_STORAGE_KEY = '@brew_atelier_notifications_v1';

Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowAlert: true,
    shouldPlaySound: true,
    shouldSetBadge: false,
  }),
});

export async function getStoredNotifications() {
  try {
    const raw = await AsyncStorage.getItem(NOTIF_STORAGE_KEY);
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}

export async function clearStoredNotifications() {
  try {
    await AsyncStorage.removeItem(NOTIF_STORAGE_KEY);
  } catch {
    // Bỏ qua lỗi bộ nhớ cục bộ
  }
}

export async function notifyLocal(title, body) {
  try {
    const existing = await getStoredNotifications();
    const entry = {
      id: `${Date.now()}`,
      title,
      body,
      created_at: new Date().toISOString(),
    };
    await AsyncStorage.setItem(NOTIF_STORAGE_KEY, JSON.stringify([entry, ...existing].slice(0, 50)));

    if (Platform.OS === 'web') return;
    const { status } = await Notifications.getPermissionsAsync();
    let finalStatus = status;
    if (status !== 'granted') {
      const req = await Notifications.requestPermissionsAsync();
      finalStatus = req.status;
    }
    if (finalStatus !== 'granted') return;

    await Notifications.scheduleNotificationAsync({
      content: { title, body },
      trigger: null,
    });
  } catch {
    // Bỏ qua nếu thiết bị chưa cấp quyền hoặc chạy trên trình giả lập không hỗ trợ
  }
}
