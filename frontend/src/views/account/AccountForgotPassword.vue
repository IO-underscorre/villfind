<script setup>
import { ref } from 'vue';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

const auth = useAuthStore();

const email = ref('');
const errors = ref({});
const failure = ref('');
// The API answers the same for any address: it never tells who is registered
const sent = ref('');
const busy = ref(false);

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
  <AccountCard title="Forgot your password?">
    <template #subtitle>
      It happens to the best villains. Enter your email and we will send you a link to choose a new
      one.
    </template>

    <FormAlert v-if="sent" variant="success">
      {{ sent }} Check your inbox, and the spam folder too.
    </FormAlert>
    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form v-if="!sent" novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-model="email"
        label="Email"
        type="email"
        autocomplete="email"
        required
        :errors="errors.email"
      />

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ busy ? 'Sending…' : 'Send me the link' }}
      </button>
    </form>

    <template #footer>
      <RouterLink :to="{ name: 'AccountLogin' }">Back to sign in</RouterLink>
      <button v-if="sent" type="button" class="link-button" @click="sent = ''">
        Use another address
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
  color: $clr-brand-secondary;
  font-weight: 700;
  cursor: pointer;
  padding: 0;

  &:hover {
    text-decoration: underline;
  }
}
</style>
