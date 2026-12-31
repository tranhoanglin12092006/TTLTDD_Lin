import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  Alert,
  Animated,
  Easing,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { menuApi } from '../../src/api/menu.api';
import { ErrorState, LoadingState } from '../../src/components/StateView';
import { BackButton, FadeInSlide, HeartPopButton, SpringTouchable } from '../../src/components/Motion';
import { useCart } from '../../src/context/CartContext';
import { useAppData } from '../../src/context/AppDataContext';
import { formatVND } from '../../src/utils/format';
import { PriceText, QuantityStepper } from '../../src/components/ui';
import BottomSheet from '../../src/components/ui/BottomSheet';
import { triggerLightHaptic, triggerSuccessHaptic } from '../../src/utils/haptics';
import { useTheme } from '../../src/theme';

export default function ProductDetailScreen() {
  const { id } = useLocalSearchParams();
  const router = useRouter();
  const { colors } = useTheme();
  const insets = useSafeAreaInsets();
  const { addItem } = useCart();
  const { isFavorite, toggleFavorite } = useAppData();

  const [product, setProduct] = useState(null);
  const [toppingsPool, setToppingsPool] = useState([]);
  const [reviews, setReviews] = useState([]);
  const [relatedProducts, setRelatedProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const [size, setSize] = useState('M');
  const [sugarLevel, setSugarLevel] = useState('50% (Vừa)');
  const [iceLevel, setIceLevel] = useState('100% (Đá bình thường)');
  const [selectedToppings, setSelectedToppings] = useState([]);
  const [quantity, setQuantity] = useState(1);
  const [note, setNote] = useState('');
  const [toppingSheetOpen, setToppingSheetOpen] = useState(false);
  const [flying, setFlying] = useState(false);
  const flyProgress = useRef(new Animated.Value(0)).current;
  const abortRef = useRef(null);

  const loadDetail = useCallback(async () => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    setLoading(true);
    setError(null);
    try {
      const [prodRes, topRes, revRes] = await Promise.all([
        menuApi.getProductDetail(id, controller.signal),
        menuApi.getToppings(controller.signal),
        menuApi.getReviews({ product_id: id, per_page: 5 }, controller.signal).catch(() => null),
      ]);
      const p = prodRes?.data || null;
      setProduct(p);
      setToppingsPool(topRes?.data || []);
      setReviews(revRes?.data || []);

      if (p?.category_id) {
        menuApi
          .getProducts({ category_id: p.category_id, per_page: 8 }, controller.signal)
          .then((relRes) => {
            const items = (relRes?.data || []).filter((item) => Number(item.id) !== Number(p.id));
            setRelatedProducts(items.slice(0, 6));
          })
          .catch(() => {});
      }

      const cfg = p?.option_config || {};
      const isBakery =
        cfg.item_type === 'bakery' ||
        (p?.category?.slug || '').toLowerCase().includes('banh') ||
        (p?.category?.name || '').toLowerCase().includes('bánh');

      if (isBakery) {
        setSize('Standard');
        setSugarLevel(cfg.default_sugar || 'Vừa phải');
        setIceLevel(cfg.default_serving || 'Để nguội nguyên hộp');
      } else {
        setSize('M');
        setSugarLevel(cfg.default_sugar || '50% (Vừa)');
        setIceLevel(cfg.default_ice || '100% (Đá bình thường)');
      }
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải chi tiết món.');
    } finally {
      setLoading(false);
    }
  }, [id]);

  useEffect(() => {
    loadDetail();
    return () => abortRef.current?.abort();
  }, [loadDetail]);

  const isBakery = useMemo(() => {
    if (!product) return false;
    const cfg = product.option_config || {};
    return (
      cfg.item_type === 'bakery' ||
      (product.category?.slug || '').toLowerCase().includes('banh') ||
      (product.category?.name || '').toLowerCase().includes('bánh')
    );
  }, [product]);

  const sugarOptions = useMemo(() => {
    const opts = product?.option_config?.sugar_options;
    if (Array.isArray(opts) && opts.length > 0) return opts;
    return isBakery
      ? ['Ít ngọt', 'Vừa phải', 'Nhiều ngọt']
      : ['0% (Không đường)', '30% (Ít đường)', '50% (Vừa)', '70%', '100% (Ngọt chuẩn)'];
  }, [product, isBakery]);

  const iceOrServingOptions = useMemo(() => {
    if (isBakery) {
      const srv = product?.option_config?.serving_options;
      return Array.isArray(srv) && srv.length > 0
        ? srv
        : ['Hâm nóng tại quầy', 'Để nguội nguyên hộp'];
    }
    const ice = product?.option_config?.ice_options;
    return Array.isArray(ice) && ice.length > 0
      ? ice
      : ['0% (Không đá)', '30% (Ít đá)', '50%', '70%', '100% (Đá bình thường)', 'Nóng'];
  }, [product, isBakery]);

  const availableToppings = useMemo(() => {
    if (!product || isBakery) return [];
    if (Array.isArray(product.allowed_toppings) && product.allowed_toppings.length > 0) {
      return product.allowed_toppings;
    }
    return toppingsPool;
  }, [product, isBakery, toppingsPool]);

  const toggleTopping = (top) => {
    setSelectedToppings((prev) => {
      const exists = prev.some((t) => t.id === top.id);
      if (exists) return prev.filter((t) => t.id !== top.id);
      const max = product?.max_toppings ?? 5;
      if (prev.length >= max) {
        Alert.alert('Giới hạn topping', `Món này chỉ được chọn tối đa ${max} topping.`);
        return prev;
      }
      return [...prev, { id: top.id, name: top.name, price: Number(top.price || 0) }];
    });
  };

  const unitPrice = useMemo(() => {
    if (!product) return 0;
    const price = Number(product.price || 0);
    const sale = Number(product.sale_price || 0);
    const base = sale > 0 && sale < price ? sale : price;

    let sizePrice = base;
    if (!isBakery) {
      const customSize = (product.sizes || []).find((s) => s.size_code === size);
      if (customSize) {
        sizePrice = Number(customSize.price || base);
      } else if (size === 'M') {
        sizePrice = base + 5000;
      } else if (size === 'L') {
        sizePrice = base + Number(product.size_up_price || 10000);
      } else if (size === 'S') {
        sizePrice = base;
      }
    }

    const toppingSum = selectedToppings.reduce((s, t) => s + Number(t.price || 0), 0);
    return sizePrice + toppingSum;
  }, [product, isBakery, size, selectedToppings]);

  const handleAddToCart = () => {
    if (!product) return;
    addItem({
      product_id: product.id,
      name: product.name,
      image_url: product.image_url,
      size: isBakery ? 'Standard' : size,
      sugar_level: sugarLevel,
      ice_level: iceLevel,
      toppings: selectedToppings,
      note: note.trim(),
      quantity,
      unit_price: unitPrice,
    });
    triggerSuccessHaptic();
    setFlying(true);
    flyProgress.setValue(0);
    Animated.timing(flyProgress, {
      toValue: 1,
      duration: 520,
      easing: Easing.bezier(0.22, 1, 0.36, 1),
      useNativeDriver: true,
    }).start(() => {
      setFlying(false);
      Alert.alert('Đã thêm vào giỏ', `${quantity}x ${product.name} đã được thêm vào giỏ hàng.`, [
        { text: 'Tiếp tục chọn', style: 'cancel' },
        { text: 'Xem giỏ hàng', onPress: () => router.push('/(tabs)/cart') },
      ]);
    });
  };

  if (loading) return <LoadingState message="Đang tải chi tiết món..." />;
  if (error || !product) return <ErrorState message={error || 'Không tìm thấy món.'} onRetry={loadDetail} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['bottom']}>
      <View style={[styles.floatingBackWrap, { top: Math.max(insets.top, 12) + 6 }]}>
        <BackButton floating />
      </View>

      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <Image source={{ uri: product.image_url }} style={styles.heroImg} contentFit="cover" transition={250} cachePolicy="memory-disk" />

        <FadeInSlide delay={40}>
        <View style={[styles.card, { backgroundColor: colors.surface }]}>
          <View style={styles.cardTopRow}>
            <Text style={styles.catLabel}>{product.category?.name}</Text>
            <HeartPopButton
              active={isFavorite(product.id)}
              onPress={() => toggleFavorite(product)}
              size={22}
              style={styles.favBtn}
            />
          </View>
          <Text style={[styles.title, { color: colors.text }]}>{product.name}</Text>
          <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 4 }}>
            <PriceText value={unitPrice} style={styles.price} />
            <Text style={{ fontSize: 11, fontWeight: '700', color: colors.textMuted }}>
              {isBakery ? 'Giá tiêu chuẩn' : `Đơn giá Size ${size}`}
            </Text>
          </View>
          {product.description ? <Text style={[styles.desc, { color: colors.textMuted }]}>{product.description}</Text> : null}

          {/* Size S/M/L (ẩn với Bánh ngọt) */}
          {!isBakery && (
            <View style={styles.section}>
              <Text style={[styles.sectionTitle, { color: colors.text }]}>Chọn kích cỡ (Size)</Text>
              <View style={styles.rowWrap}>
                {[
                  { code: 'S', extra: 'Giá gốc' },
                  { code: 'M', extra: '+5.000đ' },
                  { code: 'L', extra: `+${Math.round(Number(product.size_up_price || 10000) / 1000)}K` },
                ].map((sz) => (
                  <SpringTouchable
                    key={sz.code}
                    scaleTo={0.94}
                    style={[styles.chip, size === sz.code && styles.chipActive]}
                    onPress={() => {
                      triggerLightHaptic();
                      setSize(sz.code);
                    }}
                  >
                    <Text style={[styles.chipText, size === sz.code && styles.chipTextActive]}>
                      Size {sz.code} · {sz.extra}
                    </Text>
                  </SpringTouchable>
                ))}
              </View>
            </View>
          )}

          {/* Mức đường / Độ ngọt */}
          <View style={styles.section}>
            <Text style={[styles.sectionTitle, { color: colors.text }]}>
              {isBakery ? 'Mức độ ngọt của bánh' : 'Mức đường'}
            </Text>
            <View style={styles.rowWrap}>
              {sugarOptions.map((opt) => (
                <SpringTouchable
                  key={opt}
                  scaleTo={0.94}
                  style={[styles.chip, sugarLevel === opt && styles.chipActive]}
                  onPress={() => {
                    triggerLightHaptic();
                    setSugarLevel(opt);
                  }}
                >
                  <Text style={[styles.chipText, sugarLevel === opt && styles.chipTextActive]}>
                    {opt}
                  </Text>
                </SpringTouchable>
              ))}
            </View>
          </View>

          {/* Mức đá hoặc Cách phục vụ bánh */}
          <View style={styles.section}>
            <Text style={[styles.sectionTitle, { color: colors.text }]}>
              {isBakery ? 'Cách phục vụ' : 'Mức đá / Nhiệt độ'}
            </Text>
            <View style={styles.rowWrap}>
              {iceOrServingOptions.map((opt) => (
                <SpringTouchable
                  key={opt}
                  scaleTo={0.94}
                  style={[styles.chip, iceLevel === opt && styles.chipActive]}
                  onPress={() => {
                    triggerLightHaptic();
                    setIceLevel(opt);
                  }}
                >
                  <Text style={[styles.chipText, iceLevel === opt && styles.chipTextActive]}>
                    {opt}
                  </Text>
                </SpringTouchable>
              ))}
            </View>
          </View>

          {/* Topping (ẩn với Bánh ngọt) */}
          {availableToppings.length > 0 && (
            <View style={styles.section}>
              <View style={styles.toppingHeaderRow}>
                <Text style={styles.sectionTitle}>
                  Topping thêm ({selectedToppings.length}/{product.max_toppings ?? 5})
                </Text>
                <TouchableOpacity
                  style={styles.sheetTriggerBtn}
                  onPress={() => setToppingSheetOpen(true)}
                >
                  <Ionicons name="options-outline" size={14} color="#163A24" />
                  <Text style={styles.sheetTriggerText}>Tùy chỉnh nhanh</Text>
                </TouchableOpacity>
              </View>
              {availableToppings.map((top) => {
                const checked = selectedToppings.some((t) => t.id === top.id);
                return (
                  <TouchableOpacity
                    key={top.id}
                    style={[styles.toppingRow, checked && styles.toppingRowActive]}
                    onPress={() => toggleTopping(top)}
                  >
                    <View style={styles.toppingLeft}>
                      <Ionicons
                        name={checked ? 'checkbox' : 'square-outline'}
                        size={20}
                        color={checked ? '#163A24' : '#A8A29E'}
                      />
                      <Text style={styles.toppingName}>{top.name}</Text>
                    </View>
                    <Text style={styles.toppingPrice}>+{formatVND(top.price)}</Text>
                  </TouchableOpacity>
                );
              })}
            </View>
          )}

          {/* Ghi chú */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Ghi chú cho quầy pha chế (tối đa 200 ký tự)</Text>
            <TextInput
              style={styles.noteInput}
              placeholder="Ví dụ: Ít trân châu, giao trước 14h..."
              maxLength={200}
              value={note}
              onChangeText={setNote}
            />
          </View>

          {/* Đánh giá từ khách hàng */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Đánh giá từ khách hàng ({reviews.length})</Text>
            {reviews.length === 0 ? (
              <Text style={styles.emptyReview}>Chưa có đánh giá nào cho món này.</Text>
            ) : (
              reviews.map((rev) => (
                <View key={rev.id} style={styles.reviewCard}>
                  <View style={styles.reviewHeader}>
                    <Text style={styles.reviewerName}>{rev.user?.name || 'Khách hàng'}</Text>
                    <View style={styles.starRow}>
                      {[1, 2, 3, 4, 5].map((star) => (
                        <Ionicons
                          key={star}
                          name={star <= Number(rev.rating || 0) ? 'star' : 'star-outline'}
                          size={13}
                          color="#F59E0B"
                        />
                      ))}
                    </View>
                  </View>
                  {rev.comment ? <Text style={styles.reviewText}>{rev.comment}</Text> : null}
                </View>
              ))
            )}
          </View>
          {/* Món liên quan cùng danh mục */}
          {relatedProducts.length > 0 && (
            <View style={styles.section}>
              <Text style={styles.sectionTitle}>Món liên quan</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                {relatedProducts.map((rel) => {
                  const relPrice = Number(rel.sale_price || rel.price || 0);
                  return (
                    <SpringTouchable
                      key={rel.id}
                      style={styles.relCard}
                      onPress={() => router.replace(`/product/${rel.id}`)}
                    >
                      <Image source={{ uri: rel.image_url }} style={styles.relImg} contentFit="cover" cachePolicy="memory-disk" />
                      <Text style={styles.relName} numberOfLines={2}>
                        {rel.name}
                      </Text>
                      <Text style={styles.relPrice}>{formatVND(relPrice)}</Text>
                    </SpringTouchable>
                  );
                })}
              </ScrollView>
            </View>
          )}
        </View>
        </FadeInSlide>
      </ScrollView>

      {/* Bottom CTA Bar */}
      {flying && product?.image_url ? (
        <Animated.View
          pointerEvents="none"
          style={[
            styles.flyThumbWrap,
            {
              opacity: flyProgress.interpolate({ inputRange: [0, 0.7, 1], outputRange: [1, 0.9, 0] }),
              transform: [
                {
                  translateY: flyProgress.interpolate({
                    inputRange: [0, 1],
                    outputRange: [-220, 26],
                  }),
                },
                {
                  scale: flyProgress.interpolate({
                    inputRange: [0, 0.5, 1],
                    outputRange: [1.15, 0.8, 0.35],
                  }),
                },
              ],
            },
          ]}
        >
          <Image source={{ uri: product.image_url }} style={styles.flyThumbImg} contentFit="cover" />
        </Animated.View>
      ) : null}

      <BottomSheet
        visible={toppingSheetOpen}
        onClose={() => setToppingSheetOpen(false)}
        title={`Tùy chỉnh Topping (${selectedToppings.length}/${product.max_toppings ?? 5})`}
      >
        <ScrollView style={{ maxHeight: 320 }} showsVerticalScrollIndicator={false}>
          {availableToppings.map((top) => {
            const checked = selectedToppings.some((t) => t.id === top.id);
            return (
              <TouchableOpacity
                key={top.id}
                style={[styles.toppingRow, checked && styles.toppingRowActive]}
                onPress={() => toggleTopping(top)}
              >
                <View style={styles.toppingLeft}>
                  <Ionicons
                    name={checked ? 'checkbox' : 'square-outline'}
                    size={20}
                    color={checked ? '#163A24' : '#A8A29E'}
                  />
                  <Text style={styles.toppingName}>{top.name}</Text>
                </View>
                <Text style={styles.toppingPrice}>+{formatVND(top.price)}</Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
        <TouchableOpacity
          style={styles.sheetDoneBtn}
          onPress={() => setToppingSheetOpen(false)}
        >
          <Text style={styles.sheetDoneText}>Xác nhận ({formatVND(unitPrice * quantity)})</Text>
        </TouchableOpacity>
      </BottomSheet>

      <View style={[styles.footer, { backgroundColor: colors.surface, borderTopColor: colors.border }]}>
        <View style={styles.qtyWrap}>
          <QuantityStepper value={quantity} min={1} max={20} onChange={(next) => setQuantity(next)} />
        </View>

        {Number(product.stock ?? 1) <= 0 || product.status === false ? (
          <View style={[styles.addBtn, { flex: 1, backgroundColor: '#A8A29E' }]}>
            <Text style={styles.addBtnText}>Tạm hết hàng</Text>
          </View>
        ) : (
          <SpringTouchable containerStyle={{ flex: 1 }} style={styles.addBtn} onPress={handleAddToCart} scaleTo={0.97}>
            <View style={styles.addBtnInner}>
              <Text style={styles.addBtnText} numberOfLines={1}>
                Thêm · {formatVND(unitPrice * quantity)}
              </Text>
              <Ionicons name="cart-outline" size={18} color="#FFFFFF" />
            </View>
          </SpringTouchable>
        )}
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: '#FFFBEB' },
  floatingBackWrap: { position: 'absolute', left: 16, zIndex: 20 },
  scroll: { paddingBottom: 28 },
  heroImg: { width: '100%', height: 270, backgroundColor: '#FEF3C7' },
  card: {
    marginTop: -18,
    backgroundColor: '#FFFFFF',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    padding: 18,
  },
  catLabel: { fontSize: 12, fontWeight: '700', color: '#D97706' },
  cardTopRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  favBtn: {
    width: 36,
    height: 36,
    borderRadius: 18,
    backgroundColor: '#FFFBEB',
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  title: { fontSize: 22, fontWeight: '800', color: '#1C1917', marginTop: 4 },
  price: { fontSize: 18, fontWeight: '800', color: '#B45309', marginTop: 6 },
  desc: { fontSize: 13, color: '#57534E', lineHeight: 20, marginTop: 8 },
  section: { marginTop: 18 },
  sectionTitle: { fontSize: 13, fontWeight: '800', color: '#1C1917', marginBottom: 8 },
  rowWrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: {
    paddingHorizontal: 13,
    paddingVertical: 8,
    borderRadius: 12,
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
  },
  chipActive: { backgroundColor: '#163A24', borderColor: '#163A24' },
  chipText: { fontSize: 12, fontWeight: '700', color: '#4A2E1B' },
  chipTextActive: { color: '#FFFFFF' },
  toppingRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#ECE1D4',
    marginBottom: 8,
  },
  toppingRowActive: { borderColor: '#163A24', backgroundColor: '#E8F0EB' },
  toppingHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  sheetTriggerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 10,
    backgroundColor: '#E8F0EB',
  },
  sheetTriggerText: { fontSize: 11, fontWeight: '700', color: '#163A24' },
  sheetDoneBtn: {
    marginTop: 12,
    backgroundColor: '#163A24',
    borderRadius: 14,
    paddingVertical: 13,
    alignItems: 'center',
  },
  sheetDoneText: { color: '#FFFFFF', fontSize: 14, fontWeight: '800' },
  flyThumbWrap: {
    position: 'absolute',
    alignSelf: 'center',
    bottom: 72,
    zIndex: 50,
    width: 58,
    height: 58,
    borderRadius: 29,
    borderWidth: 2,
    borderColor: '#E6C67A',
    overflow: 'hidden',
    backgroundColor: '#FFFFFF',
    elevation: 10,
  },
  flyThumbImg: { width: '100%', height: '100%' },
  toppingLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  toppingName: { fontSize: 13, fontWeight: '600', color: '#1F1612' },
  toppingPrice: { fontSize: 13, fontWeight: '700', color: '#4A2E1B' },
  noteInput: {
    backgroundColor: '#FAFAF9',
    borderWidth: 1,
    borderColor: '#E7E5E4',
    borderRadius: 12,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
  },
  emptyReview: { fontSize: 12, color: '#78716C', fontStyle: 'italic' },
  reviewCard: {
    backgroundColor: '#FAFAF9',
    borderRadius: 12,
    padding: 12,
    borderWidth: 1,
    borderColor: '#E7E5E4',
    marginBottom: 8,
  },
  reviewHeader: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  reviewerName: { fontSize: 13, fontWeight: '700', color: '#1C1917' },
  starRow: { flexDirection: 'row', gap: 2 },
  reviewText: { fontSize: 12, color: '#44403C', marginTop: 4, lineHeight: 18 },
  footer: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: '#FFFFFF',
    borderTopWidth: 1,
    borderTopColor: '#F5E6D3',
  },
  qtyWrap: {
    flexShrink: 0,
  },
  qtyBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#F5F5F4',
    borderRadius: 14,
    padding: 4,
  },
  qtyBtn: { padding: 8 },
  qtyText: { fontSize: 15, fontWeight: '800', paddingHorizontal: 10 },
  addBtn: {
    width: '100%',
    minHeight: 48,
    backgroundColor: '#163A24',
    borderRadius: 14,
    paddingVertical: 13,
    paddingHorizontal: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  addBtnInner: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
  },
  addBtnText: { color: '#FFFFFF', fontSize: 14, fontWeight: '800' },
  relCard: {
    width: 132,
    backgroundColor: '#FFFBEB',
    borderRadius: 16,
    padding: 8,
    marginRight: 10,
    borderWidth: 1,
    borderColor: '#F5E6D3',
  },
  relImg: { width: '100%', height: 88, borderRadius: 12, backgroundColor: '#FEF3C7' },
  relName: { fontSize: 12, fontWeight: '700', color: '#1C1917', marginTop: 6, minHeight: 32 },
  relPrice: { fontSize: 12, fontWeight: '800', color: '#B45309', marginTop: 2 },
});
