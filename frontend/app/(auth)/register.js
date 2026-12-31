import React, { useState } from 'react';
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
import { Link, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import * as WebBrowser from 'expo-web-browser';
import * as Linking from 'expo-linking';
import { useAuth, getHomeRouteByRole } from '../../src/context/AuthContext';
import { FadeInSlide, SpringTouchable, ZoomInView } from '../../src/components/Motion';

WebBrowser.maybeCompleteAuthSession();

const BRAND_LOGO = require('../../assets/brand_logo.jpg');
const API_BASE = (process.env.EXPO_PUBLIC_API_URL || '').replace(/\/$/, '');

export default function RegisterScreen() {
  const router = useRouter();
  const { register, loginWithToken } = useAuth();
  const [form, setForm] = useState({ name: '', email: '', phone: '', password: '' });
  const [showPassword, setShowPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});
  const [loading, setLoading] = useState(false);

  const handleGooglePress = async () => {
    if (!API_BASE) return;
    setLoading(true);
    try {
      const appRedirect = Linking.createURL('auth-callback');
      const authUrl = `${API_BASE}/auth/google/redirect?app_redirect=${encodeURIComponent(appRedirect)}`;
      const result = await WebBrowser.openAuthSessionAsync(authUrl, appRedirect);
      if (result.type === 'success' && result.url) {
        const parsed = Linking.parse(result.url);
        if (parsed?.queryParams?.error) {
          Alert.alert('Đăng ký Google thất bại', String(parsed.queryParams.error));
          return;
        }
        if (parsed?.queryParams?.token) {
          const loggedUser = await loginWithToken(String(parsed.queryParams.token));
          router.replace(getHomeRouteByRole(loggedUser?.role));
        }
      }
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể kết nối Google.');
    } finally {
      setLoading(false);
    }
  };

  const handleRegister = async () => {
    setFieldErrors({});
    if (!form.name.trim() || !form.email.trim() || !form.password) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập đầy đủ họ tên, email và mật khẩu.');
      return;
    }

    setLoading(true);
    try {
      const res = await register({
        name: form.name.trim(),
        email: form.email.trim(),
        phone: form.phone.trim(),
        password: form.password,
      });
      router.replace(getHomeRouteByRole(res?.user?.role));
    } catch (err) {
      if (err?.fieldErrors && Object.keys(err.fieldErrors).length > 0) {
        setFieldErrors(err.fieldErrors);
      }
      Alert.alert('Đăng ký thất bại', err?.message || 'Vui lòng kiểm tra lại thông tin.');
    } finally {
      setLoading(false);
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
            <View style={{
              width: 82,
              height: 82,
              borderRadius: 28,
              backgroundColor: '#FFFFFF',
              alignSelf: 'center',
              alignItems: 'center',
              justifyContent: 'center',
              marginBottom: 12,
              borderWidth: 2,
              borderColor: '#FDE68A',
              overflow: 'hidden',
            }}>
              <Image source={BRAND_LOGO} style={{ width: 74, height: 74 }} contentFit="contain" />
            </View>
          </ZoomInView>
          <FadeInSlide delay={40}>
            <Text style={styles.title}>Tạo Tài Khoản Mới</Text>
            <Text style={styles.subtitle}>Nhận ưu đãi thành viên Brew Atelier ngay hôm nay</Text>
          </FadeInSlide>

          <FadeInSlide delay={80}>
          <View style={styles.card}>
            <Text style={styles.label}>Họ và tên *</Text>
            <TextInput
              style={styles.input}
              placeholder="Nguyễn Văn A"
              value={form.name}
              onChangeText={(v) => setForm((p) => ({ ...p, name: v }))}
            />
            {fieldErrors.name ? <Text style={styles.fieldErr}>{fieldErrors.name[0]}</Text> : null}

            <Text style={styles.label}>Email *</Text>
            <TextInput
              style={styles.input}
              placeholder="email@gmail.com"
              value={form.email}
              onChangeText={(v) => setForm((p) => ({ ...p, email: v }))}
              autoCapitalize="none"
              keyboardType="email-address"
            />
            {fieldErrors.email ? <Text style={styles.fieldErr}>{fieldErrors.email[0]}</Text> : null}

            <Text style={styles.label}>Số điện thoại</Text>
            <TextInput
              style={styles.input}
              placeholder="0909xxxxxx"
              value={form.phone}
              onChangeText={(v) => setForm((p) => ({ ...p, phone: v }))}
              keyboardType="phone-pad"
            />
            {fieldErrors.phone ? <Text style={styles.fieldErr}>{fieldErrors.phone[0]}</Text> : null}

            <Text style={styles.label}>Mật khẩu (tối thiểu 6 ký tự) *</Text>
            <View style={{ flexDirection: 'row', alignItems: 'center', backgroundColor: '#FAFAF9', borderWidth: 1, borderColor: '#E7E5E4', borderRadius: 14, paddingHorizontal: 14 }}>
              <TextInput
                style={{ flex: 1, paddingVertical: 12, fontSize: 14, color: '#1C1917' }}
                placeholder="••••••"
                value={form.password}
                onChangeText={(v) => setForm((p) => ({ ...p, password: v }))}
                secureTextEntry={!showPassword}
              />
              <TouchableOpacity onPress={() => setShowPassword((p) => !p)} hitSlop={8}>
                <Ionicons name={showPassword ? 'eye-off-outline' : 'eye-outline'} size={19} color="#78716C" />
              </TouchableOpacity>
            </View>
            {fieldErrors.password ? <Text style={styles.fieldErr}>{fieldErrors.password[0]}</Text> : null}

            <SpringTouchable
              style={[styles.btnPrimary, loading && { opacity: 0.65 }]}
              onPress={handleRegister}
              disabled={loading}
              scaleTo={0.97}
            >
              {loading ? (
                <ActivityIndicator color="#FFFFFF" />
              ) : (
                <Text style={styles.btnPrimaryText}>Đăng Ký</Text>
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
                Đăng ký nhanh bằng Google
              </Text>
            </SpringTouchable>
          </View>
          </FadeInSlide>

          <View style={styles.footerRow}>
            <Text style={styles.footerText}>Đã có tài khoản? </Text>
            <Link href="/(auth)/login" style={styles.linkText}>
              Đăng nhập
            </Link>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  container: { flexGrow: 1, justifyContent: 'center', padding: 24 },
  title: { fontSize: 24, fontWeight: '800', color: '#1C1917', textAlign: 'center' },
  subtitle: { fontSize: 13, color: '#78716C', textAlign: 'center', marginTop: 4, marginBottom: 20 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 22,
    padding: 20,
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  label: { fontSize: 12, fontWeight: '700', color: '#44403C', marginBottom: 6, marginTop: 10 },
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
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
    marginTop: 20,
  },
  btnPrimaryText: { color: '#FFFFFF', fontWeight: '800', fontSize: 15 },
  footerRow: { flexDirection: 'row', justifyContent: 'center', marginTop: 20 },
  footerText: { fontSize: 13, color: '#78716C' },
  linkText: { fontSize: 13, fontWeight: '800', color: '#D97706' },
  fieldErr: { fontSize: 11, color: '#E11D48', marginTop: 4, fontWeight: '600' },
});
