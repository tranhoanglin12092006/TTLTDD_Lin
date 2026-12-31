import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTheme } from '../../theme';

/**
 * Thẻ nền chuẩn bo góc lớn và đổ bóng mềm theo theme
 */
export default function AppCard({ children, style, padded = true }) {
  const { colors, radius, shadows, spacing } = useTheme();
  return (
    <View
      style={[
        styles.card,
        {
          backgroundColor: colors.surface,
          borderColor: colors.border,
          borderRadius: radius.lg,
          padding: padded ? spacing.lg : 0,
        },
        shadows.card,
        style,
      ]}
    >
      {children}
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    borderWidth: 1,
  },
});
