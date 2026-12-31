import React, { useEffect, useMemo } from 'react';
import { ScrollView, Share, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import LottieView from 'lottie-react-native';
import { MinimalHeader, PulseDot, SpringTouchable, ZoomInView, ConfettiBurst } from '../../src/components/Motion';
import { formatVND } from '../../src/utils/format';
import { triggerLightHaptic, triggerSuccessHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';

const STEPS = [
  { key: 'placed', label: 'Đã đặt', done: true },
  { key: 'preparing', label: 'Đang chuẩn bị', active: true },
  { key: 'delivering', label: 'Đang giao' },
  { key: 'delivered', label: 'Đã giao' },
];

function pad2(n) {
  return String(n).padStart(2, '0');
}

function formatHHMM(date) {
  return `${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
}

export default function OrderSuccessScreen() {
  const router = useRouter();
  const { colors, isDark } = useTheme();
  const { id, code, total } = useLocalSearchParams();

  useEffect(() => {
    triggerSuccessHaptic();
  }, []);

  const { placedAt, etaWindow } = useMemo(() => {
    const now = new Date();
    const etaStart = new Date(now.getTime() + 20 * 60 * 1000);
    const etaEnd = new Date(now.getTime() + 40 * 60 * 1000);
    return {
      placedAt: formatHHMM(now),
      etaWindow: `${formatHHMM(etaStart)} - ${formatHHMM(etaEnd)}`,
    };
  }, []);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Theo dõi đơn hàng" onPress={() => router.replace('/(tabs)')} />
      <ScrollView contentContainerStyle={styles.wrap} showsVerticalScrollIndicator={false}>
        <ConfettiBurst />
        <ZoomInView style={{ width: '100%' }}>
          <View style={[styles.container, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <ZoomInView delay={60}>
              <View style={styles.lottieWrap}>
                <LottieView
                  source={require('../../assets/lottie/order_success.json')}
                  autoPlay
                  loop={false}
                  style={styles.lottie}
                />
              </View>
            </ZoomInView>

            <Text style={[styles.title, { color: colors.text }]}>Đặt hàng thành công!</Text>
            <View
              style={[
                styles.orderPill,
                {
                  backgroundColor: isDark ? 'rgba(16,185,129,0.16)' : '#ECFDF5',
                  borderColor: isDark ? 'rgba(16,185,129,0.35)' : '#A7F3D0',
                },
              ]}
            >
              <Ionicons name="receipt-outline" size={14} color="#059669" />
              <Text style={styles.orderPillText}>
                #{code || 'MW20261216'}
                {Number(total || 0) > 0 ? ` · ${formatVND(Number(total))}` : ''}
              </Text>
            </View>
            <Text style={[styles.subtitle, { color: colors.textMuted }]}>
              Đơn hàng đã được xác nhận và gửi tới quầy pha chế
            </Text>

            {/* Timeline 4 bước nằm ngang */}
            <View style={styles.timelineWrap}>
              <View style={[styles.trackBg, { backgroundColor: colors.border }]} />
              <View style={styles.trackFill} />
              <View style={styles.stepsRow}>
                {STEPS.map((st) => (
                  <View key={st.key} style={styles.stepItem}>
                    <View style={styles.dotHolder}>
                      {st.active ? (
                        <View style={styles.dotActiveRing}>
                          <PulseDot color="#10B981" size={11} />
                        </View>
                      ) : (
                        <View
                          style={[
                            styles.dot,
                            { borderColor: colors.surface },
                            st.done && styles.dotDone,
                          ]}
                        />
                      )}
                    </View>
                    <Text
                      style={[
                        styles.stepLabel,
                        { color: colors.textMuted },
                        (st.done || st.active) && [styles.stepLabelBold, { color: colors.text }],
                      ]}
                    >
                      {st.label}
                    </Text>
                    {st.done ? <Text style={[styles.stepTime, { color: colors.textMuted }]}>{placedAt}</Text> : null}
                  </View>
                ))}
              </View>
            </View>

            {/* Thẻ minh họa shipper & dự kiến giao */}
            <View
              style={[
                styles.etaCard,
                { backgroundColor: isDark ? '#292524' : '#F7EBDD', borderColor: colors.border },
              ]}
            >
              <Image
                source={require('../../assets/delivery_scooter.jpg')}
                style={styles.scooterImg}
                contentFit="cover"
              />
              <View style={styles.etaInfo}>
                <Text style={[styles.etaLabel, { color: colors.textMuted }]}>Dự kiến giao</Text>
                <Text style={[styles.etaTime, { color: colors.text }]}>{etaWindow}</Text>
                <Text style={[styles.etaDay, { color: colors.textMuted }]}>Hôm nay</Text>
              </View>
              <SpringTouchable
                scaleTo={0.92}
                style={{
                  backgroundColor: isDark ? 'rgba(217,119,6,0.2)' : '#FFFFFF',
                  padding: 10,
                  borderRadius: 999,
                }}
                onPress={async () => {
                  triggerLightHaptic();
                  try {
                    await Share.share({
                      message: `Đơn hàng MilkyWay Café #${code || 'MW20261216'} đã được đặt thành công! Dự kiến giao: ${etaWindow} hôm nay.`,
                    });
                  } catch {}
                }}
              >
                <Ionicons name="share-social-outline" size={18} color="#D97706" />
              </SpringTouchable>
            </View>

            <SpringTouchable
              containerStyle={{ width: '100%' }}
              style={styles.primaryBtn}
              onPress={() => {
                triggerLightHaptic();
                if (id) router.replace(`/order/${id}`);
                else router.replace('/(tabs)/orders');
              }}
              scaleTo={0.97}
            >
              <Text style={styles.primaryBtnText}>Xem chi tiết đơn hàng →</Text>
            </SpringTouchable>

            <SpringTouchable
              style={styles.homeLinkBtn}
              onPress={() => {
                triggerLightHaptic();
                router.replace('/(tabs)');
              }}
              scaleTo={0.97}
            >
              <Text style={[styles.homeLinkText, { color: isDark ? '#6EE7B7' : '#163A24' }]}>
                Về trang chủ
              </Text>
            </SpringTouchable>
          </View>
        </ZoomInView>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FAF3EB' },
  wrap: {
    flexGrow: 1,
    justifyContent: 'center',
    paddingHorizontal: 20,
    paddingVertical: 16,
  },
  container: {
    width: '100%',
    alignItems: 'center',
    borderRadius: 30,
    padding: 22,
    borderWidth: 1,
    shadowColor: '#1C1917',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.08,
    shadowRadius: 20,
    elevation: 5,
  },
  orderPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 14,
    paddingVertical: 6,
    borderRadius: 999,
    borderWidth: 1,
    marginTop: 10,
  },
  orderPillText: {
    fontSize: 13,
    fontWeight: '800',
    color: '#059669',
  },
  lottieWrap: {
    width: 112,
    height: 112,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 8,
  },
  lottie: {
    width: 112,
    height: 112,
  },
  title: {
    fontSize: 22,
    fontWeight: '800',
    color: '#1F1612',
    textAlign: 'center',
  },
  subtitle: {
    fontSize: 13,
    color: '#65564D',
    textAlign: 'center',
    marginTop: 6,
    lineHeight: 19,
  },
  timelineWrap: {
    width: '100%',
    marginTop: 24,
    marginBottom: 22,
    position: 'relative',
  },
  trackBg: {
    position: 'absolute',
    top: 9,
    left: '12%',
    right: '12%',
    height: 3,
    backgroundColor: '#E5DDD3',
    borderRadius: 2,
  },
  trackFill: {
    position: 'absolute',
    top: 9,
    left: '12%',
    width: '28%',
    height: 3,
    backgroundColor: '#10B981',
    borderRadius: 2,
  },
  stepsRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  stepItem: {
    alignItems: 'center',
    flex: 1,
  },
  dotHolder: {
    height: 20,
    alignItems: 'center',
    justifyContent: 'center',
  },
  dot: {
    width: 14,
    height: 14,
    borderRadius: 7,
    backgroundColor: '#D6CEC4',
    borderWidth: 2,
    borderColor: '#FAF3EB',
  },
  dotDone: {
    backgroundColor: '#10B981',
  },
  dotActiveRing: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: '#D1FAE5',
    alignItems: 'center',
    justifyContent: 'center',
  },
  stepLabel: {
    fontSize: 11,
    color: '#8C7A6B',
    marginTop: 6,
    textAlign: 'center',
    fontWeight: '600',
  },
  stepLabelBold: {
    color: '#1F1612',
    fontWeight: '800',
  },
  stepTime: {
    fontSize: 10,
    color: '#65564D',
    marginTop: 2,
    fontWeight: '600',
  },
  etaCard: {
    width: '100%',
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F7EBDD',
    borderRadius: 22,
    padding: 16,
    marginBottom: 20,
    borderWidth: 1,
    borderColor: '#ECE0D1',
    gap: 14,
  },
  scooterImg: {
    width: 96,
    height: 88,
    borderRadius: 18,
    backgroundColor: '#F7EBDD',
  },
  etaInfo: {
    flex: 1,
    alignItems: 'flex-start',
  },
  etaLabel: {
    fontSize: 13,
    color: '#65564D',
    fontWeight: '600',
  },
  etaTime: {
    fontSize: 20,
    fontWeight: '800',
    color: '#1F1612',
    marginTop: 4,
  },
  etaDay: {
    fontSize: 13,
    color: '#65564D',
    fontWeight: '600',
    marginTop: 2,
  },
  primaryBtn: {
    width: '100%',
    backgroundColor: '#163A24',
    borderRadius: 999,
    paddingVertical: 16,
    alignItems: 'center',
    shadowColor: '#163A24',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.22,
    shadowRadius: 12,
    elevation: 4,
  },
  primaryBtnText: {
    color: '#FFFFFF',
    fontSize: 15,
    fontWeight: '800',
  },
  homeLinkBtn: {
    marginTop: 12,
    paddingVertical: 9,
    paddingHorizontal: 18,
    borderRadius: 999,
  },
  homeLinkText: {
    color: '#163A24',
    fontSize: 13,
    fontWeight: '700',
  },
});
