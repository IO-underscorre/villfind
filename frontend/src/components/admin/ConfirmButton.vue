<script setup>
import { ref } from 'vue';

/**
 * A button for an action an administrator should not take by a slip: the
 * first click asks to confirm, the second one emits "confirm".
 */
defineProps({
  label: { type: String, required: true },
  // Shown while the action runs; "Working…" without one
  busyLabel: { type: String, default: null },
  busy: { type: Boolean, default: false },
  danger: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm']);

const asking = ref(false);

/** The second click: emits "confirm". */
function confirm() {
  asking.value = false;
  emit('confirm');
}
</script>

<template>
  <span class="confirm-button">
    <template v-if="asking">
      <button
        type="button"
        class="btn btn-small"
        :class="danger ? 'btn-danger' : 'btn-primary'"
        @click="confirm"
      >
        {{ $t('admin.confirm') }}
      </button>
      <button type="button" class="btn btn-small btn-ghost" @click="asking = false">
        {{ $t('common.cancel') }}
      </button>
    </template>
    <button
      v-else
      type="button"
      class="btn btn-small btn-secondary"
      :disabled="busy"
      @click="asking = true"
    >
      {{ busy ? (busyLabel ?? $t('admin.working')) : label }}
    </button>
  </span>
</template>

<style scoped lang="scss">
.confirm-button {
  display: inline-flex;
  gap: 0.4em;
  white-space: nowrap;
}
</style>
