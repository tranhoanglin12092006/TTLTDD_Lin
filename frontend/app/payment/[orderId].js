import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Linking,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { WebView } from 'react-native-webview';
import { orderApi } from '../../src/api/order.api';
import { MinimalHeader, PulseDot, SpringTouchable } from '../../src/components/Motion';
import { formatVND } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

const PROVIDER_LABELS = {
  vnpay: 'Cổng thanh toán VNPay',
  momo: 'Ví điện tử MoMo (Sandbox)',
  zalopay: 'Ví điện tử ZaloPay (Sandbox)',
  vietqr: 'Chuyển khoản VietQR 24/7',
};

export default function OnlinePaymentScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const { orderId, provider: initialProvider, code, total } = useLocalSearchParams();

  const [provider, setProvider] = useState(
    ['vnpay', 'momo', 'zalopay', 'vietqr'].includes(String(initialProvider)) ? String(initialProvider) : 'vietqr'
  );
  const [loading, setLoading] = useState(true);
  const [checking, setChecking] = useState(false);
  const [errorMsg, setErrorMsg] = useState(null);
  const [txData, setTxData] = useState(null);
  const pollRef = useRef(null);
  const redirectedRef = useRef(false);

  const goSuccess = useCallback(
    (paidOrderCode, paidTotal) => {
      if (redirectedRef.current) return;
      redirectedRef.current = true;
      if (pollRef.current) clearInterval(pollRef.current);
      router.replace({
        pathname: '/order/success',
        params: {
          id: String(orderId),
          code: String(paidOrderCode || code || ''),
          total: String(paidTotal ?? total ?? 0),
        },
      });
    },
    [orderId, code, total, router]
  );

  const initPayment = useCallback(
    async (targetProvider = provider) => {
      setLoading(true);
      setErrorMsg(null);
      setTxData(null);
      try {
        const res = await orderApi.createPayment({
          order_id: Number(orderId),
          provider: targetProvider,
        });
        const payload = res?.data || res;
        if (payload?.already_paid || payload?.payment_status === 'paid') {
          goSuccess(payload?.order_code, total);
          return;
        }
        setTxData(payload);
      } catch (err) {
        setErrorMsg(err?.message || 'Không thể khởi tạo giao dịch thanh toán.');
      } finally {
        setLoading(false);
      }
    },
    [orderId, provider, total, goSuccess]
  );

  const checkPaymentStatus = useCallback(
    async (manual = false) => {
      if (!orderId) return;
      if (manual) setChecking(true);
      try {
        const res = await orderApi.getPaymentStatus(orderId);
        const st = res?.data || res;
        if (st?.payment_status === 'paid') {
          goSuccess(st?.order_code, st?.total_amount);
          return;
        }
        if (manual) {
          Alert.alert(
            'Chưa ghi nhận thanh toán',
            'Hệ thống chưa nhận được xác nhận từ ngân hàng/cổng thanh toán. Vui lòng thử lại sau ít giây hoặc xem chi tiết đơn.'
          );
        }
      } catch {
        if (manual) {
          Alert.alert('Lỗi kết nối', 'Không thể kiểm tra trạng thái lúc này.');
        }
      } finally {
        if (manual) setChecking(false);
      }
    },
    [orderId, goSuccess]
  );

  useEffect(() => {
    initPayment(provider);
  }, [provider, initPayment]);

  // Tự động kiểm tra trạng thái thanh toán mỗi 3 giây
  useEffect(() => {
    pollRef.current = setInterval(() => {
      checkPaymentStatus(false);
    }, 3000);
    return () => {
      if (pollRef.current) clearInterval(pollRef.current);
    };
  }, [checkPaymentStatus]);

  const handleSwitchProvider = (nextProvider) => {
    if (nextProvider === provider) return;
    setProvider(nextProvider);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader
        title={PROVIDER_LABELS[provider] || 'Thanh toán Online'}
        onPress={() => router.replace(`/order/${orderId}`)}
      />

      {/* Thanh chọn nhanh phương thức thanh toán */}
      <View style={styles.providerTabs}>
        {[
          { key: 'vietqr', label: 'VietQR', icon: 'qr-code-outline' },
          { key: 'momo', label: 'MoMo', icon: 'wallet-outline' },
          { key: 'zalopay', label: 'ZaloPay', icon: 'flash-outline' },
          { key: 'vnpay', label: 'VNPay', icon: 'card-outline' },
        ].map((item) => {
          const active = provider === item.key;
          return (
            <TouchableOpacity
              key={item.key}
              style={[
                styles.providerChip,
                { backgroundColor: active ? '#163A24' : colors.surface, borderColor: active ? '#163A24' : colors.border },
              ]}
              onPress={() => handleSwitchProvider(item.key)}
            >
              <Ionicons name={item.icon} size={15} color={active ? '#FFFFFF' : colors.text} />
              <Text style={[styles.providerChipText, { color: active ? '#FFFFFF' : colors.text }]}>
                {item.label}
              </Text>
            </TouchableOpacity>
          );
        })}
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color="#C68B59" />
          <Text style={[styles.loadingText, { color: colors.textMuted }]}>
            Đang kết nối cổng thanh toán...
          </Text>
        </View>
      ) : errorMsg ? (
        <ScrollView contentContainerStyle={styles.scroll}>
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Ionicons name="alert-circle-outline" size={44} color="#E11D48" style={{ alignSelf: 'center' }} />
            <Text style={[styles.errTitle, { color: colors.text }]}>Cổng thanh toán chưa sẵn sàng</Text>
            <Text style={[styles.errBody, { color: colors.textMuted }]}>{errorMsg}</Text>
            {provider !== 'vietqr' && (
              <SpringTouchable
                style={styles.primaryBtn}
                onPress={() => handleSwitchProvider('vietqr')}
              >
                <Ionicons name="qr-code-outline" size={18} color="#FFFFFF" />
                <Text style={styles.primaryBtnText}>Chuyển sang VietQR Ngân hàng ngay</Text>
              </SpringTouchable>
            )}
            <TouchableOpacity
              style={[styles.secondaryBtn, { borderColor: colors.border }]}
              onPress={() => router.replace(`/order/${orderId}`)}
            >
              <Text style={[styles.secondaryBtnText, { color: colors.text }]}>Xem đơn hàng (Thanh toán sau)</Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      ) : txData?.payment_url ? (
        /* WebView cho VNPay / MoMo */
        <View style={{ flex: 1 }}>
          <View style={[styles.gatewayBar, { backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
              <PulseDot color="#10B981" size={8} />
              <Text style={[styles.gatewayBarText, { color: colors.text }]}>
                Đơn #{code || orderId} · {formatVND(txData.amount || total)}
              </Text>
            </View>
            <TouchableOpacity onPress={() => Linking.openURL(txData.deeplink || txData.payment_url)}>
              <Text style={styles.openExternalText}>Mở trình duyệt ↗</Text>
            </TouchableOpacity>
          </View>
          <WebView
            source={{ uri: txData.payment_url }}
            style={{ flex: 1 }}
            javaScriptEnabled
            domStorageEnabled
            onNavigationStateChange={(navState) => {
              if (
                navState?.url &&
                (navState.url.includes('/api/payments/vnpay/return') ||
                  navState.url.includes('/api/payments/momo/return'))
              ) {
                setTimeout(() => checkPaymentStatus(false), 1200);
              }
            }}
          />
        </View>
      ) : (
        /* VietQR chuyển khoản ngân hàng thật */
        <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <View style={styles.liveRow}>
              <PulseDot color="#10B981" size={8} />
              <Text style={styles.liveText}>Quét mã bằng App Ngân hàng bất kỳ (VietQR 24/7)</Text>
            </View>

            {txData?.qr_url ? (
              <Image
                source={{ uri: txData.qr_url }}
                style={styles.qrImage}
                contentFit="contain"
                transition={200}
              />
            ) : null}

            <View style={[styles.infoBox, { backgroundColor: colors.background, borderColor: colors.border }]}>
              <View style={styles.infoRow}>
                <Text style={[styles.infoLabel, { color: colors.textMuted }]}>Ngân hàng</Text>
                <Text style={[styles.infoVal, { color: colors.text }]}>{txData?.bank_id}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={[styles.infoLabel, { color: colors.textMuted }]}>Số tài khoản</Text>
                <Text style={[styles.infoVal, { color: colors.text }]}>{txData?.account_no}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={[styles.infoLabel, { color: colors.textMuted }]}>Chủ tài khoản</Text>
                <Text style={[styles.infoVal, { color: colors.text }]}>{txData?.account_name}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={[styles.infoLabel, { color: colors.textMuted }]}>Số tiền</Text>
                <Text style={[styles.infoVal, { color: '#D97706' }]}>{formatVND(txData?.amount || total)}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={[styles.infoLabel, { color: colors.textMuted }]}>Nội dung CK</Text>
                <Text style={[styles.infoVal, { color: '#163A24' }]}>{txData?.transfer_content}</Text>
              </View>
            </View>

            <TouchableOpacity
              style={[styles.secondaryBtn, { borderColor: colors.border, marginTop: 10 }]}
              onPress={() =>
                Share.share({
                  message: `Chuyển khoản MilkyWay Café\nNgân hàng: ${txData?.bank_id}\nSTK: ${txData?.account_no}\nChủ TK: ${txData?.account_name}\nSố tiền: ${formatVND(txData?.amount || total)}\nNội dung: ${txData?.transfer_content}`,
                })
              }
            >
              <Ionicons name="share-outline" size={16} color={colors.text} />
              <Text style={[styles.secondaryBtnText, { color: colors.text }]}>Chia sẻ / Lưu thông tin CK</Text>
            </TouchableOpacity>

            <SpringTouchable
              style={[styles.primaryBtn, checking && { opacity: 0.7 }]}
              onPress={() => checkPaymentStatus(true)}
              disabled={checking}
            >
              {checking ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <>
                  <Ionicons name="checkmark-circle-outline" size={18} color="#FFFFFF" />
                  <Text style={styles.primaryBtnText}>Tôi đã chuyển khoản · Kiểm tra ngay</Text>
                </>
              )}
            </SpringTouchable>

            <TouchableOpacity
              style={[styles.secondaryBtn, { borderColor: colors.border }]}
              onPress={() => router.replace(`/order/${orderId}`)}
            >
              <Text style={[styles.secondaryBtnText, { color: colors.textMuted }]}>
                Xem chi tiết đơn hàng
              </Text>
            </TouchableOpacity>
          </View>
        </ScrollView>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  providerTabs: { flexDirection: 'row', gap: 8, paddingHorizontal: 14, paddingBottom: 10 },
  providerChip: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
    paddingVertical: 9,
    borderRadius: 12,
    borderWidth: 1,
  },
  providerChipText: { fontSize: 12, fontWeight: '700' },
  centerBox: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 12, padding: 24 },
  loadingText: { fontSize: 14, fontWeight: '600' },
  scroll: { padding: 16 },
  card: { borderRadius: 20, padding: 18, borderWidth: 1, gap: 10 },
  errTitle: { fontSize: 17, fontWeight: '800', textAlign: 'center', marginTop: 6 },
  errBody: { fontSize: 13, textAlign: 'center', lineHeight: 20 },
  liveRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  liveText: { fontSize: 12, fontWeight: '700', color: '#059669' },
  qrImage: { width: '100%', height: 290, borderRadius: 14, backgroundColor: '#FFFFFF' },
  infoBox: { borderRadius: 14, padding: 12, borderWidth: 1, gap: 8 },
  infoRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  infoLabel: { fontSize: 12, fontWeight: '600' },
  infoVal: { fontSize: 13, fontWeight: '800' },
  primaryBtn: {
    marginTop: 6,
    backgroundColor: '#163A24',
    borderRadius: 14,
    paddingVertical: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  primaryBtnText: { color: '#FFFFFF', fontSize: 14, fontWeight: '800' },
  secondaryBtn: {
    borderRadius: 14,
    paddingVertical: 12,
    borderWidth: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
  },
  secondaryBtnText: { fontSize: 13, fontWeight: '700' },
  gatewayBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderBottomWidth: 1,
  },
  gatewayBarText: { fontSize: 13, fontWeight: '800' },
  openExternalText: { fontSize: 12, fontWeight: '800', color: '#D97706' },
});
