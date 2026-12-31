import React, { useMemo } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import LottieView from 'lottie-react-native';
import { MinimalHeader, PulseDot, SpringTouchable, ZoomInView, ConfettiBurst } from '../../src/components/Motion';
import { formatVND } from '../../src/utils/format';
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
  const { colors } = useTheme();
  const { id, code, total } = useLocalSearchParams();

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
            <Text style={[styles.subtitle, { color: colors.textMuted }]}>
              Đơn hàng #{code || 'MW20261216'}{'\n'}đã được xác nhận
              {Number(total || 0) > 0 ? ` (${formatVND(Number(total))})` : ''}
            </Text>

            {/* Timeline 4 bước nằm ngang giống mẫu MilkyWay Café */}
            <View style={styles.timelineWrap}>
              <View style={styles.trackBg} />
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
                        <View style={[styles.dot, st.done && styles.dotDone]} />
                      )}
                    </View>
                    <Text
                      style={[
                        styles.stepLabel,
                        (st.done || st.active) && styles.stepLabelBold,
                      ]}
                    >
                      {st.label}
                    </Text>
                    {st.done ? <Text style={styles.stepTime}>{placedAt}</Text> : null}
                  </View>
                ))}
              </View>
            </View>

            {/* Thẻ minh họa shipper & dự kiến giao */}
            <View style={styles.etaCard}>
              <Image
                source={require('../../assets/delivery_scooter.jpg')}
                style={styles.scooterImg}
                contentFit="cover"
              />
              <View style={styles.etaInfo}>
                <Text style={styles.etaLabel}>Dự kiến giao</Text>
                <Text style={styles.etaTime}>{etaWindow}</Text>
                <Text style={styles.etaDay}>Hôm nay</Text>
              </View>
            </View>

            <SpringTouchable
              style={styles.primaryBtn}
              onPress={() => {
                if (id) router.replace(`/order/${id}`);
                else router.replace('/(tabs)/orders');
              }}
              scaleTo={0.97}
            >
              <Text style={styles.primaryBtnText}>Xem chi tiết đơn hàng →</Text>
            </SpringTouchable>

            <SpringTouchable
              style={styles.homeLinkBtn}
              onPress={() => router.replace('/(tabs)')}
              scaleTo={0.97}
            >
              <Text style={styles.homeLinkText}>Về trang chủ</Text>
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
    borderRadius: 20,
    padding: 16,
    marginBottom: 20,
    borderWidth: 1,
    borderColor: '#ECE0D1',
    gap: 14,
  },
  scooterImg: {
    width: 112,
    height: 100,
    borderRadius: 14,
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
    backgroundColor: '#EFE4D6',
    borderRadius: 20,
    paddingVertical: 15,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#E2D4C3',
  },
  primaryBtnText: {
    color: '#1F1612',
    fontSize: 14,
    fontWeight: '800',
  },
  homeLinkBtn: {
    marginTop: 14,
    paddingVertical: 8,
    paddingHorizontal: 16,
  },
  homeLinkText: {
    color: '#163A24',
    fontSize: 13,
    fontWeight: '700',
  },
});
