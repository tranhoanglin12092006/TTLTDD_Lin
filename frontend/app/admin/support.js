import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  KeyboardAvoidingView,
  Modal,
  Platform,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Ionicons } from '@expo/vector-icons';
import { adminApi } from '../../src/api/admin.api';
import { useTheme } from '../../src/theme';
import { EmptyState, ErrorState, LoadingState } from '../../src/components/StateView';
import { CountUpNumber, MinimalHeader } from '../../src/components/Motion';
import { formatDate } from '../../src/utils/format';

export default function AdminSupportScreen() {
  const { colors } = useTheme();
  const [stats, setStats] = useState({ today_conversations: 0, bot_resolution_rate: 100, waiting_staff_count: 0 });
  const [conversations, setConversations] = useState([]);
  const [filter, setFilter] = useState('waiting_staff');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState(null);

  const [selectedConv, setSelectedConv] = useState(null);
  const [chatMessages, setChatMessages] = useState([]);
  const [loadingMsgs, setLoadingMsgs] = useState(false);
  const [staffReply, setStaffReply] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const abortRef = useRef(null);

  const loadSupport = useCallback(async ({ isRefresh = false, silent = false, targetFilter = filter } = {}) => {
    if (abortRef.current) abortRef.current.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (isRefresh) setRefreshing(true);
    else if (!silent) setLoading(true);
    if (!silent) setError(null);

    try {
      const [statsRes, convRes] = await Promise.all([
        adminApi.getChatStats(controller.signal),
        adminApi.getChatConversations(targetFilter ? { status: targetFilter } : {}, controller.signal),
      ]);
      if (statsRes?.data) setStats(statsRes.data);
      setConversations(convRes?.data || []);
    } catch (err) {
      if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') return;
      setError(err?.message || 'Không thể tải danh sách hỗ trợ khách hàng.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [filter]);

  useEffect(() => {
    loadSupport();
    const timer = setInterval(() => {
      loadSupport({ silent: true });
    }, 5000);
    return () => {
      clearInterval(timer);
      abortRef.current?.abort();
    };
  }, [loadSupport]);

  // Polling tin nhắn realtime mỗi 4 giây khi Admin đang mở khung chat với khách
  useEffect(() => {
    if (!selectedConv?.id) return undefined;
    const timer = setInterval(() => {
      adminApi
        .getChatMessages(selectedConv.id)
        .then((res) => {
          if (res?.data?.messages) setChatMessages(res.data.messages);
        })
        .catch(() => {});
    }, 4000);
    return () => clearInterval(timer);
  }, [selectedConv?.id]);

  const openConversation = async (conv) => {
    setSelectedConv(conv);
    setLoadingMsgs(true);
    try {
      const res = await adminApi.getChatMessages(conv.id);
      setChatMessages(res?.data?.messages || []);
      setConversations((prev) =>
        prev.map((c) => (c.id === conv.id ? { ...c, unread_count: 0 } : c))
      );
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể tải lịch sử chat.');
    } finally {
      setLoadingMsgs(false);
    }
  };

  const handleClaim = async () => {
    if (!selectedConv) return;
    setSubmitting(true);
    try {
      await adminApi.claimChatConversation(selectedConv.id);
      Alert.alert('Thành công', 'Bạn đã tiếp nhận hội thoại này.');
      loadSupport({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể tiếp nhận.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleSendReply = async () => {
    if (!selectedConv || !staffReply.trim() || submitting) return;
    setSubmitting(true);
    try {
      const res = await adminApi.replyChatConversation(selectedConv.id, staffReply.trim());
      if (res?.data) {
        setChatMessages((prev) => [...prev, res.data]);
      }
      setStaffReply('');
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể gửi phản hồi.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleResolve = async () => {
    if (!selectedConv) return;
    setSubmitting(true);
    try {
      await adminApi.resolveChatConversation(selectedConv.id);
      Alert.alert('Đã xử lý', 'Hội thoại đã được trả lại cho trợ lý ảo.');
      setSelectedConv(null);
      loadSupport({ isRefresh: true });
    } catch (err) {
      Alert.alert('Lỗi', err?.message || 'Không thể hoàn tất.');
    } finally {
      setSubmitting(false);
    }
  };

  if (loading && conversations.length === 0) return <LoadingState message="Đang tải trung tâm hỗ trợ..." />;
  if (error && conversations.length === 0) return <ErrorState message={error} onRetry={() => loadSupport()} />;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]} edges={['top', 'bottom']}>
      <MinimalHeader title="Hỗ trợ khách" />

      {/* Thống kê nhanh */}
      <View style={styles.statsRow}>
        <View style={[styles.statCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <Text style={styles.statLbl}>Hôm nay</Text>
          <CountUpNumber value={stats.today_conversations} style={[styles.statVal, { color: colors.text }]} />
        </View>
        <View style={[styles.statCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <Text style={styles.statLbl}>Bot tự xử lý</Text>
          <CountUpNumber
            value={stats.bot_resolution_rate}
            formatter={(v) => `${v}%`}
            style={[styles.statVal, { color: '#059669' }]}
          />
        </View>
        <View style={[styles.statCard, { backgroundColor: colors.surface, borderColor: colors.border }]}>
          <Text style={styles.statLbl}>Chờ nhân viên</Text>
          <CountUpNumber value={stats.waiting_staff_count} style={[styles.statVal, { color: '#D97706' }]} />
        </View>
      </View>

      {/* Bộ lọc trạng thái */}
      <View style={styles.filterRow}>
        {[
          { key: 'waiting_staff', label: 'Chờ nhân viên' },
          { key: '', label: 'Tất cả hội thoại' },
        ].map((f) => {
          const active = filter === f.key;
          return (
            <TouchableOpacity
              key={f.key || 'all'}
              style={[
                styles.filterChip,
                { backgroundColor: active ? '#163A24' : colors.surface, borderColor: colors.border },
              ]}
              onPress={() => {
                setFilter(f.key);
                loadSupport({ targetFilter: f.key });
              }}
            >
              <Text style={{ fontSize: 12, fontWeight: '700', color: active ? '#FFFFFF' : colors.text }}>
                {f.label}
              </Text>
            </TouchableOpacity>
          );
        })}
      </View>

      <FlatList
        data={conversations}
        keyExtractor={(item) => String(item.id)}
        contentContainerStyle={styles.listContent}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => loadSupport({ isRefresh: true })} colors={['#163A24']} />
        }
        ListEmptyComponent={
          <EmptyState
            icon="chatbubbles-outline"
            title="Không có hội thoại cần xử lý"
            subtitle="Các ca cần nhân viên hỗ trợ sẽ xuất hiện tại đây."
          />
        }
        renderItem={({ item }) => (
          <TouchableOpacity
            style={[styles.convCard, { backgroundColor: colors.surface, borderColor: colors.border }]}
            onPress={() => openConversation(item)}
          >
            <View style={styles.convTop}>
              <Text style={[styles.convName, { color: colors.text }]}>
                {item.user?.name || 'Khách hàng'} {item.user?.phone ? `(${item.user.phone})` : ''}
              </Text>
              {item.unread_count > 0 ? (
                <View style={styles.unreadBadge}>
                  <Text style={styles.unreadText}>{item.unread_count}</Text>
                </View>
              ) : null}
            </View>
            {item.handoff_summary ? (
              <Text style={styles.summaryText} numberOfLines={2}>
                {item.handoff_summary}
              </Text>
            ) : null}
            <Text style={[styles.lastMsg, { color: colors.textSecondary }]} numberOfLines={1}>
              {item.last_message || 'Chưa có tin nhắn'}
            </Text>
            <View style={styles.convBottom}>
              <Text style={{ fontSize: 11, fontWeight: '700', color: item.status === 'waiting_staff' ? '#D97706' : '#059669' }}>
                {item.status === 'waiting_staff' ? 'Chờ nhân viên' : 'Bot đang phụ trách'}
              </Text>
              <Text style={{ fontSize: 11, color: '#8C7A6B' }}>{formatDate(item.updated_at)}</Text>
            </View>
          </TouchableOpacity>
        )}
      />

      {/* Modal chi tiết hội thoại & trả lời */}
      <Modal visible={Boolean(selectedConv)} animationType="slide" onRequestClose={() => setSelectedConv(null)}>
        <SafeAreaView style={[styles.safe, { backgroundColor: colors.background }]}>
          <View style={styles.modalHeader}>
            <TouchableOpacity onPress={() => setSelectedConv(null)}>
              <Ionicons name="close" size={24} color={colors.text} />
            </TouchableOpacity>
            <Text style={[styles.modalTitle, { color: colors.text }]} numberOfLines={1}>
              {selectedConv?.user?.name || 'Khách hàng'}
            </Text>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <TouchableOpacity style={styles.claimBtn} onPress={handleClaim} disabled={submitting}>
                <Text style={styles.actionBtnText}>Tiếp nhận</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.resolveBtn} onPress={handleResolve} disabled={submitting}>
                <Text style={styles.actionBtnText}>Đã xử lý</Text>
              </TouchableOpacity>
            </View>
          </View>

          <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
            {loadingMsgs ? (
              <ActivityIndicator style={{ marginTop: 40 }} color="#163A24" />
            ) : (
              <ScrollView contentContainerStyle={styles.msgsScroll}>
                {chatMessages.map((m) => {
                  const isStaff = m.role === 'staff';
                  const isUser = m.role === 'user';
                  return (
                    <View
                      key={m.id}
                      style={[
                        styles.msgBubble,
                        isUser
                          ? { alignSelf: 'flex-start', backgroundColor: colors.surface, borderColor: colors.border, borderWidth: 1 }
                          : { alignSelf: 'flex-end', backgroundColor: isStaff ? '#163A24' : '#4A2E1B' },
                      ]}
                    >
                      <Text style={{ fontSize: 10, fontWeight: '700', color: isUser ? '#8C7A6B' : '#FDE68A', marginBottom: 2 }}>
                        {isUser ? 'Khách hàng' : isStaff ? 'Nhân viên' : 'Trợ lý AI'}
                      </Text>
                      <Text style={{ fontSize: 13, color: isUser ? colors.text : '#FFFFFF' }}>{m.content}</Text>
                    </View>
                  );
                })}
              </ScrollView>
            )}

            <View style={[styles.replyBar, { backgroundColor: colors.surface, borderTopColor: colors.border }]}>
              <TextInput
                style={[styles.replyInput, { backgroundColor: colors.background, color: colors.text }]}
                placeholder="Nhập tin nhắn trả lời khách..."
                value={staffReply}
                onChangeText={setStaffReply}
                maxLength={500}
              />
              <TouchableOpacity
                style={[styles.sendBtn, (!staffReply.trim() || submitting) && { opacity: 0.45 }]}
                disabled={!staffReply.trim() || submitting}
                onPress={handleSendReply}
              >
                <Ionicons name="send" size={18} color="#FFFFFF" />
              </TouchableOpacity>
            </View>
          </KeyboardAvoidingView>
        </SafeAreaView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  statsRow: { flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginBottom: 10 },
  statCard: { flex: 1, borderRadius: 14, borderWidth: 1, padding: 10, alignItems: 'center' },
  statLbl: { fontSize: 11, color: '#78716C', fontWeight: '600' },
  statVal: { fontSize: 18, fontWeight: '800', marginTop: 2 },
  filterRow: { flexDirection: 'row', gap: 8, paddingHorizontal: 16, marginBottom: 10 },
  filterChip: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 14, borderWidth: 1 },
  listContent: { paddingHorizontal: 16, paddingBottom: 24, gap: 10 },
  convCard: { borderRadius: 16, borderWidth: 1, padding: 14, gap: 4 },
  convTop: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  convName: { fontSize: 14, fontWeight: '800' },
  unreadBadge: { backgroundColor: '#E11D48', borderRadius: 10, paddingHorizontal: 7, paddingVertical: 2 },
  unreadText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
  summaryText: { fontSize: 12, color: '#B45309', fontWeight: '600' },
  lastMsg: { fontSize: 12 },
  convBottom: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 4 },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#ECE1D4',
    gap: 8,
  },
  modalTitle: { flex: 1, fontSize: 15, fontWeight: '800' },
  claimBtn: { backgroundColor: '#D97706', paddingHorizontal: 10, paddingVertical: 6, borderRadius: 10 },
  resolveBtn: { backgroundColor: '#059669', paddingHorizontal: 10, paddingVertical: 6, borderRadius: 10 },
  actionBtnText: { color: '#FFFFFF', fontSize: 11, fontWeight: '800' },
  msgsScroll: { padding: 14, gap: 10 },
  msgBubble: { maxWidth: '82%', borderRadius: 16, paddingHorizontal: 12, paddingVertical: 9 },
  replyBar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 10,
    borderTopWidth: 1,
  },
  replyInput: { flex: 1, borderRadius: 16, paddingHorizontal: 12, paddingVertical: 9, fontSize: 13 },
  sendBtn: { width: 40, height: 40, borderRadius: 20, backgroundColor: '#163A24', alignItems: 'center', justifyContent: 'center' },
});
