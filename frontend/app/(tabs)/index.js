import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Animated,
  Easing,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  useWindowDimensions,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../../src/api/menu.api';
import { useAuth } from '../../src/context/AuthContext';
import { useAppData } from '../../src/context/AppDataContext';
import ProductCard from '../../src/components/ProductCard';
import { EmptyState, ErrorState } from '../../src/components/StateView';
import { ProductGridSkeleton } from '../../src/components/SkeletonLoader';
import { FadeInSlide, SpringTouchable, StaggerItem } from '../../src/components/Motion';
import { formatVND, getCategorySticker } from '../../src/utils/format';
import { useTheme } from '../../src/theme';

const SEARCH_HINTS = [
  'Tìm cà phê muối…',
  'Tìm trà đào cam sả…',
  'Tìm trà sữa kem cheese…',
  'Tìm croissant bơ Pháp…',
];

function FlashCountdownBadge() {
  const [remain, setRemain] = useState(() => {
    const now = new Date();
    const slotEndHour = Math.min(24, (Math.floor(now.getHours() / 3) + 1) * 3);
    const end = new Date(now);
    end.setHours(slotEndHour, 0, 0, 0);
    return Math.max(0, Math.floor((end.getTime() - now.getTime()) / 1000));
  });

  useEffect(() => {
    const t = setInterval(() => {
      const now = new Date();
      const slotEndHour = Math.min(24, (Math.floor(now.getHours() / 3) + 1) * 3);
      const end = new Date(now);
      end.setHours(slotEndHour, 0, 0, 0);
      setRemain(Math.max(0, Math.floor((end.getTime() - now.getTime()) / 1000)));
    }, 1000);
    return () => clearInterval(t);
  }, []);

  const h = String(Math.floor(remain / 3600)).padStart(2, '0');
  const m = String(Math.floor((remain % 3600) / 60)).padStart(2, '0');
  const s = String(remain % 60).padStart(2, '0');

  return (
    <View style={{ backgroundColor: '#FFE4E6', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 8 }}>
      <Text style={{ color: '#E11D48', fontSize: 11, fontWeight: '900' }}>{`${h}:${m}:${s}`}</Text>
    </View>
  );
}

export default function HomeScreen() {
  const router = useRouter();
  const { width } = useWindowDimensions();
  const numColumns = width >= 768 ? 3 : 2;
  const isCompact = width < 360;
  const { user, isAuthenticated } = useAuth();
  const { selectedAddress, favorites } = useAppData();
  const { colors } = useTheme();

  const [banners, setBanners] = useState([]);
  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);
  const [hintIdx, setHintIdx] = useState(0);
  const [bannerIdx, setBannerIdx] = useState(0);
  const [bannerPaused, setBannerPaused] = useState(false);
  const abortRef = useRef(null);
  const scrollY = useRef(new Animated.Value(0)).current;
  const floatAnim = useRef(new Animated.Value(0)).current;

  const promoSlides = banners.length > 1 ? banners : [
    {
      id: 's1',
      title: banners[0]?.title || 'Ưu đãi hôm nay',
      subtitle: banners[0]?.subtitle || 'Giảm ngay',
      highlight: '30%',
      image_url: banners[0]?.image_url,
    },
    {
      id: 's2',
      title: 'Thành viên Vàng',
      subtitle: 'Tích điểm đổi quà',
      highlight: 'x2 Điểm',
      image_url: null,
    },
    {
      id: 's3',
      title: 'Freeship đơn từ 150k',
      subtitle: 'Giao nóng tận nơi',
      highlight: '0đ Ship',
      image_url: null,
    },
  ];

  useEffect(() => {
    if (bannerPaused) return undefined;
    const timer = setInterval(() => {
      setBannerIdx((prev) => (prev + 1) % promoSlides.length);
    }, 7000);
    return () => clearInterval(timer);
  }, [bannerPaused, promoSlides.length]);

  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(floatAnim, {
          toValue: 1,
          duration: 4200,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
        Animated.timing(floatAnim, {
          toValue: 0,
          duration: 4200,
          easing: Easing.inOut(Easing.sin),
          useNativeDriver: true,
        }),
      ])
    );
    loop.start();
    return () => loop.stop();
  }, [floatAnim]);

  useEffect(() => {
    const id = setInterval(() => {
      setHintIdx((prev) => (prev + 1) % SEARCH_HINTS.length);
    }, 5000);
    return () => clearInterval(id);
  }, []);

  const flashProducts = useMemo(() => {
    const discounted = products.filter(
      (p) => Number(p.sale_price) > 0 && Number(p.sale_price) < Number(p.price)
    );
    return (discounted.length > 0 ? discounted : products).slice(0, 6);
  }, [products]);

  const loadData = useCallback(async ({ isRefresh = false } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else setLoading(true);
    setError(null);

    try {
      const bundle = await menuApi.getHomeBundle(controller.signal);
      const data = bundle?.data || {};
      setBanners(data.banners || []);
      setCategories(data.categories || []);
      setProducts(data.products || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải dữ liệu trang chủ.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadData();
    return () => abortRef.current?.abort();
  }, [loadData]);

  const heroBanner = promoSlides[bannerIdx % promoSlides.length] || banners[0];
  const personalizedList = React.useMemo(() => {
    const favCatIds = new Set((favorites || []).map((f) => f.category_id).filter(Boolean));
    const matched = products.filter((p) => favCatIds.has(p.category_id) || p.is_best_seller || p.is_new);
    return (matched.length > 0 ? matched : products).slice(0, 6);
  }, [products, favorites]);
  const locationLabel = selectedAddress?.address
    ? selectedAddress.address.split(',').slice(-1)[0].trim()
    : 'TP. Hồ Chí Minh';

  const floatTranslateY = floatAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [-3, 3],
  });
  const floatRotate = floatAnim.interpolate({
    inputRange: [0, 1],
    outputRange: ['-1deg', '1deg'],
  });
  const floatScale = floatAnim.interpolate({
    inputRange: [0, 1],
    outputRange: [1, 1.015],
  });
  const parallaxY = scrollY.interpolate({
    inputRange: [-60, 0, 180],
    outputRange: [-18, 0, 34],
    extrapolate: 'clamp',
  });
  const parallaxOpacity = scrollY.interpolate({
    inputRange: [0, 140],
    outputRange: [1, 0.35],
    extrapolate: 'clamp',
  });

  const renderHeader = () => (
    <View style={styles.headerWrap}>
      {/* Khối Hero xanh rêu đậm + ánh sáng vàng champagne + glassmorphism */}
      <LinearGradient
        colors={[colors.primaryDark || '#102A1A', colors.primary, '#1E4B30']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.heroBlock}
      >
        {/* Vầng sáng champagne trang trí */}
        <Animated.View
          pointerEvents="none"
          style={[
            styles.champagneOrb,
            {
              opacity: parallaxOpacity,
              transform: [{ translateY: parallaxY }],
            },
          ]}
        />

        <View style={styles.heroTopRow}>
          <TouchableOpacity
            style={[styles.locationBtn, styles.glassPill]}
            onPress={() => router.push('/addresses')}
          >
            <Ionicons name="location" size={15} color="#E6C67A" />
            <Text style={styles.locationText} numberOfLines={1}>
              {locationLabel}
            </Text>
            <Ionicons name="chevron-down" size={14} color="#D8E6DD" />
          </TouchableOpacity>
          <View style={styles.heroActions}>
            <TouchableOpacity style={styles.heroIconBtn} onPress={() => router.push('/favorites')}>
              <Ionicons name="heart-outline" size={19} color="#FFFFFF" />
            </TouchableOpacity>
            <TouchableOpacity style={styles.heroIconBtn} onPress={() => router.push('/notifications')}>
              <Ionicons name="notifications-outline" size={19} color="#FFFFFF" />
            </TouchableOpacity>
          </View>
        </View>

        <FadeInSlide delay={30}>
          <View
            style={styles.promoRow}
            onTouchStart={() => setBannerPaused(true)}
            onTouchEnd={() => setBannerPaused(false)}
          >
            <View style={styles.promoLeft}>
              <View style={styles.glassTag}>
                <Ionicons name="sparkles" size={11} color="#E6C67A" />
                <Text style={styles.glassTagText}>MILKYWAY SIGNATURE</Text>
              </View>
              <Text style={styles.promoEyebrow}>
                {heroBanner?.title || 'Ưu đãi hôm nay'}
              </Text>
              <Text style={styles.promoHeadline}>
                {heroBanner?.subtitle || 'Giảm ngay'}
              </Text>
              <Text style={styles.promoPercent}>{heroBanner?.highlight || '30%'}</Text>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 10 }}>
                <SpringTouchable
                  style={[styles.promoBtn, { marginTop: 0 }]}
                  onPress={() => router.push('/(tabs)/menu')}
                  scaleTo={0.95}
                >
                  <Text style={styles.promoBtnText}>Đặt ngay →</Text>
                </SpringTouchable>
                <View style={{ flexDirection: 'row', gap: 5 }}>
                  {promoSlides.map((sl, i) => (
                    <TouchableOpacity key={sl.id || i} onPress={() => setBannerIdx(i)}>
                      <View
                        style={{
                          width: i === bannerIdx ? 16 : 6,
                          height: 6,
                          borderRadius: 3,
                          backgroundColor: i === bannerIdx ? '#E6C67A' : 'rgba(255,255,255,0.35)',
                        }}
                      />
                    </TouchableOpacity>
                  ))}
                </View>
              </View>
            </View>

            {/* 3D Floating Drink dịu nhẹ */}
            <Animated.View
              style={[
                styles.promoVisualOuter,
                {
                  opacity: parallaxOpacity,
                  transform: [
                    { translateY: parallaxY },
                    { translateY: floatTranslateY },
                    { rotateZ: floatRotate },
                    { scale: floatScale },
                  ],
                },
              ]}
            >
              <View style={[styles.promoVisualWrap, isCompact && { width: 98, height: 98 }]}>
                <Image
                  source={
                    heroBanner?.image_url
                      ? { uri: heroBanner.image_url }
                      : require('../../assets/categories/cat_milk_tea.jpg')
                  }
                  style={styles.promoVisual}
                  contentFit="cover"
                />
              </View>
            </Animated.View>
          </View>
        </FadeInSlide>
      </LinearGradient>

      {/* Thanh tìm kiếm nhanh */}
      <View style={styles.bodyPad}>
        <SpringTouchable
          style={[styles.quickSearch, { backgroundColor: colors.surface, borderColor: colors.border }]}
          onPress={() => router.push('/(tabs)/menu')}
          scaleTo={0.98}
        >
          <Ionicons name="search-outline" size={18} color={colors.primary} />
          <Text style={[styles.quickSearchText, { color: colors.textMuted }]}>
            {SEARCH_HINTS[hintIdx]}
          </Text>
          <TouchableOpacity
            style={[styles.loyaltyPill, { backgroundColor: colors.primaryLight }]}
            onPress={() => router.push(isAuthenticated ? '/vouchers' : '/(auth)/login')}
          >
            <Text style={[styles.loyaltyPillText, { color: colors.primary }]}>
              {isAuthenticated ? `${user?.loyalty_points || 0} điểm` : 'Ưu đãi'}
            </Text>
          </TouchableOpacity>
        </SpringTouchable>

        {/* Hàng danh mục sticker kawaii */}
        {categories.length > 0 && (
          <View style={styles.sectionBlock}>
            <ScrollView horizontal showsHorizontalScrollIndicator={false}>
              {categories.map((cat) => (
                <SpringTouchable
                  key={cat.id}
                  style={styles.catCard}
                  onPress={() => router.push(`/(tabs)/menu?category_id=${cat.id}`)}
                  scaleTo={0.95}
                >
                  <View style={[styles.catIconBox, { backgroundColor: colors.surface, borderColor: colors.border }]}>
                    <Image source={getCategorySticker(cat)} style={styles.catSticker} contentFit="contain" />
                  </View>
                  <Text style={[styles.catName, { color: colors.text }]} numberOfLines={1}>
                    {cat.name}
                  </Text>
                </SpringTouchable>
              ))}
            </ScrollView>
          </View>
        )}

        {/* AI Barista Pick theo khung giờ */}
        <SpringTouchable
          style={{
            marginBottom: 12,
            borderRadius: 18,
            padding: 14,
            backgroundColor: colors.surface,
            borderWidth: 1,
            borderColor: colors.border,
            flexDirection: 'row',
            alignItems: 'center',
            gap: 12,
          }}
          onPress={() => router.push('/support-chat')}
          scaleTo={0.97}
        >
          <View
            style={{
              width: 42,
              height: 42,
              borderRadius: 14,
              backgroundColor: '#E8F0EB',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            <Ionicons name="sparkles" size={20} color="#163A24" />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={{ fontSize: 12, fontWeight: '800', color: '#163A24' }}>
              AI Barista · Gợi ý thông minh
            </Text>
            <Text style={{ fontSize: 12, color: colors.textMuted, marginTop: 2 }} numberOfLines={2}>
              {new Date().getHours() < 11
                ? 'Buổi sáng tỉnh táo: Thử ngay Cà phê muối hoặc Bạc xỉu ít ngọt!'
                : new Date().getHours() < 15
                ? 'Buổi trưa giải nhiệt: Trà đào cam sả hoặc Matcha Uji mát lạnh!'
                : 'Chiều tối thư giãn: Trà sữa Ô long nướng ít đá hoặc Bánh Tiramisu!'}
            </Text>
          </View>
          <Text style={{ fontSize: 12, fontWeight: '800', color: '#D97706' }}>Hỏi AI →</Text>
        </SpringTouchable>

        {/* ⚡ Flash Sale & Kho Voucher */}
        <SpringTouchable
          style={{
            marginBottom: 14,
            borderRadius: 18,
            padding: 14,
            backgroundColor: '#163A24',
            flexDirection: 'row',
            alignItems: 'center',
            justifyContent: 'space-between',
          }}
          onPress={() => router.push('/vouchers')}
          scaleTo={0.97}
        >
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 }}>
            <View style={{ width: 38, height: 38, borderRadius: 12, backgroundColor: 'rgba(230,198,122,0.2)', alignItems: 'center', justifyContent: 'center' }}>
              <Ionicons name="pricetag" size={18} color="#E6C67A" />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={{ color: '#FFFFFF', fontSize: 13, fontWeight: '800' }}>Kho Voucher & Mã giảm giá</Text>
              <Text style={{ color: '#D8E6DD', fontSize: 11, marginTop: 2 }}>Lưu mã ưu đãi & đổi điểm thành viên</Text>
            </View>
          </View>
          <Text style={{ color: '#E6C67A', fontSize: 12, fontWeight: '800' }}>Xem mã →</Text>
        </SpringTouchable>

        {flashProducts.length > 0 && (
          <View style={styles.sectionBlock}>
            <View style={styles.sectionHeader}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                <Text style={[styles.sectionTitle, { color: '#E11D48' }]}>⚡ Flash Sale</Text>
                <FlashCountdownBadge />
              </View>
              <TouchableOpacity onPress={() => router.push('/(tabs)/menu')}>
                <Text style={[styles.seeAll, { color: colors.primary }]}>Săn ngay →</Text>
              </TouchableOpacity>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false}>
              {flashProducts.map((item) => {
                const orig = Number(item.price || 0);
                const sale = Number(item.sale_price || 0);
                const hasRealSale = sale > 0 && sale < orig;
                const finalPrice = hasRealSale ? sale : Math.round(orig * 0.85);
                const pct = hasRealSale ? Math.round(((orig - sale) / orig) * 100) : 15;
                return (
                  <SpringTouchable
                    key={`flash-${item.id}`}
                    style={[styles.recCard, { backgroundColor: colors.surface, borderColor: colors.border }]}
                    onPress={() => router.push(`/product/${item.id}`)}
                    scaleTo={0.96}
                  >
                    <View>
                      <Image source={{ uri: item.image_url }} style={styles.recImg} contentFit="cover" cachePolicy="memory-disk" />
                      <View style={{ position: 'absolute', top: 6, left: 6, backgroundColor: '#E11D48', paddingHorizontal: 6, paddingVertical: 2, borderRadius: 6 }}>
                        <Text style={{ color: '#FFFFFF', fontSize: 10, fontWeight: '900' }}>-{pct}%</Text>
                      </View>
                    </View>
                    <View style={styles.recBody}>
                      <Text style={[styles.recName, { color: colors.text }]} numberOfLines={1}>
                        {item.name}
                      </Text>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 5, marginTop: 2 }}>
                        <Text style={[styles.recPrice, { color: '#E11D48' }]}>{formatVND(finalPrice)}</Text>
                        <Text style={{ fontSize: 10, color: colors.textMuted, textDecorationLine: 'line-through' }}>
                          {formatVND(orig)}
                        </Text>
                      </View>
                    </View>
                  </SpringTouchable>
                );
              })}
            </ScrollView>
          </View>
        )}

        {/* Cá nhân hóa đề xuất đồ uống */}
        {personalizedList.length > 0 && (
          <View style={styles.sectionBlock}>
            <View style={styles.sectionHeader}>
              <Text style={[styles.sectionTitle, { color: colors.text }]}>
                {isAuthenticated ? `Gợi ý cho ${user?.name?.split(' ').slice(-1)[0] || 'bạn'}` : 'Đề xuất riêng cho bạn'}
              </Text>
              <Text style={{ fontSize: 11, fontWeight: '700', color: colors.gold }}>Signature</Text>
            </View>
            <ScrollView horizontal showsHorizontalScrollIndicator={false}>
              {personalizedList.map((item) => {
                const price = Number(item.sale_price || item.price || 0);
                return (
                  <SpringTouchable
                    key={`rec-${item.id}`}
                    style={[styles.recCard, { backgroundColor: colors.surface, borderColor: colors.border }]}
                    onPress={() => router.push(`/product/${item.id}`)}
                    scaleTo={0.96}
                  >
                    <Image source={{ uri: item.image_url }} style={styles.recImg} contentFit="cover" cachePolicy="memory-disk" />
                    <View style={styles.recBody}>
                      <Text style={[styles.recName, { color: colors.text }]} numberOfLines={1}>
                        {item.name}
                      </Text>
                      <Text style={[styles.recPrice, { color: colors.primary }]}>{formatVND(price)}</Text>
                    </View>
                  </SpringTouchable>
                );
              })}
            </ScrollView>
          </View>
        )}

        {/* Tiêu đề Sản phẩm nổi bật */}
        <View style={styles.sectionHeader}>
          <Text style={[styles.sectionTitle, { color: colors.text }]}>Sản phẩm nổi bật</Text>
          <TouchableOpacity onPress={() => router.push('/(tabs)/menu')}>
            <Text style={[styles.seeAll, { color: colors.primary }]}>Xem tất cả →</Text>
          </TouchableOpacity>
        </View>
      </View>
    </View>
  );

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top']}>
      {loading && products.length === 0 ? (
        <View style={{ flex: 1 }}>
          {renderHeader()}
          <ProductGridSkeleton count={4} />
        </View>
      ) : error && products.length === 0 ? (
        <ErrorState message={error} onRetry={() => loadData()} />
      ) : (
        <Animated.FlatList
          key={`home-grid-${numColumns}`}
          data={products}
          keyExtractor={(item) => String(item.id)}
          numColumns={numColumns}
          columnWrapperStyle={styles.columnWrap}
          contentContainerStyle={styles.listContent}
          onScroll={Animated.event(
            [{ nativeEvent: { contentOffset: { y: scrollY } } }],
            { useNativeDriver: true }
          )}
          scrollEventThrottle={16}
          ListHeaderComponent={renderHeader()}
          ListEmptyComponent={
            <EmptyState
              icon="cafe-outline"
              title="Chưa có món nổi bật"
              subtitle="Kéo xuống để làm mới thực đơn."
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
              onRefresh={() => loadData({ isRefresh: true })}
              colors={[colors.primary]}
            />
          }
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  headerWrap: { marginBottom: 4 },
  heroBlock: {
    marginHorizontal: -16,
    paddingHorizontal: 18,
    paddingTop: 10,
    paddingBottom: 22,
    borderBottomLeftRadius: 28,
    borderBottomRightRadius: 28,
    overflow: 'hidden',
    position: 'relative',
  },
  champagneOrb: {
    position: 'absolute',
    right: -28,
    top: 26,
    width: 190,
    height: 190,
    borderRadius: 95,
    backgroundColor: 'rgba(230, 198, 122, 0.16)',
  },
  heroTopRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 14,
  },
  locationBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    maxWidth: '72%',
  },
  glassPill: {
    backgroundColor: 'rgba(255,255,255,0.12)',
    borderWidth: 1,
    borderColor: 'rgba(230, 198, 122, 0.35)',
    borderRadius: 18,
    paddingHorizontal: 11,
    paddingVertical: 6,
  },
  glassTag: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: 5,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(230, 198, 122, 0.45)',
    borderRadius: 12,
    paddingHorizontal: 8,
    paddingVertical: 3,
    marginBottom: 6,
  },
  glassTagText: {
    color: '#F7E7B7',
    fontSize: 9,
    fontWeight: '800',
    letterSpacing: 0.7,
  },
  locationText: { color: '#FFFFFF', fontSize: 13, fontWeight: '700' },
  heroActions: { flexDirection: 'row', gap: 8 },
  heroIconBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(230, 198, 122, 0.25)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  promoRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 12,
  },
  promoLeft: { flex: 1 },
  promoEyebrow: { color: '#D8E6DD', fontSize: 12, fontWeight: '600' },
  promoHeadline: { color: '#FFFFFF', fontSize: 20, fontWeight: '800', marginTop: 2 },
  promoPercent: { color: '#E6C67A', fontSize: 34, fontWeight: '900', lineHeight: 38 },
  promoBtn: {
    marginTop: 10,
    alignSelf: 'flex-start',
    backgroundColor: '#FFF8F0',
    paddingHorizontal: 16,
    paddingVertical: 8,
    borderRadius: 20,
  },
  promoBtnText: { color: '#163A24', fontSize: 12, fontWeight: '800' },
  promoVisualOuter: {
    shadowColor: '#E6C67A',
    shadowOpacity: 0.35,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 8 },
    elevation: 8,
  },
  promoVisualWrap: {
    width: 124,
    height: 124,
    borderRadius: 28,
    overflow: 'hidden',
    backgroundColor: '#264F36',
    borderWidth: 2,
    borderColor: 'rgba(230, 198, 122, 0.55)',
  },
  promoVisual: { width: '100%', height: '100%' },
  bodyPad: { paddingTop: 14 },
  quickSearch: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderRadius: 16,
    paddingHorizontal: 14,
    paddingVertical: 10,
    marginBottom: 14,
    borderWidth: 1,
  },
  quickSearchText: { flex: 1, fontSize: 13, fontWeight: '500' },
  loyaltyPill: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 10 },
  loyaltyPillText: { fontSize: 11, fontWeight: '800' },
  sectionBlock: { marginBottom: 16 },
  catCard: {
    width: 78,
    alignItems: 'center',
    marginRight: 10,
  },
  catIconBox: {
    width: 60,
    height: 60,
    borderRadius: 18,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 6,
    overflow: 'hidden',
  },
  catSticker: { width: 50, height: 50 },
  catName: { fontSize: 11, fontWeight: '700', textAlign: 'center' },
  recCard: {
    width: 156,
    borderRadius: 18,
    borderWidth: 1,
    marginRight: 10,
    overflow: 'hidden',
  },
  recImg: {
    width: '100%',
    height: 92,
    backgroundColor: '#FAF3EB',
  },
  recBody: {
    padding: 10,
  },
  recName: {
    fontSize: 12,
    fontWeight: '700',
  },
  recPrice: {
    fontSize: 12,
    fontWeight: '800',
    marginTop: 2,
  },
  sectionHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  sectionTitle: { fontSize: 16, fontWeight: '800' },
  seeAll: { fontSize: 12, fontWeight: '700' },
  listContent: { paddingHorizontal: 16, paddingBottom: 24 },
  columnWrap: { gap: 12 },
});
