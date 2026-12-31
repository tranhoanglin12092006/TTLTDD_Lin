// Bảng màu chuẩn theo giao diện mẫu MilkyWay Café (Xanh Rừng #163A24 + Kem Ấm #FAF3EB + Nâu Rang #4A2E1B)

export const brandPalette = {
  forest: '#163A24',
  forestDark: '#102A1A',
  forestLight: '#E8F0EB',
  cream: '#FAF3EB',
  creamCard: '#FFFFFF',
  creamMuted: '#F3EAE0',
  roast: '#4A2E1B',
  gold: '#D99B38',
  champagne: '#E6C67A',
  champagneLight: '#F7E7B7',
  glassBg: 'rgba(255, 255, 255, 0.14)',
  glassBorder: 'rgba(230, 198, 122, 0.42)',
  matcha: '#2D6A4F',
  peach: '#FF8FA3',
};

export const lightColors = {
  mode: 'light',
  primary: brandPalette.forest,
  primaryLight: brandPalette.forestLight,
  primaryDark: brandPalette.forestDark,
  accent: brandPalette.roast,
  gold: brandPalette.gold,
  champagne: brandPalette.champagne,
  champagneLight: brandPalette.champagneLight,
  glassBg: brandPalette.glassBg,
  glassBorder: brandPalette.glassBorder,
  matcha: brandPalette.matcha,
  peach: brandPalette.peach,

  background: brandPalette.cream,
  surface: '#FFFFFF',
  surfaceMuted: brandPalette.creamMuted,
  surfaceElevated: '#FFFDF9',

  text: '#1F1612',
  textSecondary: '#65564D',
  textMuted: '#99897E',
  textOnPrimary: '#FFFFFF',

  border: '#ECE1D4',
  borderFocus: brandPalette.forest,

  success: '#198754',
  successBg: '#E7F5EE',
  warning: '#D99B38',
  warningBg: '#FDF4E3',
  error: '#D6455D',
  errorBg: '#FDECEF',
  info: '#3B82A6',
  infoBg: '#EBF4F8',

  tabBar: '#FFFFFF',
  overlay: 'rgba(22, 58, 36, 0.52)',
  skeletonBase: '#EFE4D6',
  skeletonHighlight: '#FAF3EA',
};

export const darkColors = {
  mode: 'dark',
  primary: '#2E6F49',
  primaryLight: '#1B3324',
  primaryDark: '#479467',
  accent: '#D99B38',
  gold: '#E5B45B',
  champagne: '#E6C67A',
  champagneLight: '#F7E7B7',
  glassBg: 'rgba(255, 255, 255, 0.10)',
  glassBorder: 'rgba(230, 198, 122, 0.35)',
  matcha: '#69A882',
  peach: '#FF9EB0',

  background: '#121915',
  surface: '#1A241E',
  surfaceMuted: '#222E27',
  surfaceElevated: '#26342C',

  text: '#F7F1E8',
  textSecondary: '#C5BEB4',
  textMuted: '#8D867C',
  textOnPrimary: '#FFFFFF',

  border: '#2B3A31',
  borderFocus: '#479467',

  success: '#34A870',
  successBg: '#193124',
  warning: '#E5B45B',
  warningBg: '#302719',
  error: '#F07184',
  errorBg: '#361B21',
  info: '#6BAAD0',
  infoBg: '#1A2B36',

  tabBar: '#1A241E',
  overlay: 'rgba(10, 15, 12, 0.72)',
  skeletonBase: '#222E27',
  skeletonHighlight: '#2B3A31',
};
