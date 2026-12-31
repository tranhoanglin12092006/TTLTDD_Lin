import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  Modal,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { FadeInSlide } from '../../src/components/Motion';
import { formatDate, formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

const FILTERS = [
  { key: '', label: 'Tất cả' },
  { key: 'pending', label: 'Chờ xác nhận' },
  { key: 'confirmed', label: 'Đã xác nhận' },
  { key: 'preparing', label: 'Đang pha chế' },
  { key: 'ready', label: 'Sẵn sàng' },
  { key: 'waiting_shipper', label: 'Chờ shipper' },
  { key: 'delivering', label: 'Đang giao' },
  { key: 'completed', label: 'Hoàn thành' },
  { key: 'cancelled', label: 'Đã hủy' },
];

const NEXT_STATUS_ACTION = {
  pending: { next: 'confirmed', label: 'Xác nhận đơn' },
  confirmed: { next: 'preparing', label: 'Bắt đầu pha chế' },
  preparing: { next: 'ready', label: 'Báo Sẵn sàng' },
};

export default function AdminOrdersScreen() {
  const { colors } = useTheme();
  const [orders, setOrders] = useState([]);
  const [shippers, setShippers] = useState([]);
  const [statusFilter, setStatusFilter] = useState('');
  const [keyword, setKeyword] = useState('');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [busyId, setBusyId] = useState(null);
  const [error, setError] = useState(null);

  const [cancelTarget, setCancelTarget] = useState(null);
  const [cancelReason, setCancelReason] = useState('');
  const [assignTarget, setAssignTarget] = useState(null);
  const [detailTarget, setDetailTarget] = useState(null);
  const abortRef = useRef(null);

  const loadOrders = useCallback(
    async ({ pageNum = 1, status = statusFilter, search = keyword, isRefresh = false, silent = false } = {}) => {
      if (abortRef.current) abortRef.current.abort();
      const controller = new AbortController();
      abortRef.current = controller;

      if (isRefresh) setRefreshing(true);
      else if (pageNum === 1 && !silent) setLoading(true);
      if (!silent) setError(null);

      try {
        const res = await adminApi.getOrders(
          { page: pageNum, per_page: 12, lifecycle_status: status || undefined, search: search || undefined },
          controller.signal
        );
        const list = res?.data || [];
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
    },
    [statusFilter, keyword]
  );

  useEffect(() => {
    loadOrders({ pageNum: 1 });
    return () => abortRef.current?.abort();
  }, [statusFilter]);

  // Tự động đồng bộ đơn hàng mỗi 10 giây
  useEffect(() => {
    const timer = setInterval(() => {
      loadOrders({ pageNum: 1, silent: true });
    }, 10000);
    return () => clearInterval(timer);
  }, [loadOrders]);

  const handleTransition = (order, nextStatus, label) => {
    Alert.alert('Xác nhận thao tác', `Chuyển đơn ${order.order_code} sang "${label}"?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Đồng ý',
        onPress: async () => {
          setBusyId(order.id);
          try {
            await adminApi.transitionLifecycle(order.id, { lifecycle_status: nextStatus });
            loadOrders({ pageNum: 1, isRefresh: true });
          } catch (err) {
            Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái đơn.');
          } finally {
            setBusyId(null);
          }
        },
      },
    ]);
  };

  const handleConfirmCancel = async () => {
    if (!cancelTarget || !cancelReason.trim()) {
      Alert.alert('Thiếu lý do', 'Vui lòng nhập lý do từ chối/hủy đơn.');
      return;
    }
    setBusyId(cancelTarget.id);
    try {
      await adminApi.transitionLifecycle(cancelTarget.id, {
        lifecycle_status: 'cancelled',
        reason: cancelReason.trim(),
      });
      setCancelTarget(null);
      setCancelReason('');
      loadOrders({ pageNum: 1, isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể hủy đơn hàng.');
    } finally {
      setBusyId(null);
    }
  };

  const openAssignModal = async (order) => {
    setAssignTarget(order);
    try {
      const res = await adminApi.getShippers();
      setShippers(res?.data || []);
    } catch {
      setShippers([]);
    }
  };

  const handleAssign = async (mode, shipperId = null) => {
    if (!assignTarget) return;
    setBusyId(assignTarget.id);
    try {
      const res = await adminApi.assignShipper(assignTarget.id, { mode, shipper_id: shipperId });
      Alert.alert('Thành công', res?.message || 'Đã điều phối shipper.');
      setAssignTarget(null);
      loadOrders({ pageNum: 1, isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể điều phối shipper.');
    } finally {
      setBusyId(null);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={styles.header}>
        <Text style={styles.title}>Quản Lý Đơn Hàng</Text>
        <Text style={styles.sub}>Tự động đồng bộ mỗi 10 giây</Text>
      </View>

      <View style={styles.searchBox}>
        <Ionicons name="search" size={18} color="#D97706" />
        <TextInput
          style={styles.searchInput}
          placeholder="Tìm theo mã đơn hoặc SĐT..."
          value={keyword}
          onChangeText={setKeyword}
          onSubmitEditing={() => loadOrders({ pageNum: 1, search: keyword.trim() })}
          returnKeyType="search"
        />
      </View>

      <View style={styles.filterWrap}>
        <ScrollView horizontal showsHorizontalScrollIndicator={false}>
          {FILTERS.map((f) => {
            const active = statusFilter === f.key;
            return (
              <TouchableOpacity
                key={f.key || 'all'}
                style={[styles.chip, active && styles.chipActive]}
                onPress={() => setStatusFilter(f.key)}
              >
                <Text style={[styles.chipText, active && styles.chipTextActive]}>{f.label}</Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {loading && orders.length === 0 ? (
        <LoadingState message="Đang tải đơn hàng..." />
      ) : error && orders.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadOrders({ pageNum: 1 })} />
      ) : (
        <FlatList
          data={orders}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <EmptyState icon="receipt-outline" title="Không có đơn hàng" subtitle="Thử chọn bộ lọc khác." />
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
            const action =
              NEXT_STATUS_ACTION[item.lifecycle_status] ||
              (item.lifecycle_status === 'ready' && item.order_type === 'pickup'
                ? { next: 'completed', label: 'Hoàn thành (Tại quầy)' }
                : item.lifecycle_status === 'delivered'
                ? { next: 'completed', label: 'Hoàn tất đơn' }
                : null);

            const canReject = ['pending', 'confirmed'].includes(item.lifecycle_status);
            const canAssign = item.lifecycle_status === 'ready' && item.order_type === 'delivery';

            return (
              <FadeInSlide delay={Math.min(index * 35, 180)}>
                <TouchableOpacity
                  activeOpacity={0.9}
                  style={styles.card}
                  onPress={() => setDetailTarget(item)}
                >
                  <View style={styles.rowBetween}>
                    <Text style={styles.code}>{item.order_code}</Text>
                    <View style={[styles.badge, { backgroundColor: st.bg }]}>
                      <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                    </View>
                  </View>

                  <Text style={styles.meta}>
                    {item.receiver_name} • {item.phone} ({item.order_type === 'pickup' ? 'Tại quầy' : 'Giao tận nơi'})
                  </Text>
                  <Text style={styles.date}>{formatDate(item.created_at)}</Text>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 4 }}>
                    <Text style={{ fontSize: 11, fontWeight: '700', color: '#4A2E1B' }}>
                      {item.payment_method === 'qr'
                        ? 'VietQR'
                        : item.payment_method === 'vnpay'
                        ? 'VNPay'
                        : item.payment_method === 'momo'
                        ? 'MoMo'
                        : item.payment_method === 'zalopay'
                        ? 'ZaloPay'
                        : 'COD'}
                    </Text>
                    <Text
                      style={{
                        fontSize: 11,
                        fontWeight: '800',
                        color: item.payment_status === 'paid' ? '#059669' : '#D97706',
                      }}
                    >
                      • {item.payment_status === 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán'}
                    </Text>
                  </View>
                  {item.shipper?.user?.name ? (
                    <Text style={styles.shipperInfo}>Shipper: {item.shipper.user.name}</Text>
                  ) : null}

                  <View style={[styles.rowBetween, { marginTop: 10, flexWrap: 'wrap', gap: 6 }]}>
                    <Text style={styles.total}>{formatVND(item.total_amount)}</Text>
                    <View style={{ flexDirection: 'row', gap: 6, flexWrap: 'wrap' }}>
                      {canReject && (
                        <TouchableOpacity
                          style={styles.rejectBtn}
                          onPress={() => {
                            setCancelTarget(item);
                            setCancelReason('');
                          }}
                        >
                          <Text style={styles.rejectText}>Hủy đơn</Text>
                        </TouchableOpacity>
                      )}
                      {item.payment_method !== 'cod' &&
                        item.payment_status !== 'paid' &&
                        !['cancelled', 'failed'].includes(item.lifecycle_status) && (
                          <TouchableOpacity
                            style={[styles.assignBtn, { backgroundColor: '#059669' }]}
                            disabled={busyId === item.id}
                            onPress={() => {
                              Alert.alert(
                                'Xác nhận thanh toán',
                                `Xác nhận đơn ${item.order_code} đã chuyển khoản / thanh toán thành công?`,
                                [
                                  { text: 'Hủy', style: 'cancel' },
                                  {
                                    text: 'Đã nhận tiền',
                                    onPress: async () => {
                                      setBusyId(item.id);
                                      try {
                                        await adminApi.confirmPayment(item.id);
                                        loadOrders({ pageNum: 1, isRefresh: true });
                                      } catch (err) {
                                        Alert.alert('Lỗi', err?.message || 'Không thể xác nhận thanh toán.');
                                      } finally {
                                        setBusyId(null);
                                      }
                                    },
                                  },
                                ]
                              );
                            }}
                          >
                            <Text style={styles.actionText}>Xác nhận TT</Text>
                          </TouchableOpacity>
                        )}
                      {canAssign && (
                        <TouchableOpacity
                          style={styles.assignBtn}
                          onPress={() => openAssignModal(item)}
                        >
                          <Text style={styles.actionText}>Giao Shipper</Text>
                        </TouchableOpacity>
                      )}
                      {action && (
                        <TouchableOpacity
                          style={[styles.actionBtn, busyId === item.id && { opacity: 0.6 }]}
                          disabled={busyId === item.id}
                          onPress={() => handleTransition(item, action.next, action.label)}
                        >
                          <Text style={styles.actionText}>{action.label}</Text>
                        </TouchableOpacity>
                      )}
                    </View>
                  </View>
                </TouchableOpacity>
              </FadeInSlide>
            );
          }}
        />
      )}

      {/* Modal hủy đơn */}
      <Modal visible={Boolean(cancelTarget)} transparent animationType="fade" onRequestClose={() => setCancelTarget(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Từ chối / Hủy đơn {cancelTarget?.order_code}</Text>
            <TextInput
              style={styles.modalInput}
              placeholder="Nhập lý do hủy đơn..."
              value={cancelReason}
              onChangeText={setCancelReason}
            />
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.modalClose} onPress={() => setCancelTarget(null)}>
                <Text style={styles.modalCloseText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.modalDanger} onPress={handleConfirmCancel}>
                <Text style={styles.modalDangerText}>Xác nhận hủy</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      {/* Modal gán Shipper */}
      <Modal visible={Boolean(assignTarget)} transparent animationType="fade" onRequestClose={() => setAssignTarget(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Điều phối Shipper ({assignTarget?.order_code})</Text>
            <TouchableOpacity style={styles.autoBtn} onPress={() => handleAssign('auto')}>
              <Ionicons name="flash" size={16} color="#FFFFFF" />
              <Text style={styles.autoBtnText}>Phát đơn tự động cho Shipper gần nhất</Text>
            </TouchableOpacity>
            <Text style={styles.subLabel}>Hoặc chọn Shipper thủ công:</Text>
            <ScrollView style={{ maxHeight: 200 }}>
              {shippers.map((sh) => (
                <TouchableOpacity
                  key={sh.id}
                  style={styles.shipperRow}
                  onPress={() => handleAssign('manual', sh.id)}
                >
                  <View style={{ flex: 1 }}>
                    <Text style={styles.shipperName}>{sh.user?.name || `Shipper #${sh.id}`}</Text>
                    <Text style={styles.shipperMeta}>{sh.license_plate || 'Xe máy'} • {sh.work_status}</Text>
                  </View>
                  <Ionicons name="chevron-forward" size={18} color="#D97706" />
                </TouchableOpacity>
              ))}
            </ScrollView>
            <TouchableOpacity style={[styles.modalClose, { marginTop: 10 }]} onPress={() => setAssignTarget(null)}>
              <Text style={styles.modalCloseText}>Đóng</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* Modal chi tiết đơn hàng Admin */}
      <Modal visible={Boolean(detailTarget)} transparent animationType="fade" onRequestClose={() => setDetailTarget(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Chi tiết đơn {detailTarget?.order_code}</Text>
            <Text style={styles.meta}>Khách: {detailTarget?.receiver_name} • {detailTarget?.phone}</Text>
            <Text style={styles.meta}>Địa chỉ: {detailTarget?.address}</Text>
            {detailTarget?.note ? <Text style={styles.meta}>Ghi chú: {detailTarget.note}</Text> : null}
            <ScrollView style={{ maxHeight: 200, marginTop: 10 }}>
              {(detailTarget?.order_details || []).map((d) => (
                <View key={d.id} style={styles.shipperRow}>
                  <View style={{ flex: 1 }}>
                    <Text style={styles.shipperName}>
                      {d.quantity}x {d.product?.name || `Món #${d.product_id}`} ({d.size})
                    </Text>
                    <Text style={styles.shipperMeta}>{d.sugar_level} • {d.ice_level}</Text>
                  </View>
                  <Text style={styles.total}>{formatVND(d.total || d.price * d.quantity)}</Text>
                </View>
              ))}
            </ScrollView>
            <TouchableOpacity style={[styles.modalClose, { marginTop: 12 }]} onPress={() => setDetailTarget(null)}>
              <Text style={styles.modalCloseText}>Đóng</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  header: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 4 },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  sub: { fontSize: 11, color: '#059669', fontWeight: '700', marginTop: 2 },
  searchBox: {
    marginHorizontal: 16,
    marginVertical: 8,
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#FDE68A',
    paddingHorizontal: 12,
    paddingVertical: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 13 },
  filterWrap: { paddingHorizontal: 16, marginBottom: 8 },
  chip: {
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 16,
    marginRight: 8,
  },
  chipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  chipText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  chipTextActive: { color: '#FFFFFF' },
  listContent: { padding: 16, paddingTop: 4, gap: 10 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
    shadowColor: '#78350F',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.06,
    shadowRadius: 6,
    elevation: 2,
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 10 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  meta: { fontSize: 12, color: '#44403C', marginTop: 4, fontWeight: '600' },
  date: { fontSize: 11, color: '#78716C', marginTop: 2 },
  shipperInfo: { fontSize: 12, color: '#0284C7', fontWeight: '700', marginTop: 3 },
  total: { fontSize: 15, fontWeight: '800', color: '#B45309' },
  actionBtn: { backgroundColor: '#059669', paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
  assignBtn: { backgroundColor: '#0284C7', paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
  actionText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  rejectBtn: { backgroundColor: '#FEE2E2', paddingHorizontal: 11, paddingVertical: 8, borderRadius: 10 },
  rejectText: { color: '#E11D48', fontSize: 12, fontWeight: '800' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 12 },
  modalInput: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 14 },
  modalClose: { flex: 1, backgroundColor: '#F5F5F4', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  modalCloseText: { fontWeight: '700', color: '#57534E' },
  modalDanger: { flex: 1, backgroundColor: '#E11D48', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  modalDangerText: { fontWeight: '800', color: '#FFFFFF' },
  autoBtn: {
    backgroundColor: '#D97706',
    borderRadius: 12,
    paddingVertical: 11,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  autoBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  subLabel: { fontSize: 12, fontWeight: '700', color: '#57534E', marginTop: 12, marginBottom: 6 },
  shipperRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
  },
  shipperName: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  shipperMeta: { fontSize: 11, color: '#78716C' },
});
