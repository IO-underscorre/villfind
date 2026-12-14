<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import FormAlert from '@/components/account/FormAlert.vue';

/**
 * The page of the verification email's link: it confirms the address, or
 * says why the link no longer works and offers a new one.
 */
const { t } = useI18n();
const auth = useAuthStore();
const route = useRoute();

// pending → verified | already-verified | invalid | failed
const state = ref('pending');
const failure = ref('');
const resent = ref('');
const resending = ref(false);

// The page opened from the email link posts its id, hash and signature to the API
onMounted(async () => {
  try {
    state.value = await auth.verifyEmail({
      id: route.params.id,
      hash: route.params.hash,
      query: route.query,
    });
  } catch (error) {
    // 403: expired, already replaced by a newer link, or altered
    state.value = error.response?.status === 403 ? 'invalid' : 'failed';
    failure.value = errorMessage(error);
  }
});

/** Sends a new verification link, or says the address is already confirmed. */
async function resend() {
  resending.value = true;
  try {
    const status = await auth.resendVerification();
    resent.value =
      status === 'already-verified' ? t('auth.addressAlreadyConfirmed') : t('auth.newLinkSent');
  } catch (error) {
    resent.value = errorMessage(error);
  } finally {
    resending.value = false;
  }
}
</script>

<template>
  <AccountCard :title="t('titles.emailConfirmation')">
    <div v-if="state === 'pending'" class="pending">
      <AppLoader />
      <p>{{ t('auth.checkingLink') }}</p>
    </div>

    <template v-else-if="state === 'verified' || state === 'already-verified'">
      <FormAlert variant="success">
        {{ t(state === 'verified' ? 'auth.verified' : 'auth.alreadyVerified') }}
      </FormAlert>
      <RouterLink v-if="auth.isAuthenticated" class="btn btn-primary" :to="{ name: 'AccountHome' }">
        {{ t('auth.goToAccount') }}
      </RouterLink>
      <RouterLink v-else class="btn btn-primary" :to="{ name: 'AccountLogin' }">{{
        t('common.signIn')
      }}</RouterLink>
    </template>

    <template v-else>
      <FormAlert variant="error">
        <template v-if="state === 'invalid'">
          {{ t('auth.verifyLinkInvalid') }}
        </template>
        <template v-else>{{ failure }}</template>
      </FormAlert>

      <template v-if="auth.isAuthenticated">
        <FormAlert v-if="resent" variant="info">{{ resent }}</FormAlert>
        <button
          v-else
          class="btn btn-secondary"
          type="button"
          :disabled="resending"
          @click="resend"
        >
          {{ t(resending ? 'common.sending' : 'auth.sendNewLink') }}
        </button>
      </template>
      <i18n-t v-else keypath="auth.signInForNewLink" tag="p" class="hint">
        <template #signIn>
          <RouterLink :to="{ name: 'AccountLogin', query: { redirect: '/account' } }">{{
            t('common.signIn')
          }}</RouterLink>
        </template>
      </i18n-t>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.pending {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1em;
  color: var(--clr-text-muted);
}

.hint {
  color: var(--clr-text-muted);

  a {
    color: var(--clr-accent);
    font-weight: 700;
  }
}
</style>
