<script setup>
import { computed } from 'vue';

/**
 * A labelled select with the validation errors from the API, the companion
 * of FormField. The options go in the default slot; other attributes go to
 * the select.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: [String, Number], default: '' });

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  hint: { type: String, default: '' },
  errors: { type: Array, default: () => [] },
});

const describedBy = computed(() =>
  props.errors.length ? `${props.id}-errors` : props.hint ? `${props.id}-hint` : undefined,
);
</script>

<template>
  <div class="select-field">
    <label :for="id">{{ label }}</label>
    <select
      :id="id"
      v-model="model"
      v-bind="$attrs"
      :class="{ 'is-invalid': errors.length }"
      :aria-invalid="errors.length > 0"
      :aria-describedby="describedBy"
    >
      <slot />
    </select>

    <div v-if="errors.length" :id="`${id}-errors`" class="errors" role="alert">
      <small v-for="error in errors" :key="error">{{ error }}</small>
    </div>
    <small v-else-if="hint" :id="`${id}-hint`" class="hint">{{ hint }}</small>
  </div>
</template>

<style scoped lang="scss">
.select-field {
  margin-bottom: 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

label {
  color: $clr-neutral-dk;
  font-weight: 700;
}

select {
  width: 100%;
  padding: 0.8rem;
  font-size: $font-size-m;
  font-family: inherit;
  color: $clr-neutral-dkst;
  background-color: $clr-neutral-ltst;
  border: 1px solid $clr-neutral-lt;
  border-radius: $btn-border-radius;

  &:focus {
    outline: none;
    border-color: $clr-brand-secondary;
    @include box-shadow($clr-brand-secondary);
  }

  &.is-invalid {
    border-color: $clr-utility-danger;
  }
}

.hint {
  color: $clr-neutral-dk;
  font-size: $font-size-xs;
}

.errors {
  display: flex;
  flex-direction: column;
  color: $clr-utility-danger;
  font-size: $font-size-s;
}
</style>
