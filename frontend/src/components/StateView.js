import React from 'react';
import { ActivityIndicator, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { getEmptySticker } from '../utils/format';

export function LoadingState({ message = 'Đang tải dữ liệu...' }) {
  return (
    <View style={styles.center}>
      <ActivityIndicator size="large" color="#D97706" />
      <Text style={styles.subText}>{message}</Text>
    </View>
  );
}

export function ErrorState({ message = 'Đã có lỗi xảy ra.', onRetry }) {
  return (
    <View style={styles.center}>
      <Ionicons name="alert-circle-outline" size={44} color="#E11D48" />
      <Text style={styles.titleText}>Không thể tải dữ liệu</Text>
      <Text style={styles.subText}>{message}</Text>
      {typeof onRetry === 'function' && (
        <TouchableOpacity style={styles.retryBtn} onPress={onRetry}>
          <Ionicons name="refresh" size={16} color="#FFFFFF" />
          <Text style={styles.retryText}>Thử lại</Text>
        </TouchableOpacity>
      )}
    </View>
  );
}

export function EmptyState({ icon = 'cafe-outline', title = 'Danh sách trống', subtitle = '', sticker }) {
  const stickerSource = sticker || getEmptySticker(icon);
  return (
    <View style={styles.center}>
      {stickerSource ? (
        <View style={styles.stickerCircle}>
          <Image source={stickerSource} style={styles.stickerImg} contentFit="contain" />
        </View>
      ) : (
        <Ionicons name={icon} size={46} color="#A8A29E" />
      )}
      <Text style={styles.titleText}>{title}</Text>
      {subtitle ? <Text style={styles.subText}>{subtitle}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  center: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
    minHeight: 240,
  },
  stickerCircle: {
    width: 96,
    height: 96,
    borderRadius: 48,
    backgroundColor: '#FFFFFF',
    borderWidth: 2,
    borderColor: '#FDE68A',
    alignItems: 'center',
    justifyContent: 'center',
    overflow: 'hidden',
    shadowColor: '#B45309',
    shadowOpacity: 0.08,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
    elevation: 2,
  },
  stickerImg: {
    width: 78,
    height: 78,
  },
  titleText: {
    marginTop: 10,
    fontSize: 15,
    fontWeight: '700',
    color: '#1C1917',
    textAlign: 'center',
  },
  subText: {
    marginTop: 6,
    fontSize: 13,
    color: '#78716C',
    textAlign: 'center',
    lineHeight: 19,
  },
  retryBtn: {
    marginTop: 14,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#D97706',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 12,
  },
  retryText: {
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: '700',
  },
});
