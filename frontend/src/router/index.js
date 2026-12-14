import { createRouter, createWebHistory } from 'vue-router';
import { watch } from 'vue';
import { i18n } from '@/i18n';
import { useAuthStore } from '@/stores/auth';
import HomeView from '../views/HomeView.vue';
import AdvancedResearch from '../views/AdvancedResearch.vue';
import VillainDetail from '@/views/VillainDetail.vue';

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  // A new page starts at the top; back and forward return where the user was
  scrollBehavior: (to, from, savedPosition) => savedPosition ?? { top: 0 },
  routes: [
    {
      path: '/',
      name: 'Home',
      component: HomeView,
    },
    {
      path: '/advanced-research/',
      name: 'AdvancedResearch',
      component: AdvancedResearch,
    },
    {
      path: '/villain-details/:slug',
      name: 'VillainDetail',
      component: VillainDetail,
    },

    // Account pages live under /account.
    // requiresAuth: logged-in users only. guestOnly: logged-in users go to their account.
    {
      path: '/account',
      name: 'AccountHome',
      component: () => import('@/views/account/AccountHome.vue'),
      meta: { requiresAuth: true, title: 'titles.myAccount' },
    },
    {
      path: '/account/settings',
      name: 'AccountSettings',
      component: () => import('@/views/account/AccountSettings.vue'),
      meta: { requiresAuth: true, title: 'titles.accountSettings' },
    },
    {
      path: '/account/conversations',
      name: 'AccountConversations',
      component: () => import('@/views/account/AccountConversations.vue'),
      meta: { requiresAuth: true, requiresVerified: true, title: 'titles.conversations' },
    },
    {
      path: '/account/conversations/:id(\\d+)',
      name: 'AccountConversation',
      component: () => import('@/views/account/AccountConversation.vue'),
      meta: { requiresAuth: true, requiresVerified: true, title: 'titles.conversation' },
    },
    {
      path: '/account/login',
      name: 'AccountLogin',
      component: () => import('@/views/account/AccountLogin.vue'),
      meta: { guestOnly: true, title: 'titles.signIn' },
    },
    {
      path: '/account/register',
      name: 'AccountRegister',
      component: () => import('@/views/account/AccountRegister.vue'),
      meta: { guestOnly: true, title: 'titles.createAccount' },
    },
    {
      path: '/account/register/villain',
      name: 'AccountRegisterVillain',
      component: () => import('@/views/account/AccountRegisterVillain.vue'),
      meta: { guestOnly: true, title: 'titles.becomeVillain' },
    },
    {
      path: '/account/forgot-password',
      name: 'AccountForgotPassword',
      component: () => import('@/views/account/AccountForgotPassword.vue'),
      meta: { guestOnly: true, title: 'titles.forgotPassword' },
    },
    // Opened from the emails: logged in or not
    {
      path: '/account/reset-password/:token',
      name: 'AccountResetPassword',
      component: () => import('@/views/account/AccountResetPassword.vue'),
      meta: { title: 'titles.choosePassword' },
    },
    {
      path: '/account/verify-email/:id/:hash',
      name: 'AccountVerifyEmail',
      component: () => import('@/views/account/AccountVerifyEmail.vue'),
      meta: { title: 'titles.emailConfirmation' },
    },
    {
      path: '/account/confirm-email/:id/:hash',
      name: 'AccountConfirmEmail',
      component: () => import('@/views/account/AccountConfirmEmail.vue'),
      meta: { title: 'titles.newEmail' },
    },

    // The dashboard: a verified account managing its villain. requiresVillain:
    // sections about the villain, which send to its creation until it exists.
    {
      path: '/dashboard',
      component: () => import('@/views/dashboard/DashboardLayout.vue'),
      meta: { requiresAuth: true, requiresVerified: true },
      children: [
        {
          path: '',
          name: 'Dashboard',
          component: () => import('@/views/dashboard/DashboardOverview.vue'),
          meta: { title: 'titles.dashboard', requiresVillain: true },
        },
        {
          path: 'villain',
          name: 'DashboardVillain',
          component: () => import('@/views/dashboard/DashboardVillain.vue'),
          meta: { title: 'titles.myVillain' },
        },
        {
          path: 'messages',
          name: 'DashboardMessages',
          component: () => import('@/views/dashboard/DashboardMessages.vue'),
          meta: { title: 'titles.messages', requiresVillain: true },
        },
        {
          path: 'messages/:id(\\d+)',
          name: 'DashboardMessage',
          component: () => import('@/views/dashboard/DashboardMessage.vue'),
          // The sidebar highlights the section it belongs to
          meta: { title: 'titles.message', requiresVillain: true, section: 'DashboardMessages' },
        },
        {
          path: 'conversations',
          name: 'DashboardConversations',
          component: () => import('@/views/dashboard/DashboardConversations.vue'),
          meta: { title: 'titles.conversations', requiresVillain: true },
        },
        {
          path: 'conversations/:id(\\d+)',
          name: 'DashboardConversation',
          component: () => import('@/views/dashboard/DashboardConversation.vue'),
          meta: {
            title: 'titles.conversation',
            requiresVillain: true,
            section: 'DashboardConversations',
          },
        },
        {
          path: 'reviews',
          name: 'DashboardReviews',
          component: () => import('@/views/dashboard/DashboardReviews.vue'),
          meta: { title: 'titles.reviews', requiresVillain: true },
        },
        {
          path: 'statistics',
          name: 'DashboardStatistics',
          component: () => import('@/views/dashboard/DashboardStatistics.vue'),
          meta: { title: 'titles.statistics', requiresVillain: true },
        },
        {
          path: 'sponsorships',
          name: 'DashboardSponsorships',
          component: () => import('@/views/dashboard/DashboardSponsorships.vue'),
          meta: { title: 'titles.sponsorships', requiresVillain: true },
        },
      ],
    },

    // The admin area: verified administrators only (requiresAdmin)
    {
      path: '/admin',
      component: () => import('@/views/admin/AdminLayout.vue'),
      meta: { requiresAuth: true, requiresVerified: true, requiresAdmin: true },
      children: [
        { path: '', name: 'Admin', redirect: { name: 'AdminVillains' } },
        {
          path: 'villains',
          name: 'AdminVillains',
          component: () => import('@/views/admin/AdminVillains.vue'),
          meta: { title: 'titles.adminVillains' },
        },
        {
          path: 'reviews',
          name: 'AdminReviews',
          component: () => import('@/views/admin/AdminReviews.vue'),
          meta: { title: 'titles.adminReviews' },
        },
        {
          path: 'sponsorships',
          name: 'AdminSponsorships',
          component: () => import('@/views/admin/AdminSponsorships.vue'),
          meta: { title: 'titles.adminSponsorships' },
        },
        {
          path: 'accounts',
          name: 'AdminAccounts',
          component: () => import('@/views/admin/AdminAccounts.vue'),
          meta: { title: 'titles.adminAccounts' },
        },
      ],
    },

    // Any other address
    {
      path: '/:pathMatch(.*)*',
      name: 'NotFound',
      component: () => import('@/views/NotFound.vue'),
      meta: { title: 'titles.notFound' },
    },
  ],
});

// Guests, unverified accounts, non-administrators and accounts without a
// villain are sent where they can go on, in this order
router.beforeEach(async (to) => {
  if (!to.meta.requiresAuth && !to.meta.guestOnly) return true;

  // The first protected page waits for the server to say who is logged in
  const auth = useAuthStore();
  await auth.ensureLoaded();

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'AccountLogin', query: { redirect: to.fullPath } };
  }
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'AccountHome' };
  }
  // The account page says how to confirm the address
  if (to.meta.requiresVerified && !auth.isVerified) {
    return { name: 'AccountHome' };
  }
  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { name: 'AccountHome' };
  }
  if (to.meta.requiresVillain && !auth.villain) {
    return { name: 'DashboardVillain' };
  }

  return true;
});

// A page's meta.title is the key of its title in the texts
const siteTitle = document.title;
const showTitle = (route) => {
  document.title = route.meta.title ? `${i18n.global.t(route.meta.title)} · Villfind` : siteTitle;
};
router.afterEach(showTitle);
// The tab follows a change of language too
watch(i18n.global.locale, () => showTitle(router.currentRoute.value));

export default router;
