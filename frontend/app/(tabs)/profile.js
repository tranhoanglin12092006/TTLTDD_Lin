import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import * as ImagePicker from 'expo-image-picker';
import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import { authApi } from '../../src/api/auth.api';
import { useAuth } from '../../src/context/AuthContext';
import { CountUpNumber, FadeInSlide, SpringTouchable, ZoomInView } from '../../src/components/Motion';
import { triggerLightHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';

const BRAND_LOGO = require('../../assets/brand_logo.jpg');

export default function ProfileScreen() {
  const router = useRouter();
  const { user, isAuthenticated, refreshProfile, logout } = useAuth();
  const { colors, isDark, toggleDarkMode } = useTheme();

  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [address, setAddress] = useState(user?.address || '');
  const [saving, setSaving] = useState(false);
  const [uploadingAvatar, setUploadingAvatar] = useState(false);

  useEffect(() => {
    if (user) {
      setName(user.name || '');
      setPhone(user.phone || '');
      setAddress(user.address || '');
    }
  }, [user]);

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
      const res = await authApi.uploadAvatar(formData);
      await refreshProfile();
      Alert.alert('Thành công', res?.message || 'Đã cập nhật ảnh đại diện.');
    } catch (err) {
      Alert.alert('Upload thất bại', err?.message || 'Không thể tải ảnh lên máy chủ.');
    } finally {
      setUploadingAvatar(false);
    }
  };

  const handleSaveProfile = async () => {
    if (!name.trim()) {
      Alert.alert('Thiếu thông tin', 'Họ tên không được để trống.');
      return;
    }
    setSaving(true);
    try {
      const res = await authApi.updateProfile({
        name: name.trim(),
        phone: phone.trim(),
        address: address.trim(),
      });
      await refreshProfile();
      Alert.alert('Thành công', res?.message || 'Cập nhật hồ sơ thành công.');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật hồ sơ.');
    } finally {
      setSaving(false);
    }
  };

  if (!isAuthenticated) {
    return (
      <SafeAreaView style={styles.safe} edges={['top']}>
        <View style={styles.center}>
          <ZoomInView>
            <View style={{
              width: 96,
              height: 96,
              borderRadius: 32,
              backgroundColor: '#FFFFFF',
              alignItems: 'center',
              justifyContent: 'center',
              borderWidth: 2,
              borderColor: '#FDE68A',
              overflow: 'hidden',
            }}>
              <Image source={BRAND_LOGO} style={{ width: 84, height: 84 }} contentFit="contain" />
            </View>
          </ZoomInView>
          <Text style={styles.guestTitle}>Chào mừng đến Brew Atelier</Text>
          <Text style={styles.guestSub}>Đăng nhập để xem hạng thành viên, tích điểm và quản lý hồ sơ.</Text>
          <SpringTouchable style={styles.primaryBtn} onPress={() => router.push('/(auth)/login')} scaleTo={0.96}>
            <Text style={styles.primaryBtnText}>Đăng Nhập / Đăng Ký</Text>
          </SpringTouchable>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled">
          <FadeInSlide delay={20}>
          <View style={styles.profileHeader}>
            <TouchableOpacity style={styles.avatar} onPress={handlePickAvatar} disabled={uploadingAvatar}>
              {uploadingAvatar ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : user?.avatar_url ? (
                <Image source={{ uri: user.avatar_url }} style={styles.avatarImg} contentFit="cover" />
              ) : (
                <Ionicons name="person" size={34} color="#FFFFFF" />
              )}
              <View style={styles.camBadge}>
                <Ionicons name="camera" size={12} color="#163A24" />
              </View>
            </TouchableOpacity>
            <Text style={[styles.userName, { color: colors.text }]}>{user?.name}</Text>
            <Text style={[styles.userEmail, { color: colors.textMuted }]}>{user?.email}</Text>
            <View style={styles.tierPill}>
              <Text style={styles.tierPillText}>
                Thành viên {(user?.loyalty_tier || 'Đồng').toUpperCase()} ★
              </Text>
            </View>
          </View>

          {(() => {
            const pts = Number(user?.loyalty_points || 0);
            const nextGoal = pts < 200 ? 200 : pts < 500 ? 500 : 1000;
            const nextName = pts < 200 ? 'Bạc' : pts < 500 ? 'Vàng' : 'Kim Cương';
            const pct = Math.min(100, Math.round((pts / nextGoal) * 100));
            return (
              <LinearGradient colors={['#102A1A', '#163A24', '#1F4B30']} style={[styles.loyaltyCard, { flexDirection: 'column', alignItems: 'stretch', gap: 12 }]}>
                <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
                  <View style={styles.loyaltyLeft}>
                    <View style={styles.giftBox}>
                      <Ionicons name="gift" size={24} color="#FDE68A" />
                    </View>
                    <View>
                      <Text style={styles.loyaltyLabel}>Điểm thưởng tích lũy</Text>
                      <CountUpNumber
                        value={pts}
                        formatter={(v) => `${Math.round(v)} điểm`}
                        style={styles.loyaltyPoints}
                      />
                    </View>
                  </View>
                  <SpringTouchable
                    style={styles.redeemBtn}
                    onPress={() => {
                      triggerLightHaptic();
                      router.push('/vouchers');
                    }}
                    scaleTo={0.95}
                  >
                    <Text style={styles.redeemBtnText}>Đổi quà →</Text>
                  </SpringTouchable>
                </View>
                <View>
                  <View style={{ height: 6, borderRadius: 3, backgroundColor: 'rgba(255,255,255,0.18)', overflow: 'hidden' }}>
                    <View style={{ width: `${pct}%`, height: '100%', backgroundColor: '#E6C67A', borderRadius: 3 }} />
                  </View>
                  <Text style={{ fontSize: 11, color: '#D8E6DD', marginTop: 5 }}>
                    {pts >= 1000
                      ? 'Bạn đã đạt hạng thành viên cao nhất!'
                      : `Còn ${nextGoal - pts} điểm nữa để thăng hạng ${nextName}`}
                  </Text>
                </View>
              </LinearGradient>
            );
          })()}

          {/* Lối tắt nhanh 4 tiện ích */}
          <View style={{ flexDirection: 'row', gap: 8, marginTop: 12 }}>
            {[
              { label: 'Đơn hàng', icon: 'receipt-outline', route: '/(tabs)/orders', color: '#D97706' },
              { label: 'Yêu thích', icon: 'heart-outline', route: '/favorites', color: '#E11D48' },
              { label: 'Voucher', icon: 'pricetag-outline', route: '/vouchers', color: '#059669' },
              { label: 'Trợ lý AI', icon: 'chatbubbles-outline', route: '/support-chat', color: '#163A24' },
            ].map((q) => (
              <SpringTouchable
                key={q.label}
                containerStyle={{ flex: 1 }}
                style={{
                  backgroundColor: colors.surface,
                  borderRadius: 16,
                  paddingVertical: 12,
                  alignItems: 'center',
                  borderWidth: 1,
                  borderColor: colors.border,
                  gap: 5,
                }}
                onPress={() => {
                  triggerLightHaptic();
                  router.push(q.route);
                }}
                scaleTo={0.94}
              >
                <Ionicons name={q.icon} size={20} color={q.color} />
                <Text style={{ fontSize: 11, fontWeight: '700', color: colors.text }}>{q.label}</Text>
              </SpringTouchable>
            ))}
          </View>
          </FadeInSlide>

          <FadeInSlide delay={60}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Thông tin cá nhân</Text>
            <Text style={styles.label}>Họ và tên</Text>
            <TextInput style={styles.input} value={name} onChangeText={setName} />

            <Text style={styles.label}>Số điện thoại</Text>
            <TextInput
              style={styles.input}
              value={phone}
              onChangeText={setPhone}
              keyboardType="phone-pad"
            />

            <Text style={styles.label}>Địa chỉ giao hàng mặc định</Text>
            <TextInput style={styles.input} value={address} onChangeText={setAddress} />

            <SpringTouchable
              style={[styles.primaryBtn, { marginTop: 18 }, saving && { opacity: 0.65 }]}
              onPress={handleSaveProfile}
              disabled={saving}
              scaleTo={0.97}
            >
              {saving ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <Text style={styles.primaryBtnText}>Lưu Thay Đổi</Text>
              )}
            </SpringTouchable>
          </View>
          </FadeInSlide>

          <FadeInSlide delay={100}>
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>Tiện ích của tôi</Text>
            <TouchableOpacity style={styles.menuRow} onPress={() => router.push('/addresses')}>
              <View style={styles.menuLeft}>
                <Ionicons name="location-outline" size={20} color="#D97706" />
                <Text style={styles.menuText}>Sổ địa chỉ giao hàng</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
            </TouchableOpacity>
            <TouchableOpacity style={styles.menuRow} onPress={() => router.push('/favorites')}>
              <View style={styles.menuLeft}>
                <Ionicons name="heart-outline" size={20} color="#DC2626" />
                <Text style={styles.menuText}>Món yêu thích</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.menuRow}
              onPress={() => router.push('/vouchers')}
            >
              <View style={styles.menuLeft}>
                <Ionicons name="pricetag-outline" size={20} color="#15803D" />
                <Text style={styles.menuText}>Kho mã giảm giá</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
            </TouchableOpacity>
            <TouchableOpacity style={styles.menuRow} onPress={() => router.push('/notifications')}>
              <View style={styles.menuLeft}>
                <Ionicons name="notifications-outline" size={20} color="#D97706" />
                <Text style={styles.menuText}>Thông báo</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
            </TouchableOpacity>
            <View style={[styles.menuRow, { justifyContent: 'space-between' }]}>
              <View style={styles.menuLeft}>
                <Ionicons name={isDark ? 'moon' : 'sunny-outline'} size={20} color={colors.primary} />
                <Text style={styles.menuText}>Chế độ tối (Dark Mode)</Text>
              </View>
              <Switch
                value={isDark}
                onValueChange={toggleDarkMode}
                trackColor={{ false: '#D6D3D1', true: '#C68B59' }}
                thumbColor={isDark ? '#FFF8F0' : '#FFFFFF'}
              />
            </View>
            <TouchableOpacity
              style={[styles.menuRow, { borderBottomWidth: 0 }]}
              onPress={() => router.push('/change-password')}
            >
              <View style={styles.menuLeft}>
                <Ionicons name="key-outline" size={20} color="#0284C7" />
                <Text style={styles.menuText}>Đổi mật khẩu</Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color="#A8A29E" />
            </TouchableOpacity>
          </View>
          </FadeInSlide>

          <SpringTouchable style={styles.logoutBtn} onPress={logout} scaleTo={0.97}>
            <Ionicons name="log-out-outline" size={18} color="#E11D48" />
            <Text style={styles.logoutText}>Đăng Xuất</Text>
          </SpringTouchable>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FAF3EB' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  guestTitle: { fontSize: 20, fontWeight: '800', color: '#1F1612', marginTop: 12 },
  guestSub: { fontSize: 13, color: '#65564D', textAlign: 'center', marginTop: 6, marginBottom: 20 },
  scroll: { padding: 16, gap: 14 },
  profileHeader: {
    alignItems: 'center',
    paddingVertical: 10,
  },
  avatar: {
    width: 74,
    height: 74,
    borderRadius: 37,
    backgroundColor: '#163A24',
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
    marginBottom: 10,
  },
  avatarImg: {
    width: 74,
    height: 74,
    borderRadius: 37,
  },
  camBadge: {
    position: 'absolute',
    bottom: 0,
    right: 0,
    width: 24,
    height: 24,
    borderRadius: 12,
    backgroundColor: '#FFF8F0',
    borderWidth: 1.5,
    borderColor: '#163A24',
    alignItems: 'center',
    justifyContent: 'center',
  },
  userName: { fontSize: 18, fontWeight: '800', color: '#1F1612' },
  userEmail: { fontSize: 12, color: '#65564D', marginTop: 2 },
  tierPill: {
    marginTop: 8,
    backgroundColor: '#F3DFB8',
    paddingHorizontal: 12,
    paddingVertical: 4,
    borderRadius: 12,
  },
  tierPillText: { fontSize: 11, fontWeight: '800', color: '#6F4E37' },
  loyaltyCard: {
    backgroundColor: '#163A24',
    borderRadius: 20,
    padding: 16,
    marginTop: 10,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  loyaltyLeft: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  giftBox: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.12)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  loyaltyLabel: { fontSize: 12, color: '#D8E6DD', fontWeight: '600' },
  loyaltyPoints: { fontSize: 20, color: '#FFFFFF', fontWeight: '800', marginTop: 1 },
  redeemBtn: {
    backgroundColor: '#FFF8F0',
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: 18,
  },
  redeemBtnText: { fontSize: 12, fontWeight: '800', color: '#163A24' },
  loyaltyRow: { flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 8 },
  tierBadge: {
    backgroundColor: '#163A24',
    color: '#FFFFFF',
    fontSize: 10,
    fontWeight: '800',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  pointsText: { fontSize: 12, fontWeight: '700', color: '#FDE68A' },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 20,
    padding: 18,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  sectionTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 6 },
  menuRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#F5F5F4',
  },
  menuLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  menuText: { fontSize: 14, fontWeight: '600', color: '#1C1917' },
  label: { fontSize: 12, fontWeight: '700', color: '#57534E', marginTop: 10, marginBottom: 6 },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
  },
  primaryBtn: {
    backgroundColor: '#D97706',
    borderRadius: 14,
    paddingVertical: 13,
    paddingHorizontal: 22,
    alignItems: 'center',
  },
  primaryBtnText: { color: '#FFFFFF', fontWeight: '800', fontSize: 14 },
  logoutBtn: {
    backgroundColor: '#FFE4E6',
    borderRadius: 14,
    paddingVertical: 14,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  logoutText: { color: '#E11D48', fontWeight: '800', fontSize: 14 },
});
