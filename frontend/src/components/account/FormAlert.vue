<script setup>
/**
 * A message above or below a form: what happened (success), what went wrong
 * (error) or what to do next (info). Errors are announced by screen readers
 * right away, the others politely.
 */
defineProps({
  variant: {
    type: String,
    default: 'info',
    validator: (value) => ['info', 'success', 'error'].includes(value),
  },
});

const icons = {
  info: 'fa-solid fa-circle-info',
  success: 'fa-solid fa-circle-check',
  error: 'fa-solid fa-triangle-exclamation',
};
</script>

<template>
  <div class="form-alert" :class="variant" :role="variant === 'error' ? 'alert' : 'status'">
    <i :class="icons[variant]" aria-hidden="true"></i>
    <div><slot /></div>
  </div>
</template>

<style scoped lang="scss">
.form-alert {
  display: flex;
  gap: 0.7em;
  align-items: flex-start;
  padding: 0.9em 1em;
  margin-bottom: 1.2em;
  border-radius: $btn-border-radius;
  line-height: 1.4;
  border-left: 4px solid;

  i {
    margin-top: 0.15em;
  }

  &.info {
    background-color: rgba($clr-brand-tertiary, 0.08);
    border-color: $clr-brand-tertiary;
    color: $clr-brand-tertiary;
  }

  &.success {
    background-color: rgba($clr-utility-success, 0.08);
    border-color: $clr-utility-success;
    color: $clr-utility-success;
  }

  &.error {
    background-color: rgba($clr-utility-danger, 0.08);
    border-color: $clr-utility-danger;
    color: $clr-utility-danger;
  }

  :deep(a),
  :deep(button.link) {
    color: inherit;
    font-weight: 700;
    text-decoration: underline;
    background: none;
    border: none;
    padding: 0;
    font: inherit;
    cursor: pointer;
  }
}
</style>
