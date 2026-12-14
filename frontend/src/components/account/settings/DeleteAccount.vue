<script setup>
import { computed, nextTick, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SettingsSection from './SettingsSection.vue';

/**
 * Deleting the account. The form opens only on request, and asks to type the
 * villain's name as well as the password, so it is never done by mistake.
 */
const { t } = useI18n();
const auth = useAuthStore();
const router = useRouter();

// Accounts without a villain type a fixed word instead
const confirmationWord = computed(() => auth.villain?.name ?? t('settings.delete.word'));

const open = ref(false);
const typed = ref('');
const password = ref('');
const errors = ref({});
const failure = ref('');
const busy = ref(false);

const confirmed = computed(
  () => typed.value.trim().toLowerCase() === confirmationWord.value.toLowerCase(),
);

/** Opens the confirmation and moves the focus to it. */
async function start() {
  open.value = true;
  await nextTick();
  document.getElementById('delete_confirmation')?.focus();
}

/** Closes the confirmation and forgets what was typed. */
function stop() {
  open.value = false;
  typed.value = '';
  password.value = '';
  errors.value = {};
  failure.value = '';
}

/** Deletes the account and leads to the login, which says it is gone. */
async function submit() {
  if (!confirmed.value) return;

  busy.value = true;
  errors.value = {};
  failure.value = '';

  try {
    await auth.deleteAccount(password.value);
    router.replace({ name: 'AccountLogin', query: { status: 'account-deleted' } });
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
    busy.value = false;
  }
}
</script>

<template>
  <SettingsSection id="delete-account" :title="t('settings.delete.title')" danger>
    <template #description>{{ t('settings.delete.description') }}</template>

    <button v-if="!open" class="btn btn-danger" type="button" @click="start">
      {{ t('settings.delete.start') }}
    </button>

    <form v-else novalidate @submit.prevent="submit">
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

      <FormField
        id="delete_confirmation"
        v-model="typed"
        :label="t('settings.delete.typeToConfirm', { word: confirmationWord })"
        autocomplete="off"
        spellcheck="false"
        required
      />
      <FormField
        id="delete_password"
        v-model="password"
        :label="t('form.password')"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.password"
      />

      <div class="actions">
        <button class="btn btn-danger" type="submit" :disabled="!confirmed || !password || busy">
          {{ t(busy ? 'settings.delete.deleting' : 'settings.delete.submit') }}
        </button>
        <button class="btn btn-ghost" type="button" :disabled="busy" @click="stop">
          {{ t('settings.delete.keep') }}
        </button>
      </div>
    </form>
  </SettingsSection>
</template>

<style scoped lang="scss">
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8em;
}

@media (max-width: 480px) {
  .actions .btn {
    width: 100%;
  }
}
</style>
