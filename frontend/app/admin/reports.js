import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Alert, RefreshControl, ScrollView, Share, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { useTheme } from '../../src/theme';
import { ErrorState, LoadingState } from '../../src/components/StateView';
import { CountUpNumber, FadeInSlide } from '../../src/components/Motion';
import { formatVND } from '../../src/utils/format';

const RANGES = [
  { key: 'today', label: 'Hôm nay' },
  { key: 'week', label: 'Tuần này' },
  { key: 'month', label: 'Tháng này' },
];

export default function AdminReportsScreen() {
  const { colors } = useTheme();
  const [range, setRange] = useState('month');
  const [report, setReport] = useState(null);
  const [codList, setCodList] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const abortRef = useRef(null);

  const loadReports = useCallback(async ({ selectedRange = range, isRefresh = false, silent = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const [repRes, codRes] = await Promise.all([
        adminApi.getReportsOverview({ range: selectedRange }, controller.signal),
        adminApi.getCodSettlements({}, controller.signal).catch(() => ({ data: [] })),
      ]);
      setReport(repRes?.data || repRes || {});
      setCodList(codRes?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải báo cáo.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [range]);

  useEffect(() => {
    loadReports({ selectedRange: range });
    const timer = setInterval(() => {
      loadReports({ selectedRange: range, silent: true });
    }, 10000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [range]);

  const handleExportReport = async () => {
    const label = RANGES.find((r) => r.key === range)?.label || range;
    const rev = formatVND(report?.total_revenue || 0);
    const totalOrders = report?.total_orders || 0;
    const codPending = codList
      .filter((c) => c.status !== 'confirmed')
      .reduce((s, c) => s + Number(c.amount || 0), 0);
    await Share.share({
      message: `BÁO CÁO MILKYWAY CAFÉ (${label})\n- Tổng doanh thu: ${rev}\n- Tổng số đơn: ${totalOrders}\n- Công nợ COD chờ đối soát: ${formatVND(codPending)}`,
    });
  };

  const handleConfirmCod = (settlement) => {
    Alert.alert('Xác nhận đối soát COD', `Xác nhận đã thu ${formatVND(settlement.amount)} từ shipper?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Xác nhận',
        onPress: async () => {
          try {
            await adminApi.confirmCodSettlement(settlement.id);
            loadReports({ isRefresh: true });
          } catch (err) {
            Alert.alert('Lỗi', err?.message || 'Không thể xác nhận COD.');
          }
        },
      },
    ]);
  };

  if (loading && !report) return <LoadingState message="Đang tải báo cáo..." />;
  if (error && !report) return <ErrorState message={error} onRetry={() => loadReports()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }]}>
        <Text style={[styles.title, { color: colors.text }]}>Báo Cáo & Đối Soát COD</Text>
        <TouchableOpacity
          style={{ flexDirection: 'row', alignItems: 'center', gap: 4, backgroundColor: '#163A24', paddingHorizontal: 10, paddingVertical: 6, borderRadius: 10 }}
          onPress={handleExportReport}
        >
          <Ionicons name="share-outline" size={14} color="#FFFFFF" />
          <Text style={{ color: '#FFFFFF', fontSize: 12, fontWeight: '700' }}>Xuất kỳ</Text>
        </TouchableOpacity>
      </View>

      <View style={styles.rangeRow}>
        {RANGES.map((r) => {
          const active = range === r.key;
          return (
            <TouchableOpacity
              key={r.key}
              style={[styles.rangeChip, active && styles.rangeChipActive]}
              onPress={() => setRange(r.key)}
            >
              <Text style={[styles.rangeText, active && styles.rangeTextActive]}>{r.label}</Text>
            </TouchableOpacity>
          );
        })}
      </View>

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadReports({ isRefresh: true })}
            colors={['#D97706']}
          />
        }
      >
        <FadeInSlide delay={40}>
        <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>Tổng hợp doanh thu</Text>
          <View style={styles.rowBetween}>
            <Text style={styles.label}>Tổng doanh thu</Text>
            <CountUpNumber value={report?.total_revenue || 0} formatter={formatVND} style={styles.val} />
          </View>
          <View style={styles.rowBetween}>
            <Text style={styles.label}>Tổng đơn hoàn thành</Text>
            <CountUpNumber value={report?.completed_orders || 0} formatter={(v) => `${v} đơn`} style={styles.val} />
          </View>
          <View style={styles.rowBetween}>
            <Text style={styles.label}>Đơn đã hủy</Text>
            <CountUpNumber value={report?.cancelled_orders || 0} formatter={(v) => `${v} đơn`} style={[styles.val, { color: '#E11D48' }]} />
          </View>
        </View>
        </FadeInSlide>

        <View style={styles.card}>
          <Text style={styles.sectionTitle}>Công nợ COD Shipper ({codList.length})</Text>
          {codList.length === 0 ? (
            <Text style={styles.empty}>Không có phiếu đối soát COD nào.</Text>
          ) : (
            codList.map((c) => (
              <View key={c.id} style={styles.codRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.codName}>{c.shipper?.user?.name || `Shipper #${c.shipper_id}`}</Text>
                  <Text style={styles.codAmt}>{formatVND(c.amount || c.total_cod || 0)}</Text>
                </View>
                {c.status === 'pending' ? (
                  <TouchableOpacity style={styles.confirmBtn} onPress={() => handleConfirmCod(c)}>
                    <Text style={styles.confirmText}>Đã thu COD</Text>
                  </TouchableOpacity>
                ) : (
                  <Text style={styles.doneText}>Đã đối soát</Text>
                )}
              </View>
            ))
          )}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  header: { paddingHorizontal: 16, paddingVertical: 12 },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  rangeRow: { flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginBottom: 10 },
  rangeChip: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 12,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    alignItems: 'center',
  },
  rangeChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  rangeText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  rangeTextActive: { color: '#FFFFFF' },
  scroll: { padding: 16, paddingTop: 4, gap: 12 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 16,
    borderWidth: 1,
    borderColor: '#F5E6D3',
    gap: 8,
  },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 4 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  label: { fontSize: 13, color: '#57534E' },
  val: { fontSize: 14, fontWeight: '800', color: '#B45309' },
  empty: { fontSize: 12, color: '#78716C', fontStyle: 'italic' },
  codRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
  },
  codName: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  codAmt: { fontSize: 13, fontWeight: '800', color: '#D97706', marginTop: 2 },
  confirmBtn: { backgroundColor: '#059669', paddingHorizontal: 12, paddingVertical: 7, borderRadius: 10 },
  confirmText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
  doneText: { fontSize: 12, fontWeight: '700', color: '#059669' },
});
