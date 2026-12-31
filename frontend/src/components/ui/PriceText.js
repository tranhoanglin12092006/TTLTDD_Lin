import React, { useEffect, useRef, useState } from 'react';
import { Animated, Text } from 'react-native';
import { formatVND } from '../../utils/format';
import { useTheme } from '../../theme';

/**
 * Hiển thị giá tiền VNĐ có hiệu ứng số chạy (count-up) khi giá trị thay đổi
 */
export default function PriceText({ value = 0, animate = true, style }) {
  const { colors, reduceMotion } = useTheme();
  const target = Number(value || 0);
  const [display, setDisplay] = useState(target);
  const animVal = useRef(new Animated.Value(target)).current;

  useEffect(() => {
    if (!animate || reduceMotion) {
      setDisplay(target);
      animVal.setValue(target);
      return undefined;
    }

    const listener = animVal.addListener(({ value: v }) => {
      setDisplay(Math.round(v));
    });

    Animated.timing(animVal, {
      toValue: target,
      duration: 240,
      useNativeDriver: false,
    }).start();

    return () => {
      animVal.removeListener(listener);
    };
  }, [target, animate, reduceMotion, animVal]);

  return (
    <Text style={[{ color: colors.primary, fontWeight: '800', fontSize: 15 }, style]}>
      {formatVND(display)}
    </Text>
  );
}
