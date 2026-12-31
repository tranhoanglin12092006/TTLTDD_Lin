import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Animated,
  Easing,
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  useWindowDimensions,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../../src/api/menu.api';
import { useCart } from '../../src/context/CartContext';
import { formatVND, getCategorySticker } from '../../src/utils/format';
import ProductCard from '../../src/components/ProductCard';
import { EmptyState, ErrorState } from '../../src/components/StateView';
import { ProductGridSkeleton } from '../../src/components/SkeletonLoader';
import { SpringTouchable, StaggerItem, ZoomInView } from '../../src/components/Motion';
import { useTheme } from '../../src/theme';

const SORT_OPTIONS = [
  { key: 'default', label: 'Mặc định' },
  { key: 'best_seller', label: 'Bán chạy' },
  { key: 'is_new', label: 'Món mới' },
  { key: 'price_asc', label: 'Giá thấp → cao' },
  { key: 'price_desc', label: 'Giá cao → thấp' },
];

const SEARCH_HISTORY_KEY = 'menu_search_history';

export default function MenuScreen() {
  const router = useRouter();
  const { colors } = useTheme();
  const { width } = useWindowDimensions();
  const numColumns = width >= 768 ? 3 : 2;
  const params = useLocalSearchParams();
  const { totalCount, subtotal } = useCart();

  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const [selectedCat, setSelectedCat] = useState(params.category_id ? String(params.category_id) : '');
  const [search, setSearch] = useState('');
  const [sortBy, setSortBy] = useState('default');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const [searchHistory, setSearchHistory] = useState([]);
  const abortRef = useRef(null);
  const liquidScaleX = useRef(new Animated.Value(1)).current;
  const liquidScaleY = useRef(new Animated.Value(1)).current;
  const listFade = useRef(new Animated.Value(1)).current;

  const triggerLiquidTransition = useCallback(() => {
    liquidScaleX.setValue(0.95);
    liquidScaleY.setValue(0.95);
    listFade.setValue(0.65);
    Animated.parallel([
      Animated.spring(liquidScaleX, {
        toValue: 1,
        speed: 20,
        bounciness: 8,
        useNativeDriver: true,
      }),
      Animated.spring(liquidScaleY, {
        toValue: 1,
        speed: 20,
        bounciness: 8,
        useNativeDriver: true,
      }),
      Animated.timing(listFade, {
        toValue: 1,
        duration: 240,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start();
  }, [liquidScaleX, liquidScaleY, listFade]);

  const loadData = useCallback(
    async ({ pageNum = 1, catId = selectedCat, keyword = search, isRefresh = false } = {}) => {
      if (abortRef.current) {
        abortRef.current.abort();
      }
      const controller = new AbortController();
      abortRef.current = controller;

      if (isRefresh) {
        setRefreshing(true);
      } else if (pageNum === 1) {
        setLoading(true);
      }
      setError(null);

      try {
        const [prodRes, catRes] = await Promise.all([
          menuApi.getProducts(
            { page: pageNum, per_page: 12, category_id: catId, search: keyword },
            controller.signal
          ),
          categories.length === 0 ? menuApi.getCategories(controller.signal) : Promise.resolve(null),
        ]);

        const list = prodRes?.data || [];
        setProducts((prev) => (pageNum === 1 ? list : [...prev, ...list]));
        setPage(prodRes?.meta?.current_page || pageNum);
        setLastPage(prodRes?.meta?.last_page || 1);

        if (catRes?.data) setCategories(catRes.data);
      } catch (err) {
        if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
        setError(err?.message || 'Không thể tải thực đơn.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [selectedCat, search, categories.length]
  );

  useEffect(() => {
    const incomingCat = params.category_id ? String(params.category_id) : '';
    setSelectedCat(incomingCat);
    loadData({ pageNum: 1, catId: incomingCat, keyword: search });
    return () => abortRef.current?.abort();
  }, [params.category_id]);

  const handleSelectCategory = (catId) => {
    const nextCat = catId ? String(catId) : '';
    setSelectedCat(nextCat);
    triggerLiquidTransition();
    loadData({ pageNum: 1, catId: nextCat, keyword: search });
  };

  const debounceRef = useRef(null);

  const handleSearchChange = (text) => {
    setSearch(text);
    if (debounceRef.current) clearTimeout(debounceRef.current);
    debounceRef.current = setTimeout(() => {
      loadData({ pageNum: 1, catId: selectedCat, keyword: text.trim() });
    }, 300);
  };

  useEffect(() => {
    AsyncStorage.getItem(SEARCH_HISTORY_KEY)
      .then((raw) => {
        if (raw) setSearchHistory(JSON.parse(raw));
      })
      .catch(() => {});
  }, []);

  const saveSearchHistory = async (term) => {
    const clean = term.trim();
    if (!clean) return;
    const next = [clean, ...searchHistory.filter((item) => item !== clean)].slice(0, 5);
    setSearchHistory(next);
    try {
      await AsyncStorage.setItem(SEARCH_HISTORY_KEY, JSON.stringify(next));
    } catch {}
  };

  const handleSearchSubmit = () => {
    if (debounceRef.current) clearTimeout(debounceRef.current);
    saveSearchHistory(search);
    loadData({ pageNum: 1, catId: selectedCat, keyword: search.trim() });
  };

  const handleLoadMore = () => {
    if (!loading && page < lastPage) {
      loadData({ pageNum: page + 1 });
    }
  };

  const sortedProducts = useMemo(() => {
    if (sortBy === 'default') return products;
    if (sortBy === 'best_seller') return products.filter((p) => p.is_best_seller);
    if (sortBy === 'is_new') return products.filter((p) => p.is_new);
    const copy = [...products];
    const getPrice = (item) => Number(item?.sale_price || item?.price || item?.base_price || 0);
    copy.sort((a, b) => (sortBy === 'price_asc' ? getPrice(a) - getPrice(b) : getPrice(b) - getPrice(a)));
    return copy;
  }, [products, sortBy]);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      <View style={styles.topBar}>
        <View>
          <Text style={[styles.pageTitle, { color: colors.text }]}>Thực đơn</Text>
          <Text style={[styles.pageSub, { color: colors.textMuted }]}>Chọn đồ uống & bánh yêu thích của bạn</Text>
        </View>
      </View>

      {/* Thanh tìm kiếm */}
      <View style={[styles.searchBox, { backgroundColor: colors.surface, borderColor: colors.border }]}>
        <Ionicons name="search" size={18} color="#D97706" />
        <TextInput
          style={[styles.searchInput, { color: colors.text }]}
          placeholder="Tìm cà phê muối, trà sữa ô long, bánh..."
          placeholderTextColor={colors.textMuted}
          value={search}
          onChangeText={handleSearchChange}
          onSubmitEditing={handleSearchSubmit}
          returnKeyType="search"
        />
        {search.length > 0 && (
          <TouchableOpacity
            onPress={() => {
              setSearch('');
              loadData({ pageNum: 1, catId: selectedCat, keyword: '' });
            }}
          >
            <Ionicons name="close-circle" size={18} color="#A8A29E" />
          </TouchableOpacity>
        )}
      </View>

      {searchHistory.length > 0 && search.length === 0 && (
        <View style={styles.historySection}>
          <View style={styles.historyHeader}>
            <Text style={styles.historyTitle}>Tìm kiếm gần đây</Text>
            <TouchableOpacity
              onPress={async () => {
                setSearchHistory([]);
                try {
                  await AsyncStorage.removeItem(SEARCH_HISTORY_KEY);
                } catch {}
              }}
              hitSlop={8}
            >
              <Text style={styles.historyClear}>Xóa</Text>
            </TouchableOpacity>
          </View>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            style={{ flexGrow: 0 }}
            contentContainerStyle={styles.historyScroll}
          >
            {searchHistory.map((term) => (
              <View key={term} style={styles.historyChip}>
                <TouchableOpacity
                  style={styles.historyChipTap}
                  onPress={() => {
                    setSearch(term);
                    loadData({ pageNum: 1, catId: selectedCat, keyword: term });
                  }}
                >
                  <Ionicons name="time-outline" size={13} color="#8C7A6B" />
                  <Text style={styles.historyChipText} numberOfLines={1}>{term}</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  hitSlop={6}
                  onPress={async () => {
                    const next = searchHistory.filter((item) => item !== term);
                    setSearchHistory(next);
                    try {
                      await AsyncStorage.setItem(SEARCH_HISTORY_KEY, JSON.stringify(next));
                    } catch {}
                  }}
                >
                  <Ionicons name="close" size={13} color="#A8A29E" />
                </TouchableOpacity>
              </View>
            ))}
          </ScrollView>
        </View>
      )}

      {/* AI Gợi ý chọn món theo khẩu vị */}
      <View style={styles.moodSection}>
        <View style={styles.moodHeader}>
          <Text style={[styles.moodTitle, { color: colors.text }]}>✨ AI Gợi ý theo khẩu vị</Text>
          <TouchableOpacity onPress={() => router.push('/support-chat')}>
            <Text style={styles.moodLink}>Hỏi AI Barista →</Text>
          </TouchableOpacity>
        </View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.moodScroll}
          contentContainerStyle={styles.moodScrollContent}
        >
          {[
            { label: '☕ Tỉnh táo', kw: 'Cà phê' },
            { label: '🍑 Thanh mát', kw: 'Trà' },
            { label: '🍵 Matcha', kw: 'Matcha' },
            { label: '🧋 Trà sữa', kw: 'Trà sữa' },
            { label: '🥐 Bánh ngọt', kw: 'Bánh' },
          ].map((mood) => {
            const active = search === mood.kw;
            return (
              <TouchableOpacity
                key={mood.label}
                style={[
                  styles.moodChip,
                  {
                    backgroundColor: active ? '#163A24' : colors.surface,
                    borderColor: active ? '#163A24' : colors.border,
                  },
                ]}
                onPress={() => {
                  const nextKw = active ? '' : mood.kw;
                  setSearch(nextKw);
                  setSelectedCat('');
                  loadData({ pageNum: 1, catId: '', keyword: nextKw });
                }}
              >
                <Text style={[styles.moodChipText, { color: active ? '#FFFFFF' : colors.text }]}>
                  {mood.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {/* Danh mục */}
      <View style={styles.filterWrap}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          style={styles.catScroll}
          contentContainerStyle={styles.catScrollContent}
        >
          <Animated.View
            style={selectedCat === '' ? { transform: [{ scale: liquidScaleX }] } : undefined}
          >
            <TouchableOpacity
              style={[
                styles.catChip,
                { backgroundColor: colors.surface, borderColor: colors.border },
                selectedCat === '' && styles.catChipActive,
              ]}
              onPress={() => handleSelectCategory('')}
            >
              <Image
                source={getCategorySticker({ slug: 'combo' })}
                style={styles.catThumb}
                contentFit="contain"
              />
              <Text
                style={[
                  styles.catChipText,
                  { color: colors.textMuted },
                  selectedCat === '' && styles.catChipTextActive,
                ]}
              >
                Tất cả
              </Text>
            </TouchableOpacity>
          </Animated.View>
          {categories.map((cat) => {
            const active = selectedCat === String(cat.id);
            return (
              <Animated.View
                key={cat.id}
                style={active ? { transform: [{ scale: liquidScaleX }] } : undefined}
              >
                <TouchableOpacity
                  style={[
                    styles.catChip,
                    { backgroundColor: colors.surface, borderColor: colors.border },
                    active && styles.catChipActive,
                  ]}
                  onPress={() => handleSelectCategory(cat.id)}
                >
                  <Image
                    source={getCategorySticker(cat)}
                    style={styles.catThumb}
                    contentFit="contain"
                  />
                  <Text
                    style={[
                      styles.catChipText,
                      { color: colors.textMuted },
                      active && styles.catChipTextActive,
                    ]}
                  >
                    {cat.name}
                  </Text>
                </TouchableOpacity>
              </Animated.View>
            );
          })}
        </ScrollView>

        {/* Sắp xếp theo giá */}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.sortScroll}>
          <View style={styles.sortLabelBox}>
            <Ionicons name="swap-vertical-outline" size={14} color="#78716C" />
            <Text style={styles.sortLabel}>Sắp xếp:</Text>
          </View>
          {SORT_OPTIONS.map((opt) => {
            const active = sortBy === opt.key;
            return (
              <TouchableOpacity
                key={opt.key}
                style={[styles.sortChip, active && styles.sortChipActive]}
                onPress={() => setSortBy(opt.key)}
              >
                <Text style={[styles.sortChipText, active && styles.sortChipTextActive]}>
                  {opt.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {/* Danh sách món */}
      {loading && products.length === 0 ? (
        <ProductGridSkeleton count={6} />
      ) : error && products.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadData({ pageNum: 1 })} />
      ) : (
        <Animated.View style={{ flex: 1, opacity: listFade }}>
        <FlatList
          key={`menu-grid-${numColumns}`}
          data={sortedProducts}
          keyExtractor={(item) => String(item.id)}
          numColumns={numColumns}
          columnWrapperStyle={styles.columnWrap}
          contentContainerStyle={styles.listContent}
          ListEmptyComponent={
            <EmptyState
              icon="cafe-outline"
              title="Không tìm thấy món phù hợp"
              subtitle="Hãy thử từ khóa khác hoặc chọn danh mục Tất cả."
            />
          }
          renderItem={({ item, index }) => (
            <StaggerItem index={index} style={{ flex: 1 }}>
              <ProductCard item={item} onPress={() => router.push(`/product/${item.id}`)} />
            </StaggerItem>
          )}
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadData({ pageNum: 1, isRefresh: true })}
              colors={['#D97706']}
            />
          }
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.4}
        />
        </Animated.View>
      )}

      {totalCount > 0 && (
        <ZoomInView style={styles.floatingCartWrap}>
          <SpringTouchable
            style={styles.floatingCartBtn}
            onPress={() => router.push('/(tabs)/cart')}
            scaleTo={0.97}
          >
            <View style={styles.floatingCartLeft}>
              <View style={styles.floatingBadge}>
                <Text style={styles.floatingBadgeText}>{totalCount}</Text>
              </View>
              <Text style={styles.floatingCartLabel}>Món đang chọn</Text>
            </View>
            <View style={styles.floatingCartRight}>
              <Text style={styles.floatingCartTotal}>{formatVND(subtotal)}</Text>
              <Ionicons name="arrow-forward-circle" size={20} color="#FDE68A" />
            </View>
          </SpringTouchable>
        </ZoomInView>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FAF3EB' },
  topBar: { paddingHorizontal: 16, paddingTop: 8, paddingBottom: 4 },
  pageTitle: { fontSize: 22, fontWeight: '800', color: '#1F1612' },
  pageSub: { fontSize: 12, color: '#65564D', marginTop: 2 },
  searchBox: {
    marginHorizontal: 16,
    marginTop: 8,
    marginBottom: 8,
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#ECE1D4',
    paddingHorizontal: 12,
    paddingVertical: 9,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  searchInput: { flex: 1, fontSize: 13, color: '#1F1612' },
  historySection: {
    paddingHorizontal: 16,
    marginBottom: 8,
  },
  historyHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 6,
  },
  historyTitle: {
    fontSize: 11,
    fontWeight: '700',
    color: '#8C7A6B',
  },
  historyClear: {
    fontSize: 11,
    fontWeight: '700',
    color: '#D6455D',
  },
  historyScroll: {
    gap: 8,
    alignItems: 'center',
  },
  historyChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#ECE1D4',
    borderRadius: 14,
    paddingLeft: 10,
    paddingRight: 8,
    paddingVertical: 5,
  },
  historyChipTap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
  },
  historyChipText: {
    fontSize: 12,
    color: '#4A2E1B',
    fontWeight: '600',
    maxWidth: 130,
  },
  moodSection: { paddingHorizontal: 16, paddingTop: 4, marginBottom: 10 },
  moodHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 8,
  },
  moodTitle: { fontSize: 12, fontWeight: '800', color: '#163A24' },
  moodLink: { fontSize: 11, fontWeight: '800', color: '#D97706' },
  moodScroll: { flexGrow: 0 },
  moodScrollContent: { gap: 8, alignItems: 'center', paddingVertical: 2 },
  moodChip: {
    borderWidth: 1,
    paddingHorizontal: 11,
    paddingVertical: 6,
    borderRadius: 12,
  },
  moodChipText: { fontSize: 11, fontWeight: '700' },
  filterWrap: { paddingHorizontal: 16, marginBottom: 12 },
  catScroll: { flexGrow: 0, marginBottom: 10 },
  catScrollContent: { gap: 8, alignItems: 'center', paddingVertical: 2 },
  catChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: '#ECE1D4',
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 20,
  },
  catChipActive: { backgroundColor: '#163A24', borderColor: '#163A24' },
  catThumb: { width: 24, height: 24, borderRadius: 12, backgroundColor: '#FFFFFF' },
  catChipText: { fontSize: 12, fontWeight: '700', color: '#65564D' },
  catChipTextActive: { color: '#FFFFFF' },
  sortScroll: { flexDirection: 'row' },
  sortLabelBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    marginRight: 8,
    paddingVertical: 4,
  },
  sortLabel: { fontSize: 12, color: '#65564D', fontWeight: '600' },
  sortChip: {
    backgroundColor: '#F3EAE0',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 12,
    marginRight: 8,
  },
  sortChipActive: { backgroundColor: '#163A24' },
  sortChipText: { fontSize: 11, fontWeight: '700', color: '#4A2E1B' },
  sortChipTextActive: { color: '#FFFFFF' },
  listContent: { paddingHorizontal: 16, paddingTop: 6, paddingBottom: 88 },
  columnWrap: { gap: 12 },
  floatingCartWrap: {
    position: 'absolute',
    left: 16,
    right: 16,
    bottom: 12,
  },
  floatingCartBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#1C1917',
    borderRadius: 18,
    paddingHorizontal: 16,
    paddingVertical: 12,
    shadowColor: '#1C1917',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.22,
    shadowRadius: 10,
    elevation: 6,
  },
  floatingCartLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  floatingBadge: {
    minWidth: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: '#D97706',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 7,
  },
  floatingBadgeText: { color: '#FFFFFF', fontSize: 12, fontWeight: '800' },
  floatingCartLabel: { color: '#FFFFFF', fontSize: 13, fontWeight: '700' },
  floatingCartRight: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  floatingCartTotal: { color: '#FDE68A', fontSize: 14, fontWeight: '800' },
});
