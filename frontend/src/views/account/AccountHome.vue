<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';

/**
 * The account's page: a welcome, how to confirm the address until it is,
 * and the way to the conversations, the settings, the dashboard and, for
 * administrators, the admin area.
 */
const { t } = useI18n();
const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const isNew = computed(() => route.query.welcome === '1');
const title = computed(() =>
  t(isNew.value ? 'account.welcome' : 'account.welcomeBack', {
    name: auth.villain?.name ?? auth.user.name,
  }),
);

const resent = ref('');
const resending = ref(false);
const loggingOut = ref(false);
const failure = ref('');

/** Sends a new verification link, or says the address is already confirmed. */
async function resend() {
  resending.value = true;
  try {
    const status = await auth.resendVerification();
    resent.value =
      status === 'already-verified'
        ? t('auth.addressAlreadyConfirmed')
        : t('account.newLinkSentTo', { email: auth.user.email });
  } catch (error) {
    resent.value = errorMessage(error);
  } finally {
    resending.value = false;
  }
}

/** Signs out and goes to the home page. */
async function logout() {
  loggingOut.value = true;
  failure.value = '';
  try {
    await auth.logout();
    router.replace({ name: 'Home' });
  } catch (error) {
    failure.value = errorMessage(error);
    loggingOut.value = false;
  }
}
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page
       (sign out, account deleted, session ended): render nothing meanwhile -->
  <AccountCard v-if="auth.user" :title="title" wide>
    <template #subtitle>{{ auth.user.email }}</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <FormAlert v-if="auth.user.pending_email" variant="info">
      <i18n-t keypath="account.pendingEmail">
        <template #email>
          <strong>{{ auth.user.pending_email }}</strong>
        </template>
      </i18n-t>
      <RouterLink :to="{ name: 'AccountSettings' }">{{ t('account.manageIt') }}</RouterLink>
    </FormAlert>

    <FormAlert v-if="!auth.isVerified" variant="info">
      <strong>{{ t('account.confirmEmail') }}</strong>
      {{ t('account.linkSentTo', { email: auth.user.email }) }}
      <template v-if="resent"><br />{{ resent }}</template>
      <template v-else>
        {{ t('account.nothingArrived') }}
        <button class="link" type="button" :disabled="resending" @click="resend">
          {{ t(resending ? 'common.sending' : 'account.sendAgain') }}
        </button>
      </template>
    </FormAlert>

    <article v-if="auth.villain" class="villain">
      <img
        v-if="auth.villain.image_url"
        :src="auth.villain.image_url"
        :alt="auth.villain.name"
        class="villain-image"
      />
      <div v-else class="villain-image placeholder" aria-hidden="true">
        <i class="fa-solid fa-mask"></i>
      </div>

      <div class="villain-info">
        <h2>{{ auth.villain.name }}</h2>
        <RouterLink :to="{ name: 'VillainDetail', params: { slug: auth.villain.slug } }">
          {{ t('account.publicProfile') }}
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </RouterLink>
      </div>
    </article>
    <FormAlert v-else-if="auth.user.villain_hidden" variant="info">
      {{ t('account.villainHidden') }}
    </FormAlert>
    <article v-else class="villain become">
      <div class="villain-image placeholder" aria-hidden="true">
        <i class="fa-solid fa-mask"></i>
      </div>
      <div class="villain-info">
        <h2>{{ t('account.villainYourself') }}</h2>
        <p>{{ t('account.becomeVillain') }}</p>
      </div>
    </article>

    <div class="actions">
      <template v-if="auth.isVerified">
        <RouterLink v-if="auth.villain" class="btn btn-primary" :to="{ name: 'Dashboard' }">
          {{ t('account.openDashboard') }}
        </RouterLink>
        <RouterLink
          v-else-if="!auth.user.villain_hidden"
          class="btn btn-primary"
          :to="{ name: 'DashboardVillain' }"
        >
          {{ t('account.createVillain') }}
        </RouterLink>
        <RouterLink class="btn btn-secondary" :to="{ name: 'AccountConversations' }">
          {{ t('account.conversations') }}
        </RouterLink>
        <RouterLink v-if="auth.isAdmin" class="btn btn-secondary" :to="{ name: 'Admin' }">
          {{ t('account.adminArea') }}
        </RouterLink>
      </template>
      <span
        v-else-if="!auth.user.villain_hidden"
        class="btn btn-disabled"
        :title="t('account.confirmFirst')"
        >{{ t(auth.villain ? 'account.openDashboard' : 'account.createVillain') }}</span
      >

      <RouterLink class="btn btn-secondary" :to="{ name: 'AccountSettings' }">
        {{ t('account.settings') }}
      </RouterLink>
      <button class="btn btn-secondary" type="button" :disabled="loggingOut" @click="logout">
        {{ t(loggingOut ? 'account.signingOut' : 'account.signOut') }}
      </button>
    </div>

    <p v-if="auth.villain" class="note">
      {{ t('account.dashboardNote') }}
    </p>
  </AccountCard>
</template>

<style scoped lang="scss">
.villain {
  display: flex;
  align-items: center;
  gap: 1.2em;
  padding: 1.2em;
  margin-bottom: 1.5em;
  border-radius: 0.8em;
  background-color: var(--clr-bg);
}

.villain-image {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
  border: 3px solid var(--clr-brand-secondary);

  &.placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    color: var(--clr-on-brand);
    background: var(--grd-brand-dk);
  }
}

.villain-info {
  p {
    color: var(--clr-text-muted);
  }

  h2 {
    color: var(--clr-heading);
    margin-bottom: 0.4em;
  }

  a {
    color: var(--clr-accent);
    font-weight: 700;

    &:hover {
      text-decoration: underline;
    }
  }
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8em;
}

.note {
  margin-top: 1.5em;
  color: var(--clr-text-muted);
  font-size: $font-size-s;
  line-height: 1.4;
}

@media (max-width: 480px) {
  .villain {
    flex-direction: column;
    text-align: center;
  }

  .actions .btn {
    width: 100%;
    text-align: center;
  }
}
</style>
