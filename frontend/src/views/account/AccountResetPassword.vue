<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

/**
 * Choosing a new password from the link of a reset email.
 */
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

/** Sets the new password, then leads to the login, which says it changed. */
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
  <AccountCard :title="$t('titles.choosePassword')">
    <template #subtitle>{{ $t('auth.resetSubtitle') }}</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <!-- A wrong or expired token is reported on the email field -->
    <FormAlert v-if="errors.email" variant="error">
      <i18n-t keypath="auth.askNewLink">
        <template #message>{{ errors.email[0] }}</template>
        <template #link>
          <RouterLink :to="{ name: 'AccountForgotPassword' }">{{ $t('auth.newLink') }}</RouterLink>
        </template>
      </i18n-t>
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-model="form.email"
        :label="$t('form.email')"
        type="email"
        autocomplete="email"
        required
      />
      <FormField
        id="password"
        v-model="form.password"
        :label="$t('auth.newPassword')"
        type="password"
        autocomplete="new-password"
        required
        :hint="$t('form.passwordHint')"
        :errors="errors.password"
      />
      <FormField
        id="password_confirmation"
        v-model="form.password_confirmation"
        :label="$t('auth.confirmNewPassword')"
        type="password"
        autocomplete="new-password"
        required
      />

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ $t(busy ? 'common.saving' : 'auth.saveNewPassword') }}
      </button>
    </form>

    <template #footer>
      <RouterLink :to="{ name: 'AccountLogin' }">{{ $t('common.backToSignIn') }}</RouterLink>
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
