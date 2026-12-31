import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../src/theme';
import { EmptyState } from '../src/components/StateView';
import { MinimalHeader, SpringTouchable, StaggerItem } from '../src/components/Motion';
import { formatDate } from '../src/utils/format';
import { triggerLightHaptic } from '../src/utils/haptics';
import { clearStoredNotifications, getStoredNotifications } from '../src/utils/notifications';

const NOTIF_FILTERS = [
  { key: 'all', label: 'Tất cả' },
  { key: 'order', label: 'Đơn hàng' },
  { key: 'promo', label: 'Ưu đãi' },
];

function getNotifStyle(item) {
  const txt = `${item?.title || ''} ${item?.body || ''}`.toLowerCase();
  if (txt.includes('giao') || txt.includes('shipper')) {
    return { icon: 'bicycle', color: '#059669', bg: 'rgba(5,150,105,0.14)' };
  }
  if (txt.includes('pha') || txt.includes('xác nhận') || txt.includes('đơn')) {
    return { icon: 'cafe', color: '#D97706', bg: 'rgba(217,119,6,0.14)' };
  }
  if (txt.includes('giảm') || txt.includes('voucher') || txt.includes('ưu đãi')) {
    return { icon: 'pricetag', color: '#7C3AED', bg: 'rgba(124,58,237,0.14)' };
  }
  return { icon: 'notifications', color: '#D97706', bg: 'rgba(217,119,6,0.14)' };
}

export default function NotificationsScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const [list, setList] = useState([]);
  const [filter, setFilter] = useState('all');
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    setRefreshing(true);
    const items = await getStoredNotifications();
    setList(items);
    setRefreshing(false);
  }, []);

  useEffect(() => {
    load();
    const timer = setInterval(() => {
      getStoredNotifications().then(setList).catch(() => {});
    }, 5000);
    return () => clearInterval(timer);
  }, [load]);

  const filteredList = useMemo(() => {
    if (filter === 'all') return list;
    return list.filter((it) => {
      const txt = `${it?.title || ''} ${it?.body || ''}`.toLowerCase();
      if (filter === 'order') return txt.includes('đơn') || txt.includes('giao') || txt.includes('pha') || Boolean(it?.order_id);
      return txt.includes('giảm') || txt.includes('voucher') || txt.includes('ưu đãi');
    });
  }, [list, filter]);

  const handleClear = async () => {
    triggerLightHaptic();
    await clearStoredNotifications();
    setList([]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Thông báo" />
      {list.length > 0 && (
        <View style={styles.topBar}>
          <View style={styles.filterRow}>
            {NOTIF_FILTERS.map((f) => {
              const active = filter === f.key;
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
                    setFilter(f.key);
                  }}
                >
                  <Text
                    style={[
                      styles.filterChipText,
                      { color: colors.textMuted },
                      active && styles.filterChipTextActive,
                    ]}
                  >
                    {f.label}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </View>
          <TouchableOpacity onPress={handleClear}>
            <Text style={styles.clearText}>Xóa hết</Text>
          </TouchableOpacity>
        </View>
      )}
      <FlatList
        data={filteredList}
        keyExtractor={(item) => item.id}
        contentContainerStyle={styles.listContent}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={load} colors={['#D97706']} />}
        ListEmptyComponent={
          <EmptyState
            icon="notifications-outline"
            title="Chưa có thông báo"
            subtitle="Các cập nhật trạng thái đơn hàng sẽ hiển thị tại đây."
          />
        }
        renderItem={({ item, index }) => {
          const meta = getNotifStyle(item);
          return (
            <StaggerItem index={index}>
              <SpringTouchable
                style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}
                scaleTo={0.98}
                onPress={() => {
                  triggerLightHaptic();
                  if (item.order_id) {
                    router.push(`/order/${item.order_id}`);
                  }
                }}
              >
                <View style={[styles.iconBox, { backgroundColor: meta.bg }]}>
                  <Ionicons name={meta.icon} size={20} color={meta.color} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={[styles.title, { color: colors.text }]}>{item.title}</Text>
                  <Text style={[styles.body, { color: colors.textSecondary }]}>{item.body}</Text>
                  <Text style={styles.time}>{formatDate(item.created_at)}</Text>
                </View>
                {item.order_id ? (
                  <Ionicons name="chevron-forward" size={16} color={colors.textMuted} style={{ alignSelf: 'center' }} />
                ) : null}
              </SpringTouchable>
            </StaggerItem>
          );
        }}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  topBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingTop: 10,
  },
  filterRow: { flexDirection: 'row', gap: 6 },
  filterChip: {
    paddingHorizontal: 11,
    paddingVertical: 5,
    borderRadius: 12,
    borderWidth: 1,
  },
  filterChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  filterChipText: { fontSize: 11, fontWeight: '700' },
  filterChipTextActive: { color: '#FFFFFF' },
  clearText: { fontSize: 12, fontWeight: '700', color: '#E11D48' },
  listContent: { padding: 16, flexGrow: 1, gap: 10 },
  card: {
    flexDirection: 'row',
    gap: 12,
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  iconBox: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: '#FEF3C7',
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  body: { fontSize: 13, color: '#44403C', marginTop: 2 },
  time: { fontSize: 11, color: '#A8A29E', marginTop: 4 },
});
