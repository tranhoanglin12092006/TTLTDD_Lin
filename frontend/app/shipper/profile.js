import React, { useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import { authApi } from '../../src/api/auth.api';
import { shipperApi } from '../../src/api/shipper.api';
import { useAuth } from '../../src/context/AuthContext';
import { formatDate } from '../../src/utils/format';
import { useTheme } from '../../src/theme';
import { FadeInSlide, SpringTouchable } from '../../src/components/Motion';

export default function ShipperProfileScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const { user, refreshProfile, logout } = useAuth();
  const [uploadingAvatar, setUploadingAvatar] = useState(false);

  const [reviewsVisible, setReviewsVisible] = useState(false);
  const [reviews, setReviews] = useState([]);
  const [ratingAvg, setRatingAvg] = useState(5.0);

  const [notifVisible, setNotifVisible] = useState(false);
  const [notifs, setNotifs] = useState([]);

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
      <View style={styles.container}>
        <FadeInSlide delay={20}>
        <View style={styles.hero}>
          <TouchableOpacity style={styles.avatar} onPress={handlePickAvatar} disabled={uploadingAvatar}>
            {uploadingAvatar ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : user?.avatar_url ? (
              <Image source={{ uri: user.avatar_url }} style={styles.avatarImg} contentFit="cover" />
            ) : (
              <Ionicons name="bicycle" size={32} color="#FFFFFF" />
            )}
          </TouchableOpacity>
          <View style={{ flex: 1 }}>
            <Text style={styles.name}>{user?.name || 'Shipper'}</Text>
            <Text style={styles.meta}>{user?.phone || user?.email}</Text>
            <View style={styles.roleBadge}>
              <Text style={styles.roleText}>TÀI XẾ GIAO HÀNG</Text>
            </View>
          </View>
        </View>
        </FadeInSlide>

        <FadeInSlide delay={70}>
        <View style={styles.card}>
          <TouchableOpacity style={styles.row} onPress={openReviews}>
            <View style={styles.rowLeft}>
              <Ionicons name="star-outline" size={20} color="#F59E0B" />
              <Text style={styles.rowText}>Đánh giá từ khách hàng</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
          </TouchableOpacity>
          <TouchableOpacity style={styles.row} onPress={openNotifications}>
            <View style={styles.rowLeft}>
              <Ionicons name="notifications-outline" size={20} color="#D97706" />
              <Text style={styles.rowText}>Thông báo điều phối</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
          </TouchableOpacity>
          <TouchableOpacity
            style={[styles.row, { borderBottomWidth: 0 }]}
            onPress={() => router.push('/change-password')}
          >
            <View style={styles.rowLeft}>
              <Ionicons name="key-outline" size={20} color="#059669" />
              <Text style={styles.rowText}>Đổi mật khẩu</Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
          </TouchableOpacity>
        </View>
        </FadeInSlide>

        <SpringTouchable style={styles.logoutBtn} onPress={logout} scaleTo={0.97}>
          <Ionicons name="log-out-outline" size={18} color="#E11D48" />
          <Text style={styles.logoutText}>Đăng Xuất</Text>
        </SpringTouchable>
      </View>

      {/* Modal Đánh giá Shipper */}
      <Modal visible={reviewsVisible} transparent animationType="fade" onRequestClose={() => setReviewsVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Đánh giá của bạn (★ {ratingAvg.toFixed(1)})</Text>
            <ScrollView style={{ maxHeight: 260, marginTop: 10 }}>
              {reviews.length === 0 ? (
                <Text style={styles.empty}>Chưa có đánh giá nào từ khách hàng.</Text>
              ) : (
                reviews.map((r) => (
                  <View key={r.id} style={styles.modalRow}>
                    <Text style={styles.modalRowTitle}>
                      {r.user?.name || 'Khách hàng'} • {r.rating} ★
                    </Text>
                    {r.comment ? <Text style={styles.modalRowSub}>{r.comment}</Text> : null}
                  </View>
                ))
              )}
            </ScrollView>
            <TouchableOpacity style={styles.closeBtn} onPress={() => setReviewsVisible(false)}>
              <Text style={styles.closeText}>Đóng</Text>
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* Modal Thông báo điều phối */}
      <Modal visible={notifVisible} transparent animationType="fade" onRequestClose={() => setNotifVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Thông báo điều phối</Text>
            <ScrollView style={{ maxHeight: 260, marginTop: 10 }}>
              {notifs.length === 0 ? (
                <Text style={styles.empty}>Chưa có thông báo mới.</Text>
              ) : (
                notifs.map((n) => (
                  <View key={n.id} style={styles.modalRow}>
                    <Text style={styles.modalRowTitle}>{n.title}</Text>
                    <Text style={styles.modalRowSub}>{n.body}</Text>
                    <Text style={styles.modalTime}>{formatDate(n.created_at)}</Text>
                  </View>
                ))
              )}
            </ScrollView>
            <TouchableOpacity style={styles.closeBtn} onPress={() => setNotifVisible(false)}>
              <Text style={styles.closeText}>Đóng</Text>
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
    backgroundColor: '#1C1917',
    borderRadius: 20,
    padding: 18,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 14,
  },
  avatar: {
    width: 64,
    height: 64,
    borderRadius: 22,
    backgroundColor: '#059669',
    alignItems: 'center',
    justifyContent: 'center',
    overflow: 'hidden',
  },
  avatarImg: { width: 64, height: 64 },
  name: { fontSize: 17, fontWeight: '800', color: '#FFFFFF' },
  meta: { fontSize: 12, color: '#A8A29E', marginTop: 2 },
  roleBadge: {
    alignSelf: 'flex-start',
    backgroundColor: '#059669',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
    marginTop: 6,
  },
  roleText: { fontSize: 10, fontWeight: '800', color: '#FFFFFF' },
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
