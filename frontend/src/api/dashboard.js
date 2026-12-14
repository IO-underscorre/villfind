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
  villain: () => sessionApi.get('/api/dashboard/villain'),
  createVillain: (form) => sessionApi.post('/api/dashboard/villain', villainFormData(form)),
  // PHP reads files only from a POST: Laravel takes the method from _method
  updateVillain: (form) =>
    sessionApi.post('/api/dashboard/villain', villainFormData({ ...form, _method: 'PUT' })),
  deleteVillain: () => sessionApi.delete('/api/dashboard/villain'),

  messages: (page = 1) => sessionApi.get('/api/dashboard/messages', { params: { page } }),
  message: (id) => sessionApi.get(`/api/dashboard/messages/${id}`),
  deleteMessage: (id) => sessionApi.delete(`/api/dashboard/messages/${id}`),

  conversations: (page = 1) => sessionApi.get('/api/dashboard/conversations', { params: { page } }),
  // The conversation with its messages; the client's count as read
  conversation: (id) => sessionApi.get(`/api/dashboard/conversations/${id}`),
  replyToConversation: (id, body) =>
    sessionApi.post(`/api/dashboard/conversations/${id}/messages`, { body }),

  reviews: (page = 1) => sessionApi.get('/api/dashboard/reviews', { params: { page } }),

  statistics: () => sessionApi.get('/api/dashboard/statistics'),

  sponsorships: () => sessionApi.get('/api/dashboard/sponsorships'),
  sponsorshipOrders: (page = 1) =>
    sessionApi.get('/api/dashboard/sponsorships/orders', { params: { page } }),
  // Opens a Stripe Checkout Session for the plan: its client secret and the publishable key
  startCheckout: (planId) => sessionApi.post(`/api/dashboard/sponsorships/${planId}/checkout`),
  // Where a checkout stands; a paid one is recorded on the way
  checkoutStatus: (sessionId) =>
    sessionApi.get(`/api/dashboard/sponsorships/checkout/${encodeURIComponent(sessionId)}`),
};

/**
 * Dates as the dashboard shows them: "13 Dec 2026", or with the time.
 */
export const formatDate = (iso, withTime = false) =>
  iso
    ? new Date(iso).toLocaleString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
      })
    : '';

/**
 * A price of the API ("2.99", euros) as the dashboard shows it: "€2.99".
 */
export const formatPrice = (amount) =>
  new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'EUR' }).format(Number(amount));

/**
 * A plan's length in words: "24 hours", "3 days".
 */
export const formatHours = (hours) =>
  hours % 24 === 0 && hours >= 48 ? `${hours / 24} days` : `${hours} hours`;
