<script setup>
import { reactive, ref } from 'vue';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SettingsSection from './SettingsSection.vue';

/**
 * Moving the account to another address. The change waits for the link sent
 * to the new address, so the current one keeps working until then.
 */
const auth = useAuthStore();

const form = reactive({ email: '', current_password: '' });
const errors = ref({});
const failure = ref('');
// True right after a link was sent from this page
const sent = ref(false);
const busy = ref(false);
const cancelling = ref(false);

async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';
  sent.value = false;

  try {
    await auth.requestEmailChange(form);
    sent.value = true;
    form.email = '';
    form.current_password = '';
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}

async function cancel() {
  cancelling.value = true;
  failure.value = '';
  sent.value = false;

  try {
    await auth.cancelEmailChange();
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    cancelling.value = false;
  }
}
</script>

<template>
  <SettingsSection id="email" title="Email address">
    <template #description>
      You sign in with <strong>{{ auth.user.email }}</strong>. A new address starts working once you
      open the link we send to it.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <FormAlert v-if="auth.user.pending_email" :variant="sent ? 'success' : 'info'">
      <template v-if="sent">We sent a link to</template>
      <template v-else>Waiting for confirmation:</template>
      <strong>{{ auth.user.pending_email }}</strong>. Open it within 60 minutes to make the change;
      until then, nothing changes. No email? Ask again below, or
      <button class="link" type="button" :disabled="cancelling" @click="cancel">
        {{ cancelling ? 'cancelling…' : 'cancel the change' }}</button>.
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="new_email"
        v-model="form.email"
        label="New email address"
        type="email"
        autocomplete="email"
        required
        :errors="errors.email"
      />
      <FormField
        id="email_current_password"
        v-model="form.current_password"
        label="Current password"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.current_password"
      />

      <button class="btn btn-secondary" type="submit" :disabled="busy">
        {{ busy ? 'Sending…' : 'Send confirmation link' }}
      </button>
    </form>
  </SettingsSection>
</template>
