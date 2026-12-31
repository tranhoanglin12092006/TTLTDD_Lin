import React, { useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Link, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import * as WebBrowser from 'expo-web-browser';
import * as Linking from 'expo-linking';
import { authApi } from '../../src/api/auth.api';
import { useAuth, getHomeRouteByRole } from '../../src/context/AuthContext';
import { FadeInSlide, SpringTouchable, ZoomInView } from '../../src/components/Motion';

WebBrowser.maybeCompleteAuthSession();

const BRAND_LOGO = require('../../assets/brand_logo.jpg');
const API_BASE = (process.env.EXPO_PUBLIC_API_URL || '').replace(/\/$/, '');

export default function LoginScreen() {
  const router = useRouter();
  const { login, loginWithToken } = useAuth();
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [focusedField, setFocusedField] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});
  const [loading, setLoading] = useState(false);

  const [forgotVisible, setForgotVisible] = useState(false);
  const [forgotEmail, setForgotEmail] = useState('');
  const [sendingForgot, setSendingForgot] = useState(false);

  const handleGooglePress = async () => {
    if (!API_BASE) {
      Alert.alert('Lỗi cấu hình', 'Thiếu EXPO_PUBLIC_API_URL.');
      return;
    }
    setLoading(true);
    try {
      const appRedirect = Linking.createURL('auth-callback');
      const authUrl = `${API_BASE}/auth/google/redirect?app_redirect=${encodeURIComponent(appRedirect)}`;
      const result = await WebBrowser.openAuthSessionAsync(authUrl, appRedirect);

      if (result.type === 'success' && result.url) {
        const parsed = Linking.parse(result.url);
        const tokenParam = parsed?.queryParams?.token;
        const errParam = parsed?.queryParams?.error;
        if (errParam) {
          Alert.alert('Đăng nhập Google thất bại', String(errParam));
          return;
        }
        if (tokenParam) {
          const loggedUser = await loginWithToken(String(tokenParam));
          router.replace(getHomeRouteByRole(loggedUser?.role));
        }
      }
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể đăng nhập bằng Google.');
    } finally {
      setLoading(false);
    }
  };

  const handleLogin = async () => {
    setFieldErrors({});
    if (!identifier.trim() || !password) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập email/SĐT và mật khẩu.');
      return;
    }

    setLoading(true);
    try {
      const res = await login({ identifier: identifier.trim(), password });
      router.replace(getHomeRouteByRole(res?.user?.role));
    } catch (err) {
      if (err?.fieldErrors && Object.keys(err.fieldErrors).length > 0) {
        setFieldErrors(err.fieldErrors);
      }
      Alert.alert('Đăng nhập thất bại', err?.message || 'Vui lòng kiểm tra lại tài khoản.');
    } finally {
      setLoading(false);
    }
  };

  const fillDemoAccount = (email, pwd) => {
    setIdentifier(email);
    setPassword(pwd);
  };

  const handleForgotPassword = async () => {
    if (!forgotEmail.trim()) {
      Alert.alert('Thiếu email', 'Vui lòng nhập email đã đăng ký.');
      return;
    }
    setSendingForgot(true);
    try {
      const res = await authApi.forgotPassword({ email: forgotEmail.trim() });
      const codeMsg = res?.demo_reset_code ? `\nMã xác nhận: ${res.demo_reset_code}` : '';
      setForgotVisible(false);
      setForgotEmail('');
      Alert.alert('Đã gửi yêu cầu', `${res?.message || 'Vui lòng kiểm tra email.'}${codeMsg}`);
    } catch (err) {
      Alert.alert('Không hợp lệ', err?.message || 'Email không tồn tại trong hệ thống.');
    } finally {
      setSendingForgot(false);
    }
  };

  return (
    <SafeAreaView style={styles.safe}>
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView contentContainerStyle={styles.container} keyboardShouldPersistTaps="handled">
          <ZoomInView>
            <View style={styles.logoFrame}>
              <Image source={BRAND_LOGO} style={styles.logoImg} contentFit="contain" />
            </View>
          </ZoomInView>
          <FadeInSlide delay={40}>
            <Text style={styles.title}>Brew Atelier</Text>
            <Text style={styles.subtitle}>Cà phê rang xay & Trà sữa thủ công</Text>
          </FadeInSlide>

          <FadeInSlide delay={90}>
          <View style={styles.card}>
            <Text style={styles.label}>Email hoặc Số điện thoại</Text>
            <View style={[styles.inputWrap, focusedField === 'identifier' && styles.inputWrapFocus]}>
              <Ionicons name="mail-outline" size={18} color={focusedField === 'identifier' ? '#D97706' : '#A8A29E'} />
              <TextInput
                style={styles.inputField}
                placeholder="linhdan@gmail.com"
                placeholderTextColor="#A8A29E"
                value={identifier}
                onChangeText={setIdentifier}
                onFocus={() => setFocusedField('identifier')}
                onBlur={() => setFocusedField(null)}
                autoCapitalize="none"
                keyboardType="email-address"
              />
            </View>
            {(fieldErrors.identifier || fieldErrors.email || fieldErrors.phone) ? (
              <Text style={styles.fieldErr}>
                {(fieldErrors.identifier || fieldErrors.email || fieldErrors.phone)[0]}
              </Text>
            ) : null}

            <Text style={styles.label}>Mật khẩu</Text>
            <View style={[styles.inputWrap, focusedField === 'password' && styles.inputWrapFocus]}>
              <Ionicons name="lock-closed-outline" size={18} color={focusedField === 'password' ? '#D97706' : '#A8A29E'} />
              <TextInput
                style={styles.inputField}
                placeholder="Nhập mật khẩu"
                placeholderTextColor="#A8A29E"
                value={password}
                onChangeText={setPassword}
                onFocus={() => setFocusedField('password')}
                onBlur={() => setFocusedField(null)}
                secureTextEntry={!showPassword}
              />
              <TouchableOpacity onPress={() => setShowPassword((p) => !p)} hitSlop={8}>
                <Ionicons
                  name={showPassword ? 'eye-off-outline' : 'eye-outline'}
                  size={19}
                  color="#78716C"
                />
              </TouchableOpacity>
            </View>
            {fieldErrors.password ? (
              <Text style={styles.fieldErr}>{fieldErrors.password[0]}</Text>
            ) : null}

            <TouchableOpacity style={styles.forgotLinkWrap} onPress={() => setForgotVisible(true)}>
              <Text style={styles.forgotLink}>Quên mật khẩu?</Text>
            </TouchableOpacity>

            <SpringTouchable
              style={[styles.btnPrimary, loading && { opacity: 0.65 }]}
              onPress={handleLogin}
              disabled={loading}
              scaleTo={0.97}
            >
              {loading ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <View style={styles.btnInner}>
                  <Text style={styles.btnPrimaryText}>Đăng Nhập</Text>
                  <Ionicons name="arrow-forward" size={17} color="#FFFFFF" />
                </View>
              )}
            </SpringTouchable>

            <SpringTouchable
              style={{
                marginTop: 10,
                borderRadius: 16,
                paddingVertical: 13,
                borderWidth: 1.5,
                borderColor: '#E5E7EB',
                backgroundColor: '#FFFFFF',
                flexDirection: 'row',
                alignItems: 'center',
                justifyContent: 'center',
                gap: 8,
              }}
              onPress={handleGooglePress}
              disabled={loading}
              scaleTo={0.97}
            >
              <Ionicons name="logo-google" size={18} color="#DB4437" />
              <Text style={{ fontSize: 14, fontWeight: '700', color: '#1F1612' }}>
                Đăng nhập bằng Google
              </Text>
            </SpringTouchable>

            <Text style={styles.demoTitle}>Điền nhanh tài khoản test:</Text>
            <View style={styles.demoRow}>
              <SpringTouchable
                containerStyle={{ flex: 1 }}
                style={styles.demoChip}
                onPress={() => fillDemoAccount('linhdan@gmail.com', 'password123')}
                scaleTo={0.94}
              >
                <Ionicons name="person-outline" size={13} color="#B45309" />
                <Text style={styles.demoChipText}>Khách</Text>
              </SpringTouchable>
              <SpringTouchable
                containerStyle={{ flex: 1 }}
                style={[styles.demoChip, { backgroundColor: '#FEF3C7', borderColor: '#F59E0B' }]}
                onPress={() => fillDemoAccount('admin@gmail.com', 'admin123')}
                scaleTo={0.94}
              >
                <Ionicons name="shield-checkmark-outline" size={13} color="#92400E" />
                <Text style={[styles.demoChipText, { color: '#92400E' }]}>Admin</Text>
              </SpringTouchable>
              <SpringTouchable
                containerStyle={{ flex: 1 }}
                style={[styles.demoChip, { backgroundColor: '#ECFDF5', borderColor: '#10B981' }]}
                onPress={() => fillDemoAccount('shipper1@gmail.com', '123456')}
                scaleTo={0.94}
              >
                <Ionicons name="bicycle-outline" size={14} color="#065F46" />
                <Text style={[styles.demoChipText, { color: '#065F46' }]}>Shipper</Text>
              </SpringTouchable>
            </View>
          </View>
          </FadeInSlide>

          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Chưa có tài khoản? </Text>
            <Link href="/(auth)/register" style={styles.linkText}>
              Đăng ký ngay
            </Link>
          </View>

          <TouchableOpacity style={styles.guestBrowseBtn} onPress={() => router.replace('/(tabs)')}>
            <Text style={styles.guestBrowseText}>← Xem thực đơn trước khi đăng nhập</Text>
          </TouchableOpacity>
        </ScrollView>
      </KeyboardAvoidingView>

      <Modal visible={forgotVisible} transparent animationType="fade" onRequestClose={() => setForgotVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Quên mật khẩu</Text>
            <Text style={styles.modalSub}>Nhập email đã đăng ký để nhận mã đặt lại mật khẩu.</Text>
            <TextInput
              style={styles.input}
              placeholder="email@gmail.com"
              value={forgotEmail}
              onChangeText={setForgotEmail}
              autoCapitalize="none"
              keyboardType="email-address"
            />
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.modalCancel} onPress={() => setForgotVisible(false)}>
                <Text style={styles.modalCancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.modalSubmit, sendingForgot && { opacity: 0.65 }]}
                onPress={handleForgotPassword}
                disabled={sendingForgot}
              >
                <Text style={styles.modalSubmitText}>{sendingForgot ? 'Đang gửi...' : 'Gửi yêu cầu'}</Text>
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
  container: { flexGrow: 1, justifyContent: 'center', padding: 24 },
  logoFrame: {
    width: 96,
    height: 96,
    borderRadius: 32,
    backgroundColor: '#FFFFFF',
    alignSelf: 'center',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
    borderWidth: 2.5,
    borderColor: '#FDE68A',
    shadowColor: '#B45309',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.16,
    shadowRadius: 12,
    elevation: 5,
    overflow: 'hidden',
  },
  logoImg: {
    width: 86,
    height: 86,
  },
  title: { fontSize: 27, fontWeight: '800', color: '#1C1917', textAlign: 'center', letterSpacing: 0.3 },
  subtitle: { fontSize: 13, color: '#78716C', textAlign: 'center', marginTop: 4, marginBottom: 22 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 24,
    padding: 20,
    borderWidth: 1,
    borderColor: '#FDE68A',
    shadowColor: '#78350F',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.07,
    shadowRadius: 10,
    elevation: 3,
  },
  label: { fontSize: 12, fontWeight: '700', color: '#44403C', marginBottom: 6, marginTop: 10 },
  inputWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    backgroundColor: '#FAFAF9',
    borderWidth: 1.5,
    borderColor: '#E7E5E4',
    borderRadius: 14,
    paddingHorizontal: 14,
    paddingVertical: 11,
  },
  inputWrapFocus: {
    borderColor: '#D97706',
    backgroundColor: '#FFFBEB',
  },
  inputField: {
    flex: 1,
    fontSize: 14,
    color: '#1C1917',
    paddingVertical: 0,
  },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 14,
    paddingHorizontal: 14,
    paddingVertical: 12,
    fontSize: 14,
    color: '#1C1917',
  },
  btnPrimary: {
    backgroundColor: '#D97706',
    borderRadius: 15,
    paddingVertical: 14,
    alignItems: 'center',
    marginTop: 18,
    shadowColor: '#B45309',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.25,
    shadowRadius: 8,
    elevation: 4,
  },
  btnInner: { flexDirection: 'row', alignItems: 'center', gap: 6 },
  btnPrimaryText: { color: '#FFFFFF', fontWeight: '800', fontSize: 15 },
  demoTitle: { fontSize: 11, color: '#78716C', textAlign: 'center', marginTop: 16, fontWeight: '600' },
  demoRow: { flexDirection: 'row', gap: 8, marginTop: 8 },
  demoChip: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 4,
    paddingVertical: 9,
    borderRadius: 12,
    backgroundColor: '#FFFBEB',
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  demoChipText: { fontSize: 12, fontWeight: '800', color: '#B45309' },
  guestBrowseBtn: {
    marginTop: 14,
    alignSelf: 'center',
    paddingVertical: 6,
    paddingHorizontal: 12,
  },
  guestBrowseText: {
    fontSize: 12,
    fontWeight: '700',
    color: '#78716C',
  },
  footerRow: { flexDirection: 'row', justifyContent: 'center', marginTop: 20 },
  footerText: { fontSize: 13, color: '#78716C' },
  linkText: { fontSize: 13, fontWeight: '800', color: '#D97706' },
  fieldErr: { fontSize: 11, color: '#E11D48', marginTop: 4, fontWeight: '600' },
  forgotLinkWrap: { alignSelf: 'flex-end', marginTop: 8 },
  forgotLink: { fontSize: 12, fontWeight: '700', color: '#B45309' },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 17, fontWeight: '800', color: '#1C1917' },
  modalSub: { fontSize: 12, color: '#78716C', marginTop: 4, marginBottom: 12 },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 14 },
  modalCancel: { flex: 1, backgroundColor: '#F5F5F4', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  modalCancelText: { fontWeight: '700', color: '#57534E' },
  modalSubmit: { flex: 1, backgroundColor: '#D97706', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  modalSubmitText: { fontWeight: '800', color: '#FFFFFF' },
});
