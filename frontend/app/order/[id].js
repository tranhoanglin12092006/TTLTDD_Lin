import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Animated,
  Linking,
  Modal,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../../src/api/menu.api';
import { orderApi } from '../../src/api/order.api';
import { ErrorState, LoadingState } from '../../src/components/StateView';
import { FadeInSlide, MinimalHeader, PulseDot, SpringTouchable } from '../../src/components/Motion';
import RouteMapCard from '../../src/components/RouteMapCard';
import { useCart } from '../../src/context/CartContext';
import { formatDate, formatVND, getOrderStatusInfo } from '../../src/utils/format';
import { triggerLightHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';

const DELIVERY_TIMELINE = [
  { key: 'pending', label: 'Chờ xác nhận', matches: ['pending'] },
  { key: 'confirmed', label: 'Đã xác nhận', matches: ['confirmed'] },
  { key: 'preparing', label: 'Đang pha chế', matches: ['preparing'] },
  { key: 'ready', label: 'Chờ giao', matches: ['ready', 'waiting_shipper'] },
  { key: 'delivering', label: 'Đang giao', matches: ['delivering', 'shipping'] },
  { key: 'completed', label: 'Hoàn thành', matches: ['completed', 'delivered'] },
];

const PICKUP_TIMELINE = [
  { key: 'pending', label: 'Chờ xác nhận', matches: ['pending'] },
  { key: 'confirmed', label: 'Đã xác nhận', matches: ['confirmed'] },
  { key: 'preparing', label: 'Đang pha chế', matches: ['preparing'] },
  { key: 'ready', label: 'Sẵn sàng', matches: ['ready'] },
  { key: 'completed', label: 'Hoàn thành', matches: ['completed', 'delivered'] },
];

const CANCEL_REASONS = ['Đặt nhầm món', 'Thay đổi địa chỉ/SĐT', 'Đợi quá lâu', 'Không có nhu cầu nữa'];

export default function OrderDetailScreen() {
  const { id: rawId } = useLocalSearchParams();
  const id = Array.isArray(rawId) ? rawId[0] : rawId;
  const router = useRouter();
  const { colors, isDark } = useTheme();
  const { reorderItems } = useCart();

  const [order, setOrder] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [cancelReason, setCancelReason] = useState('');
  const [cancelling, setCancelling] = useState(false);

  const [reviewModalVisible, setReviewModalVisible] = useState(false);
  const [reviewProduct, setReviewProduct] = useState(null);
  const [reviewRating, setReviewRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [submittingReview, setSubmittingReview] = useState(false);
  const [shipperRated, setShipperRated] = useState(false);
  const [reviewTargetType, setReviewTargetType] = useState('product'); // 'product' | 'shipper'
  const abortRef = useRef(null);

  const loadOrder = useCallback(async () => {
    if (!id) {
      setError('Mã đơn hàng không hợp lệ.');
      setLoading(false);
      return;
    }
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    let canceled = false;
    setLoading(true);
    setError(null);
    try {
      const res = await orderApi.getOrderDetail(id, controller.signal);
      setOrder(res?.data || res || null);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') {
        canceled = true;
        return;
      }
      setError(err?.message || 'Không thể tải chi tiết đơn hàng.');
    } finally {
      if (!canceled) setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadOrder();
    return () => abortRef.current?.abort();
  }, [loadOrder]);

  // Tự động cập nhật trạng thái đơn mỗi 10 giây khi đơn chưa kết thúc
  useEffect(() => {
    if (!order) return undefined;
    const finished = ['completed', 'delivered', 'cancelled', 'failed'].includes(order.lifecycle_status);
    if (finished) return undefined;
    const timer = setInterval(() => {
      orderApi
        .getOrderDetail(id)
        .then((res) => {
          if (res?.data) setOrder(res.data);
        })
        .catch(() => {});
    }, 10000);
    return () => clearInterval(timer);
  }, [id, order?.lifecycle_status]);

  const handleCancelOrder = async () => {
    if (!cancelReason.trim()) {
      Alert.alert('Nhập lý do', 'Vui lòng nhập lý do hủy đơn hàng.');
      return;
    }
    setCancelling(true);
    try {
      const res = await orderApi.cancelOrder(id, cancelReason.trim());
      Alert.alert('Đã hủy đơn', res?.message || 'Đơn hàng đã được hủy.');
      loadOrder();
    } catch (err) {
      Alert.alert('Không thể hủy', err?.message || 'Vui lòng thử lại.');
    } finally {
      setCancelling(false);
    }
  };

  if (loading) return <LoadingState message="Đang tải chi tiết đơn hàng..." />;
  if (error || !order) return <ErrorState message={error || 'Không tìm thấy đơn hàng.'} onRetry={loadOrder} />;

  const st = getOrderStatusInfo(order.lifecycle_status);
  const canCancel = order.lifecycle_status === 'pending';
  const isCompleted = ['completed', 'delivered'].includes(order.lifecycle_status);
  const isCancelled = order.lifecycle_status === 'cancelled';

  const timelineSteps = order.order_type === 'pickup' ? PICKUP_TIMELINE : DELIVERY_TIMELINE;
  const currentStepIdx = timelineSteps.findIndex((step) =>
    step.matches.includes(order.lifecycle_status)
  );

  const handleReorder = () => {
    if (!order.order_details?.length) return;
    reorderItems(order.order_details);
    Alert.alert('Đã thêm vào giỏ', 'Các món trong đơn cũ đã được thêm vào giỏ hàng.', [
      { text: 'Xem giỏ hàng', onPress: () => router.push('/(tabs)/cart') },
    ]);
  };

  const openReviewModal = (detailItem) => {
    setReviewTargetType('product');
    setReviewProduct(detailItem.product);
    setReviewRating(5);
    setReviewComment('');
    setReviewModalVisible(true);
  };

  const openShipperReviewModal = () => {
    if (!order?.shipper?.id) return;
    setReviewTargetType('shipper');
    setReviewProduct({ id: order.shipper.id, name: `Shipper ${order.shipper?.user?.name || ''}` });
    setReviewRating(5);
    setReviewComment('');
    setReviewModalVisible(true);
  };

  const handleSubmitReview = async () => {
    if (!reviewProduct?.id) return;
    setSubmittingReview(true);
    try {
      if (reviewTargetType === 'shipper') {
        await menuApi.reviewShipper(reviewProduct.id, {
          order_id: order.id,
          rating: reviewRating,
          comment: reviewComment.trim() || null,
        });
        setShipperRated(true);
        setReviewModalVisible(false);
        Alert.alert('Cảm ơn bạn!', `Đã gửi đánh giá ${reviewRating}★ cho shipper.`);
      } else {
        await menuApi.createReview({
          product_id: reviewProduct.id,
          order_id: order.id,
          rating: reviewRating,
          comment: reviewComment.trim() || null,
        });
        setReviewModalVisible(false);
        Alert.alert('Cảm ơn bạn!', 'Đánh giá của bạn đã được ghi nhận.');
      }
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể gửi đánh giá.');
    } finally {
      setSubmittingReview(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Theo dõi đơn hàng" />
      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <FadeInSlide delay={40}>
        {/* Timeline trạng thái */}
        {!isCancelled && (
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <View style={styles.trackHeaderRow}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                {!isCompleted ? <PulseDot color="#10B981" size={8} /> : null}
                <Text style={[styles.sectionTitle, { color: colors.text, marginBottom: 0 }]}>
                  {isCompleted ? 'Trạng thái đơn hàng' : 'Theo dõi đơn realtime'}
                </Text>
              </View>
              <View style={[styles.badge, { backgroundColor: st.bg }]}>
                <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
              </View>
            </View>
            {!isCompleted ? (
              <Text style={{ fontSize: 11, color: colors.textMuted, marginBottom: 12 }}>
                Tự động đồng bộ trạng thái & vị trí Shipper mỗi 10 giây
              </Text>
            ) : null}
            <View style={styles.timelineRow}>
              <View
                style={{
                  position: 'absolute',
                  top: 13,
                  left: 24,
                  right: 24,
                  height: 3,
                  backgroundColor: colors.border,
                  borderRadius: 2,
                }}
              >
                <View
                  style={{
                    height: '100%',
                    borderRadius: 2,
                    backgroundColor: '#163A24',
                    width: `${Math.max(0, Math.min(100, ((Math.max(0, currentStepIdx)) / Math.max(1, timelineSteps.length - 1)) * 100))}%`,
                  }}
                />
              </View>
              {timelineSteps.map((step, idx) => {
                const done = currentStepIdx > idx || (currentStepIdx === idx && isCompleted);
                const isCurrent = currentStepIdx === idx && !isCompleted;
                const active = currentStepIdx >= idx;
                return (
                  <View key={step.key} style={styles.timelineStep}>
                    <View style={[styles.timelineDot, active && styles.timelineDotActive]}>
                      {isCurrent ? (
                        <PulseDot color="#FFFFFF" size={10} />
                      ) : (
                        <Ionicons
                          name={done ? 'checkmark' : 'ellipse-outline'}
                          size={14}
                          color={active ? '#FFFFFF' : '#A8A29E'}
                        />
                      )}
                    </View>
                    <Text
                      style={[styles.timelineLabel, active && styles.timelineLabelActive]}
                      numberOfLines={2}
                    >
                      {step.label}
                    </Text>
                  </View>
                );
              })}
            </View>

            {!isCompleted && order.order_type !== 'pickup' && (
              <>
                <View
                  style={[
                    styles.etaBox,
                    {
                      backgroundColor: isDark ? '#292524' : '#F7EBDD',
                      borderColor: colors.border,
                    },
                  ]}
                >
                  <Image
                    source={require('../../assets/delivery_scooter.jpg')}
                    style={styles.etaImg}
                    contentFit="cover"
                  />
                  <View style={{ flex: 1 }}>
                    <Text style={[styles.etaSub, { color: colors.textMuted }]}>Dự kiến giao</Text>
                    <Text style={[styles.etaMain, { color: colors.text }]}>15 - 25 phút · Hôm nay</Text>
                  </View>
                  <SpringTouchable
                    scaleTo={0.93}
                    style={{
                      backgroundColor: '#163A24',
                      paddingHorizontal: 10,
                      paddingVertical: 7,
                      borderRadius: 10,
                      flexDirection: 'row',
                      alignItems: 'center',
                      gap: 4,
                    }}
                    onPress={() => {
                      triggerLightHaptic();
                      router.push('/support-chat');
                    }}
                  >
                    <Ionicons name="chatbubble-ellipses-outline" size={13} color="#FFFFFF" />
                    <Text style={{ color: '#FFFFFF', fontSize: 11, fontWeight: '800' }}>Hỏi AI</Text>
                  </SpringTouchable>
                </View>
                <RouteMapCard
                  storeName={order.store?.name || 'MilkyWay Café'}
                  storeLat={order.store?.latitude}
                  storeLng={order.store?.longitude}
                  shipperLat={order.shipper?.current_lat}
                  shipperLng={order.shipper?.current_lng}
                  customerAddress={order.address}
                  customerLat={order.customer_lat ?? order.latitude}
                  customerLng={order.customer_lng ?? order.longitude}
                  height={165}
                />
              </>
            )}
          </View>
        )}

        <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <View style={styles.rowBetween}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
              <Text style={styles.code}>{order.order_code}</Text>
              <TouchableOpacity
                onPress={async () => {
                  triggerLightHaptic();
                  try {
                    await Share.share({
                      message: `Mã đơn hàng MilkyWay Café: ${order.order_code} (${st.label})`,
                    });
                  } catch {}
                }}
                hitSlop={8}
              >
                <Ionicons name="share-outline" size={16} color="#D97706" />
              </TouchableOpacity>
            </View>
            <View style={[styles.badge, { backgroundColor: st.bg }]}>
              <Text style={[styles.badgeText, { color: st.color }]}>{st.label}</Text>
            </View>
          </View>
          <Text style={[styles.meta, { color: colors.textMuted }]}>Ngày đặt: {formatDate(order.created_at)}</Text>
          <Text style={[styles.meta, { color: colors.textMuted }]}>Chi nhánh: {order.store?.name || 'Mặc định'}</Text>
          <Text style={[styles.meta, { color: colors.textMuted }]}>Người nhận: {order.receiver_name} ({order.phone})</Text>
          <Text style={[styles.meta, { color: colors.textMuted }]}>Địa chỉ: {order.address}</Text>
          <Text style={[styles.meta, { color: colors.textMuted }]}>
            Thanh toán: {order.payment_method === 'qr' ? 'Chuyển khoản VietQR' : order.payment_method === 'vnpay' ? 'VNPay' : order.payment_method === 'momo' ? 'Ví MoMo' : order.payment_method === 'zalopay' ? 'Ví ZaloPay' : 'Tiền mặt (COD)'} ·{' '}
            <Text style={{ fontWeight: '700', color: order.payment_status === 'paid' ? '#059669' : '#D97706' }}>
              {order.payment_status === 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán'}
            </Text>
          </Text>
          {order.payment_method !== 'cod' && order.payment_status !== 'paid' && !isCancelled ? (
            <TouchableOpacity
              style={{
                marginTop: 8,
                backgroundColor: '#163A24',
                borderRadius: 12,
                paddingVertical: 10,
                paddingHorizontal: 14,
                flexDirection: 'row',
                alignItems: 'center',
                justifyContent: 'center',
                gap: 6,
              }}
              onPress={() =>
                router.push({
                  pathname: `/payment/${order.id}`,
                  params: {
                    provider: order.payment_method === 'qr' ? 'vietqr' : order.payment_method,
                    code: String(order.order_code || ''),
                    total: String(order.total_amount || 0),
                  },
                })
              }
            >
              <Ionicons name="card-outline" size={16} color="#FFFFFF" />
              <Text style={{ color: '#FFFFFF', fontSize: 13, fontWeight: '800' }}>Thanh toán online ngay</Text>
            </TouchableOpacity>
          ) : null}
          {order.shipper?.user?.name && (
            <View style={styles.shipperRow}>
              <Text style={[styles.meta, { color: '#0284C7', fontWeight: '700', flex: 1 }]}>
                Shipper: {order.shipper.user.name} ({order.shipper.license_plate || 'Đang giao'})
              </Text>
              {isCompleted && !shipperRated ? (
                <TouchableOpacity
                  style={[styles.callBtn, { backgroundColor: '#D97706', marginRight: 6 }]}
                  onPress={openShipperReviewModal}
                >
                  <Ionicons name="star" size={13} color="#FFFFFF" />
                  <Text style={styles.callBtnText}>Đánh giá</Text>
                </TouchableOpacity>
              ) : null}
              {order.shipper?.user?.phone ? (
                <TouchableOpacity
                  style={styles.callBtn}
                  onPress={() => Linking.openURL(`tel:${order.shipper.user.phone}`)}
                >
                  <Ionicons name="call" size={14} color="#FFFFFF" />
                  <Text style={styles.callBtnText}>Gọi</Text>
                </TouchableOpacity>
              ) : null}
            </View>
          )}
          {order.cancel_reason && (
            <Text style={[styles.meta, { color: '#E11D48', fontWeight: '700' }]}>
              Lý do hủy: {order.cancel_reason}
            </Text>
          )}
        </View>

        <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>
            Danh sách món ({order.order_details?.length || 0})
          </Text>
          {(order.order_details || []).map((it) => (
            <View key={it.id} style={[styles.itemRow, { borderBottomColor: colors.border }]}>
              {it.product?.image_url ? (
                <Image
                  source={{ uri: it.product.image_url }}
                  style={styles.itemThumb}
                  contentFit="cover"
                  cachePolicy="memory-disk"
                />
              ) : null}
              <View style={{ flex: 1 }}>
                <Text style={[styles.itemName, { color: colors.text }]}>
                  {it.quantity}x {it.product?.name} ({it.size})
                </Text>
                <Text style={[styles.itemSub, { color: colors.textMuted }]}>
                  {it.sugar_level} • {it.ice_level}
                </Text>
                {Array.isArray(it.toppings) && it.toppings.length > 0 && (
                  <Text style={styles.itemTop}>
                    + {it.toppings.map((t) => t.name).join(', ')}
                  </Text>
                )}
                {isCompleted && it.product?.id ? (
                  <TouchableOpacity
                    style={styles.reviewLink}
                    onPress={() => openReviewModal(it)}
                  >
                    <Ionicons name="star-outline" size={13} color="#D97706" />
                    <Text style={styles.reviewLinkText}>Đánh giá món</Text>
                  </TouchableOpacity>
                ) : null}
              </View>
              <Text style={styles.itemPrice}>{formatVND(it.total || it.price * it.quantity)}</Text>
            </View>
          ))}

          <View style={[styles.totalBlock, { borderTopColor: colors.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.meta, { color: colors.textMuted }]}>Phí giao hàng</Text>
              <Text style={[styles.meta, { color: colors.textMuted }]}>{formatVND(order.shipping_fee)}</Text>
            </View>
            {Number(order.discount_amount) > 0 && (
              <View style={styles.rowBetween}>
                <Text style={[styles.meta, { color: '#059669' }]}>Giảm giá</Text>
                <Text style={[styles.meta, { color: '#059669' }]}>-{formatVND(order.discount_amount)}</Text>
              </View>
            )}
            <View style={[styles.rowBetween, { marginTop: 6 }]}>
              <Text style={[styles.totalLabel, { color: colors.text }]}>Tổng thanh toán</Text>
              <Text style={styles.totalVal}>{formatVND(order.total_amount)}</Text>
            </View>
          </View>
        </View>

        {order.status_histories?.length > 0 && (
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Text style={[styles.sectionTitle, { color: colors.text }]}>Tiến trình đơn hàng</Text>
            {order.status_histories.map((h) => (
              <View key={h.id} style={styles.historyRow}>
                <Text style={styles.historyTitle}>{getOrderStatusInfo(h.to_status).label}</Text>
                <Text style={[styles.meta, { color: colors.textMuted }]}>{h.note}</Text>
                <Text style={styles.historyTime}>{formatDate(h.created_at)}</Text>
              </View>
            ))}
          </View>
        )}

        {canCancel && (
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Text style={[styles.sectionTitle, { color: colors.text }]}>
              Hủy đơn hàng (Chỉ khi chờ xác nhận)
            </Text>
            <View style={styles.reasonWrap}>
              {CANCEL_REASONS.map((r) => (
                <TouchableOpacity
                  key={r}
                  style={[
                    styles.reasonChip,
                    { backgroundColor: isDark ? '#292524' : '#FAFAF9', borderColor: colors.border },
                    cancelReason === r && styles.reasonChipActive,
                  ]}
                  onPress={() => setCancelReason(r)}
                >
                  <Text
                    style={[
                      styles.reasonText,
                      { color: colors.textMuted },
                      cancelReason === r && styles.reasonTextActive,
                    ]}
                  >
                    {r}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>
            <TextInput
              style={[
                styles.input,
                { backgroundColor: isDark ? '#292524' : '#FAFAF9', borderColor: colors.border, color: colors.text },
              ]}
              placeholder="Hoặc nhập lý do khác..."
              placeholderTextColor={colors.textMuted}
              value={cancelReason}
              onChangeText={setCancelReason}
            />
            <TouchableOpacity
              style={[styles.cancelBtn, cancelling && { opacity: 0.65 }]}
              onPress={handleCancelOrder}
              disabled={cancelling}
            >
              {cancelling ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <Text style={styles.cancelBtnText}>Xác Nhận Hủy Đơn</Text>
              )}
            </TouchableOpacity>
          </View>
        )}
        {/* Nút Đặt lại */}
        <TouchableOpacity style={styles.reorderBtn} onPress={handleReorder}>
          <Ionicons name="refresh-outline" size={18} color="#FFFFFF" />
          <Text style={styles.reorderBtnText}>Đặt Lại Đơn Này</Text>
        </TouchableOpacity>
        </FadeInSlide>
      </ScrollView>

      {/* Modal Đánh giá món */}
      <Modal
        visible={reviewModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setReviewModalVisible(false)}
      >
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Đánh giá {reviewProduct?.name}</Text>
            <View style={styles.starSelectRow}>
              {[1, 2, 3, 4, 5].map((star) => (
                <TouchableOpacity key={star} onPress={() => setReviewRating(star)}>
                  <Ionicons
                    name={star <= reviewRating ? 'star' : 'star-outline'}
                    size={32}
                    color="#F59E0B"
                  />
                </TouchableOpacity>
              ))}
            </View>
            <TextInput
              style={[styles.input, { minHeight: 76, textAlignVertical: 'top' }]}
              placeholder="Chia sẻ cảm nhận của bạn về hương vị..."
              multiline
              value={reviewComment}
              onChangeText={setReviewComment}
            />
            <View style={styles.modalActions}>
              <TouchableOpacity
                style={styles.modalCancel}
                onPress={() => setReviewModalVisible(false)}
              >
                <Text style={styles.modalCancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.modalSubmit, submittingReview && { opacity: 0.65 }]}
                onPress={handleSubmitReview}
                disabled={submittingReview}
              >
                {submittingReview ? (
                  <ActivityIndicator color="#FFFFFF" />
                ) : (
                  <Text style={styles.modalSubmitText}>Gửi đánh giá</Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FAF3EB' },
  scroll: { padding: 16, gap: 16, paddingBottom: 32 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 24,
    padding: 18,
    borderWidth: 1,
    borderColor: '#ECE1D4',
    shadowColor: '#1C1917',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.06,
    shadowRadius: 14,
    elevation: 3,
  },
  trackHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  etaBox: {
    marginTop: 18,
    marginBottom: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#F7EBDD',
    borderRadius: 20,
    padding: 14,
    borderWidth: 1,
    borderColor: '#ECE0D1',
  },
  etaImg: {
    width: 64,
    height: 58,
    borderRadius: 16,
    backgroundColor: '#F7EBDD',
  },
  etaSub: { fontSize: 12, color: '#65564D', fontWeight: '600' },
  etaMain: { fontSize: 15, color: '#1F1612', fontWeight: '800', marginTop: 2 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  code: { fontSize: 16, fontWeight: '800', color: '#D97706' },
  badge: { paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999 },
  badgeText: { fontSize: 11, fontWeight: '800' },
  meta: { fontSize: 13, color: '#57534E', marginTop: 7, lineHeight: 20 },
  sectionTitle: { fontSize: 14, fontWeight: '800', color: '#1C1917', marginBottom: 12 },
  itemRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
  },
  itemName: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  itemSub: { fontSize: 12, color: '#78716C', marginTop: 2 },
  itemTop: { fontSize: 11, color: '#9333EA', marginTop: 2 },
  itemPrice: { fontSize: 13, fontWeight: '800', color: '#B45309' },
  totalBlock: { marginTop: 10, paddingTop: 10, borderTopWidth: 1, borderTopColor: '#E7E5E4' },
  totalLabel: { fontSize: 15, fontWeight: '800', color: '#1C1917' },
  totalVal: { fontSize: 17, fontWeight: '800', color: '#B45309' },
  historyRow: {
    borderLeftWidth: 2,
    borderLeftColor: '#D97706',
    paddingLeft: 10,
    marginBottom: 10,
  },
  historyTitle: { fontSize: 13, fontWeight: '800', color: '#B45309' },
  historyTime: { fontSize: 11, color: '#A8A29E', marginTop: 2 },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 16,
    paddingHorizontal: 14,
    paddingVertical: 11,
    fontSize: 13,
  },
  cancelBtn: {
    marginTop: 12,
    backgroundColor: '#E11D48',
    borderRadius: 18,
    paddingVertical: 13,
    alignItems: 'center',
  },
  cancelBtnText: { color: '#FFFFFF', fontWeight: '800', fontSize: 13 },
  timelineRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginTop: 6,
    marginBottom: 4,
    gap: 4,
  },
  timelineStep: { flex: 1, alignItems: 'center', gap: 7, paddingHorizontal: 2 },
  timelineDot: {
    width: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: '#F5F5F4',
    borderWidth: 1,
    borderColor: '#D6D3D1',
    alignItems: 'center',
    justifyContent: 'center',
  },
  timelineDotActive: { backgroundColor: '#10B981', borderColor: '#10B981' },
  timelineLabel: {
    fontSize: 10,
    lineHeight: 13,
    color: '#78716C',
    textAlign: 'center',
    fontWeight: '600',
  },
  timelineLabelActive: { color: '#163A24', fontWeight: '800' },
  itemThumb: { width: 50, height: 50, borderRadius: 14, marginRight: 12, backgroundColor: '#FEF3C7' },
  reviewLink: { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 6 },
  reviewLinkText: { fontSize: 12, fontWeight: '700', color: '#D97706' },
  reorderBtn: {
    backgroundColor: '#D97706',
    borderRadius: 18,
    paddingVertical: 15,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  reorderBtnText: { color: '#FFFFFF', fontSize: 15, fontWeight: '800' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 26,
    padding: 20,
  },
  modalTitle: { fontSize: 16, fontWeight: '800', color: '#1C1917', textAlign: 'center' },
  starSelectRow: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 10,
    marginVertical: 14,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 14 },
  modalCancel: {
    flex: 1,
    backgroundColor: '#F5F5F4',
    borderRadius: 16,
    paddingVertical: 12,
    alignItems: 'center',
  },
  modalCancelText: { fontSize: 13, fontWeight: '700', color: '#57534E' },
  modalSubmit: {
    flex: 1,
    backgroundColor: '#D97706',
    borderRadius: 16,
    paddingVertical: 12,
    alignItems: 'center',
  },
  modalSubmitText: { fontSize: 13, fontWeight: '800', color: '#FFFFFF' },
  shipperRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 4 },
  callBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#0284C7',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
  },
  callBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '700' },
  reasonWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 10 },
  reasonChip: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 999,
  },
  reasonChipActive: { backgroundColor: '#FEE2E2', borderColor: '#E11D48' },
  reasonText: { fontSize: 11, color: '#57534E', fontWeight: '600' },
  reasonTextActive: { color: '#E11D48', fontWeight: '700' },
});
