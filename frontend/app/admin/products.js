import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  FlatList,
  Modal,
  RefreshControl,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { formatVND, getCategorySticker } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

export default function AdminProductsScreen() {
  const { colors } = useTheme();
  const [activeTab, setActiveTab] = useState('products');
  const [products, setProducts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [toppings, setToppings] = useState([]);
  const [keyword, setKeyword] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);

  const [editItem, setEditItem] = useState(null);
  const [priceInput, setPriceInput] = useState('');
  const [saving, setSaving] = useState(false);

  const [createVisible, setCreateVisible] = useState(false);
  const [newName, setNewName] = useState('');
  const [newPrice, setNewPrice] = useState('');
  const [newStock, setNewStock] = useState('100');
  const [newImage, setNewImage] = useState('');
  const abortRef = useRef(null);

  const loadProducts = useCallback(
    async ({ search = keyword, isRefresh = false } = {}) => {
      if (abortRef.current) abortRef.current.abort();
      const controller = new AbortController();
      abortRef.current = controller;

      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      setError(null);

      try {
        const [prodRes, catRes, topRes] = await Promise.all([
          adminApi.getProducts({ per_page: 30, search: search || undefined }, controller.signal),
          adminApi.getCategories(controller.signal).catch(() => ({ data: [] })),
          adminApi.getToppings(controller.signal).catch(() => ({ data: [] })),
        ]);
        setProducts(prodRes?.data || []);
        setCategories(catRes?.data || []);
        setToppings(topRes?.data || []);
      } catch (err) {
        if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
        setError(err?.message || 'Không thể tải danh sách sản phẩm.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [keyword]
  );

  useEffect(() => {
    loadProducts();
    return () => abortRef.current?.abort();
  }, []);

  const handleToggleStock = async (item) => {
    const nextStock = Number(item.stock ?? 0) > 0 ? 0 : 100;
    try {
      await adminApi.updateProduct(item.id, { stock: nextStock, status: nextStock > 0 });
      setProducts((prev) =>
        prev.map((p) => (p.id === item.id ? { ...p, stock: nextStock, status: nextStock > 0 } : p))
      );
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật trạng thái còn hàng.');
    }
  };

  const handleSavePrice = async () => {
    const nextPrice = Number(priceInput);
    if (!editItem || !Number.isFinite(nextPrice) || nextPrice <= 0) {
      Alert.alert('Giá không hợp lệ', 'Vui lòng nhập giá lớn hơn 0.');
      return;
    }
    setSaving(true);
    try {
      await adminApi.updateProduct(editItem.id, { price: nextPrice });
      setProducts((prev) => prev.map((p) => (p.id === editItem.id ? { ...p, price: nextPrice } : p)));
      setEditItem(null);
      Alert.alert('Thành công', 'Đã cập nhật giá sản phẩm.');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể cập nhật giá.');
    } finally {
      setSaving(false);
    }
  };

  const handleCreateProduct = async () => {
    if (!newName.trim() || !Number(newPrice)) {
      Alert.alert('Thiếu thông tin', 'Vui lòng nhập tên món và giá hợp lệ.');
      return;
    }
    const sample = products[0] || {};
    const slug = `${newName
      .trim()
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/(^-|-$)/g, '')}-${Date.now().toString().slice(-4)}`;

    setSaving(true);
    try {
      await adminApi.createProduct({
        name: newName.trim(),
        slug,
        price: Number(newPrice),
        stock: Number(newStock || 100),
        category_id: sample.category_id || 1,
        brand_id: sample.brand_id || 1,
        image: newImage.trim() || undefined,
        status: true,
      });
      setCreateVisible(false);
      setNewName('');
      setNewPrice('');
      setNewImage('');
      loadProducts({ isRefresh: true });
      Alert.alert('Thành công', 'Đã thêm món mới.');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể thêm sản phẩm.');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteProduct = (item) => {
    Alert.alert('Xóa món', `Bạn muốn xóa "${item.name}"?`, [
      { text: 'Hủy', style: 'cancel' },
      {
        text: 'Xóa',
        style: 'destructive',
        onPress: async () => {
          try {
            await adminApi.deleteProduct(item.id);
            setProducts((prev) => prev.filter((p) => p.id !== item.id));
          } catch (err) {
            Alert.alert('Lỗi', err?.message || 'Không thể xóa món.');
          }
        },
      },
    ]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={[styles.header, { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', backgroundColor: colors.surface, borderBottomColor: colors.border }]}>
        <Text style={[styles.title, { color: colors.text }]}>Quản Lý Sản Phẩm</Text>
        <TouchableOpacity style={styles.addBtn} onPress={() => setCreateVisible(true)}>
          <Ionicons name="add" size={16} color="#FFFFFF" />
          <Text style={styles.addBtnText}>Thêm món</Text>
        </TouchableOpacity>
      </View>

      <View style={[styles.searchBox, { backgroundColor: colors.surface, borderColor: colors.border }]}>
        <Ionicons name="search" size={18} color="#D97706" />
        <TextInput
          style={[styles.searchInput, { color: colors.text }]}
          placeholder="Tìm tên đồ uống..."
          placeholderTextColor={colors.textMuted}
          value={keyword}
          onChangeText={setKeyword}
          onSubmitEditing={() => loadProducts({ search: keyword.trim() })}
          returnKeyType="search"
        />
      </View>

      <View style={styles.tabRow}>
        {[
          { k: 'products', l: `Sản phẩm (${products.length})` },
          { k: 'categories', l: `Danh mục (${categories.length})` },
          { k: 'toppings', l: `Topping (${toppings.length})` },
        ].map((t) => {
          const active = activeTab === t.k;
          return (
            <TouchableOpacity
              key={t.k}
              style={[styles.tabChip, active && styles.tabChipActive]}
              onPress={() => setActiveTab(t.k)}
            >
              <Text style={[styles.tabText, active && styles.tabTextActive]}>{t.l}</Text>
            </TouchableOpacity>
          );
        })}
      </View>

      {activeTab === 'categories' ? (
        <FlatList
          data={categories}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          renderItem={({ item }) => (
            <View style={styles.card}>
              <Image source={getCategorySticker(item)} style={styles.catStickerThumb} contentFit="contain" />
              <View style={{ flex: 1 }}>
                <Text style={styles.name}>{item.name}</Text>
                <Text style={styles.price}>Slug: {item.slug}</Text>
              </View>
            </View>
          )}
        />
      ) : activeTab === 'toppings' ? (
        <FlatList
          data={toppings}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          renderItem={({ item }) => (
            <View style={styles.card}>
              <Image source={{ uri: item.image_url }} style={styles.thumb} contentFit="cover" />
              <View style={{ flex: 1 }}>
                <Text style={styles.name}>{item.name}</Text>
                <Text style={styles.price}>{formatVND(item.price)}</Text>
              </View>
              <Switch
                value={Boolean(item.status)}
                onValueChange={async () => {
                  const next = !item.status;
                  try {
                    await adminApi.updateTopping(item.id, { status: next });
                    setToppings((prev) => prev.map((tp) => (tp.id === item.id ? { ...tp, status: next } : tp)));
                  } catch {
                    Alert.alert('Lỗi', 'Không thể cập nhật trạng thái topping.');
                  }
                }}
                trackColor={{ false: '#D6D3D1', true: '#FDE68A' }}
                thumbColor={item.status ? '#059669' : '#78716C'}
              />
            </View>
          )}
        />
      ) : loading && products.length === 0 ? (
        <LoadingState message="Đang tải sản phẩm..." />
      ) : error && products.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadProducts()} />
      ) : (
        <FlatList
          data={products}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <EmptyState icon="cafe-outline" title="Chưa có sản phẩm" subtitle="Kéo xuống để làm mới." />
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadProducts({ isRefresh: true })}
              colors={['#D97706']}
            />
          }
          renderItem={({ item }) => {
            const inStock = Number(item.stock ?? 0) > 0 && item.status !== false;
            return (
              <View style={styles.card}>
                <Image source={{ uri: item.image_url }} style={styles.thumb} contentFit="cover" />
                <View style={{ flex: 1 }}>
                  <Text style={styles.name} numberOfLines={1}>
                    {item.name}
                  </Text>
                  <Text style={styles.price}>{formatVND(item.price)}</Text>
                  <View style={{ flexDirection: 'row', gap: 14, marginTop: 4 }}>
                    <TouchableOpacity
                      onPress={() => {
                        setEditItem(item);
                        setPriceInput(String(Math.round(Number(item.price || 0))));
                      }}
                    >
                      <Text style={styles.editLink}>Sửa giá ✎</Text>
                    </TouchableOpacity>
                    <TouchableOpacity onPress={() => handleDeleteProduct(item)}>
                      <Text style={[styles.editLink, { color: '#E11D48' }]}>Xóa</Text>
                    </TouchableOpacity>
                  </View>
                </View>
                <View style={styles.switchCol}>
                  <Text style={[styles.stockText, { color: inStock ? '#059669' : '#E11D48' }]}>
                    {inStock ? 'Còn hàng' : 'Hết hàng'}
                  </Text>
                  <Switch
                    value={inStock}
                    onValueChange={() => handleToggleStock(item)}
                    trackColor={{ false: '#D6D3D1', true: '#FDE68A' }}
                    thumbColor={inStock ? '#D97706' : '#78716C'}
                  />
                </View>
              </View>
            );
          }}
        />
      )}

      <Modal visible={Boolean(editItem)} transparent animationType="fade" onRequestClose={() => setEditItem(null)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Cập nhật giá: {editItem?.name}</Text>
            <TextInput
              style={styles.modalInput}
              keyboardType="numeric"
              value={priceInput}
              onChangeText={setPriceInput}
              placeholder="Nhập giá mới (VNĐ)"
            />
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setEditItem(null)}>
                <Text style={styles.cancelText}>Hủy</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveBtn} onPress={handleSavePrice} disabled={saving}>
                <Text style={styles.saveText}>{saving ? 'Đang lưu...' : 'Lưu giá'}</Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>

      <Modal visible={createVisible} transparent animationType="fade" onRequestClose={() => setCreateVisible(false)}>
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Thêm món mới</Text>
            <TextInput
              style={styles.modalInput}
              value={newName}
              onChangeText={setNewName}
              placeholder="Tên đồ uống / bánh *"
            />
            <TextInput
              style={[styles.modalInput, { marginTop: 8 }]}
              keyboardType="numeric"
              value={newPrice}
              onChangeText={setNewPrice}
              placeholder="Giá bán (VNĐ) *"
            />
            <TextInput
              style={[styles.modalInput, { marginTop: 8 }]}
              keyboardType="numeric"
              value={newStock}
              onChangeText={setNewStock}
              placeholder="Số lượng tồn kho"
            />
            <TextInput
              style={[styles.modalInput, { marginTop: 8 }]}
              value={newImage}
              onChangeText={setNewImage}
              placeholder="Link ảnh (https://..., tùy chọn)"
            />
            <View style={styles.modalActions}>
              <TouchableOpacity style={styles.cancelBtn} onPress={() => setCreateVisible(false)}>
                <Text style={styles.cancelText}>Đóng</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.saveBtn} onPress={handleCreateProduct} disabled={saving}>
                <Text style={styles.saveText}>{saving ? 'Đang tạo...' : 'Tạo món'}</Text>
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
  header: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 4 },
  addBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#D97706',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 12,
  },
  addBtnText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  title: { fontSize: 20, fontWeight: '800', color: '#1C1917' },
  searchBox: {
    marginHorizontal: 16,
    marginVertical: 8,
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#FDE68A',
    paddingHorizontal: 12,
    paddingVertical: 8,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 13 },
  tabRow: { flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginBottom: 10 },
  tabChip: {
    flex: 1,
    paddingVertical: 7,
    borderRadius: 12,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    alignItems: 'center',
  },
  tabChipActive: { backgroundColor: '#D97706', borderColor: '#D97706' },
  tabText: { fontSize: 11, fontWeight: '700', color: '#44403C' },
  tabTextActive: { color: '#FFFFFF' },
  listContent: { padding: 16, paddingTop: 4, gap: 10 },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    backgroundColor: '#FFFFFF',
    borderRadius: 16,
    padding: 12,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  thumb: { width: 58, height: 58, borderRadius: 12, backgroundColor: '#FEF3C7' },
  catStickerThumb: {
    width: 58,
    height: 58,
    borderRadius: 16,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  name: { fontSize: 14, fontWeight: '800', color: '#1C1917' },
  price: { fontSize: 13, fontWeight: '700', color: '#B45309', marginTop: 2 },
  editLink: { fontSize: 11, fontWeight: '700', color: '#D97706', marginTop: 4 },
  switchCol: { alignItems: 'center' },
  stockText: { fontSize: 10, fontWeight: '800', marginBottom: 2 },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(28, 25, 23, 0.55)',
    justifyContent: 'center',
    padding: 20,
  },
  modalCard: { backgroundColor: '#FFFFFF', borderRadius: 20, padding: 18 },
  modalTitle: { fontSize: 15, fontWeight: '800', color: '#1C1917', marginBottom: 12 },
  modalInput: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
  },
  modalActions: { flexDirection: 'row', gap: 10, marginTop: 14 },
  cancelBtn: { flex: 1, backgroundColor: '#F5F5F4', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  cancelText: { fontWeight: '700', color: '#57534E' },
  saveBtn: { flex: 1, backgroundColor: '#D97706', borderRadius: 12, paddingVertical: 12, alignItems: 'center' },
  saveText: { fontWeight: '800', color: '#FFFFFF' },
});
