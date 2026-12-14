<script setup>
import { ref } from 'vue';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

/**
 * Asking for a link to reset a forgotten password.
 */
const auth = useAuthStore();

const email = ref('');
const errors = ref({});
const failure = ref('');
// The API answers the same for any address: it never tells who is registered
const sent = ref('');
const busy = ref(false);

/** Asks for a reset link; the answer is the same for any address. */
async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';

  try {
    sent.value = await auth.forgotPassword(email.value);
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AccountCard :title="$t('auth.forgotPassword')">
    <template #subtitle>{{ $t('auth.forgotSubtitle') }}</template>

    <FormAlert v-if="sent" variant="success">
      {{ $t('auth.checkInbox', { message: sent }) }}
    </FormAlert>
    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form v-if="!sent" novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-model="email"
        :label="$t('form.email')"
        type="email"
        autocomplete="email"
        required
        :errors="errors.email"
      />

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ $t(busy ? 'common.sending' : 'auth.sendLink') }}
      </button>
    </form>

    <template #footer>
      <RouterLink :to="{ name: 'AccountLogin' }">{{ $t('common.backToSignIn') }}</RouterLink>
      <button v-if="sent" type="button" class="link-button" @click="sent = ''">
        {{ $t('auth.anotherAddress') }}
      </button>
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

.link-button {
  background: none;
  border: none;
  font: inherit;
  color: var(--clr-accent);
  font-weight: 700;
  cursor: pointer;
  padding: 0;

  &:hover {
    text-decoration: underline;
  }
}
</style>
