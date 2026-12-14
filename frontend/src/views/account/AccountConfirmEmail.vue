<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import FormAlert from '@/components/account/FormAlert.vue';

/**
 * The page of the link sent to a new address: it moves the account there,
 * or says why the link no longer works.
 */
const auth = useAuthStore();
const route = useRoute();

// pending → changed | invalid | taken | failed
const state = ref('pending');
const failure = ref('');

// The page opened from the email link posts its id, hash and signature to the API
onMounted(async () => {
  try {
    await auth.confirmEmailChange({
      id: route.params.id,
      hash: route.params.hash,
      query: route.query,
    });
    state.value = 'changed';
  } catch (error) {
    const status = error.response?.status;
    // 403: expired, used, replaced by a newer request, cancelled or altered.
    // 422: another account took the address in the meantime.
    state.value = status === 403 ? 'invalid' : status === 422 ? 'taken' : 'failed';
    failure.value = validationErrors(error).email?.[0] ?? errorMessage(error);
  }
});
</script>

<template>
  <AccountCard :title="$t('titles.newEmail')">
    <div v-if="state === 'pending'" class="pending">
      <AppLoader />
      <p>{{ $t('auth.checkingLink') }}</p>
    </div>

    <template v-else-if="state === 'changed'">
      <FormAlert variant="success">
        {{ $t('auth.emailChanged') }}
      </FormAlert>
      <RouterLink
        v-if="auth.isAuthenticated"
        class="btn btn-primary"
        :to="{ name: 'AccountSettings' }"
      >
        {{ $t('auth.backToSettings') }}
      </RouterLink>
      <RouterLink v-else class="btn btn-primary" :to="{ name: 'AccountLogin' }">{{
        $t('common.signIn')
      }}</RouterLink>
    </template>

    <template v-else>
      <FormAlert variant="error">
        <template v-if="state === 'invalid'">
          {{ $t('auth.changeLinkInvalid') }}
          <i18n-t v-if="auth.isAuthenticated" keypath="auth.accountUses">
            <template #email>
              <strong>{{ auth.user.email }}</strong>
            </template>
          </i18n-t>
        </template>
        <template v-else>{{ failure }}</template>
      </FormAlert>

      <RouterLink
        v-if="auth.isAuthenticated"
        class="btn btn-secondary"
        :to="{ name: 'AccountSettings' }"
      >
        {{ $t('auth.tryAgainFromSettings') }}
      </RouterLink>
      <i18n-t v-else keypath="auth.signInToRetry" tag="p" class="hint">
        <template #signIn>
          <RouterLink :to="{ name: 'AccountLogin', query: { redirect: '/account/settings' } }">{{
            $t('common.signIn')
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
