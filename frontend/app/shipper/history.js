import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  FlatList,
  RefreshControl,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { shipperApi } from '../../src/api/shipper.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { CountUpNumber, FadeInSlide } from '../../src/components/Motion';
import { formatDate, formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

const TABS = [
  { key: 'done', label: 'Đã giao' },
  { key: 'failed', label: 'Thất bại / Hủy' },
  { key: 'cod', label: 'Đối soát COD' },
];

export default function ShipperHistoryScreen() {
  const { colors } = useTheme();
  const [activeTab, setActiveTab] = useState('done');
  const [earnings, setEarnings] = useState(null);
  const [orders, setOrders] = useState([]);
  const [codRows, setCodRows] = useState([]);
  const [codSummary, setCodSummary] = useState({});
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);

  const loadHistory = useCallback(
    async ({ tab = activeTab, isRefresh = false } = {}) => {
      if (abortRef.current) abortRef.current.abort();
      const controller = new AbortController();
      abortRef.current = controller;

      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      setError(null);

      try {
        if (tab === 'cod') {
          const codRes = await shipperApi.getCodHistory(controller.signal);
          setCodSummary(codRes?.summary || {});
          setCodRows(codRes?.data || []);
        } else {
          const [earnRes, ordRes] = await Promise.all([
            shipperApi.getEarnings({}, controller.signal).catch(() => ({})),
            shipperApi.getOrders({ group: tab, per_page: 20 }, controller.signal),
          ]);
          setEarnings(earnRes?.data || earnRes || {});
          setOrders(ordRes?.data || []);
        }
      } catch (err) {
        if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
        setError(err?.message || 'Không thể tải dữ liệu lịch sử.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [activeTab]
  );

  useEffect(() => {
    loadHistory({ tab: activeTab });
    return () => abortRef.current?.abort();
  }, [activeTab]);

  const listData = activeTab === 'cod' ? codRows : orders;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
        <Text style={[styles.title, { color: colors.text }]}>Lịch Sử & Thu Nhập</Text>
      </View>

      {activeTab === 'cod' ? (
        <View style={styles.kpiRow}>
          <View style={[styles.kpiCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Text style={[styles.kpiLabel, { color: colors.textMuted }]}>Tổng COD đã thu</Text>
            <CountUpNumber
              value={codSummary?.total_collected || 0}
              formatter={formatVND}
              style={[styles.kpiVal, { color: '#B45309' }]}
            />
          </View>
          <View style={[styles.kpiCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Text style={[styles.kpiLabel, { color: colors.textMuted }]}>Còn phải nộp quán</Text>
            <CountUpNumber
              value={codSummary?.total_balance_due || 0}
              formatter={formatVND}
              style={[styles.kpiVal, { color: '#E11D48' }]}
            />
          </View>
        </View>
      ) : (
        <View style={{ paddingHorizontal: 14, paddingTop: 12 }}>
          <View style={{ backgroundColor: colors.surface, borderRadius: 16, padding: 14, borderWidth: 1, borderColor: colors.border, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
            <View>
              <Text style={{ fontSize: 12, color: colors.textMuted, fontWeight: '600' }}>Tổng đơn đã giao</Text>
              <CountUpNumber value={orders.length} formatter={(v) => `${Math.round(v)} đơn`} style={{ fontSize: 18, fontWeight: '900', color: colors.text }} />
            </View>
            <View style={{ alignItems: 'flex-end' }}>
              <Text style={{ fontSize: 12, color: colors.textMuted, fontWeight: '600' }}>Thu nhập tích lũy</Text>
              <CountUpNumber value={earnings?.total_earnings || earnings?.shipping_fee_total || 0} formatter={formatVND} style={{ fontSize: 18, fontWeight: '900', color: '#059669' }} />
            </View>
          </View>
        </View>
      )}

      {/* Bộ lọc 3 tab */}
      <View style={styles.tabRow}>
        {TABS.map((t) => {
          const active = activeTab === t.key;
          return (
            <TouchableOpacity
              key={t.key}
              style={[styles.tabChip, active && styles.tabChipActive]}
              onPress={() => setActiveTab(t.key)}
            >
              <Text style={[styles.tabText, active && styles.tabTextActive]}>{t.label}</Text>
            </TouchableOpacity>
          );
        })}
      </View>

      {loading && listData.length === 0 ? (
        <LoadingState message="Đang tải dữ liệu..." />
      ) : error && listData.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadHistory({ tab: activeTab })} />
      ) : (
        <FlatList
          data={listData}
          keyExtractor={(item, idx) => String(item.id || idx)}
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <EmptyState
              icon="wallet-outline"
              title="Chưa có dữ liệu"
              subtitle="Dữ liệu giao hàng và đối soát COD sẽ hiện ở đây."
            />
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadHistory({ tab: activeTab, isRefresh: true })}
              colors={['#059669']}
            />
          }
          renderItem={({ item, index }) => {
            if (activeTab === 'cod') {
              const settled = item.status === 'settled' || Number(item.balance_due || 0) <= 0;
              return (
                <FadeInSlide delay={Math.min(index * 35, 180)}>
                  <View style={styles.card}>
                    <View style={styles.rowBetween}>
                      <Text style={styles.code}>{item.settlement_date || 'Phiếu COD'}</Text>
                      <View style={[styles.badge, { backgroundColor: settled ? '#DCFCE7' : '#FEF3C7' }]}>
                        <Text style={[styles.badgeText, { color: settled ? '#15803D' : '#B45309' }]}>
                          {settled ? 'Đã đối soát' : 'Chờ nộp'}
                        </Text>
                      </View>
                    </View>
                    <Text style={styles.addr}>
                      Đã thu: {formatVND(item.total_cod_collected || 0)} • Đã nộp:{' '}
                      {formatVND(item.total_settled || 0)}
                    </Text>
                    <Text style={styles.date}>Còn nợ: {formatVND(item.balance_due || 0)}</Text>
                  </View>
                </FadeInSlide>
              );
            }

            const st = getOrderStatusInfo(item.lifecycle_status);
            return (
              <FadeInSlide delay={Math.min(index * 35, 180)}>
                <View style={styles.card}>
                  <View style={styles.rowBetween}>
                    <Text style={styles.code}>{item.order_code}</Text>
                    <View style={[styles.badge, { backgroundColor: st.bg }]}>
                      <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                    </View>
                  </View>
                  <Text style={styles.addr} numberOfLines={1}>
                    {item.address}
                  </Text>
                  <View style={[styles.rowBetween, { marginTop: 6 }]}>
                    <Text style={styles.date}>{formatDate(item.updated_at || item.created_at)}</Text>
                    <Text style={styles.fee}>
                      +{formatVND(item.shipper_earning || item.shipping_fee || 15000)}
                    </Text>
                  </View>
                </View>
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
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  kpiRow: { flexDirection: 'row', gap: 10, paddingHorizontal: 16, marginBottom: 10 },
  kpiCard: {
    flex: 1,
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  kpiLabel: { fontSize: 11, fontWeight: '600', color: '#78716C' },
  kpiVal: { fontSize: 16, fontWeight: '800', color: '#059669', marginTop: 4 },
  tabRow: { flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginBottom: 10 },
  tabChip: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 14,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    alignItems: 'center',
  },
  tabChipActive: { backgroundColor: '#059669', borderColor: '#059669' },
  tabText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  tabTextActive: { color: '#FFFFFF' },
  listContent: { padding: 16, paddingTop: 0, flexGrow: 1, gap: 10 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  addr: { fontSize: 13, color: '#1C1917', fontWeight: '600', marginTop: 4 },
  date: { fontSize: 11, color: '#78716C', marginTop: 2 },
  fee: { fontSize: 13, fontWeight: '800', color: '#059669' },
});
