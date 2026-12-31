import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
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
import { EmptyState } from '../../src/components/StateView';
import { useAuth } from '../../src/context/AuthContext';
import { useCart } from '../../src/context/CartContext';
import { useAppData } from '../../src/context/AppDataContext';
import { formatVND } from '../../src/utils/format';
import { notifyLocal } from '../../src/utils/notifications';
import { PulseDot, SpringTouchable, StaggerItem, SwipeToDeleteRow } from '../../src/components/Motion';
import { AppButton, BottomSheet, PriceText } from '../../src/components/ui';
import { MOCK_PAYMENT_QR } from '../../src/mocks/coffeeShopMocks';
import { useTheme } from '../../src/theme';

export default function CartScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const params = useLocalSearchParams();
  const { user, isAuthenticated } = useAuth();
  const { items, subtotal, updateItem, updateQuantity, removeItem, clearCart } = useCart();
  const { selectedAddress } = useAppData();

  const [stores, setStores] = useState([]);
  const [storeId, setStoreId] = useState(null);
  const [orderType, setOrderType] = useState('delivery');
  const [receiverName, setReceiverName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [address, setAddress] = useState(user?.address || '');
  const [paymentMethod, setPaymentMethod] = useState('cod');
  const [voucherCode, setVoucherCode] = useState('');
  const [discountAmount, setDiscountAmount] = useState(0);
  const [note, setNote] = useState('');
  const [scheduleTime, setScheduleTime] = useState('Giao ngay (15-25 phút)');
  const [qrVisible, setQrVisible] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [availableVouchers, setAvailableVouchers] = useState([]);
  const [editingItem, setEditingItem] = useState(null);
  const [editSize, setEditSize] = useState('M');
  const [editSugar, setEditSugar] = useState('50% (Vừa)');
  const [editIce, setEditIce] = useState('100% (Đá bình thường)');
  const [editQty, setEditQty] = useState(1);
  const [editNote, setEditNote] = useState('');

  const SIZE_DELTA = { S: 0, M: 5000, L: 10000 };
  const openEditSheet = (it) => {
    setEditingItem(it);
    setEditSize(it.size || 'M');
    setEditSugar(it.sugar_level || '50% (Vừa)');
    setEditIce(it.ice_level || '100% (Đá bình thường)');
    setEditQty(it.quantity || 1);
    setEditNote(it.note || '');
  };
  const editUnitPrice = editingItem
    ? Math.max(
        0,
        Number(editingItem.unit_price || 0) -
          (SIZE_DELTA[editingItem.size] ?? 0) +
          (SIZE_DELTA[editSize] ?? 0)
      )
    : 0;

  useEffect(() => {
    if (selectedAddress) {
      if (selectedAddress.recipient_name) setReceiverName(selectedAddress.recipient_name);
      if (selectedAddress.phone) setPhone(selectedAddress.phone);
      if (selectedAddress.address) setAddress(selectedAddress.address);
    } else if (user) {
      if (!receiverName) setReceiverName(user.name || '');
      if (!phone) setPhone(user.phone || '');
      if (!address) setAddress(user.address || '');
    }
  }, [user, selectedAddress]);

  useEffect(() => {
    if (params.voucher) {
      setVoucherCode(String(params.voucher));
    }
  }, [params.voucher]);

  useEffect(() => {
    const controller = new AbortController();
    menuApi
      .getStores(controller.signal)
      .then((res) => {
        const list = res?.data || [];
        setStores(list);
        if (list.length > 0 && !storeId) setStoreId(list[0].id);
      })
      .catch(() => {});
    menuApi
      .getVouchers(controller.signal)
      .then((res) => {
        setAvailableVouchers(Array.isArray(res?.data) ? res.data : []);
      })
      .catch(() => {});

    // Kiểm tra lại tình trạng còn hàng / thay đổi giá khi mở lại giỏ hàng
    if (items.length > 0) {
      menuApi
        .getProducts({ per_page: 50 }, controller.signal)
        .then((res) => {
          const catalog = res?.data || [];
          if (!catalog.length) return;
          const byId = new Map(catalog.map((p) => [Number(p.id), p]));
          const notices = [];
          items.forEach((it) => {
            const prod = byId.get(Number(it.product_id));
            if (!prod) return;
            if (prod.status === false || Number(prod.stock ?? 1) <= 0) {
              removeItem(it.cartKey);
              notices.push(`"${it.name}" đã tạm hết hàng và được bỏ khỏi giỏ.`);
              return;
            }
            const base = Number(prod.sale_price || prod.price || 0);
            const sizeExtra = it.size === 'M' ? 5000 : it.size === 'L' ? Number(prod.size_up_price || 10000) : 0;
            const toppingSum = (it.toppings || []).reduce((s, t) => s + Number(t.price || 0), 0);
            const latestUnit = base + sizeExtra + toppingSum;
            if (base > 0 && Math.abs(latestUnit - Number(it.unit_price || 0)) >= 500) {
              updateItem(it.cartKey, { unit_price: latestUnit });
              notices.push(`"${it.name}" đã cập nhật đơn giá mới (${formatVND(latestUnit)}).`);
            }
          });
          if (notices.length > 0) {
            Alert.alert('Cập nhật giỏ hàng', notices.join('\n'));
          }
        })
        .catch(() => {});
    }
    return () => controller.abort();
  }, []);

  // Kiểm tra đồng bộ tồn kho với các món đã lưu trong AsyncStorage
  useEffect(() => {
    if (items.length === 0) return undefined;
    const controller = new AbortController();
    menuApi
      .getProducts({ per_page: 50 }, controller.signal)
      .then((res) => {
        const liveList = res?.data || [];
        if (liveList.length === 0) return;
        const map = new Map(liveList.map((p) => [Number(p.id), p]));
        const unavailable = items.filter((it) => {
          const p = map.get(Number(it.product_id));
          return p && (Number(p.stock ?? 1) <= 0 || p.status === false);
        });
        if (unavailable.length > 0) {
          unavailable.forEach((it) => removeItem(it.cartKey));
          Alert.alert(
            'Cập nhật giỏ hàng',
            `Một số món đã tạm hết hàng (${unavailable.map((u) => u.name).join(', ')}) và đã được gỡ khỏi giỏ.`
          );
        }
      })
      .catch(() => {});
    return () => controller.abort();
  }, [items.length]);

  const handleApplyVoucher = async () => {
    if (!voucherCode.trim()) return;
    try {
      const res = await orderApi.applyVoucher({
        code: voucherCode.trim(),
        order_amount: subtotal,
      });
      setDiscountAmount(Number(res?.data?.discount_amount || 0));
      Alert.alert('Thành công', res?.message || 'Đã áp dụng mã giảm giá.');
    } catch (err) {
      setDiscountAmount(0);
      Alert.alert('Không hợp lệ', err?.message || 'Mã giảm giá không hợp lệ.');
    }
  };

  const estimatedShipping = orderType === 'pickup' || subtotal >= 200000 ? 0 : 15000;
  const finalTotal = Math.max(0, subtotal + estimatedShipping - discountAmount);

  const handlePlaceOrder = async () => {
    if (!isAuthenticated) {
      Alert.alert('Yêu cầu đăng nhập', 'Vui lòng đăng nhập để đặt hàng.', [
        { text: 'Hủy', style: 'cancel' },
        { text: 'Đăng nhập', onPress: () => router.push('/(auth)/login') },
      ]);
      return;
    }

    const nowHour = new Date().getHours();
    if (nowHour < 7 || nowHour >= 22) {
      Alert.alert('Ngoài giờ nhận đơn', 'Quán Brew Atelier chỉ nhận đơn từ 07:00 đến 22:00 hàng ngày.');
      return;
    }

    if (subtotal < 30000) {
      Alert.alert('Chưa đạt đơn tối thiểu', 'Đơn hàng tối thiểu là 30.000đ. Vui lòng chọn thêm món.');
      return;
    }

    if (!receiverName.trim() || !phone.trim() || (orderType === 'delivery' && !address.trim())) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập đầy đủ tên, SĐT và địa chỉ giao hàng.');
      return;
    }

    setSubmitting(true);
    try {
      const payload = {
        store_id: storeId,
        order_type: orderType,
        receiver_name: receiverName.trim(),
        phone: phone.trim(),
        address: orderType === 'pickup' ? 'Nhận trực tiếp tại quầy' : address.trim(),
        payment_method: paymentMethod,
        voucher_code: voucherCode.trim() ? voucherCode.trim().toUpperCase() : null,
        note: [scheduleTime !== 'Giao ngay (15-25 phút)' ? `Hẹn giờ: ${scheduleTime}` : '', note.trim()]
          .filter(Boolean)
          .join(' · ') || null,
        items: items.map((it) => ({
          product_id: it.product_id,
          quantity: it.quantity,
          size: it.size,
          sugar_level: it.sugar_level,
          ice_level: it.ice_level,
          toppings: it.toppings || [],
          note: it.note || null,
        })),
      };

      const res = await orderApi.createOrder(payload);
      const orderData = res?.data || {};
      clearCart();
      setDiscountAmount(0);
      setVoucherCode('');
      await notifyLocal(
        'Đặt hàng thành công!',
        `Đơn ${orderData.order_code || ''} đã được gửi tới quán.`
      );
      if (paymentMethod !== 'cod' && orderData.id) {
        const provider = paymentMethod === 'qr' ? 'vietqr' : paymentMethod;
        router.replace({
          pathname: `/payment/${orderData.id}`,
          params: {
            provider,
            code: String(orderData.order_code || ''),
            total: String(orderData.total_amount ?? finalTotal),
          },
        });
      } else {
        router.replace({
          pathname: '/order/success',
          params: {
            id: String(orderData.id || ''),
            code: String(orderData.order_code || ''),
            total: String(orderData.total_amount ?? finalTotal),
          },
        });
      }
    } catch (err) {
      Alert.alert('Đặt hàng thất bại', err?.message || 'Vui lòng thử lại.');
    } finally {
      setSubmitting(false);
    }
  };

  if (items.length === 0) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
        <View style={[styles.header, { backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
          <Text style={[styles.headerTitle, { color: colors.text }]}>Giỏ Hàng</Text>
        </View>
        <EmptyState
          icon="bag-handle-outline"
          title="Giỏ hàng đang trống"
          subtitle="Hãy chọn cho mình một ly cà phê hoặc trà sữa thơm ngon nhé!"
        />
        <View style={{ paddingHorizontal: 40, paddingBottom: 36 }}>
          <SpringTouchable
            style={{
              backgroundColor: '#D97706',
              borderRadius: 16,
              paddingVertical: 13,
              alignItems: 'center',
              flexDirection: 'row',
              justifyContent: 'center',
              gap: 8,
            }}
            onPress={() => router.push('/(tabs)/menu')}
          >
            <Ionicons name="cafe-outline" size={18} color="#FFFFFF" />
            <Text style={{ color: '#FFFFFF', fontSize: 14, fontWeight: '800' }}>Khám phá Menu ngay</Text>
          </SpringTouchable>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
        <Text style={[styles.headerTitle, { color: colors.text }]}>Giỏ Hàng ({items.length} món)</Text>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
          <TouchableOpacity onPress={() => router.push('/(tabs)/menu')}>
            <Text style={{ fontSize: 12, fontWeight: '700', color: '#163A24' }}>+ Thêm món</Text>
          </TouchableOpacity>
          <TouchableOpacity
            onPress={() =>
              Alert.alert('Xóa giỏ hàng', 'Bạn muốn xóa toàn bộ món trong giỏ?', [
                { text: 'Hủy', style: 'cancel' },
                { text: 'Xóa hết', style: 'destructive', onPress: clearCart },
              ])
            }
          >
            <Text style={{ fontSize: 12, fontWeight: '700', color: '#E11D48' }}>Xóa tất cả</Text>
          </TouchableOpacity>
        </View>
      </View>

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled">
          {/* Trạng thái giờ mở cửa */}
          <View style={styles.openPill}>
            <PulseDot color={new Date().getHours() >= 7 && new Date().getHours() < 22 ? '#059669' : '#E11D48'} size={7} />
            <Text style={styles.openPillText}>
              {new Date().getHours() >= 7 && new Date().getHours() < 22
                ? 'Quán đang mở cửa • Nhận đơn 07:00 - 22:00'
                : 'Ngoài giờ nhận đơn (07:00 - 22:00)'}
            </Text>
          </View>

          {/* Thanh tiến trình Miễn phí giao hàng (từ 200.000đ) */}
          {orderType === 'delivery' && (
            <View style={styles.freeShipCard}>
              <View style={styles.freeShipRow}>
                <Ionicons
                  name={subtotal >= 200000 ? 'checkmark-circle' : 'bicycle-outline'}
                  size={18}
                  color={subtotal >= 200000 ? '#059669' : '#D97706'}
                />
                <Text style={styles.freeShipText}>
                  {subtotal >= 200000
                    ? 'Đơn hàng đã đạt Miễn phí giao hàng!'
                    : `Thêm ${formatVND(200000 - subtotal)} để được Miễn phí giao hàng`}
                </Text>
              </View>
              <View style={styles.progressTrack}>
                <View
                  style={[
                    styles.progressFill,
                    {
                      width: `${Math.min(100, Math.round((subtotal / 200000) * 100))}%`,
                      backgroundColor: subtotal >= 200000 ? '#059669' : '#D97706',
                    },
                  ]}
                />
              </View>
            </View>
          )}

          {/* Danh sách món (vuốt trái để xóa) */}
          {items.map((it, idx) => (
            <StaggerItem key={it.cartKey} index={idx}>
            <SwipeToDeleteRow onDelete={() => removeItem(it.cartKey)}>
            {(triggerRemove) => (
            <View style={[styles.itemCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              {it.image_url ? (
                <Image source={{ uri: it.image_url }} style={styles.itemThumb} contentFit="cover" cachePolicy="memory-disk" />
              ) : null}
              <View style={{ flex: 1 }}>
                <Text style={[styles.itemName, { color: colors.text }]}>
                  {it.name} ({it.size})
                </Text>
                <Text style={[styles.itemMeta, { color: colors.textMuted }]}>
                  {it.sugar_level} • {it.ice_level}
                </Text>
                {it.toppings?.length > 0 && (
                  <Text style={styles.itemToppings}>
                    + {it.toppings.map((t) => t.name).join(', ')}
                  </Text>
                )}
                {it.note ? (
                  <Text style={{ fontSize: 11, color: '#D97706', marginTop: 2 }} numberOfLines={1}>
                    Ghi chú: {it.note}
                  </Text>
                ) : null}
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 4 }}>
                  <Text style={styles.itemPrice}>{formatVND(it.unit_price * it.quantity)}</Text>
                  <TouchableOpacity
                    style={{ flexDirection: 'row', alignItems: 'center', gap: 3, backgroundColor: '#FAF3EB', paddingHorizontal: 7, paddingVertical: 2, borderRadius: 8 }}
                    onPress={() => openEditSheet(it)}
                  >
                    <Ionicons name="create-outline" size={12} color="#163A24" />
                    <Text style={{ fontSize: 11, fontWeight: '700', color: '#163A24' }}>Sửa</Text>
                  </TouchableOpacity>
                </View>
              </View>

              <View style={styles.qtyActions}>
                <TouchableOpacity onPress={() => updateQuantity(it.cartKey, -1)}>
                  <Ionicons name="remove-circle-outline" size={24} color="#78716C" />
                </TouchableOpacity>
                <Text style={styles.qtyVal}>{it.quantity}</Text>
                <TouchableOpacity onPress={() => updateQuantity(it.cartKey, 1)}>
                  <Ionicons name="add-circle-outline" size={24} color="#D97706" />
                </TouchableOpacity>
                <TouchableOpacity onPress={triggerRemove} style={{ marginLeft: 6 }}>
                  <Ionicons name="trash-outline" size={20} color="#E11D48" />
                </TouchableOpacity>
              </View>
            </View>
            )}
            </SwipeToDeleteRow>
            </StaggerItem>
          ))}

          {/* Chi nhánh & Hình thức */}
          <View style={styles.sectionCard}>
            <Text style={styles.sectionTitle}>1. Chi nhánh phục vụ</Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 12 }}>
              {stores.map((st) => (
                <TouchableOpacity
                  key={st.id}
                  style={[styles.chip, storeId === st.id && styles.chipActive]}
                  onPress={() => setStoreId(st.id)}
                >
                  <Text style={[styles.chipText, storeId === st.id && styles.chipTextActive]}>
                    {st.name}
                  </Text>
                </TouchableOpacity>
              ))}
            </ScrollView>

            <Text style={styles.sectionTitle}>2. Hình thức nhận</Text>
            <View style={styles.row}>
              {[
                { key: 'delivery', label: 'Giao tận nơi' },
                { key: 'pickup', label: 'Lấy tại quầy' },
              ].map((m) => (
                <TouchableOpacity
                  key={m.key}
                  style={[styles.chip, { flex: 1, alignItems: 'center' }, orderType === m.key && styles.chipActive]}
                  onPress={() => setOrderType(m.key)}
                >
                  <Text style={[styles.chipText, orderType === m.key && styles.chipTextActive]}>
                    {m.label}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>

            <Text style={[styles.sectionTitle, { marginTop: 14 }]}>Thời gian nhận</Text>
            <ScrollView horizontal showsHorizontalScrollIndicator={false}>
              {['Giao ngay (15-25 phút)', 'Sau 30 phút', 'Sau 1 giờ', '18:00 hôm nay'].map((slot) => (
                <TouchableOpacity
                  key={slot}
                  style={[styles.chip, scheduleTime === slot && styles.chipActive]}
                  onPress={() => setScheduleTime(slot)}
                >
                  <Text style={[styles.chipText, scheduleTime === slot && styles.chipTextActive]}>
                    {slot}
                  </Text>
                </TouchableOpacity>
              ))}
            </ScrollView>
          </View>

          {/* Thông tin người nhận */}
          <View style={styles.sectionCard}>
            <View style={styles.sectionHeaderRow}>
              <Text style={styles.sectionTitle}>3. Thông tin người nhận</Text>
              <TouchableOpacity onPress={() => router.push('/addresses')}>
                <Text style={styles.linkAction}>Sổ địa chỉ →</Text>
              </TouchableOpacity>
            </View>
            <TextInput
              style={styles.input}
              placeholder="Họ tên người nhận *"
              value={receiverName}
              onChangeText={setReceiverName}
            />
            <TextInput
              style={styles.input}
              placeholder="Số điện thoại *"
              value={phone}
              onChangeText={setPhone}
              keyboardType="phone-pad"
            />
            {orderType === 'delivery' && (
              <TextInput
                style={styles.input}
                placeholder="Địa chỉ giao hàng *"
                value={address}
                onChangeText={setAddress}
              />
            )}
            <TextInput
              style={styles.input}
              placeholder="Ghi chú giao hàng..."
              value={note}
              onChangeText={setNote}
            />
          </View>

          {/* Voucher & Thanh toán */}
          <View style={styles.sectionCard}>
            <View style={styles.sectionHeaderRow}>
              <Text style={styles.sectionTitle}>4. Mã giảm giá & Thanh toán</Text>
              <TouchableOpacity onPress={() => router.push('/vouchers')}>
                <Text style={styles.linkAction}>Chọn mã →</Text>
              </TouchableOpacity>
            </View>
            <View style={styles.voucherRow}>
              <TextInput
                style={[styles.input, { flex: 1, marginTop: 0 }]}
                placeholder="Nhập mã (vd: CHAOBANMOI)"
                value={voucherCode}
                onChangeText={setVoucherCode}
                autoCapitalize="characters"
              />
              <TouchableOpacity style={styles.applyBtn} onPress={handleApplyVoucher}>
                <Text style={styles.applyBtnText}>Áp dụng</Text>
              </TouchableOpacity>
            </View>
            {(() => {
              const best = availableVouchers
                .filter((v) => v.status !== false && subtotal >= Number(v.min_order_amount || 0))
                .map((v) => {
                  const raw =
                    v.discount_type === 'percent'
                      ? (subtotal * Number(v.discount_value || 0)) / 100
                      : Number(v.discount_value || 0);
                  const capped =
                    v.max_discount && Number(v.max_discount) > 0
                      ? Math.min(raw, Number(v.max_discount))
                      : raw;
                  return { ...v, estDiscount: Math.round(capped) };
                })
                .sort((a, b) => b.estDiscount - a.estDiscount)[0];
              if (!best || best.estDiscount <= discountAmount) return null;
              return (
                <TouchableOpacity
                  style={{
                    marginTop: 8,
                    paddingHorizontal: 10,
                    paddingVertical: 7,
                    borderRadius: 10,
                    backgroundColor: '#ECFDF5',
                    borderWidth: 1,
                    borderColor: '#A7F3D0',
                    flexDirection: 'row',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                  }}
                  onPress={async () => {
                    setVoucherCode(best.code);
                    try {
                      const res = await orderApi.applyVoucher({ code: best.code, order_amount: subtotal });
                      setDiscountAmount(Number(res?.data?.discount_amount || best.estDiscount));
                      Alert.alert('Tự động áp dụng', `Đã áp dụng mã ${best.code} (-${formatVND(res?.data?.discount_amount || best.estDiscount)})`);
                    } catch (err) {
                      Alert.alert('Thông báo', err?.message || 'Không thể áp dụng mã này.');
                    }
                  }}
                >
                  <Text style={{ fontSize: 12, fontWeight: '700', color: '#065F46', flex: 1 }}>
                    ✨ Gợi ý tốt nhất: {best.code} (-{formatVND(best.estDiscount)})
                  </Text>
                  <Text style={{ fontSize: 12, fontWeight: '800', color: '#059669' }}>Dùng ngay</Text>
                </TouchableOpacity>
              );
            })()}

            <Text style={[styles.sectionTitle, { marginTop: 14, marginBottom: 8 }]}>Phương thức thanh toán</Text>
            <View style={styles.payList}>
              {[
                {
                  key: 'cod',
                  label: 'Thanh toán khi nhận hàng (COD)',
                  icon: 'cube',
                  iconBg: '#FFF7ED',
                  iconColor: '#D97706',
                },
                {
                  key: 'qr',
                  label: 'Chuyển khoản ngân hàng (VietQR)',
                  icon: 'qr-code',
                  iconBg: '#EFF6FF',
                  iconColor: '#1D4ED8',
                },
                {
                  key: 'vnpay',
                  label: 'Cổng thanh toán VNPay (ATM / QR)',
                  icon: 'card',
                  iconBg: '#ECFDF5',
                  iconColor: '#059669',
                },
                {
                  key: 'momo',
                  label: 'Ví điện tử MoMo (Sandbox)',
                  icon: 'wallet',
                  iconBg: '#FDF2F8',
                  iconColor: '#DB2777',
                },
                {
                  key: 'zalopay',
                  label: 'Ví điện tử ZaloPay (Sandbox)',
                  icon: 'flash',
                  iconBg: '#EFF6FF',
                  iconColor: '#0068FF',
                },
              ].map((pm) => {
                const selected = paymentMethod === pm.key;
                return (
                  <TouchableOpacity
                    key={pm.key}
                    activeOpacity={0.8}
                    style={[styles.payRow, selected && styles.payRowActive]}
                    onPress={() => setPaymentMethod(pm.key)}
                  >
                    <View style={[styles.radioOuter, selected && styles.radioOuterActive]}>
                      {selected ? <View style={styles.radioInner} /> : null}
                    </View>
                    <View style={[styles.payIconBox, { backgroundColor: pm.iconBg }]}>
                      <Ionicons name={pm.icon} size={18} color={pm.iconColor} />
                    </View>
                    <Text style={[styles.payLabel, selected && styles.payLabelActive]} numberOfLines={1}>
                      {pm.label}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          </View>

          {/* Tổng kết tiền */}
          <View style={styles.sectionCard}>
            <View style={styles.sumRow}>
              <Text style={styles.sumLabel}>Tạm tính món</Text>
              <Text style={styles.sumVal}>{formatVND(subtotal)}</Text>
            </View>
            <View style={styles.sumRow}>
              <Text style={styles.sumLabel}>Phí giao hàng dự kiến</Text>
              <Text style={styles.sumVal}>{formatVND(estimatedShipping)}</Text>
            </View>
            {discountAmount > 0 && (
              <View style={styles.sumRow}>
                <Text style={[styles.sumLabel, { color: '#059669' }]}>Giảm giá voucher</Text>
                <Text style={[styles.sumVal, { color: '#059669' }]}>-{formatVND(discountAmount)}</Text>
              </View>
            )}
            <View style={[styles.sumRow, styles.totalRow]}>
              <Text style={styles.totalLabel}>Tổng thanh toán</Text>
              <PriceText value={finalTotal} style={styles.totalVal} />
            </View>

            {(paymentMethod === 'qr' || paymentMethod === 'momo') && (
              <TouchableOpacity
                style={{
                  marginTop: 10,
                  paddingVertical: 10,
                  borderRadius: 12,
                  backgroundColor: '#FFFBEB',
                  borderWidth: 1,
                  borderColor: '#FDE68A',
                  flexDirection: 'row',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: 6,
                }}
                onPress={() => setQrVisible(true)}
              >
                <Ionicons name="qr-code-outline" size={17} color="#B45309" />
                <Text style={{ fontSize: 12, fontWeight: '700', color: '#B45309' }}>
                  Xem thông tin mã QR chuyển khoản
                </Text>
              </TouchableOpacity>
            )}

            <TouchableOpacity
              style={[styles.orderBtn, submitting && { opacity: 0.65 }]}
              onPress={handlePlaceOrder}
              disabled={submitting}
            >
              {submitting ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <Text style={styles.orderBtnText}>Đặt Đơn Ngay</Text>
              )}
            </TouchableOpacity>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>

      {/* BottomSheet Chỉnh sửa món trực tiếp trong Giỏ hàng */}
      <BottomSheet
        visible={Boolean(editingItem)}
        onClose={() => setEditingItem(null)}
        title={editingItem ? `Chỉnh sửa: ${editingItem.name}` : 'Chỉnh sửa món'}
      >
        {editingItem ? (
          <View style={{ gap: 10 }}>
            {editingItem.size !== 'Standard' && (
              <View>
                <Text style={[styles.sectionTitle, { marginBottom: 6 }]}>Kích cỡ (Size)</Text>
                <View style={{ flexDirection: 'row', gap: 8 }}>
                  {['S', 'M', 'L'].map((sz) => (
                    <TouchableOpacity
                      key={sz}
                      style={[styles.chip, { flex: 1, alignItems: 'center' }, editSize === sz && styles.chipActive]}
                      onPress={() => setEditSize(sz)}
                    >
                      <Text style={[styles.chipText, editSize === sz && styles.chipTextActive]}>
                        {sz} ({sz === 'S' ? 'Gốc' : sz === 'M' ? '+5K' : '+10K'})
                      </Text>
                    </TouchableOpacity>
                  ))}
                </View>
              </View>
            )}

            <View>
              <Text style={[styles.sectionTitle, { marginBottom: 6 }]}>Mức đường</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                {['0% (Không đường)', '30% (Ít ngọt)', '50% (Vừa)', '70%', '100%'].map((opt) => (
                  <TouchableOpacity
                    key={opt}
                    style={[styles.chip, editSugar === opt && styles.chipActive]}
                    onPress={() => setEditSugar(opt)}
                  >
                    <Text style={[styles.chipText, editSugar === opt && styles.chipTextActive]}>{opt}</Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>

            <View>
              <Text style={[styles.sectionTitle, { marginBottom: 6 }]}>Mức đá</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                {['Không đá', 'Ít đá', '50% Đá', '100% (Đá bình thường)'].map((opt) => (
                  <TouchableOpacity
                    key={opt}
                    style={[styles.chip, editIce === opt && styles.chipActive]}
                    onPress={() => setEditIce(opt)}
                  >
                    <Text style={[styles.chipText, editIce === opt && styles.chipTextActive]}>{opt}</Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>
            </View>

            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
              <Text style={styles.sectionTitle}>Số lượng</Text>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <TouchableOpacity onPress={() => setEditQty((q) => Math.max(1, q - 1))}>
                  <Ionicons name="remove-circle-outline" size={26} color="#78716C" />
                </TouchableOpacity>
                <Text style={{ fontSize: 16, fontWeight: '800' }}>{editQty}</Text>
                <TouchableOpacity onPress={() => setEditQty((q) => Math.min(20, q + 1))}>
                  <Ionicons name="add-circle-outline" size={26} color="#D97706" />
                </TouchableOpacity>
              </View>
            </View>

            <TextInput
              style={styles.input}
              placeholder="Ghi chú riêng cho món này..."
              maxLength={200}
              value={editNote}
              onChangeText={setEditNote}
            />

            <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 4 }}>
              <Text style={{ fontSize: 13, color: '#57534E', fontWeight: '700' }}>Thành tiền dòng:</Text>
              <PriceText value={editUnitPrice * editQty} style={{ fontSize: 18 }} />
            </View>

            <AppButton
              title="Lưu thay đổi"
              icon="checkmark-circle"
              onPress={() => {
                updateItem(editingItem.cartKey, {
                  size: editSize,
                  sugar_level: editSugar,
                  ice_level: editIce,
                  quantity: editQty,
                  note: editNote.trim(),
                  unit_price: editUnitPrice,
                });
                setEditingItem(null);
              }}
            />
          </View>
        ) : null}
      </BottomSheet>

      <BottomSheet visible={qrVisible} onClose={() => setQrVisible(false)} title="Thanh toán chuyển khoản QR">
        <View style={{ alignItems: 'center', gap: 10 }}>
          <View style={{ width: 156, height: 156, borderRadius: 20, backgroundColor: '#FFF8F0', borderWidth: 1.5, borderColor: '#EDE0D1', alignItems: 'center', justifyContent: 'center' }}>
            <Ionicons name="qr-code" size={112} color="#6F4E37" />
          </View>
          <Text style={{ fontSize: 14, fontWeight: '800', color: '#1C1917' }}>{MOCK_PAYMENT_QR.bankName}</Text>
          <Text style={{ fontSize: 13, color: '#57534E' }}>STK: {MOCK_PAYMENT_QR.accountNumber} · {MOCK_PAYMENT_QR.accountName}</Text>
          <PriceText value={finalTotal} style={{ fontSize: 20 }} />
          <Text style={{ fontSize: 12, color: '#78716C', textAlign: 'center' }}>
            Nội dung CK: {MOCK_PAYMENT_QR.notePrefix} {phone || 'KHACHHANG'}
          </Text>
          <AppButton
            title="Đã chuyển khoản · Đặt đơn"
            icon="checkmark-circle"
            onPress={() => {
              setQrVisible(false);
              handlePlaceOrder();
            }}
            style={{ width: '100%', marginTop: 6 }}
          />
        </View>
      </BottomSheet>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FAF3EB' },
  header: { paddingHorizontal: 16, paddingVertical: 12 },
  headerTitle: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  scroll: { padding: 16, paddingTop: 4, paddingBottom: 32, gap: 12 },
  openPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    alignSelf: 'flex-start',
    backgroundColor: '#FFFFFF',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  openPillText: { fontSize: 11, fontWeight: '700', color: '#44403C' },
  freeShipCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 12,
    borderWidth: 1,
    borderColor: '#FDE68A',
    gap: 8,
  },
  freeShipRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  freeShipText: { fontSize: 12, fontWeight: '700', color: '#1C1917', flex: 1 },
  progressTrack: {
    height: 6,
    borderRadius: 3,
    backgroundColor: '#FEF3C7',
    overflow: 'hidden',
  },
  progressFill: { height: '100%', borderRadius: 3 },
  itemCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: '#F5E6D3',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  itemThumb: { width: 54, height: 54, borderRadius: 12, backgroundColor: '#FEF3C7' },
  sectionHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  linkAction: { fontSize: 12, fontWeight: '700', color: '#D97706' },
  itemName: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  itemMeta: { fontSize: 12, color: '#78716C', marginTop: 2 },
  itemToppings: { fontSize: 11, color: '#9333EA', marginTop: 2 },
  itemPrice: { fontSize: 14, fontWeight: '800', color: '#B45309', marginTop: 4 },
  qtyActions: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  qtyVal: { fontSize: 14, fontWeight: '800', minWidth: 18, textAlign: 'center' },
  sectionCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: '#1C1917', marginBottom: 8 },
  row: { flexDirection: 'row', gap: 8 },
  chip: {
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 12,
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    marginRight: 8,
  },
  chipActive: { backgroundColor: '#163A24', borderColor: '#163A24' },
  chipText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  payList: { gap: 8 },
  payRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingHorizontal: 12,
    paddingVertical: 11,
    borderRadius: 14,
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#ECE1D4',
  },
  payRowActive: {
    backgroundColor: '#E8F0EB',
    borderColor: '#163A24',
  },
  radioOuter: {
    width: 18,
    height: 18,
    borderRadius: 9,
    borderWidth: 2,
    borderColor: '#A8A29E',
    alignItems: 'center',
    justifyContent: 'center',
  },
  radioOuterActive: {
    borderColor: '#163A24',
  },
  radioInner: {
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: '#163A24',
  },
  payIconBox: {
    width: 32,
    height: 32,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  payLabel: {
    flex: 1,
    fontSize: 13,
    fontWeight: '600',
    color: '#44403C',
  },
  payLabelActive: {
    fontWeight: '700',
    color: '#163A24',
  },
  chipTextActive: { color: '#FFFFFF' },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    marginTop: 8,
  },
  voucherRow: { flexDirection: 'row', gap: 8, alignItems: 'center' },
  applyBtn: {
    backgroundColor: '#163A24',
    paddingHorizontal: 14,
    paddingVertical: 11,
    borderRadius: 12,
  },
  applyBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '700' },
  sumRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 6 },
  sumLabel: { fontSize: 13, color: '#78716C' },
  sumVal: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  totalRow: { borderTopWidth: 1, borderTopColor: '#E7E5E4', paddingTop: 10, marginTop: 4 },
  totalLabel: { fontSize: 15, fontWeight: '800', color: '#1C1917' },
  totalVal: { fontSize: 18, fontWeight: '800', color: '#1F1612' },
  orderBtn: {
    backgroundColor: '#163A24',
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
    marginTop: 14,
  },
  orderBtnText: { color: '#FFFFFF', fontSize: 15, fontWeight: '800' },
});
