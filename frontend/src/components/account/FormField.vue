<script setup>
import { computed, ref } from 'vue';

/**
 * A labelled input with its hint and the validation errors from the API.
 * Other attributes (autocomplete, required, pattern...) go to the input.
 * Password fields get a button that shows what was typed.
 */
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String, default: '' });

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  type: { type: String, default: 'text' },
  hint: { type: String, default: '' },
  errors: { type: Array, default: () => [] },
});

const revealed = ref(false);
const isPassword = computed(() => props.type === 'password');
const inputType = computed(() => (isPassword.value && revealed.value ? 'text' : props.type));
// The errors describe the input when there are any, the hint otherwise
const describedBy = computed(() =>
  props.errors.length ? `${props.id}-errors` : props.hint ? `${props.id}-hint` : undefined,
);
</script>

<template>
  <div class="form-field">
    <label :for="id">{{ label }}</label>

    <div class="input-wrapper">
      <input
        :id="id"
        v-model="model"
        v-bind="$attrs"
        :type="inputType"
        :class="{ 'is-invalid': errors.length }"
        :aria-invalid="errors.length > 0"
        :aria-describedby="describedBy"
      />
      <button
        v-if="isPassword"
        type="button"
        class="reveal"
        :aria-label="$t(revealed ? 'form.hidePassword' : 'form.showPassword')"
        :aria-pressed="revealed"
        @click="revealed = !revealed"
      >
        <i :class="revealed ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye'"></i>
      </button>
    </div>

    <div v-if="errors.length" :id="`${id}-errors`" class="errors" role="alert">
      <small v-for="error in errors" :key="error">{{ error }}</small>
    </div>
    <small v-else-if="hint" :id="`${id}-hint`" class="hint">{{ hint }}</small>
  </div>
</template>

<style scoped lang="scss">
.form-field {
  margin-bottom: 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

label {
  color: var(--clr-text-muted);
  font-weight: 700;
}

.input-wrapper {
  position: relative;
}

input {
  width: 100%;
  padding: 0.8rem;
  font-size: $font-size-m;
  font-family: inherit;
  color: var(--clr-text);
  background-color: var(--clr-bg);
  border: 1px solid var(--clr-border);
  border-radius: $btn-border-radius;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;

  &:focus {
    outline: none;
    border-color: var(--clr-brand-secondary);
    @include box-shadow(var(--clr-brand-secondary));
  }

  &.is-invalid {
    border-color: var(--clr-danger);
  }
}

.reveal {
  position: absolute;
  top: 50%;
  right: 0.6rem;
  transform: translateY(-50%);
  border: none;
  background: none;
  color: var(--clr-text-muted);
  cursor: pointer;
  padding: 0.3rem;

  &:hover,
  &:focus-visible {
    color: var(--clr-accent);
  }
}

.hint {
  color: var(--clr-text-muted);
  font-size: $font-size-xs;
}

.errors {
  display: flex;
  flex-direction: column;
  color: var(--clr-danger);
  font-size: $font-size-s;
}
</style>
