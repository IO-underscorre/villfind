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
  const isAdmin = computed(() => Boolean(user.value?.is_admin));

  // A 401 on any request means the session is over
  onUnauthenticated(() => {
    user.value = null;
  });

  /** Keeps the account of an answer ({ data: user }), as signed in. */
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

  /** Asks the server once; later calls resolve at once. */
  const ensureLoaded = () => (loaded.value ? Promise.resolve() : fetchUser());

  /** Signs in with email, password and "remember"; a 422 carries the reason. */
  async function login(credentials) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/login', credentials);
    setUser(data);
  }

  /** A client account: name, email and password. */
  async function register(form) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/register', form);
    setUser(data);
  }

  /** An account together with its villain, which gives the account its name. */
  async function registerVillain(form) {
    await ensureCsrfCookie();
    const { data } = await sessionApi.post('/api/register/villain', form);
    setUser(data);
  }

  /** Ends the session on the server, then here. */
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

  /**
   * Ask to move the account to another address. The email changes only when
   * the link sent there is opened; until then it shows as `pending_email`.
   */
  async function requestEmailChange({ email, current_password }) {
    const { data } = await sessionApi.put('/api/user/email', { email, current_password });
    setUser(data);
  }

  /** Drops the pending address: the link sent there stops working. */
  async function cancelEmailChange() {
    const { data } = await sessionApi.delete('/api/user/pending-email');
    setUser(data);
  }

  /**
   * Post the id, hash and signed query of the link sent to the new address.
   *
   * @returns {Promise<'email-changed'>}
   */
  async function confirmEmailChange({ id, hash, query }) {
    await ensureCsrfCookie();
    const search = new URLSearchParams(query).toString();
    const { data } = await sessionApi.post(`/api/email/change/${id}/${hash}?${search}`);

    // The link may be opened while logged in: show the new address at once
    if (isAuthenticated.value) await fetchUser();

    return data.status;
  }

  /** The name shown on the account's reviews and conversations. */
  async function changeName(name) {
    const { data } = await sessionApi.put('/api/user/name', { name });
    setUser(data);
  }

  /** The language the account's emails are written in. */
  async function changeLocale(locale) {
    const { data } = await sessionApi.put('/api/user/locale', { locale });
    setUser(data);
  }

  /** The session stays open; other devices are signed out by the server. */
  async function changePassword(payload) {
    await sessionApi.put('/api/user/password', payload);
  }

  /** Deletes the account, which signs it out. */
  async function deleteAccount(password) {
    await sessionApi.delete('/api/user', { password });
    signedOut.value = true;
    user.value = null;
  }

  return {
    user,
    loaded,
    signedOut,
    isAuthenticated,
    isVerified,
    villain,
    isAdmin,
    fetchUser,
    ensureLoaded,
    login,
    register,
    registerVillain,
    logout,
    forgotPassword,
    resetPassword,
    verifyEmail,
    resendVerification,
    requestEmailChange,
    cancelEmailChange,
    confirmEmailChange,
    changeName,
    changeLocale,
    changePassword,
    deleteAccount,
  };
});
