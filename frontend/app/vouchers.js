import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  RefreshControl,
  Share,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../src/api/menu.api';
import { EmptyState, ErrorState, LoadingState } from '../src/components/StateView';
import { CountUpNumber, FadeInSlide, MinimalHeader, SpringTouchable } from '../src/components/Motion';
import { formatVND } from '../src/utils/format';
import { triggerLightHaptic, triggerSuccessHaptic } from '../src/utils/haptics';
import { useAuth } from '../src/context/AuthContext';
import { useTheme } from '../src/theme';
import { MOCK_LOYALTY_REWARDS } from '../src/mocks/coffeeShopMocks';

export default function VouchersScreen() {
  const router = useRouter();
  const { user, isAuthenticated, refreshProfile } = useAuth();
  const { colors, isDark } = useTheme();
  const [vouchers, setVouchers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);

  const loadVouchers = useCallback(async ({ isRefresh = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const res = await menuApi.getVouchers(controller.signal);
      setVouchers(res?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải danh sách mã giảm giá.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadVouchers();
    return () => abortRef.current?.abort();
  }, [loadVouchers]);

  const handleUseVoucher = (code) => {
    triggerSuccessHaptic();
    router.push({ pathname: '/(tabs)/cart', params: { voucher: code } });
  };

  const handleShareCode = async (item) => {
    triggerLightHaptic();
    try {
      await Share.share({
        message: `Mã ưu đãi MilkyWay Café: ${item.code} (${item.name || 'Giảm giá đặc biệt'})`,
      });
    } catch {
      // Bỏ qua nếu người dùng đóng hộp thoại chia sẻ
    }
  };

  const points = Number(user?.loyalty_points || 0);
  const tier = (user?.loyalty_tier || 'bronze').toUpperCase();
  const nextGoal = points < 500 ? 500 : points < 1500 ? 1500 : 3000;
  const progressPct = Math.min(100, Math.round((points / nextGoal) * 100));

  if (loading && vouchers.length === 0) return <LoadingState message="Đang tải ưu đãi..." />;
  if (error && vouchers.length === 0) return <ErrorState message={error} onRetry={() => loadVouchers()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Ưu đãi & Voucher" />
      <FlatList
        data={vouchers}
        keyExtractor={(item) => String(item.id || item.code)}
        contentContainerStyle={styles.listContent}
        ListHeaderComponent={
          <View style={{ marginBottom: 14, gap: 10 }}>
            <FadeInSlide delay={20}>
              <LinearGradient
                colors={isDark ? ['#451A03', '#78350F'] : ['#6F4E37', '#B45309']}
                start={{ x: 0, y: 0 }}
                end={{ x: 1, y: 1 }}
                style={styles.loyaltyCard}
              >
                <View style={styles.loyaltyTop}>
                  <View>
                    <Text style={styles.loyaltyEyebrow}>ĐIỂM TÍCH LŨY · HẠNG {tier}</Text>
                    {isAuthenticated ? (
                      <CountUpNumber
                        value={points}
                        formatter={(v) => `${v} điểm`}
                        style={styles.loyaltyPoints}
                      />
                    ) : (
                      <Text style={styles.loyaltyPoints}>Đăng nhập để tích điểm</Text>
                    )}
                  </View>
                  <View style={styles.loyaltyIcon}>
                    <Ionicons name="sparkles" size={22} color="#FDE68A" />
                  </View>
                </View>
                {isAuthenticated ? (
                  <View style={styles.progressWrap}>
                    <View style={styles.progressTrack}>
                      <View style={[styles.progressFill, { width: `${progressPct}%` }]} />
                    </View>
                    <Text style={styles.progressText}>
                      {points >= 3000
                        ? 'Đã đạt hạng tối đa'
                        : `Còn ${nextGoal - points} điểm nữa để lên mốc ${nextGoal}`}
                    </Text>
                  </View>
                ) : null}
              </LinearGradient>
            </FadeInSlide>

            <Text style={[styles.sectionTitle, { color: colors.text }]}>
              Đổi điểm lấy ưu đãi
            </Text>
            {MOCK_LOYALTY_REWARDS.map((rw, idx) => (
              <FadeInSlide key={rw.id} delay={Math.min(idx * 45, 180)}>
                <View
                  style={[
                    styles.rewardCard,
                    { backgroundColor: colors.surface, borderColor: colors.border },
                  ]}
                >
                  <View style={{ flex: 1, paddingRight: 10 }}>
                    <Text style={[styles.rewardTitle, { color: colors.text }]}>{rw.title}</Text>
                    <Text style={styles.rewardSub}>
                      {rw.pointsCost} điểm · {rw.tag}
                    </Text>
                  </View>
                  <SpringTouchable
                    style={styles.redeemBtn}
                    scaleTo={0.95}
                    onPress={async () => {
                      triggerLightHaptic();
                      if (!isAuthenticated) {
                        Alert.alert('Cần đăng nhập', 'Vui lòng đăng nhập để đổi điểm tích lũy.');
                        return;
                      }
                      if (points < rw.pointsCost) {
                        Alert.alert('Chưa đủ điểm', `Bạn cần thêm ${rw.pointsCost - points} điểm nữa để đổi ưu đãi này.`);
                        return;
                      }
                      try {
                        const res = await menuApi.redeemLoyalty(rw.id);
                        triggerSuccessHaptic();
                        await refreshProfile?.();
                        Alert.alert('Đổi điểm thành công', res?.message || `Mã ${rw.code} đã sẵn sàng!`, [
                          { text: 'Để sau', style: 'cancel' },
                          { text: 'Dùng ngay', onPress: () => handleUseVoucher(res?.data?.voucher_code || rw.code) },
                        ]);
                      } catch (err) {
                        Alert.alert('Không thể đổi điểm', err?.message || 'Vui lòng thử lại.');
                      }
                    }}
                  >
                    <Text style={styles.redeemBtnText}>Đổi ngay</Text>
                  </SpringTouchable>
                </View>
              </FadeInSlide>
            ))}
            <Text style={[styles.sectionTitle, { color: colors.text, marginTop: 6 }]}>
              Mã giảm giá hiện có
            </Text>
          </View>
        }
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadVouchers({ isRefresh: true })}
            colors={['#D97706']}
          />
        }
        ListEmptyComponent={
          <EmptyState
            icon="pricetag-outline"
            title="Chưa có mã giảm giá"
            subtitle="Các chương trình khuyến mãi mới sẽ hiển thị tại đây."
          />
        }
        renderItem={({ item, index }) => {
          const isPercent = item.discount_type === 'percent' || item.discount_type === 'percentage';
          const discountText = isPercent
            ? `Giảm ${Number(item.discount_value || 0)}%`
            : `Giảm ${formatVND(item.discount_value || 0)}`;
          return (
            <FadeInSlide delay={Math.min(index * 45, 220)}>
              <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
                <TouchableOpacity
                  style={[styles.leftBadge, { backgroundColor: isDark ? '#292524' : '#FEF3C7' }]}
                  onPress={() => handleShareCode(item)}
                >
                  <Ionicons name="pricetag" size={20} color="#D97706" />
                  <Text style={styles.badgeText}>{item.code}</Text>
                  <Text style={styles.copyHint}>Chia sẻ</Text>
                </TouchableOpacity>
                <View style={styles.body}>
                  <Text style={[styles.title, { color: colors.text }]}>{item.name || discountText}</Text>
                  <Text style={styles.sub}>{discountText}</Text>
                  {Number(item.min_order_amount) > 0 ? (
                    <Text style={[styles.meta, { color: colors.textMuted }]}>
                      Đơn tối thiểu {formatVND(item.min_order_amount)}
                    </Text>
                  ) : null}
                  {item.description ? (
                    <Text style={[styles.desc, { color: colors.textMuted }]} numberOfLines={2}>
                      {item.description}
                    </Text>
                  ) : null}
                </View>
                <SpringTouchable
                  style={styles.useBtn}
                  scaleTo={0.94}
                  onPress={() => {
                    if (!item.code) {
                      Alert.alert('Thông báo', 'Mã khuyến mãi không hợp lệ.');
                      return;
                    }
                    handleUseVoucher(item.code);
                  }}
                >
                  <Text style={styles.useBtnText}>Dùng ngay</Text>
                </SpringTouchable>
              </View>
            </FadeInSlide>
          );
        }}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  listContent: { padding: 16, flexGrow: 1 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#FDE68A',
    gap: 12,
  },
  leftBadge: {
    width: 84,
    paddingVertical: 10,
    paddingHorizontal: 6,
    borderRadius: 12,
    backgroundColor: '#FEF3C7',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 4,
  },
  badgeText: { fontSize: 11, fontWeight: '800', color: '#B45309', textAlign: 'center' },
  body: { flex: 1 },
  title: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  sub: { fontSize: 13, fontWeight: '700', color: '#D97706', marginTop: 2 },
  meta: { fontSize: 11, color: '#78716C', marginTop: 2 },
  desc: { fontSize: 11, color: '#57534E', marginTop: 4 },
  useBtn: {
    backgroundColor: '#D97706',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  useBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  copyHint: { fontSize: 9, fontWeight: '700', color: '#D97706' },
  loyaltyCard: { borderRadius: 20, padding: 16, gap: 12 },
  loyaltyTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  loyaltyEyebrow: { color: '#FDE68A', fontSize: 11, fontWeight: '800', letterSpacing: 0.4 },
  loyaltyPoints: { color: '#FFFFFF', fontSize: 24, fontWeight: '800', marginTop: 3 },
  loyaltyIcon: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.16)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  progressWrap: { gap: 6 },
  progressTrack: {
    height: 7,
    borderRadius: 4,
    backgroundColor: 'rgba(255,255,255,0.22)',
    overflow: 'hidden',
  },
  progressFill: { height: '100%', backgroundColor: '#FDE68A', borderRadius: 4 },
  progressText: { fontSize: 11, color: '#FEF3C7', fontWeight: '600' },
  sectionTitle: { fontSize: 14, fontWeight: '800', marginTop: 4 },
  rewardCard: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderRadius: 16,
    padding: 13,
    borderWidth: 1,
  },
  rewardTitle: { fontSize: 13, fontWeight: '800' },
  rewardSub: { fontSize: 11, color: '#D97706', marginTop: 3, fontWeight: '700' },
  redeemBtn: {
    backgroundColor: '#C68B59',
    paddingHorizontal: 13,
    paddingVertical: 8,
    borderRadius: 11,
  },
  redeemBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
});
