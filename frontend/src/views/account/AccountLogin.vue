<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { safeRedirect } from '@/router/redirect';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const form = reactive({ email: '', password: '', remember: false });
const errors = ref({});
const failure = ref('');
const busy = ref(false);

// Messages from the page that sent the user here
const notices = {
  'password-reset': 'Your password has been changed. Sign in with the new one.',
  'session-ended': 'Your session has ended. Sign in again to continue.',
  'account-deleted': 'Your account has been deleted, and your villain has left the showcase.',
};
const notice = computed(() => notices[route.query.status] ?? '');

async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';

  try {
    await auth.login(form);
    router.replace(safeRedirect(route.query.redirect));
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AccountCard title="Sign in">
    <template #subtitle>Welcome back. Your next scheme is waiting.</template>

    <FormAlert v-if="notice" variant="success">{{ notice }}</FormAlert>
    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="email"
        required
        :errors="errors.email"
      />
      <FormField
        id="password"
        v-model="form.password"
        label="Password"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.password"
      />

      <div class="form-row">
        <label class="checkbox">
          <input v-model="form.remember" type="checkbox" />
          Remember me
        </label>
        <RouterLink :to="{ name: 'AccountForgotPassword' }">Forgot your password?</RouterLink>
      </div>

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ busy ? 'Signing in…' : 'Sign in' }}
      </button>
    </form>

    <template #footer>
      <span>New to Villfind?</span>
      <RouterLink :to="{ name: 'AccountRegister' }">Create an account</RouterLink>
      <span>or</span>
      <RouterLink :to="{ name: 'AccountRegisterVillain' }">become a villain</RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.form-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5em;
  margin-bottom: 1.5rem;
  font-size: $font-size-s;

  a {
    color: var(--clr-accent);
    font-weight: 700;
  }
}

.checkbox {
  display: flex;
  align-items: center;
  gap: 0.4em;
  color: var(--clr-text-muted);
  cursor: pointer;

  input {
    accent-color: var(--clr-brand-secondary);
  }
}

.submit {
  width: 100%;

  &:disabled {
    opacity: 0.7;
    cursor: wait;
  }
}
</style>
