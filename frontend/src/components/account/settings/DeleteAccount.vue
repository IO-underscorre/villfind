<script setup>
import { computed, nextTick, ref } from 'vue';
import { useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SettingsSection from './SettingsSection.vue';

/**
 * Deleting the account. The form opens only on request, and asks to type the
 * villain's name as well as the password, so it is never done by mistake.
 */
const auth = useAuthStore();
const router = useRouter();

// Accounts without a villain type a fixed word instead
const confirmationWord = computed(() => auth.villain?.name ?? 'DELETE');

const open = ref(false);
const typed = ref('');
const password = ref('');
const errors = ref({});
const failure = ref('');
const busy = ref(false);

const confirmed = computed(
  () => typed.value.trim().toLowerCase() === confirmationWord.value.toLowerCase(),
);

async function start() {
  open.value = true;
  await nextTick();
  document.getElementById('delete_confirmation')?.focus();
}

function stop() {
  open.value = false;
  typed.value = '';
  password.value = '';
  errors.value = {};
  failure.value = '';
}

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
  <SettingsSection id="delete-account" title="Delete account" danger>
    <template #description>
      Your villain disappears from the showcase and you can no longer sign in with this account.
    </template>

    <button v-if="!open" class="btn btn-danger" type="button" @click="start">
      Delete my account
    </button>

    <form v-else novalidate @submit.prevent="submit">
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

      <FormField
        id="delete_confirmation"
        v-model="typed"
        :label="`Type ${confirmationWord} to confirm`"
        autocomplete="off"
        spellcheck="false"
        required
      />
      <FormField
        id="delete_password"
        v-model="password"
        label="Password"
        type="password"
        autocomplete="current-password"
        required
        :errors="errors.password"
      />

      <div class="actions">
        <button class="btn btn-danger" type="submit" :disabled="!confirmed || !password || busy">
          {{ busy ? 'Deleting…' : 'Delete my account for good' }}
        </button>
        <button class="btn btn-ghost" type="button" :disabled="busy" @click="stop">Keep it</button>
      </div>
    </form>
  </SettingsSection>
</template>

<style scoped lang="scss">
.btn-danger {
  background-color: $clr-utility-danger;
  color: $clr-neutral-ltst;
  border: 2px solid $clr-utility-danger;

  &:hover:not(:disabled) {
    color: $clr-utility-danger;
    background-color: rgba($clr-utility-danger, 0.05);
  }

  &:disabled {
    opacity: 0.5;
    cursor: not-allowed;
  }
}

.btn-ghost {
  background: none;
  color: $clr-neutral-dk;
  border: 2px solid $clr-neutral-lt;

  &:hover {
    color: $clr-neutral-dkst;
    border-color: $clr-neutral-dk;
  }
}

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
