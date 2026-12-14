<script setup>
import { ref } from 'vue';

/**
 * A button for an action an administrator should not take by a slip: the
 * first click asks to confirm, the second one emits "confirm".
 */
defineProps({
  label: { type: String, required: true },
  // Shown while the action runs
  busyLabel: { type: String, default: 'Working…' },
  busy: { type: Boolean, default: false },
  danger: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm']);

const asking = ref(false);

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
        Confirm
      </button>
      <button type="button" class="btn btn-small btn-ghost" @click="asking = false">Cancel</button>
    </template>
    <button
      v-else
      type="button"
      class="btn btn-small btn-secondary"
      :disabled="busy"
      @click="asking = true"
    >
      {{ busy ? busyLabel : label }}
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
