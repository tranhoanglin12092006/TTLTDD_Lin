import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { LinearGradient } from 'expo-linear-gradient';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import { authApi } from '../../src/api/auth.api';
import { shipperApi } from '../../src/api/shipper.api';
import { useAuth } from '../../src/context/AuthContext';
import { formatDate, formatVND } from '../../src/utils/format';
import { triggerLightHaptic, triggerSuccessHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';
import { CountUpNumber, FadeInSlide, PulseDot, SpringTouchable } from '../../src/components/Motion';

export default function ShipperProfileScreen() {
  const router = useRouter();
  const { colors, isDark, toggleDarkMode } = useTheme();
  const { user, refreshProfile, logout } = useAuth();
  const [uploadingAvatar, setUploadingAvatar] = useState(false);

  const [reviewsVisible, setReviewsVisible] = useState(false);
  const [reviews, setReviews] = useState([]);
  const [ratingAvg, setRatingAvg] = useState(5.0);
  const [todayEarning, setTodayEarning] = useState(0);
  const [activeCount, setActiveCount] = useState(0);
  const [unreadNotifs, setUnreadNotifs] = useState(0);
  const [isOnline, setIsOnline] = useState(true);
  const [togglingStatus, setTogglingStatus] = useState(false);

  const [notifVisible, setNotifVisible] = useState(false);
  const [notifs, setNotifs] = useState([]);

  const loadDriverSummary = useCallback(async () => {
    try {
      const [dashRes, revRes] = await Promise.all([
        shipperApi.getDashboard().catch(() => null),
        shipperApi.getReviews().catch(() => null),
      ]);
      const d = dashRes?.data || dashRes;
      if (d) {
        const ws = d?.shipper?.work_status || d?.work_status;
        if (ws) setIsOnline(ws !== 'offline');
        setTodayEarning(Number(d?.today_earning || 0));
        setActiveCount(Number(d?.active_orders?.length || 0));
        setUnreadNotifs(Number(d?.unread_notifications || 0));
      }
      if (revRes) {
        setRatingAvg(Number(revRes?.rating_avg || 5));
        setReviews(revRes?.data || []);
      }
    } catch {
      // Giữ giá trị mặc định nếu mạng chậm
    }
  }, []);

  useEffect(() => {
    loadDriverSummary();
  }, [loadDriverSummary]);

  const handleToggleOnline = async (nextVal) => {
    triggerLightHaptic();
    setIsOnline(nextVal);
    setTogglingStatus(true);
    try {
      await shipperApi.toggleWorkStatus({ work_status: nextVal ? 'idle' : 'offline' });
      triggerSuccessHaptic();
    } catch (err) {
      setIsOnline(!nextVal);
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái làm việc.');
    } finally {
      setTogglingStatus(false);
    }
  };

  const handlePickAvatar = async () => {
    const perm = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) {
      Alert.alert('Cần quyền truy cập', 'Vui lòng cấp quyền thư viện ảnh để đổi ảnh đại diện.');
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.75,
    });
    if (result.canceled || !result.assets?.[0]) return;
    const asset = result.assets[0];
    const uri = asset.uri;
    const ext = uri.split('.').pop()?.toLowerCase() || 'jpg';
    const formData = new FormData();
    formData.append('avatar', {
      uri,
      name: `avatar_${Date.now()}.${ext}`,
      type: asset.mimeType || `image/${ext === 'jpg' ? 'jpeg' : ext}`,
    });
    setUploadingAvatar(true);
    try {
      await authApi.uploadAvatar(formData);
      await refreshProfile();
      Alert.alert('Thành công', 'Đã cập nhật ảnh đại diện.');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể tải ảnh lên.');
    } finally {
      setUploadingAvatar(false);
    }
  };

  const openReviews = async () => {
    setReviewsVisible(true);
    try {
      const res = await shipperApi.getReviews();
      setRatingAvg(Number(res?.rating_avg || 5));
      setReviews(res?.data || []);
    } catch {
      setReviews([]);
    }
  };

  const openNotifications = async () => {
    setNotifVisible(true);
    try {
      const res = await shipperApi.getNotifications(true);
      setNotifs(res?.data || []);
    } catch {
      setNotifs([]);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <ScrollView contentContainerStyle={styles.container} showsVerticalScrollIndicator={false}>
        <FadeInSlide delay={20}>
          <LinearGradient
            colors={isDark ? ['#064E3B', '#022C22'] : ['#065F46', '#059669']}
            start={{ x: 0, y: 0 }}
            end={{ x: 1, y: 1 }}
            style={styles.hero}
          >
            <View style={styles.heroTop}>
              <TouchableOpacity style={styles.avatar} onPress={handlePickAvatar} disabled={uploadingAvatar}>
                {uploadingAvatar ? (
                  <ActivityIndicator color="#FFFFFF" />
                ) : user?.avatar_url ? (
                  <Image source={{ uri: user.avatar_url }} style={styles.avatarImg} contentFit="cover" cachePolicy="memory-disk" />
                ) : (
                  <Ionicons name="bicycle" size={30} color="#FFFFFF" />
                )}
                <View style={styles.camBadge}>
                  <Ionicons name="camera" size={11} color="#065F46" />
                </View>
              </TouchableOpacity>
              <View style={{ flex: 1 }}>
                <Text style={styles.name}>{user?.name || 'Shipper'}</Text>
                <Text style={styles.meta}>{user?.phone || user?.email}</Text>
                <View style={styles.badgeRow}>
                  <View style={styles.roleBadge}>
                    <Text style={styles.roleText}>TÀI XẾ ĐỐI TÁC</Text>
                  </View>
                  <View style={styles.ratingBadge}>
                    <Ionicons name="star" size={11} color="#FDE68A" />
                    <Text style={styles.ratingBadgeText}>{ratingAvg.toFixed(1)}</Text>
                  </View>
                </View>
              </View>
            </View>

            {/* Thanh trạng thái trực tuyến */}
            <View style={styles.shiftBar}>
              <View style={styles.shiftLeft}>
                <PulseDot color={isOnline ? '#34D399' : '#9CA3AF'} size={8} />
                <Text style={styles.shiftText}>
                  {isOnline ? 'Đang trực tuyến · Sẵn sàng nhận đơn' : 'Đang tạm nghỉ nhận đơn'}
                </Text>
              </View>
              <Switch
                value={isOnline}
                onValueChange={handleToggleOnline}
                disabled={togglingStatus}
                trackColor={{ false: 'rgba(255,255,255,0.25)', true: '#34D399' }}
                thumbColor="#FFFFFF"
              />
            </View>

            {/* 3 KPI trực quan */}
            <View style={styles.kpiRow}>
              <View style={styles.kpiTile}>
                <Text style={styles.kpiLabel}>Đang giao</Text>
                <CountUpNumber value={activeCount} style={styles.kpiVal} />
              </View>
              <View style={styles.kpiTile}>
                <Text style={styles.kpiLabel}>Thu nhập hôm nay</Text>
                <CountUpNumber
                  value={todayEarning}
                  formatter={(v) => formatVND(v)}
                  style={styles.kpiVal}
                />
              </View>
              <View style={styles.kpiTile}>
                <Text style={styles.kpiLabel}>Đánh giá</Text>
                <Text style={styles.kpiVal}>★ {ratingAvg.toFixed(1)}</Text>
              </View>
            </View>
          </LinearGradient>
        </FadeInSlide>

        {/* Lối tắt điều phối nhanh */}
        <FadeInSlide delay={55}>
          <View style={styles.shortcutRow}>
            <SpringTouchable
              containerStyle={{ flex: 1 }}
              style={[styles.shortcutBtn, { backgroundColor: colors.surface, borderColor: colors.border }]}
              onPress={() => {
                triggerLightHaptic();
                router.push('/shipper');
              }}
              scaleTo={0.95}
            >
              <Ionicons name="flash-outline" size={20} color="#D97706" />
              <Text style={[styles.shortcutLabel, { color: colors.text }]}>Chờ nhận</Text>
            </SpringTouchable>
            <SpringTouchable
              containerStyle={{ flex: 1 }}
              style={[styles.shortcutBtn, { backgroundColor: colors.surface, borderColor: colors.border }]}
              onPress={() => {
                triggerLightHaptic();
                router.push('/shipper/active');
              }}
              scaleTo={0.95}
            >
              <Ionicons name="bicycle-outline" size={20} color="#059669" />
              <Text style={[styles.shortcutLabel, { color: colors.text }]}>Đang giao</Text>
            </SpringTouchable>
            <SpringTouchable
              containerStyle={{ flex: 1 }}
              style={[styles.shortcutBtn, { backgroundColor: colors.surface, borderColor: colors.border }]}
              onPress={() => {
                triggerLightHaptic();
                router.push('/shipper/history');
              }}
              scaleTo={0.95}
            >
              <Ionicons name="wallet-outline" size={20} color="#0284C7" />
              <Text style={[styles.shortcutLabel, { color: colors.text }]}>Thu nhập</Text>
            </SpringTouchable>
          </View>
        </FadeInSlide>

        <FadeInSlide delay={90}>
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <TouchableOpacity style={[styles.row, { borderBottomColor: colors.border }]} onPress={() => { triggerLightHaptic(); openReviews(); }}>
              <View style={styles.rowLeft}>
                <Ionicons name="star-outline" size={20} color="#F59E0B" />
                <Text style={[styles.rowText, { color: colors.text }]}>Đánh giá từ khách hàng</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color={colors.textMuted} />
            </TouchableOpacity>
            <TouchableOpacity style={[styles.row, { borderBottomColor: colors.border }]} onPress={() => { triggerLightHaptic(); openNotifications(); }}>
              <View style={styles.rowLeft}>
                <Ionicons name="notifications-outline" size={20} color="#D97706" />
                <Text style={[styles.rowText, { color: colors.text }]}>Thông báo điều phối</Text>
                {unreadNotifs > 0 ? (
                  <View style={styles.notifPill}>
                    <Text style={styles.notifPillText}>{unreadNotifs}</Text>
                  </View>
                ) : null}
              </View>
              <Ionicons name="chevron-forward" size={18} color={colors.textMuted} />
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.row, { borderBottomColor: colors.border }]}
              onPress={() => { triggerLightHaptic(); router.push('/change-password'); }}
            >
              <View style={styles.rowLeft}>
                <Ionicons name="key-outline" size={20} color="#059669" />
                <Text style={[styles.rowText, { color: colors.text }]}>Đổi mật khẩu</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color={colors.textMuted} />
            </TouchableOpacity>
            <TouchableOpacity
              style={[styles.row, { borderBottomWidth: 0 }]}
              onPress={() => { triggerLightHaptic(); toggleDarkMode(); }}
            >
              <View style={styles.rowLeft}>
                <Ionicons name={isDark ? 'sunny-outline' : 'moon-outline'} size={20} color="#D97706" />
                <Text style={[styles.rowText, { color: colors.text }]}>
                  {isDark ? 'Chế độ Sáng' : 'Chế độ Tối (Dark Mode)'}
                </Text>
              </View>
              <Ionicons name="swap-horizontal" size={18} color={colors.textMuted} />
            </TouchableOpacity>
          </View>
        </FadeInSlide>

        <SpringTouchable style={styles.logoutBtn} onPress={logout} scaleTo={0.97}>
          <Ionicons name="log-out-outline" size={18} color="#E11D48" />
          <Text style={styles.logoutText}>Đăng Xuất</Text>
        </SpringTouchable>
      </ScrollView>

      {/* Modal Đánh giá Shipper */}
      <Modal visible={reviewsVisible} transparent animationType="fade" onRequestClose={() => setReviewsVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={[styles.modalCard, { backgroundColor: colors.surface }]}>
            <Text style={[styles.modalTitle, { color: colors.text }]}>
              Đánh giá của bạn (★ {ratingAvg.toFixed(1)})
            </Text>
            <ScrollView style={{ maxHeight: 260, marginTop: 10 }}>
              {reviews.length === 0 ? (
                <Text style={[styles.empty, { color: colors.textMuted }]}>
                  Chưa có đánh giá nào từ khách hàng.
                </Text>
              ) : (
                reviews.map((r) => (
                  <View key={r.id} style={[styles.modalRow, { borderBottomColor: colors.border }]}>
                    <Text style={[styles.modalRowTitle, { color: colors.text }]}>
                      {r.user?.name || 'Khách hàng'} • {r.rating} ★
                    </Text>
                    {r.comment ? (
                      <Text style={[styles.modalRowSub, { color: colors.textMuted }]}>{r.comment}</Text>
                    ) : null}
                  </View>
                ))
              )}
            </ScrollView>
            <TouchableOpacity
              style={[styles.closeBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
              onPress={() => setReviewsVisible(false)}
            >
              <Text style={[styles.closeText, { color: colors.text }]}>Đóng</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* Modal Thông báo điều phối */}
      <Modal visible={notifVisible} transparent animationType="fade" onRequestClose={() => setNotifVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={[styles.modalCard, { backgroundColor: colors.surface }]}>
            <Text style={[styles.modalTitle, { color: colors.text }]}>Thông báo điều phối</Text>
            <ScrollView style={{ maxHeight: 260, marginTop: 10 }}>
              {notifs.length === 0 ? (
                <Text style={[styles.empty, { color: colors.textMuted }]}>Chưa có thông báo mới.</Text>
              ) : (
                notifs.map((n) => (
                  <View key={n.id} style={[styles.modalRow, { borderBottomColor: colors.border }]}>
                    <Text style={[styles.modalRowTitle, { color: colors.text }]}>{n.title}</Text>
                    <Text style={[styles.modalRowSub, { color: colors.textMuted }]}>{n.body}</Text>
                    <Text style={styles.modalTime}>{formatDate(n.created_at)}</Text>
                  </View>
                ))
              )}
            </ScrollView>
            <TouchableOpacity
              style={[styles.closeBtn, { backgroundColor: isDark ? '#292524' : '#F5F5F4' }]}
              onPress={() => setNotifVisible(false)}
            >
              <Text style={[styles.closeText, { color: colors.text }]}>Đóng</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  container: { padding: 16, gap: 14 },
  hero: {
    borderRadius: 22,
    padding: 18,
    gap: 14,
    shadowColor: '#064E3B',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.22,
    shadowRadius: 14,
    elevation: 6,
  },
  heroTop: { flexDirection: 'row', alignItems: 'center', gap: 14 },
  avatar: {
    width: 64,
    height: 64,
    borderRadius: 22,
    backgroundColor: 'rgba(255,255,255,0.18)',
    borderWidth: 2,
    borderColor: 'rgba(255,255,255,0.4)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarImg: { width: 60, height: 60, borderRadius: 20 },
  camBadge: {
    position: 'absolute',
    right: -3,
    bottom: -3,
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: '#FFFFFF',
    alignItems: 'center',
    justifyContent: 'center',
  },
  name: { fontSize: 18, fontWeight: '800', color: '#FFFFFF' },
  meta: { fontSize: 12, color: '#D1FAE5', marginTop: 2 },
  badgeRow: { flexDirection: 'row', alignItems: 'center', gap: 8, marginTop: 6 },
  roleBadge: {
    backgroundColor: 'rgba(255,255,255,0.2)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  roleText: { fontSize: 10, fontWeight: '800', color: '#FFFFFF' },
  ratingBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(0,0,0,0.22)',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  ratingBadgeText: { fontSize: 11, fontWeight: '800', color: '#FDE68A' },
  shiftBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderRadius: 14,
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  shiftLeft: { flexDirection: 'row', alignItems: 'center', gap: 8, flex: 1 },
  shiftText: { fontSize: 12, fontWeight: '700', color: '#FFFFFF' },
  kpiRow: { flexDirection: 'row', gap: 8 },
  kpiTile: {
    flex: 1,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderRadius: 14,
    padding: 10,
    alignItems: 'center',
  },
  kpiLabel: { fontSize: 10, color: '#D1FAE5', fontWeight: '600' },
  kpiVal: { fontSize: 14, color: '#FFFFFF', fontWeight: '800', marginTop: 3 },
  shortcutRow: { flexDirection: 'row', gap: 10 },
  shortcutBtn: {
    borderRadius: 16,
    borderWidth: 1,
    paddingVertical: 12,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 5,
  },
  shortcutLabel: { fontSize: 12, fontWeight: '700' },
  notifPill: {
    backgroundColor: '#EF4444',
    borderRadius: 10,
    paddingHorizontal: 6,
    paddingVertical: 1,
  },
  notifPillText: { color: '#FFFFFF', fontSize: 10, fontWeight: '800' },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    paddingHorizontal: 16,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
  },
  rowLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  rowText: { fontSize: 14, fontWeight: '600', color: '#1C1917' },
  logoutBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    backgroundColor: '#FFF1F2',
    borderWidth: 1,
    borderColor: '#FECDD3',
    borderRadius: 14,
    paddingVertical: 14,
  },
  logoutText: { color: '#E11D48', fontWeight: '800', fontSize: 14 },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 16, fontWeight: '800', color: '#1C1917' },
  empty: { fontSize: 13, color: '#78716C', fontStyle: 'italic', paddingVertical: 12 },
  modalRow: { paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: '#F5F5F4' },
  modalRowTitle: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  modalRowSub: { fontSize: 12, color: '#44403C', marginTop: 2 },
  modalTime: { fontSize: 10, color: '#A8A29E', marginTop: 3 },
  closeBtn: {
    marginTop: 12,
    backgroundColor: '#F5F5F4',
    paddingVertical: 11,
    borderRadius: 12,
    alignItems: 'center',
  },
  closeText: { fontSize: 13, fontWeight: '700', color: '#57534E' },
});
