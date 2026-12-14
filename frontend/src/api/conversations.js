import { sessionApi } from '@/api/session';
import { i18n } from '@/i18n';

/**
 * The signed-in account's conversations with villains, as their client
 * (/api/conversations). The villain's side is in the dashboard API.
 */
export const conversationsApi = {
  /** The conversations, latest message first, with their unread counts. */
  list: (page = 1) => sessionApi.get('/api/conversations', { params: { page } }),
  /** The conversation with its messages; the villain's replies count as read. */
  show: (id) => sessionApi.get(`/api/conversations/${id}`),
  /** Write from the villain's page: starts the conversation, or continues it. */
  start: (villainId, body) => sessionApi.post(`/api/villains/${villainId}/conversation`, { body }),
  /** Adds the client's message (409 once the villain left the showcase). */
  reply: (id, body) => sessionApi.post(`/api/conversations/${id}/messages`, { body }),
};

/**
 * The other side of a conversation, as one side shows it: the villain for
 * the client, the client for the villain, or who they were once gone.
 *
 * @param {object} conversation as the API sends it
 * @param {'client'|'villain'} side who is looking
 */
export const counterpartName = (conversation, side) =>
  side === 'client'
    ? (conversation.villain?.name ?? i18n.global.t('conversations.villainGone'))
    : (conversation.client?.name ?? i18n.global.t('common.formerClient'));

/**
 * Whether a message was written by the side that is looking.
 *
 * @param {'client'|'villain'} side
 */
export const isMine = (message, side) => message.from_villain === (side === 'villain');
