import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Alert, FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { adminApi } from '../../src/api/admin.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { useTheme } from '../../src/theme';

export default function AdminShippersScreen() {
  const { colors } = useTheme();
  const [shippers, setShippers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);

  const loadShippers = useCallback(async ({ isRefresh = false, silent = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const res = await adminApi.getShippers(controller.signal);
      setShippers(res?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải danh sách shipper.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadShippers();
    const timer = setInterval(() => {
      loadShippers({ silent: true });
    }, 10000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [loadShippers]);

  const handleToggleLock = (shipper) => {
    const userId = shipper.user_id || shipper.user?.id;
    if (!userId) return;
    Alert.alert('Khóa / Mở tài khoản', `Thay đổi trạng thái tài khoản ${shipper.user?.name || 'shipper'}?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Xác nhận',
        onPress: async () => {
          try {
            await adminApi.toggleUserLock(userId);
            loadShippers({ isRefresh: true });
          } catch (err) {
            Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái.');
          }
        },
      },
    ]);
  };

  if (loading && shippers.length === 0) return <LoadingState message="Đang tải danh sách shipper..." />;
  if (error && shippers.length === 0) return <ErrorState message={error} onRetry={() => loadShippers()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
        <Text style={[styles.title, { color: colors.text }]}>Quản Lý Shipper</Text>
      </View>

      <FlatList
        data={shippers}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState icon="bicycle-outline" title="Chưa có shipper" subtitle="Chưa có tài xế nào đăng ký." />
        }
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadShippers({ isRefresh: true })}
            colors={['#D97706']}
          />
        }
        renderItem={({ item }) => {
          const locked = Boolean(item.user?.is_locked);
          return (
            <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <View style={{ flex: 1 }}>
                <Text style={[styles.name, { color: colors.text }]}>{item.user?.name || `Shipper #${item.id}`}</Text>
                <Text style={[styles.meta, { color: colors.textMuted }]}>
                  SĐT: {item.user?.phone || 'N/A'} • Biển số: {item.license_plate || 'Chưa cập nhật'}
                </Text>
                <Text style={styles.status}>
                  Trạng thái: {item.work_status || 'offline'} • Đơn đang giao: {item.active_orders_count || 0}
                </Text>
              </View>
              <TouchableOpacity
                style={[styles.lockBtn, { backgroundColor: locked ? '#059669' : '#FEE2E2' }]}
                onPress={() => handleToggleLock(item)}
              >
                <Text style={{ fontSize: 11, fontWeight: '800', color: locked ? '#FFFFFF' : '#E11D48' }}>
                  {locked ? 'Mở khóa' : 'Khóa TK'}
                </Text>
              </TouchableOpacity>
            </View>
          );
        }}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  header: { paddingHorizontal: 16, paddingVertical: 12 },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  listContent: { padding: 16, paddingTop: 4, gap: 10 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  name: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  meta: { fontSize: 12, color: '#57534E', marginTop: 2 },
  status: { fontSize: 11, fontWeight: '700', color: '#D97706', marginTop: 4 },
  lockBtn: { paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
});
