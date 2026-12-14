import { createHttpClient } from '@/api/http';
import { apiUrl } from '@/config';

// The public API is stateless: no cookies, and it answers any origin
const client = createHttpClient({ baseUrl: apiUrl });

/**
 * The public API (/api): the showcase's villains, the lists its filters and
 * forms choose from, and the messages visitors send. Reviews need an account:
 * they go through `reviewsApi` from @/api/reviews.
 */
export const showcaseApi = {
  /** The villains with a sponsorship running, for the home page. */
  sponsoredVillains: () => client.get('/active-sponsorship'),
  /** @param {object} filters rating, min_reviews, skill_id, service_id, universe_id */
  searchVillains: (filters) => client.get('/list-by-filters', { params: filters }),
  /** A villain's page, with its reviews; counts one view per visitor and day. */
  villain: (slug) => client.get(`/villain/${encodeURIComponent(slug)}`),

  /** The lists the filters and forms choose from, each by name. */
  skills: () => client.get('/skills'),
  services: () => client.get('/services'),
  universes: () => client.get('/universes'),
  /** The top of the search's "minimum reviews" and rating filters. */
  maxReviews: () => client.get('/max-reviews'),
  maxRating: () => client.get('/max-rating'),

  /** A visitor's message from a villain's contact form, emailed to its owner. */
  sendMessage: (message) => client.post('/sent-message', message),
};
