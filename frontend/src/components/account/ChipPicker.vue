<script setup>
import { computed, ref } from 'vue';

/**
 * Picks several items of a long list ({ id, name }) as chips, with a search
 * box. The chosen ones show on top, each with a button that removes it. The
 * API reports a wrong item as "field.0": pass every such error in `errors`.
 */
const model = defineModel({ type: Array, default: () => [] });

const props = defineProps({
  id: { type: String, required: true },
  legend: { type: String, required: true },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Search…' },
  loading: { type: Boolean, default: false },
  errors: { type: Array, default: () => [] },
});

const query = ref('');

// The options whose name contains the search, whatever its case
const filtered = computed(() => {
  const text = query.value.trim().toLowerCase();
  return text
    ? props.options.filter((option) => option.name.toLowerCase().includes(text))
    : props.options;
});
const chosen = computed(() => props.options.filter((option) => model.value.includes(option.id)));

/** Chooses the item, or removes it when it was chosen. */
const toggle = (id) => {
  model.value = model.value.includes(id)
    ? model.value.filter((chosenId) => chosenId !== id)
    : [...model.value, id];
};
</script>

<template>
  <fieldset class="chip-picker" :aria-describedby="errors.length ? `${id}-errors` : undefined">
    <legend>{{ legend }}</legend>

    <div v-if="chosen.length" class="chosen-list" :aria-label="$t('form.chosen', { legend })">
      <button
        v-for="option in chosen"
        :key="option.id"
        type="button"
        class="chip chosen"
        :aria-label="$t('form.remove', { name: option.name })"
        @click="toggle(option.id)"
      >
        {{ option.name }} <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>

    <input
      v-model="query"
      type="search"
      class="search"
      :placeholder="placeholder"
      :aria-label="$t('form.searchIn', { legend })"
      :disabled="loading"
    />

    <div class="option-list" :class="{ 'is-invalid': errors.length }">
      <label
        v-for="option in filtered"
        :key="option.id"
        class="chip"
        :class="{ chosen: model.includes(option.id) }"
      >
        <input
          type="checkbox"
          :value="option.id"
          :checked="model.includes(option.id)"
          @change="toggle(option.id)"
        />
        {{ option.name }}
      </label>
      <p v-if="loading" class="empty">{{ $t('common.loading') }}</p>
      <p v-else-if="!filtered.length" class="empty">{{ $t('form.nothingMatches', { query }) }}</p>
    </div>

    <div v-if="errors.length" :id="`${id}-errors`" class="errors" role="alert">
      <small v-for="error in errors" :key="error">{{ error }}</small>
    </div>
  </fieldset>
</template>

<style scoped lang="scss">
.chip-picker {
  margin-bottom: 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  border: none;
  min-width: 0;
}

legend {
  color: var(--clr-text-muted);
  font-weight: 700;
  margin-bottom: 0.35rem;
}

.search {
  width: 100%;
  padding: 0.8rem;
  font-size: $font-size-m;
  font-family: inherit;
  background-color: var(--clr-bg);
  border: 1px solid var(--clr-border);
  border-radius: $btn-border-radius;

  &:focus {
    outline: none;
    border-color: var(--clr-brand-secondary);
    @include box-shadow(var(--clr-brand-secondary));
  }
}

.chosen-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-bottom: 0.4rem;
}

.option-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  max-height: 11rem;
  overflow-y: auto;
  padding: 0.6rem;
  border: 1px solid var(--clr-border);
  border-radius: $btn-border-radius;

  &.is-invalid {
    border-color: var(--clr-danger);
  }
}

.chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35em;
  padding: 0.35em 0.8em;
  font-size: $font-size-s;
  font-family: inherit;
  border: 1px solid var(--clr-border);
  border-radius: 2em;
  background-color: var(--clr-surface);
  color: var(--clr-text-muted);
  font-weight: 400;
  cursor: pointer;
  transition:
    background-color 0.2s,
    color 0.2s;

  input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
  }

  &:focus-within,
  &:focus-visible {
    outline: 2px solid var(--clr-brand-secondary);
    outline-offset: 1px;
  }

  &.chosen {
    background-color: var(--clr-brand-secondary);
    border-color: var(--clr-brand-secondary);
    color: var(--clr-on-brand);
  }
}

.empty {
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}

.errors {
  display: flex;
  flex-direction: column;
  color: var(--clr-danger);
  font-size: $font-size-s;
}
</style>
