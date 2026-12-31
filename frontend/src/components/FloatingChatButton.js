import React, { useEffect, useRef } from 'react';
import { Animated, Pressable, StyleSheet, View } from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../theme';
import { triggerLightHaptic } from '../utils/haptics';

/**
 * Nút chat hỗ trợ nổi ở góc dưới bên phải (nhấp nháy nhẹ thu hút chú ý)
 */
export default function FloatingChatButton() {
  const router = useRouter();
  const { colors, reduceMotion } = useTheme();
  const pulse = useRef(new Animated.Value(1)).current;

  useEffect(() => {
    if (reduceMotion) return undefined;
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, { toValue: 1.12, duration: 1300, useNativeDriver: true }),
        Animated.timing(pulse, { toValue: 1, duration: 1300, useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [pulse, reduceMotion]);

  return (
    <View pointerEvents="box-none" style={styles.container}>
      <Animated.View style={[styles.pulseRing, { backgroundColor: `${colors.primary}28`, transform: [{ scale: pulse }] }]} />
      <Pressable
        onPress={() => {
          triggerLightHaptic();
          router.push('/support-chat');
        }}
        style={[styles.btn, { backgroundColor: colors.primary, borderColor: '#E6C67A' }]}
        accessibilityLabel="Mở hỗ trợ khách hàng"
      >
        <Ionicons name="chatbubble-ellipses" size={22} color="#FFFFFF" />
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    position: 'absolute',
    right: 16,
    bottom: 94,
    zIndex: 40,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pulseRing: {
    position: 'absolute',
    width: 58,
    height: 58,
    borderRadius: 29,
  },
  btn: {
    width: 50,
    height: 50,
    borderRadius: 25,
    borderWidth: 1.5,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#102A1A',
    shadowOpacity: 0.25,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 4 },
    elevation: 6,
  },
});
