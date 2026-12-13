<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import FormAlert from '@/components/account/FormAlert.vue';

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
  <AccountCard title="New email address">
    <div v-if="state === 'pending'" class="pending">
      <AppLoader />
      <p>Checking your link…</p>
    </div>

    <template v-else-if="state === 'changed'">
      <FormAlert variant="success">
        Done: your account now uses this address. Sign in with it from now on.
      </FormAlert>
      <RouterLink
        v-if="auth.isAuthenticated"
        class="btn btn-primary"
        :to="{ name: 'AccountSettings' }"
      >
        Back to my settings
      </RouterLink>
      <RouterLink v-else class="btn btn-primary" :to="{ name: 'AccountLogin' }">Sign in</RouterLink>
    </template>

    <template v-else>
      <FormAlert variant="error">
        <template v-if="state === 'invalid'">
          This link has expired or is no longer valid. Links last 60 minutes, work once, and stop
          working when you ask for another address or cancel the change.
          <template v-if="auth.isAuthenticated">
            Your account uses <strong>{{ auth.user.email }}</strong>.
          </template>
        </template>
        <template v-else>{{ failure }}</template>
      </FormAlert>

      <RouterLink
        v-if="auth.isAuthenticated"
        class="btn btn-secondary"
        :to="{ name: 'AccountSettings' }"
      >
        Try again from my settings
      </RouterLink>
      <p v-else class="hint">
        <RouterLink :to="{ name: 'AccountLogin', query: { redirect: '/account/settings' } }"
          >Sign in</RouterLink
        >
        with your current address to try again.
      </p>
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
