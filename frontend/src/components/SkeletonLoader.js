import React, { useEffect, useRef } from 'react';
import { Animated, StyleSheet, View } from 'react-native';

/**
 * Thẻ Skeleton nhấp nháy mượt khi đang tải thực đơn
 */
export function ProductGridSkeleton({ count = 4 }) {
  const pulse = useRef(new Animated.Value(0.45)).current;

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, { toValue: 1, duration: 700, useNativeDriver: true }),
        Animated.timing(pulse, { toValue: 0.45, duration: 700, useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [pulse]);

  return (
    <View style={styles.grid}>
      {Array.from({ length: count }).map((_, idx) => (
        <Animated.View key={idx} style={[styles.card, { opacity: pulse }]}>
          <View style={styles.img} />
          <View style={styles.body}>
            <View style={styles.lineShort} />
            <View style={styles.lineLong} />
            <View style={styles.linePrice} />
          </View>
        </Animated.View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    paddingHorizontal: 16,
    gap: 12,
    paddingTop: 8,
  },
  card: {
    width: '48%',
    backgroundColor: '#FFFFFF',
    borderRadius: 20,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  img: { height: 150, backgroundColor: '#FEF3C7' },
  body: { padding: 10, gap: 6 },
  lineShort: { height: 10, width: '50%', borderRadius: 6, backgroundColor: '#F5EFE6' },
  lineLong: { height: 14, width: '90%', borderRadius: 6, backgroundColor: '#F5EFE6' },
  linePrice: { height: 14, width: '40%', borderRadius: 6, backgroundColor: '#FDE68A' },
});
