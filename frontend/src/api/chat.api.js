import axiosClient from './axiosClient';

/**
 * API Chat hỗ trợ khách hàng bằng AI Agent & Nhân viên
 */
export const chatApi = {
  getCurrentConversation(signal) {
    return axiosClient.get('/chat/conversations/current', { signal });
  },

  getMessages(conversationId, signal) {
    return axiosClient.get(`/chat/conversations/${conversationId}/messages`, { signal });
  },

  sendMessage(payload) {
    return axiosClient.post('/chat/messages', payload, { timeout: 22000 });
  },

  resumeBot(conversationId) {
    return axiosClient.post(`/chat/conversations/${conversationId}/resume-bot`);
  },
};
