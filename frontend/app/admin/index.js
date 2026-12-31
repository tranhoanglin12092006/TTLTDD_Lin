import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Alert, RefreshControl, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { useAuth } from '../../src/context/AuthContext';
import { ErrorState, LoadingState } from '../../src/components/StateView';
import { AnimatedBar, CountUpNumber, FadeInSlide, PulseDot, SpringTouchable } from '../../src/components/Motion';
import { formatVND } from '../../src/utils/format';
import { useTheme } from '../../src/theme';
import { MOCK_ADMIN_REVIEWS, MOCK_BANNERS, MOCK_INGREDIENTS_INVENTORY, MOCK_PEAK_HOURS } from '../../src/mocks/coffeeShopMocks';

export default function AdminDashboardScreen() {
  const router = useRouter();
  const { user, logout } = useAuth();
  const { colors, isDark, toggleDarkMode } = useTheme();
  const [stats, setStats] = useState(null);
  const [range, setRange] = useState('today');
  const [peakHours, setPeakHours] = useState(MOCK_PEAK_HOURS);
  const [ingredients, setIngredients] = useState(MOCK_INGREDIENTS_INVENTORY);
  const [banners, setBanners] = useState(MOCK_BANNERS);
  const [reviews, setReviews] = useState(MOCK_ADMIN_REVIEWS);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);

  const loadStats = useCallback(async ({ isRefresh = false, silent = false, targetRange = range } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const [res, peakRes, ingRes, banRes, revRes] = await Promise.all([
        adminApi.getDashboard({ range: targetRange }, controller.signal),
        adminApi.getPeakHours({ range: targetRange }, controller.signal).catch(() => null),
        adminApi.getIngredients(controller.signal).catch(() => null),
        adminApi.getBanners(controller.signal).catch(() => null),
        adminApi.getReviews(controller.signal).catch(() => null),
      ]);
      setStats(res?.data || res || {});
      if (Array.isArray(peakRes?.data) && peakRes.data.length > 0) setPeakHours(peakRes.data);
      if (Array.isArray(ingRes?.data) && ingRes.data.length > 0) setIngredients(ingRes.data);
      if (Array.isArray(banRes?.data) && banRes.data.length > 0) setBanners(banRes.data);
      if (Array.isArray(revRes?.data) && revRes.data.length > 0) setReviews(revRes.data);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải dữ liệu tổng quan.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [range]);

  useEffect(() => {
    loadStats();
    const timer = setInterval(() => {
      loadStats({ silent: true });
    }, 10000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [loadStats]);

  if (loading && !stats) return <LoadingState message="Đang tải tổng quan quản trị..." />;
  if (error && !stats) return <ErrorState message={error} onRetry={() => loadStats()} />;

  const pendingOrders = Number(stats?.pending_orders || stats?.orders_by_status?.pending || 0);
  const topProducts = stats?.top_products || [];

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={styles.topBar}>
        <View>
          <Text style={[styles.title, { color: colors.text }]}>Quản Trị Brew Atelier</Text>
          <Text style={[styles.sub, { color: colors.textSecondary }]}>Xin chào, {user?.name || 'Admin'}</Text>
        </View>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          <TouchableOpacity
            style={[styles.logoutBtn, { backgroundColor: '#E8F0EB' }]}
            onPress={() => router.push('/admin/support')}
          >
            <Ionicons name="chatbubbles-outline" size={18} color="#163A24" />
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.logoutBtn, { backgroundColor: isDark ? '#1E293B' : '#F3F4F6' }]}
            onPress={toggleDarkMode}
          >
            <Ionicons name={isDark ? 'sunny-outline' : 'moon-outline'} size={18} color={isDark ? '#FBBF24' : '#334155'} />
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.logoutBtn, { backgroundColor: '#FEF3C7' }]}
            onPress={() => router.push('/change-password')}
          >
            <Ionicons name="key-outline" size={18} color="#B45309" />
          </TouchableOpacity>
          <TouchableOpacity style={styles.logoutBtn} onPress={logout}>
            <Ionicons name="log-out-outline" size={18} color="#E11D48" />
          </TouchableOpacity>
        </View>
      </View>

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadStats({ isRefresh: true })}
            colors={['#D97706']}
          />
        }
      >
        {/* Bộ lọc kỳ thống kê */}
        <View style={{ flexDirection: 'row', gap: 8 }}>
          {[
            { key: 'today', label: 'Hôm nay' },
            { key: 'week', label: 'Tuần này' },
            { key: 'month', label: 'Tháng này' },
          ].map((r) => (
            <TouchableOpacity
              key={r.key}
              style={{
                flex: 1,
                paddingVertical: 8,
                borderRadius: 12,
                alignItems: 'center',
                backgroundColor: range === r.key ? '#163A24' : '#FFFFFF',
                borderWidth: 1,
                borderColor: range === r.key ? '#163A24' : '#ECE1D4',
              }}
              onPress={() => {
                setRange(r.key);
                loadStats({ targetRange: r.key });
              }}
            >
              <Text style={{ fontSize: 12, fontWeight: '700', color: range === r.key ? '#FFFFFF' : '#4A2E1B' }}>
                {r.label}
              </Text>
            </TouchableOpacity>
          ))}
        </View>

        {/* Đơn chờ xử lý nổi bật */}
        <FadeInSlide delay={30}>
          <SpringTouchable
            style={styles.alertCard}
            onPress={() => router.push('/admin/orders')}
            scaleTo={0.97}
          >
            <Ionicons name="notifications-circle" size={32} color="#D97706" />
            <View style={{ flex: 1 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                <Text style={styles.alertLabel}>Đơn đang chờ xác nhận</Text>
                {pendingOrders > 0 ? <PulseDot color="#D97706" size={7} /> : null}
              </View>
              <Text style={styles.alertCount}>{pendingOrders} đơn cần xử lý ngay</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#92400E" />
          </SpringTouchable>
        </FadeInSlide>

        {/* Số đơn theo trạng thái */}
        {stats?.orders_by_status && (
          <FadeInSlide delay={70}>
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Đơn hàng theo trạng thái</Text>
              <View style={styles.statusGrid}>
                {[
                  { label: 'Chờ xác nhận', val: stats.orders_by_status.pending || 0, color: '#D97706' },
                  { label: 'Đang pha chế', val: stats.orders_by_status.preparing || 0, color: '#0284C7' },
                  { label: 'Đang giao', val: stats.orders_by_status.delivering || 0, color: '#7C3AED' },
                  { label: 'Hoàn thành', val: stats.orders_by_status.completed || 0, color: '#059669' },
                ].map((s) => (
                  <View key={s.label} style={styles.statusItem}>
                    <Text style={[styles.statusVal, { color: s.color }]}>{s.val}</Text>
                    <Text style={styles.statusLbl}>{s.label}</Text>
                  </View>
                ))}
              </View>
            </View>
          </FadeInSlide>
        )}

        {/* Trợ lý AI Phân tích Vận hành */}
        <FadeInSlide delay={85}>
          <View style={[styles.card, { borderColor: '#A7F3D0', backgroundColor: colors.surface }]}>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 6 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                <Ionicons name="sparkles" size={16} color="#163A24" />
                <Text style={[styles.sectionTitle, { marginBottom: 0, color: '#163A24' }]}>
                  Trợ lý AI Phân tích Vận hành
                </Text>
              </View>
              <PulseDot color="#10B981" size={7} />
            </View>
            {(() => {
              const lowIng = (ingredients || []).filter((i) => Number(i.stock) <= Number(i.minThreshold || i.min_threshold || 5));
              const peak = [...(peakHours || [])].sort((a, b) => (b.orders || 0) - (a.orders || 0))[0];
              return (
                <View style={{ gap: 5 }}>
                  <Text style={{ fontSize: 12, color: colors.text, lineHeight: 18 }}>
                    • {pendingOrders > 0
                      ? `Đang có ${pendingOrders} đơn chờ xử lý: ưu tiên xác nhận & phân phối Shipper ngay.`
                      : 'Quầy pha chế đang ổn định, không có đơn tồn đọng.'}
                  </Text>
                  {lowIng.length > 0 && (
                    <Text style={{ fontSize: 12, color: '#B45309', fontWeight: '600', lineHeight: 18 }}>
                      • Cảnh báo tồn kho: {lowIng.map((x) => x.name).slice(0, 2).join(', ')} sắp chạm ngưỡng tối thiểu.
                    </Text>
                  )}
                  {peak ? (
                    <Text style={{ fontSize: 12, color: colors.textMuted, lineHeight: 18 }}>
                      • Giờ cao điểm dự kiến lúc {peak.hour} ({peak.orders} đơn) — nên bố trí đủ nhân sự quầy & Shipper.
                    </Text>
                  ) : null}
                </View>
              );
            })()}
          </View>
        </FadeInSlide>

        {/* Doanh thu */}
        <View style={styles.grid}>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Doanh thu hôm nay</Text>
            <CountUpNumber
              value={stats?.today_revenue || stats?.revenue_today || 0}
              formatter={formatVND}
              style={styles.kpiVal}
            />
          </View>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Doanh thu tháng</Text>
            <CountUpNumber
              value={stats?.month_revenue || stats?.total_revenue || 0}
              formatter={formatVND}
              style={styles.kpiVal}
            />
          </View>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Tổng đơn hàng</Text>
            <CountUpNumber value={stats?.total_orders || 0} style={styles.kpiVal} />
          </View>
          <View style={styles.kpiCard}>
            <Text style={styles.kpiLabel}>Khách hàng</Text>
            <CountUpNumber value={stats?.total_customers || stats?.total_users || 0} style={styles.kpiVal} />
          </View>
        </View>

        {/* Top món bán chạy */}
        <View style={styles.card}>
          <Text style={styles.sectionTitle}>Top món bán chạy</Text>
          {topProducts.length === 0 ? (
            <Text style={styles.emptyText}>Chưa có dữ liệu thống kê món bán chạy.</Text>
          ) : (
            topProducts.slice(0, 5).map((p, idx) => (
              <View key={p.id || idx} style={styles.topRow}>
                <Text style={styles.rank}>#{idx + 1}</Text>
                <Text style={styles.topName} numberOfLines={1}>
                  {p.name || p.product_name}
                </Text>
                <Text style={styles.topQty}>{p.total_sold || p.sold || 0} ly</Text>
              </View>
            ))
          )}
        </View>

        {/* Giờ cao điểm trong ngày (Mock) */}
        <FadeInSlide delay={110}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Đơn hàng theo giờ cao điểm</Text>
            <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', height: 96, paddingTop: 12 }}>
              {peakHours.map((slot, idx) => {
                const maxOrders = Math.max(1, ...peakHours.map((s) => Number(s.orders || 0)));
                const h = Math.max(16, Math.round((Number(slot.orders || 0) / maxOrders) * 72));
                const isPeak = Number(slot.orders || 0) >= maxOrders * 0.75 && Number(slot.orders || 0) > 0;
                return (
                  <View key={slot.hour} style={{ alignItems: 'center', flex: 1 }}>
                    <Text style={{ fontSize: 10, fontWeight: '700', color: isPeak ? '#B45309' : '#78716C', marginBottom: 4 }}>
                      {slot.orders}
                    </Text>
                    <AnimatedBar
                      height={h}
                      color={isPeak ? '#163A24' : '#C68B59'}
                      delay={idx * 65}
                    />
                    <Text style={{ fontSize: 10, color: '#78716C', marginTop: 4 }}>{slot.hour}</Text>
                  </View>
                );
              })}
            </View>
          </View>
        </FadeInSlide>

        {/* Tồn kho nguyên liệu & Cảnh báo sắp hết (Mock) */}
        <FadeInSlide delay={140}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Tồn kho nguyên liệu quầy bar</Text>
            {ingredients.map((ing) => {
              const minT = Number(ing.min_threshold ?? ing.minThreshold ?? 5);
              const stockVal = Number(ing.stock ?? 0);
              const low = stockVal <= minT;
              return (
                <View key={ing.id} style={styles.topRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.topName}>{ing.name}</Text>
                    {low ? (
                      <Text style={{ fontSize: 11, color: '#D6455D', fontWeight: '700', marginTop: 2 }}>
                        Sắp hết (mức tối thiểu {minT} {ing.unit})
                      </Text>
                    ) : null}
                  </View>
                  <Text style={[styles.topQty, low && { color: '#D6455D' }]}>
                    {stockVal} {ing.unit}
                  </Text>
                </View>
              );
            })}
          </View>
        </FadeInSlide>

        {/* Quản lý Banner khuyến mãi */}
        <FadeInSlide delay={160}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Banner khuyến mãi</Text>
            {banners.map((bn) => {
              const isActive = Boolean(bn.status ?? bn.active);
              return (
                <TouchableOpacity
                  key={bn.id}
                  style={styles.topRow}
                  onPress={async () => {
                    try {
                      if (typeof bn.id === 'number') {
                        await adminApi.toggleBanner(bn.id);
                      }
                      setBanners((prev) =>
                        prev.map((item) =>
                          item.id === bn.id ? { ...item, status: !isActive, active: !isActive } : item
                        )
                      );
                    } catch (err) {
                      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật banner.');
                    }
                  }}
                >
                  <Text style={styles.topName} numberOfLines={1}>{bn.title}</Text>
                  <Text style={{ fontSize: 12, fontWeight: '700', color: isActive ? '#059669' : '#78716C' }}>
                    {isActive ? 'Đang bật' : 'Đang tắt'}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </View>
        </FadeInSlide>

        {/* Đánh giá khách hàng gần đây */}
        <FadeInSlide delay={180}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Đánh giá khách hàng</Text>
            {reviews.map((rev) => (
              <View key={rev.id} style={{ paddingVertical: 8, borderBottomWidth: 1, borderBottomColor: '#F5F5F4' }}>
                <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                  <Text style={{ fontSize: 13, fontWeight: '700', color: '#1C1917' }}>{rev.customer}</Text>
                  <Text style={{ fontSize: 12, fontWeight: '800', color: '#D97706' }}>{rev.rating}★</Text>
                </View>
                <Text style={{ fontSize: 11, color: '#78716C' }}>{rev.product} · {rev.created_at || rev.createdAt}</Text>
                <Text style={{ fontSize: 12, color: '#44403C', marginTop: 2 }}>{rev.comment}</Text>
              </View>
            ))}
          </View>
        </FadeInSlide>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  topBar: {
    paddingHorizontal: 16,
    paddingVertical: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  sub: { fontSize: 12, color: '#78716C', marginTop: 2 },
  logoutBtn: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#FEE2E2',
    alignItems: 'center',
    justifyContent: 'center',
  },
  scroll: { padding: 16, gap: 12 },
  alertCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#FEF3C7',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  alertLabel: { fontSize: 12, fontWeight: '700', color: '#92400E' },
  alertCount: { fontSize: 16, fontWeight: '800', color: '#1C1917', marginTop: 2 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  kpiCard: {
    width: '48%',
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  kpiLabel: { fontSize: 12, color: '#78716C', fontWeight: '600' },
  kpiVal: { fontSize: 17, fontWeight: '800', color: '#B45309', marginTop: 6 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 10 },
  emptyText: { fontSize: 13, color: '#78716C', fontStyle: 'italic' },
  topRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
    gap: 8,
  },
  rank: { fontSize: 13, fontWeight: '800', color: '#D97706', width: 28 },
  topName: { flex: 1, fontSize: 13, fontWeight: '700', color: '#1C1917' },
  topQty: { fontSize: 13, fontWeight: '700', color: '#059669' },
  statusGrid: { flexDirection: 'row', gap: 8 },
  statusItem: {
    flex: 1,
    backgroundColor: '#FFFBEB',
    borderRadius: 12,
    paddingVertical: 10,
    alignItems: 'center',
  },
  statusVal: { fontSize: 16, fontWeight: '800' },
  statusLbl: { fontSize: 10, color: '#57534E', fontWeight: '600', marginTop: 2, textAlign: 'center' },
});
