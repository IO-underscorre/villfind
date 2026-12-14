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
  hideVillain: (id) => sessionApi.post(`/api/admin/villains/${id}/hide`),
  restoreVillain: (id) => sessionApi.post(`/api/admin/villains/${id}/restore`),

  /** @param {{ page?: number, search?: string }} params */
  reviews: (params = {}) => sessionApi.get('/api/admin/reviews', { params: filled(params) }),
  removeReview: (id) => sessionApi.delete(`/api/admin/reviews/${id}`),

  sponsorships: (page = 1) => sessionApi.get('/api/admin/sponsorships', { params: { page } }),

  /** @param {{ page?: number, search?: string, admins?: 1 }} params */
  accounts: (params = {}) => sessionApi.get('/api/admin/accounts', { params: filled(params) }),
  setAdmin: (id, admin) => sessionApi.put(`/api/admin/accounts/${id}/role`, { admin }),
};
