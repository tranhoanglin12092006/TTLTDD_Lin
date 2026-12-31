import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, RefreshControl, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { useTheme } from '../src/theme';
import { EmptyState } from '../src/components/StateView';
import { MinimalHeader, StaggerItem } from '../src/components/Motion';
import { formatDate } from '../src/utils/format';
import { clearStoredNotifications, getStoredNotifications } from '../src/utils/notifications';

export default function NotificationsScreen() {
  const { colors } = useTheme();
  const [list, setList] = useState([]);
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

  const handleClear = async () => {
    await clearStoredNotifications();
    setList([]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Thông báo" />
      {list.length > 0 && (
        <View style={styles.topBar}>
          <Text style={styles.countText}>{list.length} thông báo</Text>
          <TouchableOpacity onPress={handleClear}>
            <Text style={styles.clearText}>Xóa tất cả</Text>
          </TouchableOpacity>
        </View>
      )}
      <FlatList
        data={list}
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
        renderItem={({ item, index }) => (
          <StaggerItem index={index}>
            <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <View style={styles.iconBox}>
                <Ionicons name="notifications" size={20} color="#D97706" />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={[styles.title, { color: colors.text }]}>{item.title}</Text>
                <Text style={[styles.body, { color: colors.textSecondary }]}>{item.body}</Text>
                <Text style={styles.time}>{formatDate(item.created_at)}</Text>
              </View>
            </View>
          </StaggerItem>
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  topBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingTop: 12,
  },
  countText: { fontSize: 12, fontWeight: '700', color: '#78716C' },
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
