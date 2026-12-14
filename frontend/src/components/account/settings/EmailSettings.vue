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

/** Asks to move the account to the new address, which gets a link. */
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

/** Drops the pending address. */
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
  <SettingsSection id="email" :title="$t('settings.email.title')">
    <template #description>
      <i18n-t keypath="settings.email.description">
        <template #email>
          <strong>{{ auth.user.email }}</strong>
        </template>
      </i18n-t>
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <FormAlert v-if="auth.user.pending_email" :variant="sent ? 'success' : 'info'">
      <i18n-t :keypath="sent ? 'settings.email.sentTo' : 'settings.email.waitingFor'">
        <template #email>
          <strong>{{ auth.user.pending_email }}</strong>
        </template>
      </i18n-t>
      {{ ' ' }}
      <i18n-t keypath="settings.email.pendingHelp">
        <template #cancel>
          <button class="link" type="button" :disabled="cancelling" @click="cancel">
            {{ $t(cancelling ? 'settings.email.cancelling' : 'settings.email.cancel') }}
          </button>
        </template>
      </i18n-t>
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="new_email"
        v-model="form.email"
        :label="$t('settings.email.newAddress')"
        type="email"
        autocomplete="email"
        required
        :errors="errors.email"
      />
      <FormField
        id="email_current_password"
        v-model="form.current_password"
        :label="$t('form.currentPassword')"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.current_password"
      />

      <button class="btn btn-secondary" type="submit" :disabled="busy">
        {{ $t(busy ? 'common.sending' : 'settings.email.submit') }}
      </button>
    </form>
  </SettingsSection>
</template>
