import { sessionApi } from '@/api/session';

/**
 * The query of a list without its empty filters: fetch would send an
 * undefined one as the text "undefined".
 */
const filled = (params) =>
  Object.fromEntries(
    Object.entries(params).filter(
      ([, value]) => value !== undefined && value !== null && value !== '',
    ),
  );

/**
 * The admin API (/api/admin), for verified administrators: moderating
 * villains and reviews, following sponsorships, granting the role.
 */
export const adminApi = {
  /** @param {{ page?: number, search?: string, status?: 'visible'|'hidden' }} params */
  villains: (params = {}) => sessionApi.get('/api/admin/villains', { params: filled(params) }),
  /** Takes the villain off the showcase; the answer is the villain as listed. */
  hideVillain: (id) => sessionApi.post(`/api/admin/villains/${id}/hide`),
  /** Brings back a villain an administrator hid (409 for one its owner deleted). */
  restoreVillain: (id) => sessionApi.post(`/api/admin/villains/${id}/restore`),

  /** @param {{ page?: number, search?: string }} params */
  reviews: (params = {}) => sessionApi.get('/api/admin/reviews', { params: filled(params) }),
  /** Deletes the review for good. */
  removeReview: (id) => sessionApi.delete(`/api/admin/reviews/${id}`),

  /** Every order, newest first, with a summary of all of them under data.summary. */
  sponsorships: (page = 1) => sessionApi.get('/api/admin/sponsorships', { params: { page } }),

  /** @param {{ page?: number, search?: string, admins?: 1 }} params */
  accounts: (params = {}) => sessionApi.get('/api/admin/accounts', { params: filled(params) }),
  /** Grants (true) or revokes (false) the administrator role; never one's own. */
  setAdmin: (id, admin) => sessionApi.put(`/api/admin/accounts/${id}/role`, { admin }),
};
