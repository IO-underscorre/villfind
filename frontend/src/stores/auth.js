import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { ensureCsrfCookie, onUnauthenticated, sessionApi } from '@/api/session';

/**
 * The logged-in user (with their villain) and the account actions of the
 * session API. `user` is null for guests; `loaded` tells whether the server
 * has been asked yet, so guards can wait for the answer.
 */
export const useAuthStore = defineStore('auth', () => {
  const user = ref(null);
  const loaded = ref(false);
  // True after the user signed out here, false when the session ended on its own
  const signedOut = ref(false);
  let pendingFetch = null;

  const isAuthenticated = computed(() => user.value !== null);
  const isVerified = computed(() => Boolean(user.value?.email_verified_at));
  const villain = computed(() => user.value?.villain ?? null);

  // A 401 on any request means the session is over
  onUnauthenticated(() => {
    user.value = null;
  });

  const setUser = (data) => {
    user.value = data.data;
    loaded.value = true;
    signedOut.value = false;
  };

  /**
   * Ask the server who is logged in. Concurrent calls share one request; a
   * server that cannot be reached counts as "nobody", the pages say why.
   */
  function fetchUser() {
    pendingFetch ??= sessionApi
      .get('/api/user')
      .then(({ data }) => setUser(data))
      .catch(() => {
        user.value = null;
      })
      .finally(() => {
        loaded.value = true;
        pendingFetch = null;
      });

    return pendingFetch;
  }

  const ensureLoaded = () => (loaded.value ? Promise.resolve() : fetchUser());

  async function login(credentials) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/login', credentials);
    setUser(data);
  }

  async function register(form) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/register', form);
    setUser(data);
  }

  async function logout() {
    try {
      await sessionApi.post('/api/logout');
    } catch (error) {
      // Already logged out (for example on another tab): the goal is reached
      if (error.response?.status !== 401) throw error;
    }
    signedOut.value = true;
    user.value = null;
  }

  /** @returns {Promise<string>} the message to show, the same for any address */
  async function forgotPassword(email) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/forgot-password', { email });
    return data.message;
  }

  /** @returns {Promise<string>} the message to show */
  async function resetPassword(payload) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/reset-password', payload);
    return data.message;
  }

  /**
   * Post the id, hash and signed query of the email link to the API.
   *
   * @returns {Promise<'verified'|'already-verified'>}
   */
  async function verifyEmail({ id, hash, query }) {
    await ensureCsrfCookie();
    const search = new URLSearchParams(query).toString();
    const { data } = await sessionApi.post(`/api/email/verify/${id}/${hash}?${search}`);

    // The link may be opened while logged in: show the new status at once
    if (isAuthenticated.value) await fetchUser();

    return data.status;
  }

  /** @returns {Promise<'verification-link-sent'|'already-verified'>} */
  async function resendVerification() {
    const { data } = await sessionApi.post('/api/email/verification-notification');
    return data.status;
  }

  return {
    user,
    loaded,
    signedOut,
    isAuthenticated,
    isVerified,
    villain,
    fetchUser,
    ensureLoaded,
    login,
    register,
    logout,
    forgotPassword,
    resetPassword,
    verifyEmail,
    resendVerification,
  };
});
