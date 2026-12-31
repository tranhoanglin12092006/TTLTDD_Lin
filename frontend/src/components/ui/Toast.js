import React, { useEffect, useRef } from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../../theme';

/**
 * Thông báo nổi nhanh (Toast) xuất hiện mượt mà ở đầu/cuối màn hình
 */
export default function Toast({ visible, message, type = 'success' }) {
  const { colors, radius, shadows } = useTheme();
  const opacity = useRef(new Animated.Value(0)).current;
  const translateY = useRef(new Animated.Value(-16)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.timing(opacity, {
        toValue: visible ? 1 : 0,
        duration: 200,
        useNativeDriver: true,
      }),
      Animated.spring(translateY, {
        toValue: visible ? 0 : -16,
        speed: 26,
        bounciness: 8,
        useNativeDriver: true,
      }),
    ]).start();
  }, [visible, opacity, translateY]);

  if (!visible && !message) return null;

  const iconName =
    type === 'error'
      ? 'alert-circle'
      : type === 'info'
      ? 'information-circle'
      : 'checkmark-circle';
  const iconColor =
    type === 'error' ? colors.error : type === 'info' ? colors.info : colors.success;

  return (
    <Animated.View
      pointerEvents="none"
      style={[
        styles.wrap,
        {
          opacity,
          transform: [{ translateY }],
          backgroundColor: colors.surfaceElevated,
          borderColor: colors.border,
          borderRadius: radius.md,
        },
        shadows.floating,
      ]}
    >
      <Ionicons name={iconName} size={18} color={iconColor} />
      <Text style={[styles.text, { color: colors.text }]} numberOfLines={2}>
        {message}
      </Text>
    </Animated.View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    position: 'absolute',
    top: 56,
    left: 20,
    right: 20,
    zIndex: 99,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 14,
    paddingVertical: 11,
    borderWidth: 1,
  },
  text: {
    flex: 1,
    fontSize: 13,
    fontWeight: '700',
  },
});
