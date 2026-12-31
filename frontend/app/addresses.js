import React, { useState } from 'react';
import {
  Alert,
  FlatList,
  KeyboardAvoidingView,
  Platform,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import * as Location from 'expo-location';
import { Ionicons } from '@expo/vector-icons';
import { useAppData } from '../src/context/AppDataContext';
import { useTheme } from '../src/theme';
import { EmptyState } from '../src/components/StateView';
import { FadeInSlide, MinimalHeader, SpringTouchable } from '../src/components/Motion';
import { triggerLightHaptic, triggerSuccessHaptic } from '../src/utils/haptics';

export default function AddressesScreen() {
  const { colors, isDark } = useTheme();
  const { addresses, addAddress, setDefaultAddress, removeAddress } = useAppData();

  const [label, setLabel] = useState('Nhà riêng');
  const [recipientName, setRecipientName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState('');
  const [locating, setLocating] = useState(false);

  const handleUseCurrentLocation = async () => {
    triggerLightHaptic();
    setLocating(true);
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') {
        Alert.alert('Cần quyền vị trí', 'Vui lòng cấp quyền vị trí để tự động điền địa chỉ.');
        return;
      }
      const pos = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      const places = await Location.reverseGeocodeAsync({
        latitude: pos.coords.latitude,
        longitude: pos.coords.longitude,
      });
      if (places?.[0]) {
        const p = places[0];
        const parts = [p.name || p.street, p.district || p.subregion, p.city || p.region].filter(Boolean);
        setAddress(parts.join(', ') || `${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)}`);
      } else {
        setAddress(`${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)}`);
      }
      triggerSuccessHaptic();
    } catch {
      Alert.alert('Lỗi GPS', 'Không thể lấy vị trí hiện tại. Vui lòng nhập thủ công.');
    } finally {
      setLocating(false);
    }
  };

  const handleAdd = () => {
    if (!address.trim()) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập địa chỉ giao hàng chi tiết.');
      return;
    }
    triggerSuccessHaptic();
    addAddress({
      label: label.trim() || 'Địa chỉ',
      recipient_name: recipientName.trim(),
      phone: phone.trim(),
      address: address.trim(),
    });
    setRecipientName('');
    setPhone('');
    setAddress('');
    Alert.alert('Thành công', 'Đã lưu địa chỉ giao hàng mới.');
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Sổ địa chỉ giao hàng" />
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <FlatList
          data={addresses}
          keyExtractor={(item) => item.id}
          contentContainerStyle={styles.listContent}
          ListHeaderComponent={
            <View style={[styles.formCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
                <Text style={[styles.formTitle, { color: colors.text, marginBottom: 0 }]}>
                  Thêm địa chỉ giao hàng mới
                </Text>
                <SpringTouchable
                  onPress={handleUseCurrentLocation}
                  disabled={locating}
                  scaleTo={0.93}
                  style={{
                    flexDirection: 'row',
                    alignItems: 'center',
                    gap: 4,
                    paddingVertical: 5,
                    paddingHorizontal: 10,
                    borderRadius: 10,
                    backgroundColor: isDark ? 'rgba(16,185,129,0.2)' : '#E8F0EB',
                  }}
                >
                  <Ionicons name="locate" size={14} color={isDark ? '#34D399' : '#163A24'} />
                  <Text style={{ fontSize: 11, fontWeight: '700', color: isDark ? '#34D399' : '#163A24' }}>
                    {locating ? 'Đang lấy...' : 'Dùng GPS'}
                  </Text>
                </SpringTouchable>
              </View>
              <View style={styles.labelRow}>
                {['Nhà riêng', 'Công ty', 'Khác'].map((opt) => (
                  <TouchableOpacity
                    key={opt}
                    style={[
                      styles.labelChip,
                      { backgroundColor: isDark ? '#292524' : '#FAFAF9', borderColor: colors.border },
                      label === opt && styles.labelChipActive,
                    ]}
                    onPress={() => {
                      triggerLightHaptic();
                      setLabel(opt);
                    }}
                  >
                    <Text
                      style={[
                        styles.labelChipText,
                        { color: colors.textMuted },
                        label === opt && styles.labelChipTextActive,
                      ]}
                    >
                      {opt}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              <TextInput
                style={[
                  styles.input,
                  { backgroundColor: isDark ? '#292524' : '#FAFAF9', borderColor: colors.border, color: colors.text },
                ]}
                placeholder="Tên người nhận (tùy chọn)"
                placeholderTextColor={colors.textMuted}
                value={recipientName}
                onChangeText={setRecipientName}
              />
              <TextInput
                style={[
                  styles.input,
                  { backgroundColor: isDark ? '#292524' : '#FAFAF9', borderColor: colors.border, color: colors.text },
                ]}
                placeholder="Số điện thoại (tùy chọn)"
                placeholderTextColor={colors.textMuted}
                keyboardType="phone-pad"
                value={phone}
                onChangeText={setPhone}
              />
              <TextInput
                style={[
                  styles.input,
                  {
                    minHeight: 60,
                    backgroundColor: isDark ? '#292524' : '#FAFAF9',
                    borderColor: colors.border,
                    color: colors.text,
                  },
                ]}
                placeholder="Số nhà, tên đường, phường/xã, quận/huyện..."
                placeholderTextColor={colors.textMuted}
                multiline
                value={address}
                onChangeText={setAddress}
              />

              <SpringTouchable style={styles.addBtn} onPress={handleAdd} scaleTo={0.97}>
                <Ionicons name="add-circle-outline" size={18} color="#FFFFFF" />
                <Text style={styles.addBtnText}>Lưu địa chỉ</Text>
              </SpringTouchable>

              <Text style={[styles.listTitle, { color: colors.text }]}>Danh sách địa chỉ đã lưu</Text>
            </View>
          }
          ListEmptyComponent={
            <EmptyState
              icon="location-outline"
              title="Chưa có địa chỉ nào"
              subtitle="Hãy thêm địa chỉ giao hàng ở phía trên để đặt món nhanh hơn."
            />
          }
          renderItem={({ item, index }) => (
            <FadeInSlide delay={Math.min(index * 45, 200)}>
              <SpringTouchable
                style={[
                  styles.addrCard,
                  { backgroundColor: colors.surface, borderColor: colors.border },
                  item.is_default && styles.addrCardActive,
                ]}
                onPress={() => {
                  triggerLightHaptic();
                  setDefaultAddress(item.id);
                }}
                scaleTo={0.98}
              >
                <View style={{ flex: 1 }}>
                  <View style={styles.addrHeader}>
                    <Text style={[styles.addrLabel, { color: colors.text }]}>{item.label}</Text>
                    {item.is_default ? (
                      <View style={styles.defaultBadge}>
                        <Text style={styles.defaultText}>Mặc định</Text>
                      </View>
                    ) : null}
                  </View>
                  {(item.recipient_name || item.phone) ? (
                    <Text style={[styles.addrMeta, { color: colors.textMuted }]}>
                      {[item.recipient_name, item.phone].filter(Boolean).join(' • ')}
                    </Text>
                  ) : null}
                  <Text style={[styles.addrText, { color: colors.text }]}>{item.address}</Text>
                </View>

                <TouchableOpacity
                  style={styles.deleteBtn}
                  onPress={() =>
                    Alert.alert('Xóa địa chỉ', 'Bạn muốn xóa địa chỉ này?', [
                      { text: 'Hủy', style: 'cancel' },
                      { text: 'Xóa', style: 'destructive', onPress: () => removeAddress(item.id) },
                    ])
                  }
                >
                  <Ionicons name="trash-outline" size={18} color="#DC2626" />
                </TouchableOpacity>
              </SpringTouchable>
            </FadeInSlide>
          )}
        />
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  listContent: { padding: 16, flexGrow: 1 },
  formCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 14,
    marginBottom: 14,
    borderWidth: 1,
    borderColor: '#F5EFE6',
  },
  formTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 10 },
  labelRow: { flexDirection: 'row', gap: 8, marginBottom: 10 },
  labelChip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 12,
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
  },
  labelChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  labelChipText: { fontSize: 12, fontWeight: '700', color: '#44403C' },
  labelChipTextActive: { color: '#FFFFFF' },
  input: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    marginBottom: 8,
  },
  addBtn: {
    backgroundColor: '#D97706',
    borderRadius: 12,
    paddingVertical: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    marginTop: 4,
  },
  addBtnText: { color: '#FFFFFF', fontSize: 14, fontWeight: '800' },
  listTitle: { fontSize: 14, fontWeight: '800', color: '#1C1917', marginTop: 18 },
  addrCard: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#E7E5E4',
  },
  addrCardActive: { borderColor: '#D97706', backgroundColor: '#FFFDF5' },
  addrHeader: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  addrLabel: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  defaultBadge: {
    backgroundColor: '#FEF3C7',
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 8,
  },
  defaultText: { fontSize: 10, fontWeight: '800', color: '#B45309' },
  addrMeta: { fontSize: 12, fontWeight: '600', color: '#57534E', marginTop: 4 },
  addrText: { fontSize: 13, color: '#44403C', marginTop: 2 },
  deleteBtn: { padding: 8 },
});
