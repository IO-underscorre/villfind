import { sessionApi } from '@/api/session';

/**
 * The dashboard API (/api/dashboard): the user's villain and what it
 * received. Every call answers the session's own villain, never another.
 */

/**
 * A FormData for the villain form: arrays as "skills[]", booleans as 1/0,
 * empty values left out, files as they are.
 */
function villainFormData(form) {
  const data = new FormData();

  for (const [key, value] of Object.entries(form)) {
    if (value === null || value === undefined || value === '') continue;

    if (Array.isArray(value)) value.forEach((item) => data.append(`${key}[]`, item));
    else if (typeof value === 'boolean') data.append(key, value ? '1' : '0');
    else data.append(key, value);
  }

  return data;
}

export const dashboardApi = {
  /** The villain with what its form needs (404 with reason "no-villain" until it exists). */
  villain: () => sessionApi.get('/api/dashboard/villain'),
  /** Creates the account's villain, as multipart, with its files. */
  createVillain: (form) => sessionApi.post('/api/dashboard/villain', villainFormData(form)),
  /** Updates the villain. PHP reads files only from a POST: Laravel takes the method from _method. */
  updateVillain: (form) =>
    sessionApi.post('/api/dashboard/villain', villainFormData({ ...form, _method: 'PUT' })),
  /** Takes the villain off the showcase; the account stays. */
  deleteVillain: () => sessionApi.delete('/api/dashboard/villain'),

  /** The contact form messages, newest first. */
  messages: (page = 1) => sessionApi.get('/api/dashboard/messages', { params: { page } }),
  message: (id) => sessionApi.get(`/api/dashboard/messages/${id}`),
  /** Deletes a message for good. */
  deleteMessage: (id) => sessionApi.delete(`/api/dashboard/messages/${id}`),

  /** The villain's conversations, latest message first, with their unread counts. */
  conversations: (page = 1) => sessionApi.get('/api/dashboard/conversations', { params: { page } }),
  /** The conversation with its messages; the client's count as read. */
  conversation: (id) => sessionApi.get(`/api/dashboard/conversations/${id}`),
  /** Adds the villain's message (409 once the client deleted their account). */
  replyToConversation: (id, body) =>
    sessionApi.post(`/api/dashboard/conversations/${id}/messages`, { body }),

  /** The reviews, newest first, with a summary of all of them under data.summary. */
  reviews: (page = 1) => sessionApi.get('/api/dashboard/reviews', { params: { page } }),

  /** Views, reviews and messages for each of the last twelve months. */
  statistics: () => sessionApi.get('/api/dashboard/statistics'),

  /** The plans on sale and when the current sponsorship ends. */
  sponsorships: () => sessionApi.get('/api/dashboard/sponsorships'),
  /** The purchases, newest first. */
  sponsorshipOrders: (page = 1) =>
    sessionApi.get('/api/dashboard/sponsorships/orders', { params: { page } }),
  /** Opens a Stripe Checkout Session for the plan: its client secret and the publishable key. */
  startCheckout: (planId) => sessionApi.post(`/api/dashboard/sponsorships/${planId}/checkout`),
  /** Where a checkout stands; a paid one is recorded on the way. */
  checkoutStatus: (sessionId) =>
    sessionApi.get(`/api/dashboard/sponsorships/checkout/${encodeURIComponent(sessionId)}`),
};
