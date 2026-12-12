<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

// The link of the email carries the token in the path and the address in the query
const form = reactive({
  token: String(route.params.token ?? ''),
  email: String(route.query.email ?? ''),
  password: '',
  password_confirmation: '',
});
const errors = ref({});
const failure = ref('');
const busy = ref(false);

async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';

  try {
    await auth.resetPassword(form);
    router.replace({ name: 'AccountLogin', query: { status: 'password-reset' } });
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AccountCard title="Choose a new password">
    <template #subtitle>Pick something your nemesis will never guess.</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <!-- A wrong or expired token is reported on the email field -->
    <FormAlert v-if="errors.email" variant="error">
      {{ errors.email[0] }}
      <RouterLink :to="{ name: 'AccountForgotPassword' }">Ask for a new link</RouterLink>.
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="email"
        required
      />
      <FormField
        id="password"
        v-model="form.password"
        label="New password"
        type="password"
        autocomplete="new-password"
        required
        hint="8 to 32 characters, with upper and lower case letters, a number and a symbol."
        :errors="errors.password"
      />
      <FormField
        id="password_confirmation"
        v-model="form.password_confirmation"
        label="Confirm the new password"
        type="password"
        autocomplete="new-password"
        required
      />

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ busy ? 'Saving…' : 'Save the new password' }}
      </button>
    </form>

    <template #footer>
      <RouterLink :to="{ name: 'AccountLogin' }">Back to sign in</RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.submit {
  width: 100%;

  &:disabled {
    opacity: 0.7;
    cursor: wait;
  }
}
</style>
