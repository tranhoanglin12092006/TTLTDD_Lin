import React, { useEffect, useRef, useState } from 'react';
import { Animated, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useNavigation, useRouter } from 'expo-router';
import { useTheme } from '../theme';

function TabItem({ route, descriptor, isFocused, onPress, activeColor, isCenterCart }) {
  const { colors } = useTheme();
  const scale = useRef(new Animated.Value(isFocused ? 1.06 : 1)).current;
  const badgeScale = useRef(new Animated.Value(1)).current;
  const { options } = descriptor;
  const label = options.title ?? route.name;
  const badge = options.tabBarBadge;

  useEffect(() => {
    Animated.spring(scale, {
      toValue: isFocused ? 1.06 : 1,
      useNativeDriver: true,
      speed: 24,
      bounciness: 10,
    }).start();
  }, [isFocused, scale]);

  useEffect(() => {
    if (badge !== undefined && badge !== null && Number(badge) > 0) {
      Animated.sequence([
        Animated.spring(badgeScale, { toValue: 1.38, speed: 50, bounciness: 12, useNativeDriver: true }),
        Animated.spring(badgeScale, { toValue: 1, speed: 30, bounciness: 10, useNativeDriver: true }),
      ]).start();
    }
  }, [badge, badgeScale]);

  if (isCenterCart) {
    return (
      <Pressable onPress={onPress} style={styles.centerWrap} accessibilityLabel={label}>
        <Animated.View
          style={[
            styles.centerCircle,
            { backgroundColor: activeColor, transform: [{ scale }] },
          ]}
        >
          {options.tabBarIcon ? options.tabBarIcon({ color: '#FFFFFF', size: 22, focused: true }) : null}
          {badge !== undefined && badge !== null && Number(badge) > 0 && (
            <Animated.View style={[styles.centerBadge, { transform: [{ scale: badgeScale }] }]}>
              <Text style={styles.badgeText}>{badge > 99 ? '99+' : badge}</Text>
            </Animated.View>
          )}
        </Animated.View>
      </Pressable>
    );
  }

  const color = isFocused ? activeColor : colors.textMuted;

  return (
    <Pressable onPress={onPress} style={styles.tabItem}>
      <Animated.View style={[styles.iconWrap, isFocused && { backgroundColor: colors.primaryLight }, { transform: [{ scale }] }]}>
        {options.tabBarIcon ? options.tabBarIcon({ color, size: 20, focused: isFocused }) : null}
        {badge !== undefined && badge !== null && Number(badge) > 0 && (
          <Animated.View style={[styles.badge, { transform: [{ scale: badgeScale }] }]}>
            <Text style={styles.badgeText}>{badge > 99 ? '99+' : badge}</Text>
          </Animated.View>
        )}
      </Animated.View>
      <Text style={[styles.label, { color, fontWeight: isFocused ? '800' : '600' }]} numberOfLines={1}>
        {label}
      </Text>
    </Pressable>
  );
}

/**
 * Thanh điều hướng dưới chuẩn mẫu MilkyWay Café với nút Giỏ hàng tròn xanh nổi ở giữa
 */
export default function FloatingTabBar({ state, descriptors, navigation, emitter, navigateToTab, activeColor }) {
  const insets = useSafeAreaInsets();
  const { colors } = useTheme();
  const fallbackNav = useNavigation();
  const router = useRouter();
  const nav = navigation || fallbackNav;
  const resolvedActive = activeColor || colors.primary;
  const [pillWidth, setPillWidth] = useState(0);
  const indicatorX = useRef(new Animated.Value(0)).current;
  const routeCount = state?.routes?.length || 1;
  const tabWidth = pillWidth > 12 ? (pillWidth - 12) / routeCount : 0;

  useEffect(() => {
    if (tabWidth <= 0 || state?.index == null) return;
    Animated.spring(indicatorX, {
      toValue: state.index * tabWidth,
      speed: 22,
      bounciness: 8,
      useNativeDriver: true,
    }).start();
  }, [state?.index, tabWidth, indicatorX]);

  if (!state?.routes) return null;

  return (
    <View style={[styles.outer, { backgroundColor: colors.background, paddingBottom: Math.max(insets.bottom, 8) }]}>
      <View
        onLayout={(e) => setPillWidth(e.nativeEvent.layout.width)}
        style={[styles.pill, { backgroundColor: colors.tabBar, borderColor: colors.border }]}
      >
        {tabWidth > 0 ? (
          <Animated.View
            pointerEvents="none"
            style={[
              styles.slidingIndicator,
              {
                width: Math.max(24, tabWidth - 16),
                backgroundColor: resolvedActive,
                transform: [{ translateX: indicatorX }],
              },
            ]}
          />
        ) : null}
        {state.routes.map((route, index) => {
          const descriptor = descriptors?.[route.key] || {};
          const isFocused = state.index === index;
          const isCenterCart = route.name === 'cart' && state.routes.length === 5;

          const onPress = () => {
            const event = emitter?.emit
              ? emitter.emit({ type: 'tabPress', target: route.key, canPreventDefault: true })
              : typeof navigation?.emit === 'function'
                ? navigation.emit({ type: 'tabPress', target: route.key, canPreventDefault: true })
                : null;

            if (!isFocused && !event?.defaultPrevented) {
              if (typeof navigateToTab === 'function') {
                navigateToTab(route.key);
              } else if (typeof navigation?.navigate === 'function') {
                navigation.navigate(route.name, route.params);
              } else if (typeof nav?.navigate === 'function') {
                router.replace(route.name === 'index' ? './' : `./${route.name}`);
              }
            }
          };

          return (
            <TabItem
              key={route.key}
              route={route}
              descriptor={descriptor}
              isFocused={isFocused}
              onPress={onPress}
              activeColor={resolvedActive}
              isCenterCart={isCenterCart}
            />
          );
        })}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  outer: {
    paddingHorizontal: 12,
    paddingTop: 6,
  },
  pill: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 26,
    borderWidth: 1,
    paddingVertical: 6,
    paddingHorizontal: 6,
    shadowColor: '#163A24',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 6,
    position: 'relative',
  },
  slidingIndicator: {
    position: 'absolute',
    bottom: 2,
    left: 14,
    height: 3,
    borderRadius: 2,
  },
  tabItem: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 2,
  },
  iconWrap: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 14,
    position: 'relative',
  },
  label: {
    fontSize: 10,
  },
  centerWrap: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: -14,
  },
  centerCircle: {
    width: 50,
    height: 50,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#163A24',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.28,
    shadowRadius: 8,
    elevation: 6,
  },
  centerBadge: {
    position: 'absolute',
    top: -2,
    right: -2,
    minWidth: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: '#D6455D',
    borderWidth: 1.5,
    borderColor: '#FFFFFF',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badge: {
    position: 'absolute',
    top: -2,
    right: 2,
    minWidth: 16,
    height: 16,
    borderRadius: 8,
    backgroundColor: '#D6455D',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 4,
  },
  badgeText: {
    color: '#FFFFFF',
    fontSize: 9,
    fontWeight: '800',
  },
});
