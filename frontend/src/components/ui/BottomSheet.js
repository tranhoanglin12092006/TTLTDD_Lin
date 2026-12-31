import React, { useEffect, useRef } from 'react';
import { Animated, Modal, Pressable, StyleSheet, Text, View } from 'react-native';
import { useTheme } from '../../theme';

/**
 * BottomSheet trượt mượt từ dưới lên dùng cho bộ lọc, chọn nhanh, thanh toán QR
 */
export default function BottomSheet({ visible, onClose, title, children }) {
  const { colors, radius, reduceMotion } = useTheme();
  const translateY = useRef(new Animated.Value(320)).current;

  useEffect(() => {
    if (!visible) {
      translateY.setValue(320);
      return;
    }
    if (reduceMotion) {
      translateY.setValue(0);
      return;
    }
    Animated.spring(translateY, {
      toValue: 0,
      speed: 22,
      bounciness: 6,
      useNativeDriver: true,
    }).start();
  }, [visible, reduceMotion, translateY]);

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <Pressable style={[styles.backdrop, { backgroundColor: colors.overlay }]} onPress={onClose}>
        <Pressable onPress={(e) => e.stopPropagation()}>
          <Animated.View
            style={[
              styles.sheet,
              {
                backgroundColor: colors.surface,
                borderTopLeftRadius: radius.xl,
                borderTopRightRadius: radius.xl,
                transform: [{ translateY }],
              },
            ]}
          >
            <View style={[styles.handle, { backgroundColor: colors.border }]} />
            {title ? <Text style={[styles.title, { color: colors.text }]}>{title}</Text> : null}
            {children}
          </Animated.View>
        </Pressable>
      </Pressable>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    justifyContent: 'flex-end',
  },
  sheet: {
    paddingHorizontal: 20,
    paddingTop: 10,
    paddingBottom: 28,
    maxHeight: '84%',
  },
  handle: {
    width: 42,
    height: 4,
    borderRadius: 2,
    alignSelf: 'center',
    marginBottom: 12,
  },
  title: {
    fontSize: 16,
    fontWeight: '800',
    marginBottom: 12,
  },
});
