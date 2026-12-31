import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { useTheme } from '../../theme';

/**
 * Nhãn trạng thái / khuyến mãi nhỏ gọn theo tone theme
 */
export default function Badge({ label, tone = 'primary', style, textStyle }) {
  const { colors } = useTheme();
  const map = {
    primary: { bg: colors.primaryLight, fg: colors.primary },
    success: { bg: colors.successBg, fg: colors.success },
    warning: { bg: colors.warningBg, fg: colors.warning },
    error: { bg: colors.errorBg, fg: colors.error },
    info: { bg: colors.infoBg, fg: colors.info },
    peach: { bg: '#FFE8EE', fg: '#C93B5B' },
  };
  const palette = map[tone] || map.primary;

  return (
    <View style={[styles.badge, { backgroundColor: palette.bg }, style]}>
      <Text style={[styles.text, { color: palette.fg }, textStyle]}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  badge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    alignSelf: 'flex-start',
  },
  text: {
    fontSize: 11,
    fontWeight: '700',
  },
});
