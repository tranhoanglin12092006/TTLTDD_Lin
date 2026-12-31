import React from 'react';
import { Alert, FlatList, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useAppData } from '../src/context/AppDataContext';
import { useCart } from '../src/context/CartContext';
import { useTheme } from '../src/theme';
import { EmptyState } from '../src/components/StateView';
import { HeartPopButton, MinimalHeader, SpringTouchable, StaggerItem } from '../src/components/Motion';
import { formatVND } from '../src/utils/format';
import { triggerLightHaptic, triggerSuccessHaptic } from '../src/utils/haptics';

export default function FavoritesScreen() {
  const router = useRouter();
  const { colors, isDark } = useTheme();
  const { favorites, toggleFavorite } = useAppData();
  const { addItem } = useCart();

  const buildCartPayload = (item) => ({
    product_id: item.id,
    name: item.name,
    image_url: item.image_url || '',
    size: 'M',
    sugar_level: '50% (Vừa)',
    ice_level: '100% (Đá bình thường)',
    toppings: [],
    note: '',
    quantity: 1,
    unit_price: Number(item.sale_price || item.price || item.base_price || 0),
  });

  const handleQuickAdd = (item) => {
    triggerSuccessHaptic();
    addItem(buildCartPayload(item));
    Alert.alert('Đã thêm vào giỏ', `1x ${item.name} đã được thêm vào giỏ hàng.`, [
      { text: 'Tiếp tục', style: 'cancel' },
      { text: 'Xem giỏ', onPress: () => router.push('/(tabs)/cart') },
    ]);
  };

  const handleAddAll = () => {
    if (!favorites.length) return;
    triggerSuccessHaptic();
    favorites.forEach((item) => addItem(buildCartPayload(item)));
    Alert.alert('Đã thêm tất cả', `${favorites.length} món yêu thích đã được thêm vào giỏ hàng.`, [
      { text: 'Ở lại', style: 'cancel' },
      { text: 'Đến giỏ hàng', onPress: () => router.push('/(tabs)/cart') },
    ]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Món yêu thích" />
      <FlatList
        data={favorites}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        ListHeaderComponent={
          favorites.length > 0 ? (
            <SpringTouchable
              style={[
                styles.addAllBar,
                { backgroundColor: isDark ? 'rgba(217,119,6,0.18)' : '#FEF3C7', borderColor: colors.border },
              ]}
              onPress={handleAddAll}
              scaleTo={0.97}
            >
              <Ionicons name="bag-add-outline" size={18} color="#D97706" />
              <Text style={styles.addAllText}>Thêm tất cả {favorites.length} món vào giỏ</Text>
              <Ionicons name="arrow-forward" size={16} color="#D97706" />
            </SpringTouchable>
          ) : null
        }
        ListEmptyComponent={
          <EmptyState
            icon="heart-outline"
            title="Chưa có món yêu thích"
            subtitle="Nhấn biểu tượng trái tim ở trang chi tiết đồ uống để lưu lại món bạn thích."
          />
        }
        renderItem={({ item, index }) => (
          <StaggerItem index={index}>
            <SpringTouchable
              style={[styles.card, { backgroundColor: colors.surface, borderColor: colors.border }]}
              onPress={() => {
                triggerLightHaptic();
                router.push(`/product/${item.id}`);
              }}
              scaleTo={0.97}
            >
              <Image
                source={{ uri: item.image_url }}
                style={styles.thumb}
                contentFit="cover"
                cachePolicy="memory-disk"
              />
              <View style={styles.info}>
                <Text style={styles.cat}>{item.category_name || 'Đồ uống'}</Text>
                <Text style={[styles.name, { color: colors.text }]} numberOfLines={2}>
                  {item.name}
                </Text>
                <Text style={styles.price}>{formatVND(item.sale_price || item.price || item.base_price || 0)}</Text>
              </View>
              <View style={styles.actionsCol}>
                <HeartPopButton active onPress={() => toggleFavorite(item)} size={20} style={styles.heartBtn} />
                <SpringTouchable
                  style={styles.quickAddBtn}
                  onPress={() => handleQuickAdd(item)}
                  scaleTo={0.9}
                >
                  <Ionicons name="add" size={18} color="#FFFFFF" />
                </SpringTouchable>
              </View>
            </SpringTouchable>
          </StaggerItem>
        )}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  listContent: { padding: 16, flexGrow: 1 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 12,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#F5EFE6',
    gap: 12,
  },
  thumb: { width: 68, height: 68, borderRadius: 12, backgroundColor: '#FEF3C7' },
  info: { flex: 1 },
  cat: { fontSize: 11, fontWeight: '700', color: '#D97706' },
  name: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginTop: 2 },
  price: { fontSize: 13, fontWeight: '700', color: '#B45309', marginTop: 4 },
  addAllBar: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderRadius: 14,
    borderWidth: 1,
    paddingHorizontal: 14,
    paddingVertical: 11,
    marginBottom: 12,
  },
  addAllText: { flex: 1, marginLeft: 8, fontSize: 13, fontWeight: '800', color: '#B45309' },
  actionsCol: { alignItems: 'center', gap: 6 },
  heartBtn: { padding: 6 },
  quickAddBtn: {
    width: 32,
    height: 32,
    borderRadius: 11,
    backgroundColor: '#163A24',
    alignItems: 'center',
    justifyContent: 'center',
  },
});
