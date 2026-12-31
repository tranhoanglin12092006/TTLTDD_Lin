import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  Linking,
  Modal,
  RefreshControl,
  Share,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Image } from 'expo-image';
import * as ImagePicker from 'expo-image-picker';
import * as Location from 'expo-location';
import { Ionicons } from '@expo/vector-icons';
import { shipperApi } from '../../src/api/shipper.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { FadeInSlide, PulseDot, SpringTouchable, SwipeToConfirm } from '../../src/components/Motion';
import RouteMapCard from '../../src/components/RouteMapCard';
import { formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { triggerLightHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';

const FAIL_REASONS = [
  { code: 'unreachable', label: 'Không liên lạc được khách' },
  { code: 'customer_refused', label: 'Khách từ chối nhận hàng' },
  { code: 'wrong_address', label: 'Sai địa chỉ giao hàng' },
  { code: 'other', label: 'Lý do khác' },
];

export default function ShipperActiveOrdersScreen() {
  const { colors, isDark } = useTheme();
  const [orders, setOrders] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);

  const [deliverTarget, setDeliverTarget] = useState(null);
  const [proofImage, setProofImage] = useState(null);
  const [submittingDeliver, setSubmittingDeliver] = useState(false);

  const [failTarget, setFailTarget] = useState(null);
  const [failCode, setFailCode] = useState(FAIL_REASONS[0].code);
  const [failNote, setFailNote] = useState('');
  const [evidenceImage, setEvidenceImage] = useState(null);
  const [myLocation, setMyLocation] = useState(null);
  const [locStatus, setLocStatus] = useState('Đang định vị GPS...');
  const abortRef = useRef(null);

  const syncGpsLocation = useCallback(async () => {
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') {
        setLocStatus('Chưa cấp quyền vị trí GPS');
        return;
      }
      const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      const coords = { latitude: pos.coords.latitude, longitude: pos.coords.longitude };
      setMyLocation(coords);
      setLocStatus(`GPS trực tiếp: ${coords.latitude.toFixed(4)}, ${coords.longitude.toFixed(4)}`);
      shipperApi.updateLocation(coords).catch(() => {});
    } catch {
      setLocStatus('Không lấy được tín hiệu GPS');
    }
  }, []);

  const loadActive = useCallback(async ({ isRefresh = false, silent = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const res = await shipperApi.getOrders({ group: 'active', per_page: 20 }, controller.signal);
      setOrders(res?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      if (!silent) setError(err?.message || 'Không thể tải đơn đang giao.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadActive();
    syncGpsLocation();
    const timer = setInterval(() => {
      loadActive({ silent: true });
      syncGpsLocation();
    }, 15000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [loadActive, syncGpsLocation]);

  const pickProofPhoto = async (setter) => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Cần quyền truy cập', 'Vui lòng cấp quyền thư viện ảnh để đính kèm minh chứng.');
      return;
    }
    const res = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      quality: 0.7,
    });
    if (!res.canceled && res.assets?.[0]) {
      setter(res.assets[0]);
    }
  };

  const handleDelivered = (order) => {
    setDeliverTarget(order);
    setProofImage(null);
  };

  const handleConfirmDelivered = async () => {
    if (!deliverTarget) return;
    const isCod = deliverTarget.payment_method === 'cod';
    setSubmittingDeliver(true);
    try {
      if (proofImage) {
        const ext = proofImage.uri.split('.').pop()?.toLowerCase() || 'jpg';
        const fd = new FormData();
        fd.append('step', 'delivered');
        fd.append('cod_collected', isCod ? '1' : '0');
        fd.append('proof_image', {
          uri: proofImage.uri,
          name: `proof_${Date.now()}.${ext}`,
          type: proofImage.mimeType || `image/${ext === 'jpg' ? 'jpeg' : ext}`,
        });
        await shipperApi.updateProgress(deliverTarget.id, fd);
      } else {
        await shipperApi.updateProgress(deliverTarget.id, {
          step: 'delivered',
          cod_collected: isCod,
        });
      }
      setDeliverTarget(null);
      setProofImage(null);
      loadActive({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái.');
    } finally {
      setSubmittingDeliver(false);
    }
  };

  const handleProgress = async (order, step) => {
    try {
      await shipperApi.updateProgress(order.id, { step });
      loadActive({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật tiến trình.');
    }
  };

  const handleSubmitFail = async () => {
    if (!failTarget) return;
    try {
      if (evidenceImage) {
        const ext = evidenceImage.uri.split('.').pop()?.toLowerCase() || 'jpg';
        const fd = new FormData();
        fd.append('reason_code', failCode);
        if (failNote.trim()) fd.append('note', failNote.trim());
        fd.append('evidence_image', {
          uri: evidenceImage.uri,
          name: `fail_${Date.now()}.${ext}`,
          type: evidenceImage.mimeType || `image/${ext === 'jpg' ? 'jpeg' : ext}`,
        });
        await shipperApi.reportFailure(failTarget.id, fd);
      } else {
        await shipperApi.reportFailure(failTarget.id, {
          reason_code: failCode,
          note: failNote.trim() || undefined,
        });
      }
      setFailTarget(null);
      setFailNote('');
      setEvidenceImage(null);
      loadActive({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể báo giao thất bại.');
    }
  };

  if (loading && orders.length === 0) return <LoadingState message="Đang tải đơn đang giao..." />;
  if (error && orders.length === 0) return <ErrorState message={error} onRetry={() => loadActive()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={styles.header}>
        <Text style={[styles.title, { color: colors.text }]}>Đơn Đang Giao ({orders.length})</Text>
        <TouchableOpacity
          onPress={syncGpsLocation}
          style={{
            marginTop: 6,
            flexDirection: 'row',
            alignItems: 'center',
            gap: 6,
            backgroundColor: colors.surface,
            borderWidth: 1,
            borderColor: colors.border,
            paddingHorizontal: 10,
            paddingVertical: 6,
            borderRadius: 12,
            alignSelf: 'flex-start',
          }}
        >
          <PulseDot color={myLocation ? '#10B981' : '#D97706'} size={7} />
          <Text style={{ fontSize: 11, fontWeight: '700', color: colors.textSecondary }}>{locStatus}</Text>
          <Ionicons name="locate-outline" size={14} color={colors.primary} />
        </TouchableOpacity>
      </View>

      <FlatList
        data={orders}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        ListEmptyComponent={
          <EmptyState
            icon="checkmark-done-circle-outline"
            title="Không có đơn đang giao"
            subtitle="Nhận đơn mới tại tab Đơn chờ nhận."
          />
        }
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadActive({ isRefresh: true })}
            colors={['#059669']}
          />
        }
        renderItem={({ item, index }) => {
          const st = getOrderStatusInfo(item.lifecycle_status);
          const stepIdx = item.lifecycle_status === 'delivering' ? 1 : 0;
          const handleShareAddress = async () => {
            triggerLightHaptic();
            try {
              await Share.share({
                message: `Đơn ${item.order_code} - Khách: ${item.receiver_name} (${item.phone})\nĐịa chỉ: ${item.address}`,
              });
            } catch {
              // Bỏ qua nếu người dùng hủy chia sẻ
            }
          };

          return (
            <FadeInSlide delay={Math.min(index * 40, 180)}>
            <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <View style={styles.rowBetween}>
                <Text style={styles.code}>{item.order_code}</Text>
                <View style={[styles.badge, { backgroundColor: st.bg }]}>
                  <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
                </View>
              </View>

              {/* Stepper 3 bước */}
              <View style={[styles.stepperRow, { backgroundColor: isDark ? '#292524' : '#FAFAF9' }]}>
                {['Chờ lấy hàng', 'Đang giao', 'Hoàn thành'].map((lbl, idx) => {
                  const active = idx <= stepIdx;
                  const isCurrent = idx === stepIdx;
                  return (
                    <View key={lbl} style={styles.stepperItem}>
                      {isCurrent ? (
                        <PulseDot color="#059669" size={8} />
                      ) : (
                        <View style={[styles.stepDot, active && styles.stepDotActive]} />
                      )}
                      <Text style={[styles.stepLbl, { color: colors.textMuted }, active && styles.stepLblActive]}>
                        {lbl}
                      </Text>
                    </View>
                  );
                })}
              </View>

              {item.store?.name ? (
                <Text style={styles.storeMeta}>Lấy tại: {item.store.name}</Text>
              ) : null}
              <Text style={[styles.addr, { color: colors.text }]}>Giao tới: {item.address}</Text>
              <Text style={[styles.meta, { color: colors.textMuted }]}>
                Khách: {item.receiver_name} • {item.phone}
                {item.delivery_distance_km ? ` • ${item.delivery_distance_km} km` : ''}
              </Text>
              <RouteMapCard
                storeName={item.store?.name || 'MilkyWay Café'}
                storeLat={item.store?.latitude}
                storeLng={item.store?.longitude}
                shipperLat={myLocation?.latitude}
                shipperLng={myLocation?.longitude}
                customerAddress={item.address}
                customerLat={item.customer_lat ?? item.latitude}
                customerLng={item.customer_lng ?? item.longitude}
                height={150}
              />
              {item.note ? <Text style={styles.noteMeta}>Ghi chú: {item.note}</Text> : null}
              <View style={styles.rowBetween}>
                <Text style={styles.codText}>
                  {item.payment_method === 'cod'
                    ? `Thu COD: ${formatVND(item.total_amount)}`
                    : 'Đã thanh toán online'}
                </Text>
                <Text style={styles.earnText}>
                  Thù lao: +{formatVND(item.shipper_earning || item.shipping_fee || 15000)}
                </Text>
              </View>

              {item.order_details?.length > 0 && (
                <View style={[styles.itemsBox, { backgroundColor: isDark ? '#292524' : '#FFFBEB' }]}>
                  {item.order_details.map((d) => (
                    <Text key={d.id} style={[styles.itemLine, { color: colors.text }]}>
                      • {d.quantity}x {d.product?.name || `Món #${d.product_id}`} ({d.size})
                    </Text>
                  ))}
                </View>
              )}

              <View style={styles.contactRow}>
                <SpringTouchable
                  containerStyle={{ flex: 1 }}
                  style={[styles.contactBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
                  onPress={() => {
                    triggerLightHaptic();
                    Linking.openURL(`tel:${item.phone}`);
                  }}
                  scaleTo={0.95}
                >
                  <Ionicons name="call-outline" size={16} color="#0284C7" />
                  <Text style={styles.contactText}>Gọi</Text>
                </SpringTouchable>
                <SpringTouchable
                  containerStyle={{ flex: 1 }}
                  style={[styles.contactBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
                  onPress={() => {
                    triggerLightHaptic();
                    Linking.openURL(`sms:${item.phone}`);
                  }}
                  scaleTo={0.95}
                >
                  <Ionicons name="chatbubble-outline" size={15} color="#7C3AED" />
                  <Text style={[styles.contactText, { color: '#7C3AED' }]}>SMS</Text>
                </SpringTouchable>
                <SpringTouchable
                  containerStyle={{ flex: 1 }}
                  style={[styles.contactBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
                  onPress={handleShareAddress}
                  scaleTo={0.95}
                >
                  <Ionicons name="share-social-outline" size={15} color="#D97706" />
                  <Text style={[styles.contactText, { color: '#D97706' }]}>Chia sẻ</Text>
                </SpringTouchable>
                <SpringTouchable
                  containerStyle={{ flex: 1 }}
                  style={[styles.contactBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
                  onPress={() => {
                    triggerLightHaptic();
                    Linking.openURL(
                      `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(item.address || '')}`
                    );
                  }}
                  scaleTo={0.95}
                >
                  <Ionicons name="navigate-outline" size={16} color="#059669" />
                  <Text style={[styles.contactText, { color: '#059669' }]}>Maps</Text>
                </SpringTouchable>
              </View>

              <View style={{ marginTop: 12 }}>
                <SwipeToConfirm
                  label={
                    item.lifecycle_status === 'waiting_shipper'
                      ? 'Kéo sang phải · Đã lấy hàng'
                      : 'Kéo sang phải · Giao thành công'
                  }
                  color="#059669"
                  onConfirm={() => {
                    if (item.lifecycle_status === 'waiting_shipper') {
                      handleProgress(item, 'picked_up');
                    } else {
                      handleDelivered(item);
                    }
                  }}
                />
              </View>

              <View style={styles.actionRow}>
                {item.lifecycle_status === 'waiting_shipper' && (
                  <TouchableOpacity
                    style={styles.stepBtn}
                    onPress={() => handleProgress(item, 'delivering')}
                  >
                    <Text style={styles.stepBtnText}>Bắt đầu giao</Text>
                  </TouchableOpacity>
                )}
                <TouchableOpacity
                  style={[styles.failBtn, { flex: 1, alignItems: 'center', justifyContent: 'center', flexDirection: 'row', gap: 6 }]}
                  onPress={() => {
                    triggerLightHaptic();
                    setFailTarget(item);
                    setFailCode(FAIL_REASONS[0].code);
                    setFailNote('');
                    setEvidenceImage(null);
                  }}
                >
                  <Ionicons name="alert-circle-outline" size={15} color="#E11D48" />
                  <Text style={styles.failBtnText}>Báo giao thất bại</Text>
                </TouchableOpacity>
              </View>
            </View>
            </FadeInSlide>
          );
        }}
      />

      {/* Modal Xác nhận giao thành công + ảnh minh chứng */}
      <Modal
        visible={Boolean(deliverTarget)}
        transparent
        animationType="fade"
        onRequestClose={() => setDeliverTarget(null)}
      >
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Xác nhận giao thành công ({deliverTarget?.order_code})</Text>
            <Text style={styles.meta}>
              {deliverTarget?.payment_method === 'cod'
                ? `Xác nhận đã thu đủ ${formatVND(deliverTarget?.total_amount)} tiền mặt (COD).`
                : 'Đơn hàng đã thanh toán trước.'}
            </Text>

            <TouchableOpacity style={styles.photoBtn} onPress={() => pickProofPhoto(setProofImage)}>
              <Ionicons name="camera-outline" size={18} color="#059669" />
              <Text style={styles.photoBtnText}>
                {proofImage ? 'Đổi ảnh giao hàng' : 'Đính kèm ảnh giao hàng (tùy chọn)'}
              </Text>
            </TouchableOpacity>
            {proofImage ? (
              <Image source={{ uri: proofImage.uri }} style={styles.previewImg} contentFit="cover" />
            ) : null}

            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setDeliverTarget(null)}>
                <Text style={styles.cancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.submitSuccessBtn, submittingDeliver && { opacity: 0.65 }]}
                onPress={handleConfirmDelivered}
                disabled={submittingDeliver}
              >
                <Text style={styles.submitFailText}>
                  {submittingDeliver ? 'Đang gửi...' : 'Hoàn thành'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      <Modal visible={Boolean(failTarget)} transparent animationType="fade" onRequestClose={() => setFailTarget(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Lý do giao thất bại ({failTarget?.order_code})</Text>
            {FAIL_REASONS.map((r) => (
              <TouchableOpacity
                key={r.code}
                style={[styles.reasonOpt, failCode === r.code && styles.reasonOptActive]}
                onPress={() => setFailCode(r.code)}
              >
                <Text style={[styles.reasonText, failCode === r.code && styles.reasonTextActive]}>{r.label}</Text>
              </TouchableOpacity>
            ))}
            <TextInput
              style={styles.input}
              placeholder="Ghi chú thêm (tùy chọn)..."
              value={failNote}
              onChangeText={setFailNote}
            />
            <TouchableOpacity style={styles.photoBtn} onPress={() => pickProofPhoto(setEvidenceImage)}>
              <Ionicons name="camera-outline" size={18} color="#D97706" />
              <Text style={[styles.photoBtnText, { color: '#B45309' }]}>
                {evidenceImage ? 'Đổi ảnh minh chứng' : 'Đính kèm ảnh minh chứng (tùy chọn)'}
              </Text>
            </TouchableOpacity>
            {evidenceImage ? (
              <Image source={{ uri: evidenceImage.uri }} style={styles.previewImg} contentFit="cover" />
            ) : null}
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setFailTarget(null)}>
                <Text style={styles.cancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.submitFailBtn} onPress={handleSubmitFail}>
                <Text style={styles.submitFailText}>Xác nhận</Text>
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
  header: { paddingHorizontal: 16, paddingVertical: 12 },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  listContent: { padding: 16, paddingTop: 4, flexGrow: 1, gap: 12 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  code: { fontSize: 14, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 10 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  addr: { fontSize: 14, fontWeight: '700', color: '#1C1917', marginTop: 6 },
  meta: { fontSize: 12, color: '#57534E', marginTop: 2 },
  codText: { fontSize: 13, fontWeight: '800', color: '#B45309', marginTop: 4 },
  earnText: { fontSize: 12, fontWeight: '800', color: '#059669', marginTop: 4 },
  storeMeta: { fontSize: 12, fontWeight: '700', color: '#0284C7', marginTop: 6 },
  noteMeta: { fontSize: 11, color: '#B45309', fontStyle: 'italic', marginTop: 3 },
  stepperRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginTop: 10,
    marginBottom: 4,
    paddingVertical: 8,
    paddingHorizontal: 10,
    backgroundColor: '#FAFAF9',
    borderRadius: 12,
  },
  stepperItem: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  stepDot: { width: 8, height: 8, borderRadius: 4, backgroundColor: '#D6D3D1' },
  stepDotActive: { backgroundColor: '#059669' },
  stepLbl: { fontSize: 10, color: '#78716C', fontWeight: '600' },
  stepLblActive: { color: '#059669', fontWeight: '800' },
  itemsBox: {
    backgroundColor: '#FFFBEB',
    borderRadius: 10,
    padding: 8,
    marginTop: 8,
    gap: 2,
  },
  itemLine: { fontSize: 12, color: '#44403C', fontWeight: '600' },
  contactRow: { flexDirection: 'row', gap: 10, marginTop: 10 },
  contactBtn: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: '#F5F5F4',
  },
  contactText: { fontSize: 12, fontWeight: '700', color: '#0284C7' },
  actionRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10 },
  stepBtn: { backgroundColor: '#D97706', paddingHorizontal: 12, paddingVertical: 9, borderRadius: 10 },
  stepBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  doneBtn: { backgroundColor: '#059669', paddingHorizontal: 12, paddingVertical: 9, borderRadius: 10 },
  doneBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  failBtn: { backgroundColor: '#FEE2E2', paddingHorizontal: 12, paddingVertical: 9, borderRadius: 10 },
  failBtnText: { color: '#E11D48', fontSize: 12, fontWeight: '800' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 10 },
  reasonOpt: {
    padding: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#E7E5E4',
    marginBottom: 6,
  },
  reasonOptActive: { borderColor: '#E11D48', backgroundColor: '#FEF2F2' },
  reasonText: { fontSize: 13, color: '#44403C' },
  reasonTextActive: { color: '#E11D48', fontWeight: '700' },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
    marginTop: 6,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 12 },
  cancelBtn: { flex: 1, backgroundColor: '#F5F5F4', paddingVertical: 11, borderRadius: 10, alignItems: 'center' },
  cancelText: { fontWeight: '700', color: '#57534E' },
  submitFailBtn: { flex: 1, backgroundColor: '#E11D48', paddingVertical: 11, borderRadius: 10, alignItems: 'center' },
  submitSuccessBtn: { flex: 1, backgroundColor: '#059669', paddingVertical: 11, borderRadius: 10, alignItems: 'center' },
  submitFailText: { fontWeight: '800', color: '#FFFFFF' },
  photoBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginTop: 10,
    paddingVertical: 10,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: '#E7E5E4',
    backgroundColor: '#FAFAF9',
  },
  photoBtnText: { fontSize: 12, fontWeight: '700', color: '#059669' },
  previewImg: { width: '100%', height: 120, borderRadius: 10, marginTop: 8, backgroundColor: '#FEF3C7' },
});
