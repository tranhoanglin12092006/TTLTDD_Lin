import React, { useRef } from 'react';
import { Animated, Pressable, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../../theme';
import { triggerLightHaptic } from '../../utils/haptics';

/**
 * Bộ tăng giảm số lượng có hiệu ứng nảy nhẹ và phản hồi rung
 */
export default function QuantityStepper({ value = 1, min = 1, max = 20, onChange }) {
  const { colors, radius } = useTheme();
  const numScale = useRef(new Animated.Value(1)).current;

  const bump = () => {
    Animated.sequence([
      Animated.spring(numScale, { toValue: 1.22, speed: 50, bounciness: 10, useNativeDriver: true }),
      Animated.spring(numScale, { toValue: 1, speed: 35, bounciness: 8, useNativeDriver: true }),
    ]).start();
  };

  const handleStep = (delta) => {
    const next = Math.max(min, Math.min(max, value + delta));
    if (next === value) return;
    triggerLightHaptic();
    bump();
    onChange?.(next, delta);
  };

  return (
    <View
      style={[
        styles.row,
        {
          backgroundColor: colors.surfaceMuted,
          borderColor: colors.border,
          borderRadius: radius.md,
        },
      ]}
    >
      <Pressable
        onPress={() => handleStep(-1)}
        hitSlop={6}
        style={styles.btn}
        accessibilityLabel="Giảm số lượng"
      >
        <Ionicons name="remove" size={16} color={value <= min ? colors.textMuted : colors.text} />
      </Pressable>
      <Animated.Text
        style={[styles.val, { color: colors.text, transform: [{ scale: numScale }] }]}
      >
        {value}
      </Animated.Text>
      <Pressable
        onPress={() => handleStep(1)}
        hitSlop={6}
        style={[styles.btn, { backgroundColor: colors.primary, borderRadius: radius.sm }]}
        accessibilityLabel="Tăng số lượng"
      >
        <Ionicons name="add" size={16} color={colors.textOnPrimary} />
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    padding: 3,
    gap: 8,
  },
  btn: {
    width: 28,
    height: 28,
    alignItems: 'center',
    justifyContent: 'center',
  },
  val: {
    minWidth: 20,
    textAlign: 'center',
    fontSize: 14,
    fontWeight: '800',
  },
});
