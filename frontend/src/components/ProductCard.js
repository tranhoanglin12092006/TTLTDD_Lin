import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';
import { formatVND } from '../utils/format';
import { useCart } from '../context/CartContext';
import { useAppData } from '../context/AppDataContext';
import { HeartPopButton, QuickAddButton, SpringTouchable } from './Motion';

export default function ProductCard({ item, onPress }) {
  const { addItem } = useCart();
  const { isFavorite, toggleFavorite } = useAppData();

  const price = Number(item.price || 0);
  const sale = Number(item.sale_price || 0);
  const hasDiscount = sale > 0 && sale < price;
  const displayPrice = hasDiscount ? sale : price;
  const outOfStock =
    Number(item.stock ?? 1) <= 0 || item.status === false || item.is_available === false;
  const fav = isFavorite(item.id);

  const handleQuickAdd = () => {
    if (outOfStock) return;
    const isBakery =
      item?.option_config?.item_type === 'bakery' ||
      (item?.category?.slug || '').toLowerCase().includes('banh') ||
      (item?.category?.name || '').toLowerCase().includes('bánh');

    addItem({
      product_id: item.id,
      name: item.name,
      image_url: item.image_url,
      size: isBakery ? 'Standard' : 'M',
      sugar_level: isBakery ? 'Vừa phải' : '50% (Vừa)',
      ice_level: isBakery ? 'Không áp dụng' : '100% (Đá bình thường)',
      toppings: [],
      note: '',
      quantity: 1,
      unit_price: displayPrice,
    });
  };

  return (
    <SpringTouchable
      containerStyle={styles.cardWrap}
      style={[styles.card, outOfStock && { opacity: 0.6 }]}
      onPress={onPress}
      scaleTo={0.96}
    >
      <View style={styles.imageBox}>
        <Image
          source={{ uri: item.image_url }}
          style={styles.image}
          contentFit="cover"
          cachePolicy="memory-disk"
          transition={180}
        />
        {outOfStock ? (
          <View style={styles.badgeOut}>
            <Text style={styles.badgeText}>Hết hàng</Text>
          </View>
        ) : item.is_best_seller ? (
          <View style={styles.badgeHot}>
            <Text style={styles.badgeText}>Best Seller</Text>
          </View>
        ) : null}
        {!outOfStock && hasDiscount && (
          <View style={styles.badgeSale}>
            <Text style={styles.badgeText}>Giảm giá</Text>
          </View>
        )}
        <HeartPopButton
          active={fav}
          onPress={() => toggleFavorite(item)}
          size={16}
          style={styles.heartFloat}
        />
      </View>

      <View style={styles.body}>
        <Text style={styles.catText} numberOfLines={1}>
          {item.category?.name || 'Đồ uống'}
        </Text>
        <Text style={styles.nameText} numberOfLines={2}>
          {item.name}
        </Text>
        <View style={styles.bottomRow}>
          <View style={styles.priceRow}>
            <Text style={styles.priceText}>{formatVND(displayPrice)}</Text>
            {hasDiscount && <Text style={styles.oldPrice}>{formatVND(price)}</Text>}
          </View>
          <QuickAddButton onPress={handleQuickAdd} disabled={outOfStock} />
        </View>
      </View>
    </SpringTouchable>
  );
}

const styles = StyleSheet.create({
  cardWrap: {
    flex: 1,
    minWidth: 0,
  },
  card: {
    flex: 1,
    minWidth: 0,
    backgroundColor: '#FFFFFF',
    borderRadius: 20,
    overflow: 'hidden',
    borderWidth: 1,
    borderColor: '#ECE1D4',
    marginBottom: 12,
    shadowColor: '#3A2417',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.07,
    shadowRadius: 8,
    elevation: 3,
  },
  imageBox: {
    height: 158,
    backgroundColor: '#F5ECE2',
    position: 'relative',
  },
  image: {
    width: '100%',
    height: '100%',
  },
  badgeHot: {
    position: 'absolute',
    top: 8,
    left: 8,
    backgroundColor: '#163A24',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  badgeOut: {
    position: 'absolute',
    top: 8,
    left: 8,
    backgroundColor: '#57534E',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  badgeSale: {
    position: 'absolute',
    top: 8,
    right: 8,
    backgroundColor: '#E11D48',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 8,
  },
  badgeText: {
    color: '#FFFFFF',
    fontSize: 10,
    fontWeight: '700',
  },
  body: {
    padding: 10,
    gap: 4,
  },
  catText: {
    fontSize: 11,
    color: '#163A24',
    fontWeight: '700',
  },
  nameText: {
    fontSize: 14,
    fontWeight: '700',
    color: '#1F1612',
    minHeight: 36,
  },
  priceRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    flex: 1,
    flexWrap: 'wrap',
  },
  bottomRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: 6,
    marginTop: 4,
  },
  heartFloat: {
    position: 'absolute',
    bottom: 8,
    right: 8,
  },
  priceText: {
    fontSize: 14,
    fontWeight: '800',
    color: '#4A2E1B',
  },
  oldPrice: {
    fontSize: 11,
    color: '#A8A29E',
    textDecorationLine: 'line-through',
  },
});
