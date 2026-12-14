<script setup>
import { computed, nextTick, ref } from 'vue';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import DashboardPanel from './DashboardPanel.vue';

/**
 * Takes the villain off the showcase. The account stays: the user can create
 * another villain. The form opens only on request and asks to type the name.
 */
const props = defineProps({
  name: { type: String, required: true },
});
const emit = defineEmits(['deleted']);

const open = ref(false);
const typed = ref('');
const failure = ref('');
const busy = ref(false);

const confirmed = computed(() => typed.value.trim().toLowerCase() === props.name.toLowerCase());

/** Opens the confirmation and moves the focus to it. */
async function start() {
  open.value = true;
  await nextTick();
  document.getElementById('delete-villain-confirmation')?.focus();
}

/** Closes the confirmation and forgets what was typed. */
function stop() {
  open.value = false;
  typed.value = '';
  failure.value = '';
}

/** Takes the villain off the showcase and emits "deleted". */
async function submit() {
  if (!confirmed.value) return;

  busy.value = true;
  failure.value = '';
  try {
    await dashboardApi.deleteVillain();
    emit('deleted');
  } catch (error) {
    failure.value = errorMessage(error);
    busy.value = false;
  }
}
</script>

<template>
  <DashboardPanel :title="$t('dashboard.villain.delete.title')" danger>
    <template #description>{{ $t('dashboard.villain.delete.description', { name }) }}</template>

    <button v-if="!open" class="btn btn-danger" type="button" @click="start">
      {{ $t('dashboard.villain.delete.start', { name }) }}
    </button>

    <form v-else novalidate @submit.prevent="submit">
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
      <FormField
        id="delete-villain-confirmation"
        v-model="typed"
        :label="$t('dashboard.villain.delete.typeToConfirm', { name })"
        autocomplete="off"
        spellcheck="false"
        required
      />
      <div class="actions">
        <button class="btn btn-danger" type="submit" :disabled="!confirmed || busy">
          {{ $t(busy ? 'common.deleting' : 'dashboard.villain.delete.submit') }}
        </button>
        <button class="btn btn-ghost" type="button" :disabled="busy" @click="stop">
          {{ $t('common.keepIt') }}
        </button>
      </div>
    </form>
  </DashboardPanel>
</template>

<style scoped lang="scss">
.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8em;
}
</style>
