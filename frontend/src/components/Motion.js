import React, { useEffect, useRef, useState } from 'react';
import { AccessibilityInfo, Animated, Easing, PanResponder, Pressable, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { triggerSuccessHaptic } from '../utils/haptics';

/**
 * Hiệu ứng xuất hiện mượt mà (Fade + Slide nhẹ lên) dùng GPU
 */
export function FadeInSlide({ children, delay = 0, duration = 340, offset = 14, style }) {
  const opacity = useRef(new Animated.Value(0)).current;
  const translateY = useRef(new Animated.Value(offset)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.timing(opacity, {
        toValue: 1,
        duration,
        delay,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(translateY, {
        toValue: 0,
        duration,
        delay,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start();
  }, [delay, duration, opacity, translateY]);

  return (
    <Animated.View style={[{ opacity, transform: [{ translateY }] }, style]}>
      {children}
    </Animated.View>
  );
}

/**
 * Hiệu ứng phóng to đàn hồi (ZoomIn Spring) cho modal, thẻ thành công
 */
export function ZoomInView({ children, delay = 0, style }) {
  const scale = useRef(new Animated.Value(0.85)).current;
  const opacity = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.timing(opacity, {
        toValue: 1,
        duration: 280,
        delay,
        useNativeDriver: true,
      }),
      Animated.spring(scale, {
        toValue: 1,
        delay,
        speed: 18,
        bounciness: 9,
        useNativeDriver: true,
      }),
    ]).start();
  }, [delay, opacity, scale]);

  return (
    <Animated.View style={[{ opacity, transform: [{ scale }] }, style]}>
      {children}
    </Animated.View>
  );
}

/**
 * Chấm trạng thái nhấp nháy trực tiếp (Live Pulse Dot)
 */
export function PulseDot({ color = '#059669', size = 8 }) {
  const scale = useRef(new Animated.Value(1)).current;
  const opacity = useRef(new Animated.Value(1)).current;

  useEffect(() => {
    const loop = Animated.loop(
      Animated.parallel([
        Animated.sequence([
          Animated.timing(scale, { toValue: 1.5, duration: 850, useNativeDriver: true }),
          Animated.timing(scale, { toValue: 1, duration: 850, useNativeDriver: true }),
        ]),
        Animated.sequence([
          Animated.timing(opacity, { toValue: 0.45, duration: 850, useNativeDriver: true }),
          Animated.timing(opacity, { toValue: 1, duration: 850, useNativeDriver: true }),
        ]),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [opacity, scale]);

  return (
    <Animated.View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: color,
        opacity,
        transform: [{ scale }],
      }}
    />
  );
}

/**
 * Nút/Thẻ có hiệu ứng nhấn đàn hồi (Spring Scale)
 */
export function SpringTouchable({ children, onPress, disabled, style, containerStyle, scaleTo = 0.96 }) {
  const scale = useRef(new Animated.Value(1)).current;

  const handlePressIn = () => {
    Animated.spring(scale, {
      toValue: scaleTo,
      useNativeDriver: true,
      speed: 45,
      bounciness: 6,
    }).start();
  };

  const handlePressOut = () => {
    Animated.spring(scale, {
      toValue: 1,
      useNativeDriver: true,
      speed: 35,
      bounciness: 8,
    }).start();
  };

  return (
    <Pressable
      onPress={onPress}
      disabled={disabled}
      onPressIn={handlePressIn}
      onPressOut={handlePressOut}
      style={containerStyle}
    >
      <Animated.View style={[{ transform: [{ scale }] }, style]}>{children}</Animated.View>
    </Pressable>
  );
}

/**
 * Nút quay lại tối giản chỉ có biểu tượng < (không khung header thô)
 */
export function BackButton({ floating = false, onPress }) {
  const router = useRouter();
  const handlePress = onPress || (() => router.back());

  return (
    <TouchableOpacity
      activeOpacity={0.75}
      onPress={handlePress}
      style={[styles.backBtn, floating && styles.backBtnFloating]}
      accessibilityLabel="Quay lại"
    >
      <Ionicons name="chevron-back" size={24} color="#1C1917" />
    </TouchableOpacity>
  );
}

/**
 * Nút Tim yêu thích với hiệu ứng nảy đàn hồi (Heart Pop)
 */
export function HeartPopButton({ active = false, onPress, size = 18, style }) {
  const scale = useRef(new Animated.Value(1)).current;

  const handlePress = (e) => {
    e?.stopPropagation?.();
    Animated.sequence([
      Animated.spring(scale, { toValue: 1.38, speed: 50, bounciness: 10, useNativeDriver: true }),
      Animated.spring(scale, { toValue: 1, speed: 30, bounciness: 12, useNativeDriver: true }),
    ]).start();
    onPress?.(e);
  };

  return (
    <Pressable onPress={handlePress} hitSlop={8} style={[styles.heartBtn, style]}>
      <Animated.View style={{ transform: [{ scale }] }}>
        <Ionicons
          name={active ? 'heart' : 'heart-outline'}
          size={size}
          color={active ? '#E11D48' : '#57534E'}
        />
      </Animated.View>
    </Pressable>
  );
}

/**
 * Nút Thêm nhanh (+) với hiệu ứng chuyển dấu tích xanh (✓)
 */
export function QuickAddButton({ onPress, disabled = false, style }) {
  const scale = useRef(new Animated.Value(1)).current;
  const [added, setAdded] = useState(false);
  const timerRef = useRef(null);

  useEffect(() => {
    return () => {
      if (timerRef.current) clearTimeout(timerRef.current);
    };
  }, []);

  const handlePress = (e) => {
    e?.stopPropagation?.();
    if (disabled) return;
    Animated.sequence([
      Animated.spring(scale, { toValue: 0.82, speed: 55, bounciness: 6, useNativeDriver: true }),
      Animated.spring(scale, { toValue: 1.15, speed: 45, bounciness: 12, useNativeDriver: true }),
      Animated.spring(scale, { toValue: 1, speed: 35, bounciness: 8, useNativeDriver: true }),
    ]).start();

    setAdded(true);
    if (timerRef.current) clearTimeout(timerRef.current);
    timerRef.current = setTimeout(() => setAdded(false), 1100);
    onPress?.(e);
  };

  return (
    <Pressable onPress={handlePress} disabled={disabled} hitSlop={6}>
      <Animated.View
        style={[
          styles.quickAddBtn,
          added && styles.quickAddBtnDone,
          disabled && styles.quickAddBtnDisabled,
          { transform: [{ scale }] },
          style,
        ]}
      >
        <Ionicons name={added ? 'checkmark' : 'add'} size={17} color="#FFFFFF" />
      </Animated.View>
    </Pressable>
  );
}

/**
 * Hiệu ứng xuất hiện lần lượt theo thứ tự (Stagger) cho danh sách/lưới
 */
export function StaggerItem({ index = 0, children, style }) {
  const delay = Math.min(index * 45, 320);
  return (
    <FadeInSlide delay={delay} duration={300} offset={12} style={style}>
      {children}
    </FadeInSlide>
  );
}

/**
 * Thanh trượt kéo-để-xác-nhận (Swipe to Confirm) cho Shipper
 */
export function SwipeToConfirm({ label = 'Kéo sang phải để xác nhận', onConfirm, disabled = false, color = '#059669' }) {
  const [trackWidth, setTrackWidth] = useState(260);
  const knobSize = 44;
  const maxX = Math.max(40, trackWidth - knobSize - 8);
  const maxXRef = useRef(maxX);
  maxXRef.current = maxX;
  const disabledRef = useRef(disabled);
  disabledRef.current = disabled;
  const onConfirmRef = useRef(onConfirm);
  onConfirmRef.current = onConfirm;

  const panX = useRef(new Animated.Value(0)).current;
  const confirmedRef = useRef(false);

  const responder = useRef(
    PanResponder.create({
      onStartShouldSetPanResponder: () => !disabledRef.current,
      onStartShouldSetPanResponderCapture: () => !disabledRef.current,
      onMoveShouldSetPanResponder: (_, g) => !disabledRef.current && Math.abs(g.dx) > 2,
      onMoveShouldSetPanResponderCapture: (_, g) => !disabledRef.current && Math.abs(g.dx) > 4,
      onPanResponderTerminationRequest: () => false,
      onPanResponderMove: (_, g) => {
        if (disabledRef.current || confirmedRef.current) return;
        const limit = maxXRef.current;
        const next = Math.max(0, Math.min(limit, g.dx));
        panX.setValue(next);
      },
      onPanResponderRelease: (_, g) => {
        if (disabledRef.current) return;
        const limit = maxXRef.current;
        if (g.dx >= limit * 0.58 && !confirmedRef.current) {
          confirmedRef.current = true;
          Animated.spring(panX, { toValue: limit, useNativeDriver: true, speed: 30 }).start(() => {
            triggerSuccessHaptic();
            onConfirmRef.current?.();
            setTimeout(() => {
              confirmedRef.current = false;
              Animated.spring(panX, { toValue: 0, useNativeDriver: true, speed: 25 }).start();
            }, 900);
          });
        } else {
          Animated.spring(panX, { toValue: 0, useNativeDriver: true, speed: 25 }).start();
        }
      },
      onPanResponderTerminate: () => {
        if (!confirmedRef.current) {
          Animated.spring(panX, { toValue: 0, useNativeDriver: true, speed: 25 }).start();
        }
      },
    })
  ).current;

  return (
    <View
      onLayout={(e) => setTrackWidth(e.nativeEvent.layout.width)}
      style={[
        styles.swipeTrack,
        { backgroundColor: disabled ? '#E7E5E4' : `${color}1A`, borderColor: `${color}44` },
      ]}
    >
      <Text style={[styles.swipeLabel, { color: disabled ? '#78716C' : color }]} numberOfLines={1}>
        {label}
      </Text>
      <Animated.View
        {...responder.panHandlers}
        style={[
          styles.swipeKnob,
          { backgroundColor: disabled ? '#A8A29E' : color, transform: [{ translateX: panX }] },
        ]}
      >
        <Ionicons name="chevron-forward" size={20} color="#FFFFFF" />
      </Animated.View>
    </View>
  );
}

/**
 * Hiệu ứng hơi cà phê bay lên tự động (Steaming Coffee)
 */
export function SteamingAura({ color = '#C68B59' }) {
  const y1 = useRef(new Animated.Value(0)).current;
  const op1 = useRef(new Animated.Value(0.75)).current;

  useEffect(() => {
    const loop = Animated.loop(
      Animated.parallel([
        Animated.sequence([
          Animated.timing(y1, { toValue: -12, duration: 1400, easing: Easing.out(Easing.quad), useNativeDriver: true }),
          Animated.timing(y1, { toValue: 0, duration: 0, useNativeDriver: true }),
        ]),
        Animated.sequence([
          Animated.timing(op1, { toValue: 0.1, duration: 1400, useNativeDriver: true }),
          Animated.timing(op1, { toValue: 0.75, duration: 0, useNativeDriver: true }),
        ]),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [op1, y1]);

  return (
    <Animated.View style={[styles.steamRow, { opacity: op1, transform: [{ translateY: y1 }] }]}>
      <View style={[styles.steamWisp, { backgroundColor: color }]} />
      <View style={[styles.steamWisp, { height: 11, backgroundColor: color }]} />
      <View style={[styles.steamWisp, { backgroundColor: color }]} />
    </Animated.View>
  );
}

/**
 * Thanh trên tối giản cho các trang phụ: chỉ gồm nút < và tiêu đề gọn
 */
export function MinimalHeader({ title, rightSlot = null }) {
  return (
    <View style={styles.minHeader}>
      <BackButton />
      {title ? (
        <View style={styles.minTitleWrap}>
          <Animated.Text style={styles.minTitle} numberOfLines={1}>
            {title}
          </Animated.Text>
        </View>
      ) : (
        <View style={{ flex: 1 }} />
      )}
      {rightSlot || <View style={{ width: 40 }} />}
    </View>
  );
}

const styles = StyleSheet.create({
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#FFFFFF',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#78350F',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.1,
    shadowRadius: 6,
    elevation: 3,
  },
  backBtnFloating: {
    backgroundColor: 'rgba(255, 255, 255, 0.92)',
  },
  minHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingTop: 6,
    paddingBottom: 10,
    gap: 10,
  },
  minTitleWrap: { flex: 1 },
  minTitle: { fontSize: 18, fontWeight: '800', color: '#1C1917' },
  heartBtn: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: 'rgba(255, 255, 255, 0.92)',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#78350F',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.12,
    shadowRadius: 4,
    elevation: 2,
  },
  quickAddBtn: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: '#4A2E1B',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#2B1B12',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.22,
    shadowRadius: 4,
    elevation: 3,
  },
  quickAddBtnDone: {
    backgroundColor: '#163A24',
  },
  quickAddBtnDisabled: {
    backgroundColor: '#A8A29E',
    opacity: 0.6,
  },
  swipeTrack: {
    height: 52,
    borderRadius: 26,
    borderWidth: 1,
    justifyContent: 'center',
    alignItems: 'center',
    paddingHorizontal: 4,
    position: 'relative',
    overflow: 'hidden',
  },
  swipeLabel: {
    fontSize: 13,
    fontWeight: '700',
    paddingLeft: 32,
  },
  swipeKnob: {
    position: 'absolute',
    left: 4,
    width: 44,
    height: 44,
    borderRadius: 22,
    alignItems: 'center',
    justifyContent: 'center',
  },
  steamRow: {
    flexDirection: 'row',
    gap: 5,
    alignItems: 'flex-end',
    justifyContent: 'center',
    marginBottom: 4,
  },
  steamWisp: {
    width: 3,
    height: 8,
    borderRadius: 2,
  },
});

/**
 * Vuốt sang trái để xóa món trong Giỏ hàng, thu nhỏ & trượt mất mượt mà
 */
export function SwipeToDeleteRow({ children, onDelete }) {
  const translateX = useRef(new Animated.Value(0)).current;
  const scale = useRef(new Animated.Value(1)).current;
  const opacity = useRef(new Animated.Value(1)).current;
  const deletingRef = useRef(false);

  const triggerRemove = () => {
    if (deletingRef.current) return;
    deletingRef.current = true;
    Animated.parallel([
      Animated.timing(translateX, { toValue: -320, duration: 240, easing: Easing.in(Easing.cubic), useNativeDriver: true }),
      Animated.timing(scale, { toValue: 0.85, duration: 240, useNativeDriver: true }),
      Animated.timing(opacity, { toValue: 0, duration: 220, useNativeDriver: true }),
    ]).start(() => {
      onDelete?.();
    });
  };

  const responder = useRef(
    PanResponder.create({
      onMoveShouldSetPanResponder: (_, g) => Math.abs(g.dx) > 10 && Math.abs(g.dx) > Math.abs(g.dy) * 1.4,
      onPanResponderMove: (_, g) => {
        if (g.dx < 0) {
          translateX.setValue(Math.max(-140, g.dx));
        }
      },
      onPanResponderRelease: (_, g) => {
        if (g.dx < -78) {
          triggerRemove();
        } else {
          Animated.spring(translateX, { toValue: 0, speed: 24, bounciness: 8, useNativeDriver: true }).start();
        }
      },
    })
  ).current;

  return (
    <View style={{ position: 'relative' }}>
      <Animated.View
        {...responder.panHandlers}
        style={{
          opacity,
          transform: [{ translateX }, { scale }],
        }}
      >
        {typeof children === 'function' ? children(triggerRemove) : children}
      </Animated.View>
    </View>
  );
}

const CONFETTI_COLORS = ['#E6C67A', '#10B981', '#FF8FA3', '#163A24', '#F59E0B'];

/**
 * Pháo giấy (Confetti) tung rơi khi đặt hàng thành công
 */
export function ConfettiBurst() {
  const [reduceMotion, setReduceMotion] = useState(false);
  const particles = useRef(
    Array.from({ length: 14 }, (_, i) => ({
      x: (i - 6.5) * 24,
      y: new Animated.Value(-20),
      op: new Animated.Value(1),
      rot: new Animated.Value(0),
      color: CONFETTI_COLORS[i % CONFETTI_COLORS.length],
      size: i % 2 === 0 ? 8 : 6,
    }))
  ).current;

  useEffect(() => {
    AccessibilityInfo.isReduceMotionEnabled().then((r) => setReduceMotion(!!r)).catch(() => {});
  }, []);

  useEffect(() => {
    if (reduceMotion) return;
    const anims = particles.map((p, idx) =>
      Animated.parallel([
        Animated.timing(p.y, {
          toValue: 220 + (idx % 4) * 35,
          duration: 1400 + idx * 70,
          delay: idx * 35,
          easing: Easing.out(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(p.rot, {
          toValue: 1,
          duration: 1400 + idx * 70,
          delay: idx * 35,
          useNativeDriver: true,
        }),
        Animated.timing(p.op, {
          toValue: 0,
          duration: 1400 + idx * 70,
          delay: idx * 35,
          useNativeDriver: true,
        }),
      ])
    );
    Animated.parallel(anims).start();
  }, [particles, reduceMotion]);

  if (reduceMotion) return null;

  return (
    <View pointerEvents="none" style={{ position: 'absolute', top: 10, left: 0, right: 0, alignItems: 'center', zIndex: 20 }}>
      {particles.map((p, idx) => {
        const rotate = p.rot.interpolate({
          inputRange: [0, 1],
          outputRange: ['0deg', idx % 2 === 0 ? '360deg' : '-360deg'],
        });
        return (
          <Animated.View
            key={idx}
            style={{
              position: 'absolute',
              width: p.size,
              height: p.size * 1.4,
              borderRadius: 2,
              backgroundColor: p.color,
              opacity: p.op,
              transform: [{ translateX: p.x }, { translateY: p.y }, { rotate }],
            }}
          />
        );
      })}
    </View>
  );
}

/**
 * Số liệu chạy tăng dần (Count-Up) cho Admin Dashboard
 */
export function CountUpNumber({ value = 0, formatter, style }) {
  const [display, setDisplay] = useState(value);
  const anim = useRef(new Animated.Value(0)).current;
  const target = Number(value || 0);

  useEffect(() => {
    anim.setValue(0);
    const id = anim.addListener(({ value: v }) => {
      setDisplay(Math.round(target * v));
    });
    Animated.timing(anim, {
      toValue: 1,
      duration: 650,
      easing: Easing.out(Easing.cubic),
      useNativeDriver: false,
    }).start();
    return () => anim.removeListener(id);
  }, [target, anim]);

  return <Text style={style}>{formatter ? formatter(display) : display}</Text>;
}

/**
 * Cột biểu đồ vẽ dần từ dưới lên (Animated Bar) cho Admin Dashboard
 */
export function AnimatedBar({ height = 40, color = '#163A24', delay = 0 }) {
  const scaleY = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.timing(scaleY, {
      toValue: 1,
      duration: 520,
      delay,
      easing: Easing.out(Easing.cubic),
      useNativeDriver: true,
    }).start();
  }, [delay, scaleY]);

  return (
    <View style={{ height, justifyContent: 'flex-end', overflow: 'hidden' }}>
      <Animated.View
        style={{
          width: 18,
          height,
          borderRadius: 6,
          backgroundColor: color,
          transform: [
            { translateY: height / 2 },
            { scaleY },
            { translateY: -height / 2 },
          ],
        }}
      />
    </View>
  );
}
