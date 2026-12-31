import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Alert,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { shipperApi } from '../../src/api/shipper.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { CountUpNumber, FadeInSlide, PulseDot, SpringTouchable } from '../../src/components/Motion';
import { triggerLightHaptic, triggerSuccessHaptic } from '../../src/utils/haptics';
import { formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

const POOL_SORTS = [
  { key: 'newest', label: 'Mới nhất' },
  { key: 'highest_fee', label: 'Thù lao cao' },
  { key: 'nearest', label: 'Gần nhất' },
];

export default function ShipperAvailableOrdersScreen() {
  const router = useRouter();
  const { colors, isDark } = useTheme();
  const [poolSort, setPoolSort] = useState('newest');
  const [isAvailable, setIsAvailable] = useState(true);
  const [offers, setOffers] = useState([]);
  const [preparingOrders, setPreparingOrders] = useState([]);
  const [poolOrders, setPoolOrders] = useState([]);
  const [activeCount, setActiveCount] = useState(0);
  const [todayEarning, setTodayEarning] = useState(0);
  const [todayCod, setTodayCod] = useState(0);

  const [activeOrders, setActiveOrders] = useState([]);
  const [unreadNotifs, setUnreadNotifs] = useState(0);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [claimingId, setClaimingId] = useState(null);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);
  const prevIncomingCountRef = useRef(0);

  const loadDashboard = useCallback(async ({ isRefresh = false, silent = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const res = await shipperApi.getDashboard(controller.signal);
      const data = res?.data || res || {};
      const workStatus = data?.shipper?.work_status || data?.work_status;
      setIsAvailable(workStatus !== 'offline');
      setOffers(data?.offers || []);
      setPreparingOrders(data?.assigned_preparing_orders || []);
      setPoolOrders(data?.pool_orders || []);
      setActiveOrders(data?.active_orders || []);
      setActiveCount(Number(data?.active_orders?.length || 0));
      setTodayEarning(Number(data?.today_earning || 0));
      setTodayCod(Number(data?.today_cod_collected || 0));
      setUnreadNotifs(Number(data?.unread_notifications || 0));

      const incomingTotal = (data?.offers?.length || 0) + (data?.pool_orders?.length || 0);
      if (silent && incomingTotal > prevIncomingCountRef.current) {
        triggerSuccessHaptic();
      }
      prevIncomingCountRef.current = incomingTotal;
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      if (!silent) setError(err?.message || 'Không thể tải bảng điều phối shipper.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadDashboard();
    const timer = setInterval(() => loadDashboard({ silent: true }), 10000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [loadDashboard]);

  const handleToggleAvailable = async (nextVal) => {
    setIsAvailable(nextVal);
    try {
      await shipperApi.toggleWorkStatus({ work_status: nextVal ? 'idle' : 'offline' });
      loadDashboard({ isRefresh: true });
    } catch (err) {
      setIsAvailable(!nextVal);
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái.');
    }
  };

  const handleClaim = (order) => {
    if (activeCount >= 3) {
      Alert.alert('Giới hạn đơn', 'Bạn đang giữ tối đa 3 đơn cùng lúc.');
      return;
    }
    Alert.alert('Nhận giao đơn', `Nhận đơn ${order.order_code} (${order.address})?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Nhận đơn',
        onPress: async () => {
          setClaimingId(order.id);
          try {
            await shipperApi.claimOrder(order.id);
            Alert.alert('Thành công', 'Đã nhận đơn hàng!', [
              { text: 'Xem đơn đang giao', onPress: () => router.push('/shipper/active') },
            ]);
            loadDashboard({ isRefresh: true });
          } catch (err) {
            Alert.alert('Không thể nhận', err?.message || 'Đơn đã có người nhận.');
            loadDashboard({ isRefresh: true });
          } finally {
            setClaimingId(null);
          }
        },
      },
    ]);
  };

  const handleAcceptOffer = async (assignment) => {
    try {
      await shipperApi.acceptAssignment(assignment.id);
      Alert.alert('Đã nhận đơn', 'Đơn hàng đã chuyển sang mục Đang giao.', [
        { text: 'Xem ngay', onPress: () => router.push('/shipper/active') },
      ]);
      loadDashboard({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể nhận đơn.');
      loadDashboard({ isRefresh: true });
    }
  };

  const handleRejectOffer = (assignment) => {
    Alert.alert('Từ chối đơn mời', `Bạn muốn từ chối đơn ${assignment.order?.order_code}?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Từ chối',
        style: 'destructive',
        onPress: async () => {
          try {
            await shipperApi.rejectAssignment(assignment.id);
            loadDashboard({ isRefresh: true });
          } catch (err) {
            Alert.alert('Lỗi', err?.message || 'Không thể từ chối đơn.');
          }
        },
      },
    ]);
  };

  const sortedPoolOrders = useMemo(() => {
    const list = [...poolOrders];
    if (poolSort === 'highest_fee') {
      list.sort((a, b) => Number(b.shipping_fee || 15000) - Number(a.shipping_fee || 15000));
    } else if (poolSort === 'nearest') {
      list.sort(
        (a, b) => Number(a.delivery_distance_km ?? 999) - Number(b.delivery_distance_km ?? 999)
      );
    }
    return list;
  }, [poolOrders, poolSort]);

  if (loading && poolOrders.length === 0 && preparingOrders.length === 0) {
    return <LoadingState message="Đang tải đơn chờ nhận..." />;
  }
  if (error && poolOrders.length === 0 && preparingOrders.length === 0) {
    return <ErrorState message={error} onRetry={() => loadDashboard()} />;
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadDashboard({ isRefresh: true })}
            colors={['#059669']}
          />
        }
      >
        {/* Hero Card Gradient */}
        <FadeInSlide delay={30}>
          <LinearGradient colors={['#102A1A', '#163A24', '#1F4B30']} style={styles.hero}>
            <View style={styles.heroTop}>
              <View style={{ flex: 1 }}>
                <Text style={styles.heroTitle}>Trung Tâm Shipper</Text>
                <Text style={styles.heroSub}>Đang giữ: {activeCount}/3 đơn • Tự đồng bộ 10s</Text>
              </View>
              <View style={styles.switchCol}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 5, marginBottom: 2 }}>
                  {isAvailable ? <PulseDot color="#6EE7B7" size={7} /> : null}
                  <Text style={[styles.statusText, { color: isAvailable ? '#6EE7B7' : '#A8A29E', marginBottom: 0 }]}>
                    {isAvailable ? 'Sẵn sàng' : 'Nghỉ ca'}
                  </Text>
                </View>
                <Switch
                  value={isAvailable}
                  onValueChange={handleToggleAvailable}
                  trackColor={{ false: '#44403C', true: '#10B981' }}
                  thumbColor="#FFFFFF"
                />
              </View>
            </View>

            <View style={styles.kpiRow}>
              <View style={styles.kpiBox}>
                <Text style={styles.kpiLabel}>Thu nhập hôm nay</Text>
                <CountUpNumber value={todayEarning} formatter={formatVND} style={styles.kpiVal} />
              </View>
              <View style={styles.kpiBox}>
                <Text style={styles.kpiLabel}>COD đã thu</Text>
                <CountUpNumber value={todayCod} formatter={formatVND} style={[styles.kpiVal, { color: '#E6C67A' }]} />
              </View>
            </View>
          </LinearGradient>
        </FadeInSlide>

        {/* Banner nhảy nhanh tới đơn đang giao */}
        {activeOrders.length > 0 && (
          <FadeInSlide delay={50}>
            <TouchableOpacity
              style={styles.activeAlert}
              activeOpacity={0.9}
              onPress={() => router.push('/shipper/active')}
            >
              <View style={styles.activeIconWrap}>
                <Ionicons name="bicycle" size={22} color="#FFFFFF" />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.activeAlertTitle}>
                  Bạn có {activeOrders.length} đơn cần giao ngay
                </Text>
                <Text style={styles.activeAlertSub} numberOfLines={1}>
                  Mới nhất: {activeOrders[0].order_code} • {activeOrders[0].address}
                </Text>
              </View>
              <Ionicons name="chevron-forward" size={20} color="#065F46" />
            </TouchableOpacity>
          </FadeInSlide>
        )}

        {!isAvailable ? (
          <EmptyState
            icon="pause-circle-outline"
            title="Bạn đang ở chế độ Nghỉ ca"
            subtitle="Bật Sẵn sàng ở góc trên để nhận đơn hàng mới."
          />
        ) : (
          <>
            {/* Đơn được phân ngẫu nhiên (quán đang pha chế) */}
            {preparingOrders.length > 0 && (
              <FadeInSlide delay={70}>
                <Text style={[styles.sectionTitle, { color: colors.text }]}>
                  Đơn được phân cho bạn ({preparingOrders.length})
                </Text>
                {preparingOrders.map((ord) => {
                  const st = getOrderStatusInfo(ord.lifecycle_status);
                  return (
                    <View
                      key={ord.id}
                      style={[
                        styles.card,
                        { backgroundColor: colors.surface, borderColor: '#A7F3D0' },
                      ]}
                    >
                      <View style={styles.rowBetween}>
                        <Text style={styles.code}>{ord.order_code}</Text>
                        <View style={[styles.badge, { backgroundColor: st.bg }]}>
                          <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                        </View>
                      </View>
                      <Text style={[styles.addr, { color: colors.text }]}>{ord.address}</Text>
                      <Text style={[styles.meta, { color: colors.textMuted }]}>
                        {ord.receiver_name} • {ord.phone} • Phí ship {formatVND(ord.shipping_fee || 15000)}
                      </Text>
                    </View>
                  );
                })}
              </FadeInSlide>
            )}

            {/* Đơn mời nhận 60s */}
            {offers.length > 0 && (
              <FadeInSlide delay={100}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 4 }}>
                  <PulseDot color="#F59E0B" size={8} />
                  <Text style={[styles.sectionTitle, { color: colors.text, marginTop: 0 }]}>
                    Đơn mời nhận ngay ({offers.length})
                  </Text>
                </View>
                {offers.map((off) => (
                  <View
                    key={off.id}
                    style={[styles.card, { backgroundColor: colors.surface, borderColor: '#F59E0B' }]}
                  >
                    <Text style={styles.code}>{off.order?.order_code}</Text>
                    <Text style={[styles.addr, { color: colors.text }]}>{off.order?.address}</Text>
                    <View style={[styles.rowBetween, { marginTop: 10 }]}>
                      <Text style={styles.codText}>
                        {off.order?.payment_method === 'cod'
                          ? `Thu COD: ${formatVND(off.order?.total_amount)}`
                          : 'Đã thanh toán'}
                      </Text>
                      <View style={{ flexDirection: 'row', gap: 8 }}>
                        <SpringTouchable
                          style={styles.rejectBtn}
                          scaleTo={0.94}
                          onPress={() => {
                            triggerLightHaptic();
                            handleRejectOffer(off);
                          }}
                        >
                          <Text style={styles.rejectText}>Từ chối</Text>
                        </SpringTouchable>
                        <SpringTouchable
                          style={styles.claimBtn}
                          scaleTo={0.94}
                          onPress={() => {
                            triggerSuccessHaptic();
                            handleAcceptOffer(off);
                          }}
                        >
                          <Text style={styles.claimText}>Nhận đơn</Text>
                        </SpringTouchable>
                      </View>
                    </View>
                  </View>
                ))}
              </FadeInSlide>
            )}

            {/* Kho đơn sẵn sàng + bộ lọc sắp xếp nhanh */}
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 4 }}>
              <Text style={[styles.sectionTitle, { color: colors.text, marginTop: 0 }]}>
                Kho đơn sẵn sàng ({poolOrders.length})
              </Text>
            </View>
            {poolOrders.length > 0 ? (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ flexGrow: 0 }}>
                <View style={{ flexDirection: 'row', gap: 8, paddingVertical: 2 }}>
                  {POOL_SORTS.map((s) => {
                    const active = poolSort === s.key;
                    return (
                      <SpringTouchable
                        key={s.key}
                        scaleTo={0.95}
                        style={{
                          paddingHorizontal: 12,
                          paddingVertical: 6,
                          borderRadius: 12,
                          borderWidth: 1,
                          backgroundColor: active ? '#059669' : colors.surface,
                          borderColor: active ? '#059669' : colors.border,
                        }}
                        onPress={() => {
                          triggerLightHaptic();
                          setPoolSort(s.key);
                        }}
                      >
                        <Text
                          style={{
                            fontSize: 11,
                            fontWeight: '700',
                            color: active ? '#FFFFFF' : colors.textMuted,
                          }}
                        >
                          {s.label}
                        </Text>
                      </SpringTouchable>
                    );
                  })}
                </View>
              </ScrollView>
            ) : null}
            {sortedPoolOrders.length === 0 ? (
              <EmptyState
                icon="bicycle-outline"
                title="Chưa có đơn mới trong kho"
                subtitle="Đơn hàng giao tận nơi mới đặt sẽ được tự động phân ngẫu nhiên hoặc hiện tại đây."
              />
            ) : (
              sortedPoolOrders.map((item) => (
                <FadeInSlide key={item.id} delay={120}>
                  <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
                    <View style={styles.rowBetween}>
                      <Text style={styles.code}>{item.order_code}</Text>
                      <Text style={styles.shipFee}>Phí ship: {formatVND(item.shipping_fee || 15000)}</Text>
                    </View>
                    <Text style={[styles.addr, { color: colors.text }]}>{item.address}</Text>
                    <Text style={[styles.meta, { color: colors.textMuted }]}>
                      Khách: {item.receiver_name} • {item.phone}
                      {item.delivery_distance_km ? ` • ${item.delivery_distance_km} km` : ''}
                    </Text>
                    <View style={[styles.rowBetween, { marginTop: 10 }]}>
                      <Text style={styles.codText}>
                        {item.payment_method === 'cod'
                          ? `Thu COD: ${formatVND(item.total_amount)}`
                          : 'Đã thanh toán online'}
                      </Text>
                      <SpringTouchable
                        style={[styles.claimBtn, claimingId === item.id && { opacity: 0.6 }]}
                        disabled={claimingId === item.id}
                        scaleTo={0.94}
                        onPress={() => {
                          triggerSuccessHaptic();
                          handleClaim(item);
                        }}
                      >
                        <Ionicons name="checkmark-circle-outline" size={16} color="#FFFFFF" />
                        <Text style={styles.claimText}>Nhận giao</Text>
                      </SpringTouchable>
                    </View>
                  </View>
                </FadeInSlide>
              ))
            )}
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  scroll: { padding: 16, gap: 12, paddingBottom: 24 },
  hero: {
    backgroundColor: '#1C1917',
    borderRadius: 22,
    padding: 16,
    shadowColor: '#1C1917',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.14,
    shadowRadius: 10,
    elevation: 4,
  },
  heroTop: { flexDirection: 'row', alignItems: 'center' },
  heroTitle: { fontSize: 19, fontWeight: '800', color: '#FFFFFF' },
  heroSub: { fontSize: 11, color: '#A8A29E', marginTop: 3 },
  switchCol: { alignItems: 'center' },
  statusText: { fontSize: 11, fontWeight: '800', marginBottom: 2 },
  kpiRow: { flexDirection: 'row', gap: 10, marginTop: 14 },
  kpiBox: {
    flex: 1,
    backgroundColor: 'rgba(255,255,255,0.08)',
    borderRadius: 14,
    padding: 10,
  },
  kpiLabel: { fontSize: 11, color: '#D6D3D1' },
  kpiVal: { fontSize: 16, fontWeight: '800', color: '#6EE7B7', marginTop: 3 },
  sectionTitle: { fontSize: 14, fontWeight: '800', color: '#1C1917', marginTop: 4 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
    marginBottom: 8,
    shadowColor: '#78350F',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 6,
    elevation: 2,
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 10 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  shipFee: { fontSize: 12, fontWeight: '700', color: '#059669' },
  addr: { fontSize: 14, fontWeight: '700', color: '#1C1917', marginTop: 6 },
  meta: { fontSize: 12, color: '#57534E', marginTop: 3 },
  codText: { fontSize: 13, fontWeight: '800', color: '#B45309' },
  claimBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#059669',
    paddingHorizontal: 14,
    paddingVertical: 9,
    borderRadius: 12,
  },
  claimText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  rejectBtn: {
    backgroundColor: '#FEE2E2',
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 12,
  },
  rejectText: { color: '#E11D48', fontSize: 12, fontWeight: '800' },
  activeAlert: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#D1FAE5',
    borderRadius: 18,
    padding: 12,
    borderWidth: 1,
    borderColor: '#6EE7B7',
  },
  activeIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 14,
    backgroundColor: '#059669',
    alignItems: 'center',
    justifyContent: 'center',
  },
  activeAlertTitle: { fontSize: 14, fontWeight: '800', color: '#065F46' },
  activeAlertSub: { fontSize: 12, color: '#047857', marginTop: 2 },
});
