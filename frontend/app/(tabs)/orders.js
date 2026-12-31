import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { orderApi } from '../../src/api/order.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { useAuth } from '../../src/context/AuthContext';
import { useCart } from '../../src/context/CartContext';
import { useTheme } from '../../src/theme';
import { formatDate, formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { notifyLocal } from '../../src/utils/notifications';
import { triggerLightHaptic, triggerSuccessHaptic } from '../../src/utils/haptics';
import { FadeInSlide, PulseDot, SpringTouchable } from '../../src/components/Motion';

const STATUS_FILTERS = [
  { key: 'all', label: 'Tất cả' },
  { key: 'processing', label: 'Đang xử lý' },
  { key: 'completed', label: 'Hoàn thành' },
  { key: 'cancelled', label: 'Đã hủy' },
];

const PROCESSING_STATUSES = ['pending', 'confirmed', 'preparing', 'ready', 'delivering', 'shipping'];
const COMPLETED_STATUSES = ['completed', 'delivered'];

export default function OrdersScreen() {
  const router = useRouter();
  const { isAuthenticated } = useAuth();
  const { reorderItems } = useCart();
  const { colors, isDark } = useTheme();

  const [orders, setOrders] = useState([]);
  const [statusFilter, setStatusFilter] = useState('all');
  const [searchCode, setSearchCode] = useState('');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);
  const prevStatusMapRef = useRef({});

  const loadOrders = useCallback(async ({ pageNum = 1, isRefresh = false, silent = false } = {}) => {
    if (!isAuthenticated) {
      setLoading(false);
      return;
    }
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (pageNum === 1 && !silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const res = await orderApi.getMyOrders({ page: pageNum, per_page: 10 }, controller.signal);
      const list = res?.data || [];

      if (pageNum === 1) {
        const prevMap = prevStatusMapRef.current;
        if (Object.keys(prevMap).length > 0) {
          for (const ord of list) {
            const oldStatus = prevMap[ord.id];
            if (oldStatus && oldStatus !== ord.lifecycle_status) {
              const info = getOrderStatusInfo(ord.lifecycle_status);
              notifyLocal(
                `Đơn ${ord.order_code} cập nhật`,
                `Trạng thái mới: ${info.label}`
              );
            }
          }
        }
        const nextMap = {};
        list.forEach((o) => {
          nextMap[o.id] = o.lifecycle_status;
        });
        prevStatusMapRef.current = nextMap;
      }

      setOrders((prev) => (pageNum === 1 ? list : [...prev, ...list]));
      setPage(res?.meta?.current_page || pageNum);
      setLastPage(res?.meta?.last_page || 1);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      if (!silent) setError(err?.message || 'Không thể tải danh sách đơn hàng.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [isAuthenticated]);

  useEffect(() => {
    loadOrders({ pageNum: 1 });
    return () => abortRef.current?.abort();
  }, [loadOrders]);

  // Polling trạng thái đơn hàng mỗi 10 giây
  useEffect(() => {
    if (!isAuthenticated) return undefined;
    const timer = setInterval(() => {
      loadOrders({ pageNum: 1, silent: true });
    }, 10000);
    return () => clearInterval(timer);
  }, [isAuthenticated, loadOrders]);

  const filteredOrders = useMemo(() => {
    let base = orders;
    if (statusFilter === 'processing') {
      base = base.filter((o) => PROCESSING_STATUSES.includes(o.lifecycle_status));
    } else if (statusFilter === 'completed') {
      base = base.filter((o) => COMPLETED_STATUSES.includes(o.lifecycle_status));
    } else if (statusFilter === 'cancelled') {
      base = base.filter((o) => o.lifecycle_status === 'cancelled');
    }
    const q = searchCode.trim().toLowerCase();
    if (q) {
      base = base.filter((o) => (o.order_code || '').toLowerCase().includes(q));
    }
    return base;
  }, [orders, statusFilter, searchCode]);

  const handleQuickReorder = useCallback((item) => {
    if (!item?.order_details?.length) return;
    triggerSuccessHaptic();
    reorderItems(item.order_details);
    Alert.alert(
      'Đã thêm vào giỏ',
      `Các món trong đơn ${item.order_code} đã được thêm vào giỏ hàng.`,
      [
        { text: 'Để sau', style: 'cancel' },
        { text: 'Xem giỏ hàng', onPress: () => router.push('/cart') },
      ]
    );
  }, [reorderItems, router]);

  if (!isAuthenticated) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
        <View style={styles.header}>
          <Text style={[styles.headerTitle, { color: colors.text }]}>Đơn Hàng Của Tôi</Text>
        </View>
        <View style={styles.loginPrompt}>
          <Text style={[styles.promptText, { color: colors.textMuted }]}>
            Đăng nhập để theo dõi tiến trình pha chế và giao hàng.
          </Text>
          <TouchableOpacity style={styles.loginBtn} onPress={() => router.push('/(auth)/login')}>
            <Text style={styles.loginBtnText}>Đăng Nhập Ngay</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={styles.header}>
        <Text style={[styles.headerTitle, { color: colors.text }]}>Đơn Hàng Của Tôi</Text>
      </View>

      <View style={[styles.searchBox, { backgroundColor: colors.surface, borderColor: colors.border }]}>
        <Ionicons name="search" size={16} color="#D97706" />
        <TextInput
          style={[styles.searchInput, { color: colors.text }]}
          placeholder="Tìm theo mã đơn (vd: ORD...)..."
          placeholderTextColor={colors.textMuted}
          value={searchCode}
          onChangeText={setSearchCode}
          autoCapitalize="characters"
        />
      </View>

      <View style={styles.filterWrap}>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          {STATUS_FILTERS.map((f) => {
            const active = statusFilter === f.key;
            return (
              <TouchableOpacity
                key={f.key}
                style={[
                  styles.filterChip,
                  { backgroundColor: colors.surface, borderColor: colors.border },
                  active && styles.filterChipActive,
                ]}
                onPress={() => {
                  triggerLightHaptic();
                  setStatusFilter(f.key);
                }}
              >
                <Text
                  style={[
                    styles.filterText,
                    { color: colors.textMuted },
                    active && styles.filterTextActive,
                  ]}
                >
                  {f.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {loading && orders.length === 0 ? (
        <LoadingState message="Đang tải lịch sử đơn hàng..." />
      ) : error && orders.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadOrders({ pageNum: 1 })} />
      ) : (
        <FlatList
          data={filteredOrders}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <EmptyState
              icon="receipt-outline"
              title="Chưa có đơn hàng nào"
              subtitle="Đặt ngay ly cà phê hoặc trà sữa đầu tiên của bạn!"
            />
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadOrders({ pageNum: 1, isRefresh: true })}
              colors={['#D97706']}
            />
          }
          onEndReached={() => {
            if (!loading && page < lastPage) loadOrders({ pageNum: page + 1 });
          }}
          onEndReachedThreshold={0.4}
          renderItem={({ item, index }) => {
            const st = getOrderStatusInfo(item.lifecycle_status);
            const isProcessing = PROCESSING_STATUSES.includes(item.lifecycle_status);
            const details = Array.isArray(item.order_details) ? item.order_details : [];
            const previewItems = details.slice(0, 3);
            const extraCount = Math.max(0, details.length - 3);
            const isPaid = item.payment_status === 'paid';
            const needsOnlinePay =
              item.payment_method !== 'cod' &&
              !isPaid &&
              !['cancelled', 'failed'].includes(item.lifecycle_status);

            return (
              <FadeInSlide delay={Math.min(index * 45, 220)}>
                <SpringTouchable
                  style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}
                  onPress={() => {
                    triggerLightHaptic();
                    router.push(`/order/${item.id}`);
                  }}
                  scaleTo={0.98}
                >
                  <View style={styles.rowBetween}>
                    <View style={styles.codeRow}>
                      {isProcessing ? <PulseDot color={st.color} size={8} /> : null}
                      <Text style={styles.code}>{item.order_code}</Text>
                    </View>
                    <View style={[styles.badge, { backgroundColor: st.bg }]}>
                      <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                    </View>
                  </View>

                  <Text style={[styles.storeName, { color: colors.text }]}>
                    {item.store?.name || 'MilkyWay Café'} • {item.order_type === 'pickup' ? 'Tại quầy' : 'Giao tận nơi'}
                  </Text>
                  <Text style={[styles.dateText, { color: colors.textMuted }]}>{formatDate(item.created_at)}</Text>

                  {previewItems.length > 0 ? (
                    <View style={styles.thumbRow}>
                      {previewItems.map((d, idx) => (
                        <View key={d.id || idx} style={[styles.thumbWrap, { borderColor: colors.border }]}>
                          {d.product?.image_url ? (
                            <Image
                              source={{ uri: d.product.image_url }}
                              style={styles.thumbImg}
                              contentFit="cover"
                              cachePolicy="memory-disk"
                            />
                          ) : (
                            <View style={[styles.thumbFallback, { backgroundColor: isDark ? '#292524' : '#FEF3C7' }]}>
                              <Ionicons name="cafe-outline" size={16} color="#D97706" />
                            </View>
                          )}
                        </View>
                      ))}
                      {extraCount > 0 ? (
                        <View style={[styles.extraBadge, { backgroundColor: isDark ? '#292524' : '#FEF3C7' }]}>
                          <Text style={styles.extraBadgeText}>+{extraCount}</Text>
                        </View>
                      ) : null}
                      <Text style={[styles.previewNames, { color: colors.textMuted }]} numberOfLines={1}>
                        {previewItems.map((d) => `${d.quantity}x ${d.product?.name || 'Món'}`).join(', ')}
                      </Text>
                    </View>
                  ) : null}

                  <View style={[styles.rowBetween, styles.cardFooter, { borderTopColor: colors.border }]}>
                    <View style={styles.payMetaRow}>
                      <Text style={[styles.itemCount, { color: colors.textMuted }]}>
                        {details.length} món • {item.payment_method?.toUpperCase()}
                      </Text>
                      <View
                        style={[
                          styles.payPill,
                          {
                            backgroundColor: isPaid
                              ? (isDark ? 'rgba(5,150,105,0.2)' : '#D1FAE5')
                              : (isDark ? 'rgba(217,119,6,0.2)' : '#FEF3C7'),
                          },
                        ]}
                      >
                        <Text style={[styles.payPillText, { color: isPaid ? '#059669' : '#D97706' }]}>
                          {isPaid ? 'Đã thanh toán' : item.payment_method === 'cod' ? 'COD' : 'Chờ thanh toán'}
                        </Text>
                      </View>
                    </View>
                    <Text style={styles.total}>{formatVND(item.total_amount)}</Text>
                  </View>

                  {(needsOnlinePay || details.length > 0) ? (
                    <View style={styles.quickActionRow}>
                      {needsOnlinePay ? (
                        <SpringTouchable
                          style={styles.payNowBtn}
                          onPress={() => {
                            triggerLightHaptic();
                            router.push(`/order/${item.id}`);
                          }}
                          scaleTo={0.95}
                        >
                          <Ionicons name="card-outline" size={14} color="#FFFFFF" />
                          <Text style={styles.payNowText}>Thanh toán ngay</Text>
                        </SpringTouchable>
                      ) : null}
                      {details.length > 0 ? (
                        <SpringTouchable
                          style={[
                            styles.reorderBtn,
                            { backgroundColor: isDark ? 'rgba(217,119,6,0.18)' : '#FEF3C7' },
                          ]}
                          onPress={() => handleQuickReorder(item)}
                          scaleTo={0.95}
                        >
                          <Ionicons name="refresh-outline" size={14} color="#D97706" />
                          <Text style={styles.reorderText}>Đặt lại</Text>
                        </SpringTouchable>
                      ) : null}
                    </View>
                  ) : null}
                </SpringTouchable>
              </FadeInSlide>
            );
          }}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  header: { paddingHorizontal: 16, paddingVertical: 12 },
  headerTitle: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  searchBox: {
    marginHorizontal: 16,
    marginBottom: 10,
    backgroundColor: '#FFFFFF',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#FDE68A',
    paddingHorizontal: 12,
    paddingVertical: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 13, color: '#1C1917' },
  filterWrap: { paddingHorizontal: 16, marginBottom: 10 },
  filterChip: {
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    paddingHorizontal: 14,
    paddingVertical: 7,
    borderRadius: 18,
    marginRight: 8,
  },
  filterChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  filterText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  filterTextActive: { color: '#FFFFFF' },
  listContent: { padding: 16, paddingTop: 4, gap: 12 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 15,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  codeRow: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  storeName: { fontSize: 13, fontWeight: '700', color: '#1C1917', marginTop: 6 },
  dateText: { fontSize: 11, color: '#78716C', marginTop: 2 },
  thumbRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 10 },
  thumbWrap: { width: 34, height: 34, borderRadius: 10, overflow: 'hidden', borderWidth: 1 },
  thumbImg: { width: '100%', height: '100%' },
  thumbFallback: { width: '100%', height: '100%', alignItems: 'center', justifyContent: 'center' },
  extraBadge: {
    width: 34,
    height: 34,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  extraBadgeText: { fontSize: 11, fontWeight: '800', color: '#D97706' },
  previewNames: { flex: 1, fontSize: 12, fontWeight: '600', marginLeft: 4 },
  cardFooter: { marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: '#F5F5F4' },
  payMetaRow: { flexDirection: 'row', alignItems: 'center', gap: 8, flex: 1 },
  itemCount: { fontSize: 12, color: '#57534E', fontWeight: '600' },
  payPill: { paddingHorizontal: 7, paddingVertical: 2, borderRadius: 8 },
  payPillText: { fontSize: 10, fontWeight: '800' },
  total: { fontSize: 15, fontWeight: '800', color: '#B45309' },
  quickActionRow: { flexDirection: 'row', justifyContent: 'flex-end', gap: 8, marginTop: 10 },
  payNowBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#D97706',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 12,
  },
  payNowText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  reorderBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 12,
  },
  reorderText: { color: '#D97706', fontSize: 12, fontWeight: '800' },
  loginPrompt: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  promptText: { fontSize: 14, color: '#57534E', textAlign: 'center', marginBottom: 16 },
  loginBtn: { backgroundColor: '#D97706', paddingHorizontal: 22, paddingVertical: 12, borderRadius: 14 },
  loginBtnText: { color: '#FFFFFF', fontWeight: '800', fontSize: 14 },
});
