import { Platform, Vibration } from 'react-native';

/**
 * Phản hồi xúc giác nhẹ khi bấm nút hoặc thêm vào giỏ
 */
export function triggerLightHaptic() {
  try {
    if (Platform.OS === 'android') {
      Vibration.vibrate(12);
    }
  } catch {
    // Bỏ qua nếu thiết bị không hỗ trợ rung
  }
}

export function triggerSuccessHaptic() {
  try {
    if (Platform.OS === 'android') {
      Vibration.vibrate([0, 14, 40, 18]);
    }
  } catch {
    // Bỏ qua nếu thiết bị không hỗ trợ rung
  }
}
