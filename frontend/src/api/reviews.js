import { sessionApi } from '@/api/session';

/**
 * The signed-in account's review of a villain (/api/villains/{id}/review):
 * one per account and villain, which only its author changes or deletes.
 */
export const reviewsApi = {
  /** The account's review of the villain, or null in data.data when it has none. */
  mine: (villainId) => sessionApi.get(`/api/villains/${villainId}/review`),
  /** @param {{ stars: number, content: string }} review writes it, or changes the one there is */
  save: (villainId, review) => sessionApi.put(`/api/villains/${villainId}/review`, review),
  /** Deletes the account's review of the villain. */
  remove: (villainId) => sessionApi.delete(`/api/villains/${villainId}/review`),
};
