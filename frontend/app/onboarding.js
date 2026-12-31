import React, { useEffect, useRef, useState } from 'react';
import { Animated, Dimensions, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useRouter } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import { Image } from 'expo-image';
import LottieView from 'lottie-react-native';
import { SpringTouchable } from '../src/components/Motion';
import { triggerLightHaptic } from '../src/utils/haptics';

const { width } = Dimensions.get('window');

const SLIDES = [
  {
    key: 'craft',
    title: 'MilkyWay Café',
    subtitle: 'Thức uống thủ công chuẩn vị\nXanh rêu · Kem sữa · Vàng Champagne',
    image: require('../assets/brand_logo.jpg'),
    badge: 'NGUYÊN CHẤT 100%',
  },
  {
    key: 'custom',
    title: 'Tùy chỉnh theo gu riêng',
    subtitle: 'Chọn size S/M/L, mức đường, mức đá\nvà tối đa 5 loại topping yêu thích.',
    image: require('../assets/categories/cat_milk_tea.jpg'),
    badge: 'CHUẨN BARISTA',
  },
  {
    key: 'fast',
    title: 'Giao nhanh tận nơi',
    subtitle: 'Theo dõi đơn hàng trực tiếp từng bước\ntừ quầy pha chế đến tận tay bạn.',
    image: require('../assets/delivery_scooter.jpg'),
    badge: 'TRONG 20 PHÚT',
  },
];

export default function OnboardingScreen() {
  const router = useRouter();
  const scrollX = useRef(new Animated.Value(0)).current;
  const floatY = useRef(new Animated.Value(0)).current;
  const scrollRef = useRef(null);
  const [page, setPage] = useState(0);

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(floatY, { toValue: -8, duration: 1500, useNativeDriver: true }),
        Animated.timing(floatY, { toValue: 0, duration: 1500, useNativeDriver: true }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [floatY]);

  const finishOnboarding = async () => {
    triggerLightHaptic();
    try {
      await AsyncStorage.setItem('has_seen_onboarding', '1');
    } catch {}
    router.replace('/(tabs)');
  };

  const handleNext = () => {
    triggerLightHaptic();
    if (page < SLIDES.length - 1) {
      scrollRef.current?.scrollTo({ x: (page + 1) * width, animated: true });
    } else {
      finishOnboarding();
    }
  };

  return (
    <LinearGradient colors={['#102A1A', '#163A24', '#1F4B30']} style={styles.gradient}>
      <SafeAreaView style={styles.safe}>
        <View style={styles.topRow}>
          <View style={styles.steamLogoWrap}>
            <LottieView
              source={require('../assets/lottie/coffee_steam.json')}
              autoPlay
              loop
              style={styles.steamLottie}
            />
            <Text style={styles.brandSmall}>MILKYWAY CAFÉ</Text>
          </View>
          <TouchableOpacity onPress={finishOnboarding} style={styles.skipBtn}>
            <Text style={styles.skipText}>Bỏ qua</Text>
          </TouchableOpacity>
        </View>

        <Animated.ScrollView
          ref={scrollRef}
          horizontal
          pagingEnabled
          showsHorizontalScrollIndicator={false}
          scrollEventThrottle={16}
          onMomentumScrollEnd={(e) => {
            const idx = Math.round(e.nativeEvent.contentOffset.x / width);
            setPage(idx);
          }}
          onScroll={Animated.event(
            [{ nativeEvent: { contentOffset: { x: scrollX } } }],
            { useNativeDriver: true }
          )}
        >
          {SLIDES.map((slide, idx) => {
            const inputRange = [(idx - 1) * width, idx * width, (idx + 1) * width];
            const translateX = scrollX.interpolate({
              inputRange,
              outputRange: [40, 0, -40],
              extrapolate: 'clamp',
            });
            const scale = scrollX.interpolate({
              inputRange,
              outputRange: [0.84, 1, 0.84],
              extrapolate: 'clamp',
            });
            const rotate = scrollX.interpolate({
              inputRange,
              outputRange: ['6deg', '0deg', '-6deg'],
              extrapolate: 'clamp',
            });

            return (
              <View key={slide.key} style={[styles.slide, { width }]}>
                <Animated.View
                  style={[
                    styles.visualCard,
                    { transform: [{ translateX }, { translateY: floatY }, { scale }, { rotate }] },
                  ]}
                >
                  <Image source={slide.image} style={styles.slideImg} contentFit="cover" />
                </Animated.View>
                <View style={styles.badge}>
                  <Text style={styles.badgeText}>{slide.badge}</Text>
                </View>
                <Text style={styles.title}>{slide.title}</Text>
                <Text style={styles.subtitle}>{slide.subtitle}</Text>
              </View>
            );
          })}
        </Animated.ScrollView>

        {/* Chấm chỉ báo chuyển động theo scrollX */}
        <View style={styles.footer}>
          <View style={styles.dotsRow}>
            {SLIDES.map((s, idx) => {
              const dotScale = scrollX.interpolate({
                inputRange: [(idx - 1) * width, idx * width, (idx + 1) * width],
                outputRange: [1, 1.8, 1],
                extrapolate: 'clamp',
              });
              const dotOpacity = scrollX.interpolate({
                inputRange: [(idx - 1) * width, idx * width, (idx + 1) * width],
                outputRange: [0.35, 1, 0.35],
                extrapolate: 'clamp',
              });
              return (
                <Animated.View
                  key={s.key}
                  style={[styles.dot, { opacity: dotOpacity, transform: [{ scaleX: dotScale }] }]}
                />
              );
            })}
          </View>

          <SpringTouchable style={styles.ctaBtn} onPress={handleNext} scaleTo={0.96}>
            <Text style={styles.ctaText}>
              {page === SLIDES.length - 1 ? 'Bắt đầu đặt món →' : 'Tiếp tục →'}
            </Text>
          </SpringTouchable>
          {page === SLIDES.length - 1 && (
            <TouchableOpacity onPress={() => router.replace('/(auth)/login')} style={{ alignItems: 'center' }}>
              <Text style={{ color: '#E6C67A', fontSize: 13, fontWeight: '700' }}>
                Đã có tài khoản? Đăng nhập ngay
              </Text>
            </TouchableOpacity>
          )}
        </View>
      </SafeAreaView>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  gradient: { flex: 1 },
  safe: { flex: 1 },
  topRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingTop: 6,
  },
  steamLogoWrap: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  steamLottie: { width: 42, height: 42 },
  brandSmall: { color: '#E6C67A', fontSize: 13, fontWeight: '800', letterSpacing: 1.2 },
  skipBtn: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.12)',
  },
  skipText: { color: '#F7E7B7', fontSize: 12, fontWeight: '700' },
  slide: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 28,
  },
  visualCard: {
    width: 220,
    height: 220,
    borderRadius: 42,
    overflow: 'hidden',
    borderWidth: 2.5,
    borderColor: 'rgba(230, 198, 122, 0.65)',
    backgroundColor: '#FAF3EB',
    marginBottom: 24,
  },
  slideImg: { width: '100%', height: '100%' },
  badge: {
    backgroundColor: 'rgba(230, 198, 122, 0.18)',
    borderWidth: 1,
    borderColor: 'rgba(230, 198, 122, 0.5)',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
    marginBottom: 12,
  },
  badgeText: { color: '#F7E7B7', fontSize: 10, fontWeight: '800', letterSpacing: 1 },
  title: { fontSize: 26, fontWeight: '900', color: '#FFFFFF', textAlign: 'center' },
  subtitle: {
    fontSize: 14,
    color: '#D8E6DD',
    textAlign: 'center',
    lineHeight: 21,
    marginTop: 10,
  },
  footer: { paddingHorizontal: 24, paddingBottom: 20, gap: 18 },
  dotsRow: { flexDirection: 'row', justifyContent: 'center', gap: 10 },
  dot: {
    width: 10,
    height: 6,
    borderRadius: 3,
    backgroundColor: '#E6C67A',
  },
  ctaBtn: {
    backgroundColor: '#FAF3EB',
    borderRadius: 20,
    paddingVertical: 15,
    alignItems: 'center',
  },
  ctaText: { color: '#163A24', fontSize: 15, fontWeight: '800' },
});
