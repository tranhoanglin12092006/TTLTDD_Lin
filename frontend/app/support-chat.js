import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  Alert,
  Animated,
  FlatList,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useRouter } from 'expo-router';
import { Image } from 'expo-image';
import { LinearGradient } from 'expo-linear-gradient';
import { Ionicons } from '@expo/vector-icons';
import { chatApi } from '../src/api/chat.api';
import { useAuth } from '../src/context/AuthContext';
import { useCart } from '../src/context/CartContext';
import { useTheme } from '../src/theme';
import { EmptyState, ErrorState, LoadingState } from '../src/components/StateView';
import { FadeInSlide, MinimalHeader, PulseDot } from '../src/components/Motion';
import { formatVND } from '../src/utils/format';
import { triggerLightHaptic, triggerSuccessHaptic } from '../src/utils/haptics';

const QUICK_CHIPS = [
  { label: 'Món bán chạy', icon: 'flame-outline' },
  { label: 'Có mã giảm giá không?', icon: 'pricetag-outline' },
  { label: 'Đơn của tôi đến đâu rồi?', icon: 'receipt-outline' },
  { label: 'Gợi ý món ít ngọt', icon: 'leaf-outline' },
];

function formatTime(iso) {
  if (!iso) {
    const d = new Date();
    return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
  }
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
}

function TypingIndicator({ colors }) {
  const dots = useRef([
    new Animated.Value(0),
    new Animated.Value(0),
    new Animated.Value(0),
  ]).current;

  useEffect(() => {
    const loops = dots.map((dot, idx) =>
      Animated.loop(
        Animated.sequence([
          Animated.delay(idx * 140),
          Animated.timing(dot, { toValue: -5, duration: 260, useNativeDriver: true }),
          Animated.timing(dot, { toValue: 0, duration: 260, useNativeDriver: true }),
        ])
      )
    );
    loops.forEach((l) => l.start());
    return () => loops.forEach((l) => l.stop());
  }, [dots]);

  return (
    <View style={styles.botRowWrap}>
      <View style={styles.botAvatarMini}>
        <Ionicons name="cafe" size={14} color="#E6C67A" />
      </View>
      <View style={[styles.bubbleLeft, { backgroundColor: colors.surface, borderColor: colors.border }]}>
        <View style={styles.typingRow}>
          {dots.map((d, idx) => (
            <Animated.View
              key={idx}
              style={[styles.typingDot, { backgroundColor: colors.primary, transform: [{ translateY: d }] }]}
            />
          ))}
          <Text style={[styles.typingLabel, { color: colors.textMuted }]}>Trợ lý đang soạn...</Text>
        </View>
      </View>
    </View>
  );
}

export default function SupportChatScreen() {
  const router = useRouter();
  const { isAuthenticated } = useAuth();
  const { addItem } = useCart();
  const { colors } = useTheme();

  const [conversationId, setConversationId] = useState(null);
  const [status, setStatus] = useState('bot');
  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(true);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState(null);

  const listRef = useRef(null);
  const abortRef = useRef(null);

  const loadHistory = useCallback(async () => {
    if (!isAuthenticated) {
      setLoading(false);
      return;
    }
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    setLoading(true);
    setError(null);
    try {
      const res = await chatApi.getCurrentConversation(controller.signal);
      setConversationId(res?.conversation_id || null);
      setStatus(res?.status || 'bot');
      setMessages(res?.messages || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải lịch sử trò chuyện.');
    } finally {
      setLoading(false);
    }
  }, [isAuthenticated]);

  useEffect(() => {
    loadHistory();
    return () => abortRef.current?.abort();
  }, [loadHistory]);

  useEffect(() => {
    if (!isAuthenticated || !conversationId || status !== 'waiting_staff') return undefined;
    const timer = setInterval(() => {
      chatApi
        .getMessages(conversationId)
        .then((res) => {
          if (res?.messages) setMessages(res.messages);
          if (res?.status) setStatus(res.status);
        })
        .catch(() => {});
    }, 6000);
    return () => clearInterval(timer);
  }, [isAuthenticated, conversationId, status]);

  const scrollToBottom = () => {
    setTimeout(() => {
      listRef.current?.scrollToEnd?.({ animated: true });
    }, 100);
  };

  const handleSend = async (customText) => {
    const text = (typeof customText === 'string' ? customText : input).trim();
    if (!text || sending) return;
    if (!isAuthenticated) {
      Alert.alert('Cần đăng nhập', 'Vui lòng đăng nhập để chat với hỗ trợ khách hàng.', [
        { text: 'Đăng nhập', onPress: () => router.push('/(auth)/login') },
      ]);
      return;
    }

    triggerLightHaptic();
    if (typeof customText !== 'string') setInput('');
    setSending(true);

    const tempUserMsg = {
      id: `tmp-${Date.now()}`,
      role: 'user',
      content: text,
      products: [],
      created_at: new Date().toISOString(),
    };
    setMessages((prev) => [...prev, tempUserMsg]);
    scrollToBottom();

    try {
      const res = await chatApi.sendMessage({
        message: text.slice(0, 500),
        conversation_id: conversationId || undefined,
      });
      if (res?.conversation_id) setConversationId(res.conversation_id);
      if (res?.status) setStatus(res.status);

      if (res?.reply) {
        setMessages((prev) => [
          ...prev,
          {
            id: `bot-${Date.now()}`,
            role: 'assistant',
            content: res.reply,
            handoff: Boolean(res.handoff),
            products: res.products || [],
            suggestions: res.suggestions || [],
            order_id: res.order_id || null,
            created_at: new Date().toISOString(),
          },
        ]);
        scrollToBottom();
      } else if (res?.status === 'waiting_staff') {
        setMessages((prev) => [
          ...prev,
          {
            id: `wait-${Date.now()}`,
            role: 'assistant',
            content: 'Dạ tin nhắn của anh/chị đã được ghi nhận, nhân viên hỗ trợ sẽ phản hồi sớm nhất ạ.',
            handoff: true,
            products: [],
            created_at: new Date().toISOString(),
          },
        ]);
        scrollToBottom();
      }
    } catch (err) {
      setMessages((prev) => [
        ...prev,
        {
          id: `err-${Date.now()}`,
          role: 'assistant',
          content: `Không thể gửi tin: ${err?.message || 'Vui lòng kiểm tra mạng và thử lại.'}`,
          products: [],
          created_at: new Date().toISOString(),
        },
      ]);
      scrollToBottom();
    } finally {
      setSending(false);
    }
  };

  const handleQuickAdd = (prod) => {
    const unitPrice = Number(prod.sale_price || prod.price || 0);
    addItem({
      product_id: prod.id,
      name: prod.name,
      image_url: prod.image_url,
      size: 'M',
      sugar_level: '50% (Vừa)',
      ice_level: '100% (Đá bình thường)',
      toppings: [],
      note: '',
      quantity: 1,
      unit_price: unitPrice,
    });
    triggerSuccessHaptic();
    Alert.alert('Đã thêm vào giỏ', `1x ${prod.name} (Size M) đã được thêm vào giỏ hàng.`);
  };

  if (!isAuthenticated) {
    return (
      <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
        <MinimalHeader title="Hỗ trợ khách hàng" />
        <EmptyState
          icon="chatbubbles-outline"
          title="Đăng nhập để trò chuyện"
          subtitle="Trợ lý ảo Sương Mai Café luôn sẵn sàng giải đáp thực đơn và đơn hàng của anh/chị."
          actionLabel="Đăng nhập ngay"
          onAction={() => router.push('/(auth)/login')}
        />
      </SafeAreaView>
    );
  }

  if (loading) return <LoadingState message="Đang kết nối trợ lý Sương Mai Café..." />;
  if (error) return <ErrorState message={error} onRetry={loadHistory} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['bottom']}>
      {/* Premium Gradient Header */}
      <LinearGradient colors={['#102A1A', '#163A24', '#1F4B30']} style={styles.chatHeader}>
        <SafeAreaView edges={['top']}>
          <View style={styles.headerInner}>
            <TouchableOpacity onPress={() => router.back()} style={styles.backCircle}>
              <Ionicons name="chevron-back" size={20} color="#FFFFFF" />
            </TouchableOpacity>
            <View style={styles.botHeroAvatar}>
              <Image
                source={require('../assets/brand_logo.jpg')}
                style={styles.botHeroImg}
                contentFit="cover"
              />
            </View>
            <View style={{ flex: 1 }}>
              <Text style={styles.headerTitle}>Hỗ trợ khách hàng</Text>
              <View style={styles.statusRow}>
                <PulseDot color={status === 'waiting_staff' ? '#FBBF24' : '#34D399'} size={7} />
                <Text style={styles.headerSub}>
                  {status === 'waiting_staff'
                    ? 'Đang chờ nhân viên phản hồi'
                    : 'Trợ lý AI Sương Mai · Trực tuyến'}
                </Text>
              </View>
            </View>
            <View style={styles.aiBadge}>
              <Ionicons name="sparkles" size={12} color="#E6C67A" />
              <Text style={styles.aiBadgeText}>AI</Text>
            </View>
            <TouchableOpacity onPress={loadHistory} style={styles.backCircle} accessibilityLabel="Làm mới">
              <Ionicons name="refresh" size={17} color="#FFFFFF" />
            </TouchableOpacity>
          </View>
        </SafeAreaView>
      </LinearGradient>

      {status === 'waiting_staff' && (
        <View style={styles.handoffBanner}>
          <Ionicons name="person-circle-outline" size={18} color="#92400E" />
          <Text style={[styles.handoffText, { flex: 1 }]}>Nhân viên sẽ phản hồi anh/chị sớm nhất</Text>
          {conversationId ? (
            <TouchableOpacity
              style={{ backgroundColor: '#163A24', paddingHorizontal: 10, paddingVertical: 5, borderRadius: 10 }}
              onPress={async () => {
                try {
                  await chatApi.resumeBot(conversationId);
                  setStatus('bot');
                } catch {}
              }}
            >
              <Text style={{ color: '#FFFFFF', fontSize: 11, fontWeight: '800' }}>Chat với AI</Text>
            </TouchableOpacity>
          ) : null}
        </View>
      )}

      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <FlatList
          ref={listRef}
          data={messages}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={styles.listContent}
          onContentSizeChange={scrollToBottom}
          ListHeaderComponent={
            <View style={[styles.welcomeCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
              <Text style={[styles.welcomeTitle, { color: colors.text }]}>
                Sương Mai Café · Trợ lý riêng của anh/chị
              </Text>
              <Text style={[styles.welcomeSub, { color: colors.textSecondary }]}>
                Em hỗ trợ nhanh giá món, gợi ý đồ uống, mã giảm giá và kiểm tra đơn hàng theo thời gian thực.
              </Text>
            </View>
          }
          ListEmptyComponent={null}
          ListFooterComponent={sending ? <TypingIndicator colors={colors} /> : null}
          renderItem={({ item }) => {
            const isUser = item.role === 'user';
            const isStaff = item.role === 'staff';
            const timeStr = formatTime(item.created_at);

            if (isUser) {
              return (
                <FadeInSlide duration={220} offset={10}>
                  <View style={styles.msgRight}>
                    <LinearGradient
                      colors={['#163A24', '#1F4B30']}
                      style={styles.bubbleRight}
                    >
                      <Text style={[styles.msgText, { color: '#FFFFFF' }]}>{item.content}</Text>
                    </LinearGradient>
                    {timeStr ? <Text style={styles.timeRight}>{timeStr}</Text> : null}
                  </View>
                </FadeInSlide>
              );
            }

            return (
              <FadeInSlide duration={220} offset={10}>
                <View style={styles.msgLeft}>
                  <View style={styles.botRowWrap}>
                    <View style={[styles.botAvatarMini, isStaff && { backgroundColor: '#D97706' }]}>
                      <Ionicons name={isStaff ? 'person' : 'cafe'} size={13} color="#FFFFFF" />
                    </View>
                    <View style={{ flexShrink: 1 }}>
                      {isStaff ? <Text style={styles.staffTag}>Nhân viên hỗ trợ</Text> : null}
                      <View
                        style={[
                          styles.bubbleLeft,
                          {
                            backgroundColor: colors.surface,
                            borderColor: isStaff ? '#E6C67A' : colors.border,
                          },
                        ]}
                      >
                        <Text style={[styles.msgText, { color: colors.text }]}>{item.content}</Text>
                      </View>
                      {timeStr ? <Text style={styles.timeLeft}>{timeStr}</Text> : null}
                    </View>
                  </View>

                  {item.order_id ? (
                    <TouchableOpacity
                      style={[styles.orderJumpBtn, { backgroundColor: colors.primaryLight, borderColor: colors.border }]}
                      onPress={() => router.push(`/order/${item.order_id}`)}
                    >
                      <Ionicons name="receipt-outline" size={14} color={colors.primary} />
                      <Text style={[styles.orderJumpText, { color: colors.primary }]}>Xem chi tiết đơn hàng →</Text>
                    </TouchableOpacity>
                  ) : null}

                  {Array.isArray(item.suggestions) && item.suggestions.length > 0 && (
                    <View style={styles.followUpWrap}>
                      {item.suggestions.map((sg) => (
                        <TouchableOpacity
                          key={sg}
                          disabled={sending}
                          style={[styles.followUpPill, { backgroundColor: colors.surface, borderColor: colors.border }]}
                          onPress={() => handleSend(sg)}
                        >
                          <Text style={[styles.followUpText, { color: colors.primary }]}>{sg}</Text>
                        </TouchableOpacity>
                      ))}
                    </View>
                  )}

                  {Array.isArray(item.products) && item.products.length > 0 && (
                    <ScrollView
                      horizontal
                      showsHorizontalScrollIndicator={false}
                      style={{ marginTop: 8, marginLeft: 34, flexGrow: 0 }}
                      contentContainerStyle={{ paddingRight: 12 }}
                    >
                      {item.products.map((p) => (
                        <View
                          key={p.id}
                          style={[styles.prodCard, { backgroundColor: colors.surface, borderColor: colors.border }]}
                        >
                          {p.image_url ? (
                            <Image source={{ uri: p.image_url }} style={styles.prodImg} contentFit="cover" />
                          ) : null}
                          <View style={{ flexShrink: 1 }}>
                            <Text style={[styles.prodName, { color: colors.text }]} numberOfLines={2}>
                              {p.name}
                            </Text>
                            <Text style={[styles.prodPrice, { color: colors.primary }]}>
                              {formatVND(p.sale_price || p.price)}
                            </Text>
                            <TouchableOpacity
                              style={[styles.prodAddBtn, { backgroundColor: colors.primary }]}
                              onPress={() => handleQuickAdd(p)}
                            >
                              <Ionicons name="cart-outline" size={12} color="#FFFFFF" />
                              <Text style={styles.prodAddText}>Thêm vào giỏ</Text>
                            </TouchableOpacity>
                          </View>
                        </View>
                      ))}
                    </ScrollView>
                  )}
                </View>
              </FadeInSlide>
            );
          }}
        />

        {/* Chip gợi ý nhanh */}
        <View style={styles.chipsWrap}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chipsRow}>
            {QUICK_CHIPS.map((chip) => (
              <TouchableOpacity
                key={chip.label}
                disabled={sending}
                style={[styles.chip, { backgroundColor: colors.surface, borderColor: colors.border }]}
                onPress={() => handleSend(chip.label)}
              >
                <Ionicons name={chip.icon} size={13} color={colors.primary} />
                <Text style={[styles.chipText, { color: colors.primary }]}>{chip.label}</Text>
              </TouchableOpacity>
            ))}
          </ScrollView>
        </View>

        {/* Ô nhập tin nhắn */}
        <View style={[styles.inputBar, { backgroundColor: colors.surface, borderTopColor: colors.border }]}>
          <View style={[styles.inputBox, { backgroundColor: colors.background, borderColor: colors.border }]}>
            <TextInput
              style={[styles.input, { color: colors.text }]}
              placeholder="Nhắn cho trợ lý Sương Mai Café..."
              placeholderTextColor={colors.textMuted}
              value={input}
              onChangeText={setInput}
              maxLength={500}
              multiline
            />
            {input.length > 0 ? (
              <Text style={styles.charCount}>{input.length}/500</Text>
            ) : null}
          </View>
          <TouchableOpacity
            style={[
              styles.sendBtn,
              { backgroundColor: colors.primary },
              (sending || !input.trim()) && { opacity: 0.45 },
            ]}
            disabled={sending || !input.trim()}
            onPress={() => handleSend()}
          >
            <Ionicons name="send" size={17} color="#FFFFFF" />
          </TouchableOpacity>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  chatHeader: {
    borderBottomLeftRadius: 22,
    borderBottomRightRadius: 22,
    paddingBottom: 12,
    paddingHorizontal: 14,
  },
  headerInner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingTop: 6,
  },
  backCircle: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: 'rgba(255,255,255,0.14)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  botHeroAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    borderWidth: 1.5,
    borderColor: '#E6C67A',
    overflow: 'hidden',
    backgroundColor: '#FAF3EB',
  },
  botHeroImg: { width: '100%', height: '100%' },
  headerTitle: { color: '#FFFFFF', fontSize: 15, fontWeight: '800' },
  statusRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 2 },
  headerSub: { color: '#D8E6DD', fontSize: 11, fontWeight: '600' },
  aiBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: 'rgba(255,255,255,0.14)',
    borderWidth: 1,
    borderColor: 'rgba(230,198,122,0.45)',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 12,
  },
  aiBadgeText: { color: '#F7E7B7', fontSize: 11, fontWeight: '800' },
  handoffBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    backgroundColor: '#FEF3C7',
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderBottomWidth: 1,
    borderBottomColor: '#FDE68A',
  },
  handoffText: { fontSize: 12, fontWeight: '700', color: '#92400E' },
  listContent: { padding: 14, paddingBottom: 20, gap: 12 },
  welcomeCard: {
    borderRadius: 16,
    borderWidth: 1,
    padding: 13,
    marginBottom: 4,
  },
  welcomeTitle: { fontSize: 13, fontWeight: '800' },
  welcomeSub: { fontSize: 12, marginTop: 3, lineHeight: 17 },
  msgRight: { width: '100%', alignItems: 'flex-end', paddingLeft: 44 },
  msgLeft: { width: '100%', alignItems: 'flex-start', paddingRight: 28 },
  botRowWrap: { flexDirection: 'row', alignItems: 'flex-end', gap: 8, maxWidth: '100%' },
  botAvatarMini: {
    width: 26,
    height: 26,
    borderRadius: 13,
    flexShrink: 0,
    backgroundColor: '#163A24',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  staffTag: { fontSize: 10, fontWeight: '800', color: '#D97706', marginBottom: 3, marginLeft: 4 },
  bubbleRight: {
    borderRadius: 18,
    borderBottomRightRadius: 4,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  bubbleLeft: {
    borderRadius: 18,
    borderBottomLeftRadius: 4,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderWidth: 1,
  },
  msgText: { fontSize: 14, lineHeight: 20 },
  timeRight: { fontSize: 10, color: '#99897E', marginTop: 3, marginRight: 4 },
  timeLeft: { fontSize: 10, color: '#99897E', marginTop: 3, marginLeft: 4 },
  typingRow: { flexDirection: 'row', alignItems: 'center', gap: 5 },
  typingDot: { width: 7, height: 7, borderRadius: 4 },
  typingLabel: { fontSize: 11, marginLeft: 4, fontWeight: '600' },
  prodCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    width: 235,
    borderRadius: 16,
    borderWidth: 1,
    padding: 9,
    marginRight: 8,
  },
  prodImg: { width: 58, height: 58, borderRadius: 12, backgroundColor: '#FAF3EB' },
  prodName: { fontSize: 12, fontWeight: '700' },
  prodPrice: { fontSize: 12, fontWeight: '800', marginTop: 2 },
  prodAddBtn: {
    marginTop: 5,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 10,
    alignSelf: 'flex-start',
  },
  prodAddText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
  chipsWrap: { paddingVertical: 6 },
  chipsRow: { paddingHorizontal: 12, gap: 8, alignItems: 'center' },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 16,
    borderWidth: 1,
  },
  chipText: { fontSize: 12, fontWeight: '700' },
  inputBar: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderTopWidth: 1,
  },
  inputBox: {
    flex: 1,
    borderRadius: 20,
    borderWidth: 1,
    paddingHorizontal: 14,
    paddingVertical: 8,
    flexDirection: 'row',
    alignItems: 'flex-end',
    gap: 6,
  },
  input: {
    flex: 1,
    fontSize: 14,
    maxHeight: 96,
    paddingVertical: 0,
  },
  charCount: { fontSize: 10, color: '#99897E', fontWeight: '600' },
  orderJumpBtn: {
    marginTop: 8,
    marginLeft: 34,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 12,
    borderWidth: 1,
  },
  orderJumpText: { fontSize: 12, fontWeight: '700' },
  followUpWrap: {
    marginTop: 8,
    marginLeft: 34,
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
  },
  followUpPill: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 14,
    borderWidth: 1,
  },
  followUpText: { fontSize: 11, fontWeight: '700' },
  sendBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
