// Hệ thống khoảng cách, bo góc và đổ bóng chuẩn 4px
export const spacing = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 20,
  xxl: 24,
  xxxl: 32,
};

export const radius = {
  sm: 10,
  md: 14,
  lg: 18,
  xl: 24,
  full: 999,
};

export const typography = {
  hero: { fontSize: 28, fontWeight: '800', lineHeight: 34 },
  h1: { fontSize: 22, fontWeight: '800', lineHeight: 28 },
  h2: { fontSize: 18, fontWeight: '700', lineHeight: 24 },
  h3: { fontSize: 15, fontWeight: '700', lineHeight: 21 },
  body: { fontSize: 14, fontWeight: '500', lineHeight: 20 },
  caption: { fontSize: 12, fontWeight: '500', lineHeight: 17 },
  label: { fontSize: 11, fontWeight: '700', lineHeight: 15 },
  price: { fontSize: 15, fontWeight: '800', lineHeight: 20 },
};

export const shadows = {
  soft: {
    shadowColor: '#3A2417',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.06,
    shadowRadius: 8,
    elevation: 2,
  },
  card: {
    shadowColor: '#3A2417',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 4,
  },
  floating: {
    shadowColor: '#24140B',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.16,
    shadowRadius: 16,
    elevation: 8,
  },
};
