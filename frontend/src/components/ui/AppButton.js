import React, { useRef } from 'react';
import { ActivityIndicator, Animated, Pressable, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../../theme';
import { triggerLightHaptic } from '../../utils/haptics';

/**
 * Nút bấm chuẩn Design System (hỗ trợ primary, secondary, outline, ghost, danger)
 */
export default function AppButton({
  title,
  onPress,
  variant = 'primary',
  icon,
  loading = false,
  disabled = false,
  style,
  textStyle,
  accessibilityLabel,
}) {
  const { colors, radius, shadows, reduceMotion } = useTheme();
  const scale = useRef(new Animated.Value(1)).current;

  const isDisabled = disabled || loading;

  const handlePressIn = () => {
    if (reduceMotion || isDisabled) return;
    Animated.spring(scale, {
      toValue: 0.96,
      speed: 45,
      bounciness: 6,
      useNativeDriver: true,
    }).start();
  };

  const handlePressOut = () => {
    if (reduceMotion) return;
    Animated.spring(scale, {
      toValue: 1,
      speed: 35,
      bounciness: 8,
      useNativeDriver: true,
    }).start();
  };

  const handlePress = (e) => {
    if (isDisabled) return;
    triggerLightHaptic();
    onPress?.(e);
  };

  const bgMap = {
    primary: colors.primary,
    secondary: colors.primaryLight,
    outline: 'transparent',
    ghost: 'transparent',
    danger: colors.error,
  };

  const fgMap = {
    primary: colors.textOnPrimary,
    secondary: colors.primary,
    outline: colors.primary,
    ghost: colors.textSecondary,
    danger: '#FFFFFF',
  };

  const borderStyle =
    variant === 'outline'
      ? { borderWidth: 1.5, borderColor: colors.primary }
      : variant === 'secondary'
      ? { borderWidth: 1, borderColor: colors.border }
      : null;

  return (
    <Pressable
      onPress={handlePress}
      onPressIn={handlePressIn}
      onPressOut={handlePressOut}
      disabled={isDisabled}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel || title}
    >
      <Animated.View
        style={[
          styles.btn,
          {
            backgroundColor: bgMap[variant] || colors.primary,
            borderRadius: radius.md,
            opacity: isDisabled ? 0.6 : 1,
            transform: [{ scale }],
          },
          variant === 'primary' && shadows.soft,
          borderStyle,
          style,
        ]}
      >
        {loading ? (
          <ActivityIndicator color={fgMap[variant] || '#FFFFFF'} size="small" />
        ) : (
          <View style={styles.inner}>
            {icon ? <Ionicons name={icon} size={17} color={fgMap[variant]} /> : null}
            <Text style={[styles.text, { color: fgMap[variant] }, textStyle]}>{title}</Text>
          </View>
        )}
      </Animated.View>
    </Pressable>
  );
}

const styles = StyleSheet.create({
  btn: {
    minHeight: 46,
    paddingHorizontal: 18,
    paddingVertical: 12,
    alignItems: 'center',
    justifyContent: 'center',
  },
  inner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  text: {
    fontSize: 14,
    fontWeight: '700',
  },
});
