import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, StyleSheet, Text, View } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { Redirect } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import { Image } from 'expo-image';
import LottieView from 'lottie-react-native';
import { useAuth } from '../src/context/AuthContext';

export default function IndexScreen() {
  const { homeRoute, isInitializing, isAuthenticated } = useAuth();
  const [checkedOnboarding, setCheckedOnboarding] = useState(false);
  const [needsOnboarding, setNeedsOnboarding] = useState(false);
  const [splashDone, setSplashDone] = useState(false);

  const logoScale = useRef(new Animated.Value(0.8)).current;
  const logoOpacity = useRef(new Animated.Value(0)).current;
  const floatY = useRef(new Animated.Value(0)).current;
  const haloScale = useRef(new Animated.Value(0.95)).current;
  const progress = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.parallel([
      Animated.timing(logoOpacity, {
        toValue: 1,
        duration: 500,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.spring(logoScale, {
        toValue: 1,
        speed: 14,
        bounciness: 10,
        useNativeDriver: true,
      }),
      Animated.timing(progress, {
        toValue: 1,
        duration: 1050,
        easing: Easing.inOut(Easing.cubic),
        useNativeDriver: false,
      }),
    ]).start();

    const floatLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(floatY, { toValue: -7, duration: 1200, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
        Animated.timing(floatY, { toValue: 0, duration: 1200, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
      ])
    );
    const haloLoop = Animated.loop(
      Animated.sequence([
        Animated.timing(haloScale, { toValue: 1.12, duration: 1100, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
        Animated.timing(haloScale, { toValue: 0.95, duration: 1100, easing: Easing.inOut(Easing.sin), useNativeDriver: true }),
      ])
    );
    floatLoop.start();
    haloLoop.start();

    const timer = setTimeout(() => setSplashDone(true), 1150);

    AsyncStorage.getItem('has_seen_onboarding')
      .then((val) => {
        setNeedsOnboarding(val !== '1' && !isAuthenticated);
      })
      .catch(() => {})
      .finally(() => setCheckedOnboarding(true));

    return () => {
      clearTimeout(timer);
      floatLoop.stop();
      haloLoop.stop();
    };
  }, [isAuthenticated, floatY, haloScale, logoOpacity, logoScale, progress]);

  if (!isInitializing && checkedOnboarding && splashDone) {
    if (needsOnboarding) {
      return <Redirect href="/onboarding" />;
    }
    return <Redirect href={homeRoute} />;
  }

  const barWidth = progress.interpolate({
    inputRange: [0, 1],
    outputRange: ['12%', '100%'],
  });

  return (
    <LinearGradient colors={['#0D2416', '#163A24', '#1F4B30']} style={styles.container}>
      <View style={styles.ambientTop} />
      <View style={styles.ambientBottom} />

      <Animated.View
        style={[
          styles.centerWrap,
          { opacity: logoOpacity, transform: [{ scale: logoScale }, { translateY: floatY }] },
        ]}
      >
        <LottieView
          source={require('../assets/lottie/coffee_steam.json')}
          autoPlay
          loop
          style={styles.steamLottie}
        />

        <View style={styles.logoHolder}>
          <Animated.View style={[styles.haloRing, { transform: [{ scale: haloScale }] }]} />
          <Image
            source={require('../assets/brand_logo.jpg')}
            style={styles.logoImg}
            contentFit="cover"
          />
        </View>

        <Text style={styles.brandTitle}>MilkyWay Café</Text>
        <Text style={styles.brandSub}>Thủ công · Đậm vị · Giao nhanh tận nơi</Text>
      </Animated.View>

      <View style={styles.loadingWrap}>
        <View style={styles.progressTrack}>
          <Animated.View style={[styles.progressFill, { width: barWidth }]} />
        </View>
        <Text style={styles.loadingText}>Đang pha chế trải nghiệm...</Text>
      </View>
    </LinearGradient>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 28,
  },
  ambientTop: {
    position: 'absolute',
    top: -90,
    right: -60,
    width: 240,
    height: 240,
    borderRadius: 120,
    backgroundColor: 'rgba(230, 198, 122, 0.08)',
  },
  ambientBottom: {
    position: 'absolute',
    bottom: -100,
    left: -70,
    width: 260,
    height: 260,
    borderRadius: 130,
    backgroundColor: 'rgba(123, 160, 91, 0.1)',
  },
  centerWrap: {
    alignItems: 'center',
  },
  steamLottie: {
    width: 84,
    height: 64,
    marginBottom: -10,
  },
  logoHolder: {
    width: 136,
    height: 136,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 20,
  },
  haloRing: {
    position: 'absolute',
    width: 150,
    height: 150,
    borderRadius: 75,
    borderWidth: 2,
    borderColor: 'rgba(230, 198, 122, 0.45)',
    backgroundColor: 'rgba(230, 198, 122, 0.08)',
  },
  logoImg: {
    width: 124,
    height: 124,
    borderRadius: 36,
    borderWidth: 2.5,
    borderColor: '#E6C67A',
  },
  brandTitle: {
    fontSize: 30,
    fontWeight: '900',
    color: '#FFFFFF',
    letterSpacing: 0.6,
  },
  brandSub: {
    marginTop: 8,
    fontSize: 13,
    fontWeight: '600',
    color: '#E6C67A',
    letterSpacing: 0.4,
  },
  loadingWrap: {
    position: 'absolute',
    bottom: 64,
    width: '72%',
    alignItems: 'center',
    gap: 10,
  },
  progressTrack: {
    width: '100%',
    height: 5,
    borderRadius: 3,
    backgroundColor: 'rgba(255,255,255,0.16)',
    overflow: 'hidden',
  },
  progressFill: {
    height: '100%',
    borderRadius: 3,
    backgroundColor: '#E6C67A',
  },
  loadingText: {
    fontSize: 12,
    color: '#D8E6DD',
    fontWeight: '600',
  },
});
