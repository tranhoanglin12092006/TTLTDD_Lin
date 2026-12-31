import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  Modal,
  RefreshControl,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { formatVND } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

export default function AdminVouchersScreen() {
  const { colors } = useTheme();
  const [vouchers, setVouchers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);

  const [createVisible, setCreateVisible] = useState(false);
  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [discountType, setDiscountType] = useState('percent');
  const [discountValue, setDiscountValue] = useState('15');
  const [minOrder, setMinOrder] = useState('50000');
  const [usageLimit, setUsageLimit] = useState('100');
  const [saving, setSaving] = useState(false);
  const abortRef = useRef(null);

  const loadVouchers = useCallback(async ({ isRefresh = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const res = await adminApi.getVouchers(controller.signal);
      setVouchers(res?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải danh sách khuyến mãi.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadVouchers();
    return () => abortRef.current?.abort();
  }, [loadVouchers]);

  const handleToggle = async (item) => {
    const nextStatus = !item.status;
    try {
      await adminApi.updateVoucher(item.id, { status: nextStatus });
      setVouchers((prev) => prev.map((v) => (v.id === item.id ? { ...v, status: nextStatus } : v)));
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể đổi trạng thái voucher.');
    }
  };

  const handleCreate = async () => {
    if (!code.trim() || !name.trim() || !Number(discountValue)) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập mã, tên chương trình và mức giảm.');
      return;
    }
    setSaving(true);
    try {
      await adminApi.createVoucher({
        code: code.trim().toUpperCase(),
        name: name.trim(),
        discount_type: discountType,
        discount_value: Number(discountValue),
        min_order_amount: Number(minOrder || 0),
        usage_limit: Number(usageLimit || 100),
        status: true,
      });
      setCreateVisible(false);
      setCode('');
      setName('');
      loadVouchers({ isRefresh: true });
      Alert.alert('Thành công', 'Đã tạo mã khuyến mãi mới.');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể tạo voucher.');
    } finally {
      setSaving(false);
    }
  };

  if (loading && vouchers.length === 0) return <LoadingState message="Đang tải voucher..." />;
  if (error && vouchers.length === 0) return <ErrorState message={error} onRetry={() => loadVouchers()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
        <Text style={[styles.title, { color: colors.text }]}>Quản Lý Khuyến Mãi</Text>
        <TouchableOpacity style={styles.addBtn} onPress={() => setCreateVisible(true)}>
          <Ionicons name="add" size={16} color="#FFFFFF" />
          <Text style={styles.addBtnText}>Tạo mã</Text>
        </TouchableOpacity>
      </View>

      <FlatList
        data={vouchers}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState icon="pricetag-outline" title="Chưa có voucher" subtitle="Chưa có mã khuyến mãi nào." />
        }
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadVouchers({ isRefresh: true })}
            colors={['#D97706']}
          />
        }
        renderItem={({ item }) => {
          const active = Boolean(item.status);
          return (
            <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <View style={{ flex: 1 }}>
                <Text style={styles.code}>{item.code}</Text>
                <Text style={styles.name}>{item.name || item.description}</Text>
                <Text style={styles.meta}>
                  Đã dùng: {item.used_count || 0}/{item.usage_limit || '∞'} • Đơn tối thiểu:{' '}
                  {formatVND(item.min_order_amount || 0)}
                </Text>
              </View>
              <Switch
                value={active}
                onValueChange={() => handleToggle(item)}
                trackColor={{ false: '#D6D3D1', true: '#FDE68A' }}
                thumbColor={active ? '#059669' : '#78716C'}
              />
            </View>
          );
        }}
      />

      <Modal visible={createVisible} transparent animationType="fade" onRequestClose={() => setCreateVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Tạo mã khuyến mãi mới</Text>
            <TextInput
              style={styles.input}
              placeholder="Mã voucher (vd: HE2026) *"
              autoCapitalize="characters"
              value={code}
              onChangeText={setCode}
            />
            <TextInput
              style={styles.input}
              placeholder="Tên chương trình *"
              value={name}
              onChangeText={setName}
            />
            <View style={styles.typeRow}>
              {[
                { k: 'percent', l: 'Giảm %' },
                { k: 'fixed', l: 'Giảm tiền (đ)' },
              ].map((t) => (
                <TouchableOpacity
                  key={t.k}
                  style={[styles.typeChip, discountType === t.k && styles.typeChipActive]}
                  onPress={() => setDiscountType(t.k)}
                >
                  <Text style={[styles.typeText, discountType === t.k && styles.typeTextActive]}>{t.l}</Text>
                </TouchableOpacity>
              ))}
            </View>
            <TextInput
              style={styles.input}
              placeholder="Giá trị giảm (vd: 15 hoặc 20000) *"
              keyboardType="numeric"
              value={discountValue}
              onChangeText={setDiscountValue}
            />
            <TextInput
              style={styles.input}
              placeholder="Đơn tối thiểu (VNĐ)"
              keyboardType="numeric"
              value={minOrder}
              onChangeText={setMinOrder}
            />
            <TextInput
              style={styles.input}
              placeholder="Giới hạn lượt dùng"
              keyboardType="numeric"
              value={usageLimit}
              onChangeText={setUsageLimit}
            />
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setCreateVisible(false)}>
                <Text style={styles.cancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveBtn} onPress={handleCreate} disabled={saving}>
                <Text style={styles.saveText}>{saving ? 'Đang tạo...' : 'Tạo Voucher'}</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  header: {
    paddingHorizontal: 16,
    paddingVertical: 12,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  addBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#D97706',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 12,
  },
  addBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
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
  code: { fontSize: 15, fontWeight: '800', color: '#D97706' },
  name: { fontSize: 13, fontWeight: '700', color: '#1C1917', marginTop: 2 },
  meta: { fontSize: 11, color: '#78716C', marginTop: 4 },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 16, fontWeight: '800', color: '#1C1917', marginBottom: 10 },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 9,
    fontSize: 13,
    marginTop: 8,
  },
  typeRow: { flexDirection: 'row', gap: 8, marginTop: 8 },
  typeChip: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    alignItems: 'center',
  },
  typeChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  typeText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  typeTextActive: { color: '#FFFFFF' },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 14 },
  cancelBtn: { flex: 1, backgroundColor: '#F5F5F4', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  cancelText: { fontWeight: '700', color: '#57534E' },
  saveBtn: { flex: 1, backgroundColor: '#D97706', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  saveText: { fontWeight: '800', color: '#FFFFFF' },
});
