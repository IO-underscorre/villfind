<script setup>
import { reactive, ref } from 'vue';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SettingsSection from './SettingsSection.vue';

/**
 * Changing the password. This session stays open; the server signs out every
 * other device and emails the owner about the change.
 */
const auth = useAuthStore();

/** The form with nothing typed. */
const emptyForm = () => ({ current_password: '', password: '', password_confirmation: '' });
const form = reactive(emptyForm());
const errors = ref({});
const failure = ref('');
const changed = ref(false);
const busy = ref(false);

/** Changes the password and empties the form. */
async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';
  changed.value = false;

  try {
    await auth.changePassword(form);
    Object.assign(form, emptyForm());
    changed.value = true;
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <SettingsSection id="password" :title="$t('settings.password.title')">
    <template #description>{{ $t('settings.password.description') }}</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <FormAlert v-if="changed" variant="success">
      {{ $t('settings.password.changed') }}
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="current_password"
        v-model="form.current_password"
        :label="$t('form.currentPassword')"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.current_password"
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

      <button class="btn btn-secondary" type="submit" :disabled="busy">
        {{ $t(busy ? 'common.saving' : 'settings.password.submit') }}
      </button>
    </form>
  </SettingsSection>
</template>
