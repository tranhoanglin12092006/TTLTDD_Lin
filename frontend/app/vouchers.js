import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../src/api/menu.api';
import { EmptyState, ErrorState, LoadingState } from '../src/components/StateView';
import { MinimalHeader, SpringTouchable } from '../src/components/Motion';
import { formatVND } from '../src/utils/format';
import { useAuth } from '../src/context/AuthContext';
import { useTheme } from '../src/theme';
import { MOCK_LOYALTY_REWARDS } from '../src/mocks/coffeeShopMocks';

export default function VouchersScreen() {
  const router = useRouter();
  const { user, isAuthenticated, refreshProfile } = useAuth();
  const { colors } = useTheme();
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
    router.push({ pathname: '/(tabs)/cart', params: { voucher: code } });
  };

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
            <View style={{ backgroundColor: '#6F4E37', borderRadius: 18, padding: 14 }}>
              <Text style={{ color: '#FDE68A', fontSize: 11, fontWeight: '700' }}>
                ĐIỂM TÍCH LŨY · HẠNG {(user?.loyalty_tier || 'bronze').toUpperCase()}
              </Text>
              <Text style={{ color: '#FFFFFF', fontSize: 22, fontWeight: '800', marginTop: 2 }}>
                {isAuthenticated ? `${user?.loyalty_points || 0} điểm` : 'Đăng nhập để tích điểm'}
              </Text>
            </View>
            <Text style={{ fontSize: 13, fontWeight: '800', color: '#241914', marginTop: 4 }}>
              Đổi điểm lấy ưu đãi (Demo)
            </Text>
            {MOCK_LOYALTY_REWARDS.map((rw) => (
              <View
                key={rw.id}
                style={{
                  flexDirection: 'row',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  backgroundColor: '#FFFFFF',
                  borderRadius: 14,
                  padding: 12,
                  borderWidth: 1,
                  borderColor: '#EDE0D1',
                }}
              >
                <View style={{ flex: 1, paddingRight: 10 }}>
                  <Text style={{ fontSize: 13, fontWeight: '700', color: '#241914' }}>{rw.title}</Text>
                  <Text style={{ fontSize: 11, color: '#6F4E37', marginTop: 2, fontWeight: '700' }}>
                    {rw.pointsCost} điểm · {rw.tag}
                  </Text>
                </View>
                <SpringTouchable
                  style={{ backgroundColor: '#C68B59', paddingHorizontal: 12, paddingVertical: 7, borderRadius: 10 }}
                  onPress={async () => {
                    const pts = Number(user?.loyalty_points || 0);
                    if (!isAuthenticated) {
                      Alert.alert('Cần đăng nhập', 'Vui lòng đăng nhập để đổi điểm tích lũy.');
                      return;
                    }
                    if (pts < rw.pointsCost) {
                      Alert.alert('Chưa đủ điểm', `Bạn cần thêm ${rw.pointsCost - pts} điểm nữa để đổi ưu đãi này.`);
                      return;
                    }
                    try {
                      const res = await menuApi.redeemLoyalty(rw.id);
                      await refreshProfile?.();
                      Alert.alert('Đổi điểm thành công', res?.message || `Mã ${rw.code} đã sẵn sàng!`, [
                        { text: 'Dùng ngay', onPress: () => handleUseVoucher(res?.data?.voucher_code || rw.code) },
                      ]);
                    } catch (err) {
                      Alert.alert('Không thể đổi điểm', err?.message || 'Vui lòng thử lại.');
                    }
                  }}
                >
                  <Text style={{ color: '#FFFFFF', fontSize: 11, fontWeight: '800' }}>Đổi ngay</Text>
                </SpringTouchable>
              </View>
            ))}
            <Text style={{ fontSize: 13, fontWeight: '800', color: '#241914', marginTop: 6 }}>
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
        renderItem={({ item }) => {
          const isPercent = item.discount_type === 'percent' || item.discount_type === 'percentage';
          const discountText = isPercent
            ? `Giảm ${Number(item.discount_value || 0)}%`
            : `Giảm ${formatVND(item.discount_value || 0)}`;
          return (
            <View style={styles.card}>
              <View style={styles.leftBadge}>
                <Ionicons name="pricetag" size={22} color="#D97706" />
                <Text style={styles.badgeText}>{item.code}</Text>
              </View>
              <View style={styles.body}>
                <Text style={styles.title}>{item.name || discountText}</Text>
                <Text style={styles.sub}>{discountText}</Text>
                {Number(item.min_order_amount) > 0 ? (
                  <Text style={styles.meta}>Đơn tối thiểu {formatVND(item.min_order_amount)}</Text>
                ) : null}
                {item.description ? (
                  <Text style={styles.desc} numberOfLines={2}>
                    {item.description}
                  </Text>
                ) : null}
              </View>
              <TouchableOpacity
                style={styles.useBtn}
                onPress={() => {
                  if (!item.code) {
                    Alert.alert('Thông báo', 'Mã khuyến mãi không hợp lệ.');
                    return;
                  }
                  handleUseVoucher(item.code);
                }}
              >
                <Text style={styles.useBtnText}>Dùng ngay</Text>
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
});
