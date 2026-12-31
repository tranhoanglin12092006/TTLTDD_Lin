import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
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
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { orderApi } from '../../src/api/order.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { useAuth } from '../../src/context/AuthContext';
import { useTheme } from '../../src/theme';
import { formatDate, formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { notifyLocal } from '../../src/utils/notifications';
import { FadeInSlide, SpringTouchable } from '../../src/components/Motion';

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
  const { colors } = useTheme();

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

  if (!isAuthenticated) {
    return (
      <SafeAreaView style={styles.safe} edges={['top']}>
        <View style={styles.header}>
          <Text style={styles.headerTitle}>Đơn Hàng Của Tôi</Text>
        </View>
        <View style={styles.loginPrompt}>
          <Text style={styles.promptText}>Đăng nhập để theo dõi tiến trình pha chế và giao hàng.</Text>
          <TouchableOpacity style={styles.loginBtn} onPress={() => router.push('/(auth)/login')}>
            <Text style={styles.loginBtnText}>Đăng Nhập Ngay</Text>
          </TouchableOpacity>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safe} edges={['top']}>
      <View style={styles.header}>
        <Text style={styles.headerTitle}>Đơn Hàng Của Tôi</Text>
      </View>

      <View style={styles.searchBox}>
        <Ionicons name="search" size={16} color="#D97706" />
        <TextInput
          style={styles.searchInput}
          placeholder="Tìm theo mã đơn (vd: ORD...)..."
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
                style={[styles.filterChip, active && styles.filterChipActive]}
                onPress={() => setStatusFilter(f.key)}
              >
                <Text style={[styles.filterText, active && styles.filterTextActive]}>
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
            return (
              <FadeInSlide delay={Math.min(index * 45, 220)}>
              <SpringTouchable
                style={styles.card}
                onPress={() => router.push(`/order/${item.id}`)}
                scaleTo={0.98}
              >
                <View style={styles.rowBetween}>
                  <Text style={styles.code}>{item.order_code}</Text>
                  <View style={[styles.badge, { backgroundColor: st.bg }]}>
                    <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                  </View>
                </View>

                <Text style={styles.storeName}>
                  {item.store?.name || 'Brew Atelier'} • {item.order_type === 'pickup' ? 'Tại quầy' : 'Giao tận nơi'}
                </Text>
                <Text style={styles.dateText}>{formatDate(item.created_at)}</Text>

                <View style={[styles.rowBetween, styles.cardFooter]}>
                  <Text style={styles.itemCount}>
                    {item.order_details?.length || 0} món • {item.payment_method?.toUpperCase()}
                  </Text>
                  <Text style={styles.total}>{formatVND(item.total_amount)}</Text>
                </View>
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
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 12 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  storeName: { fontSize: 13, fontWeight: '700', color: '#1C1917', marginTop: 6 },
  dateText: { fontSize: 11, color: '#78716C', marginTop: 2 },
  cardFooter: { marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: '#F5F5F4' },
  itemCount: { fontSize: 12, color: '#57534E', fontWeight: '600' },
  total: { fontSize: 15, fontWeight: '800', color: '#B45309' },
  loginPrompt: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  promptText: { fontSize: 14, color: '#57534E', textAlign: 'center', marginBottom: 16 },
  loginBtn: { backgroundColor: '#D97706', paddingHorizontal: 22, paddingVertical: 12, borderRadius: 14 },
  loginBtnText: { color: '#FFFFFF', fontWeight: '800', fontSize: 14 },
});
