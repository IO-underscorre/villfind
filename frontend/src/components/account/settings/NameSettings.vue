<script setup>
import { ref } from 'vue';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SettingsSection from './SettingsSection.vue';

/**
 * The name the account shows on its reviews and in its conversations. A
 * villain's own name is changed with the villain, in the dashboard.
 */
const auth = useAuthStore();

const name = ref(auth.user.name);
const errors = ref({});
const failure = ref('');
const changed = ref(false);
const busy = ref(false);

/** Saves the new name. */
async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';
  changed.value = false;

  try {
    await auth.changeName(name.value);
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
  <SettingsSection id="name" :title="$t('settings.name.title')">
    <template #description>
      {{ $t('settings.name.description') }}
      <template v-if="auth.villain">{{ $t('settings.name.villainKeepsName') }}</template>
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <FormAlert v-if="changed" variant="success">{{ $t('settings.name.changed') }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="name"
        v-model="name"
        :label="$t('auth.yourName')"
        autocomplete="name"
        required
        :errors="errors.name"
      />

      <button class="btn btn-secondary" type="submit" :disabled="busy">
        {{ $t(busy ? 'common.saving' : 'settings.name.submit') }}
      </button>
    </form>
  </SettingsSection>
</template>
