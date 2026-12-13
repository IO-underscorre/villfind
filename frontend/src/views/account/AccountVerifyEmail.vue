<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { errorMessage } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import FormAlert from '@/components/account/FormAlert.vue';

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

async function resend() {
  resending.value = true;
  try {
    const status = await auth.resendVerification();
    resent.value =
      status === 'already-verified'
        ? 'Your address is already confirmed.'
        : 'A new link is on its way. It expires in 60 minutes.';
  } catch (error) {
    resent.value = errorMessage(error);
  } finally {
    resending.value = false;
  }
}
</script>

<template>
  <AccountCard title="Email confirmation">
    <div v-if="state === 'pending'" class="pending">
      <AppLoader />
      <p>Checking your link…</p>
    </div>

    <template v-else-if="state === 'verified' || state === 'already-verified'">
      <FormAlert variant="success">
        {{
          state === 'verified'
            ? 'Your email address is confirmed. Welcome to the dark side!'
            : 'This address was already confirmed: nothing else to do.'
        }}
      </FormAlert>
      <RouterLink v-if="auth.isAuthenticated" class="btn btn-primary" :to="{ name: 'AccountHome' }">
        Go to my account
      </RouterLink>
      <RouterLink v-else class="btn btn-primary" :to="{ name: 'AccountLogin' }">Sign in</RouterLink>
    </template>

    <template v-else>
      <FormAlert variant="error">
        <template v-if="state === 'invalid'">
          This link has expired or is not valid. Links last 60 minutes and work only for the address
          they were sent to.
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
          {{ resending ? 'Sending…' : 'Send me a new link' }}
        </button>
      </template>
      <p v-else class="hint">
        <RouterLink :to="{ name: 'AccountLogin', query: { redirect: '/account' } }"
          >Sign in</RouterLink
        >
        to receive a new link.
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
