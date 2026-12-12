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

const emptyForm = () => ({ current_password: '', password: '', password_confirmation: '' });
const form = reactive(emptyForm());
const errors = ref({});
const failure = ref('');
const changed = ref(false);
const busy = ref(false);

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
  <SettingsSection id="password" title="Password">
    <template #description>
      Changing it signs you out on every other device. We will email you about it.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <FormAlert v-if="changed" variant="success">
      Your password has been changed. Other devices have been signed out.
    </FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="current_password"
        v-model="form.current_password"
        label="Current password"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.current_password"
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

      <button class="btn btn-secondary" type="submit" :disabled="busy">
        {{ busy ? 'Saving…' : 'Change password' }}
      </button>
    </form>
  </SettingsSection>
</template>
