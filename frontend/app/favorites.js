import React from 'react';
import { FlatList, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useAppData } from '../src/context/AppDataContext';
import { useTheme } from '../src/theme';
import { EmptyState } from '../src/components/StateView';
import { HeartPopButton, MinimalHeader, SpringTouchable, StaggerItem } from '../src/components/Motion';
import { formatVND } from '../src/utils/format';

export default function FavoritesScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const { favorites, toggleFavorite } = useAppData();

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Món yêu thích" />
      <FlatList
        data={favorites}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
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
              onPress={() => router.push(`/product/${item.id}`)}
              scaleTo={0.97}
            >
              <Image source={{ uri: item.image_url }} style={styles.thumb} contentFit="cover" />
              <View style={styles.info}>
                <Text style={styles.cat}>{item.category_name || 'Đồ uống'}</Text>
                <Text style={[styles.name, { color: colors.text }]} numberOfLines={2}>
                  {item.name}
                </Text>
                <Text style={styles.price}>{formatVND(item.sale_price || item.price || item.base_price || 0)}</Text>
              </View>
              <HeartPopButton active onPress={() => toggleFavorite(item)} size={22} style={styles.heartBtn} />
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
  heartBtn: { padding: 8 },
});
