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
import { useRouter } from 'expo-router';
import { authApi } from '../src/api/auth.api';
import { MinimalHeader } from '../src/components/Motion';
import { useTheme } from '../src/theme';

export default function ChangePasswordScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const [currentPassword, setCurrentPassword] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [fieldErrors, setFieldErrors] = useState({});
  const [saving, setSaving] = useState(false);

  const handleSubmit = async () => {
    setFieldErrors({});
    if (!currentPassword || !password || !passwordConfirmation) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập đầy đủ các trường mật khẩu.');
      return;
    }
    if (password !== passwordConfirmation) {
      Alert.alert('Không khớp', 'Xác nhận mật khẩu mới không khớp.');
      return;
    }

    setSaving(true);
    try {
      const res = await authApi.changePassword({
        current_password: currentPassword,
        new_password: password,
        new_password_confirmation: passwordConfirmation,
      });
      Alert.alert('Thành công', res?.message || 'Đổi mật khẩu thành công.', [
        { text: 'OK', onPress: () => router.back() },
      ]);
    } catch (err) {
      if (err?.fieldErrors) setFieldErrors(err.fieldErrors);
      Alert.alert('Lỗi', err?.message || 'Không thể đổi mật khẩu.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Đổi mật khẩu" />
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
        <ScrollView contentContainerStyle={styles.scroll} keyboardShouldPersistTaps="handled">
          <View style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}>
            <Text style={[styles.label, { color: colors.text }]}>Mật khẩu hiện tại</Text>
            <TextInput
              style={styles.input}
              secureTextEntry
              value={currentPassword}
              onChangeText={setCurrentPassword}
              placeholder="Nhập mật khẩu cũ"
            />
            {fieldErrors.current_password ? (
              <Text style={styles.err}>{fieldErrors.current_password[0]}</Text>
            ) : null}

            <Text style={styles.label}>Mật khẩu mới</Text>
            <TextInput
              style={styles.input}
              secureTextEntry
              value={password}
              onChangeText={setPassword}
              placeholder="Tối thiểu 6 ký tự"
            />
            {fieldErrors.new_password ? <Text style={styles.err}>{fieldErrors.new_password[0]}</Text> : null}

            <Text style={styles.label}>Xác nhận mật khẩu mới</Text>
            <TextInput
              style={styles.input}
              secureTextEntry
              value={passwordConfirmation}
              onChangeText={setPasswordConfirmation}
              placeholder="Nhập lại mật khẩu mới"
            />

            <TouchableOpacity
              style={[styles.btn, saving && { opacity: 0.65 }]}
              onPress={handleSubmit}
              disabled={saving}
            >
              {saving ? <ActivityIndicator color="#FFFFFF" /> : <Text style={styles.btnText}>Cập Nhật Mật Khẩu</Text>}
            </TouchableOpacity>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  scroll: { padding: 16 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 18,
    padding: 18,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  label: { fontSize: 12, fontWeight: '700', color: '#57534E', marginTop: 12, marginBottom: 6 },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
  },
  err: { fontSize: 11, color: '#E11D48', marginTop: 4, fontWeight: '600' },
  btn: {
    backgroundColor: '#D97706',
    borderRadius: 14,
    paddingVertical: 14,
    alignItems: 'center',
    marginTop: 20,
  },
  btnText: { color: '#FFFFFF', fontSize: 15, fontWeight: '800' },
});
