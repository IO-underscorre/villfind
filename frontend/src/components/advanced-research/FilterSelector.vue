<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';

/**
 * A searchable drop-down of one filter's criteria (skills, services or
 * universes) for the advanced research.
 */
const props = defineProps({
  filter: {
    type: Object,
    required: true,
  },
});

// Emits the id of the chosen criterion; the parent owns the filter and toggles the selection.
const emit = defineEmits(['update-filter']);

const isMenuOpen = ref(false);
const searchInFilter = ref('');
const selectedFilter = ref('');
const root = useTemplateRef('root');
const searchInput = useTemplateRef('searchInput');

/** Chooses the item, or clears the filter when it was chosen, and emits it. */
function selectAndUpdateFilter(selectedId, selectedName) {
  isMenuOpen.value = false;
  searchInFilter.value = '';
  selectedFilter.value = props.filter.temporalSelection === selectedId ? '' : selectedName;

  emit('update-filter', selectedId);
}

/** Clears the label; the parent has already cleared the selection. */
function reset() {
  selectedFilter.value = '';
}

defineExpose({ reset });

/** Opens the menu with the focus in its search. */
async function handleClickOnButton() {
  isMenuOpen.value = true;
  await nextTick();
  searchInput.value.focus();
}

/** Closes the menu on a click elsewhere on the page. */
function handleClickOutside(event) {
  if (!root.value.contains(event.target)) {
    isMenuOpen.value = false;
    searchInFilter.value = '';
  }
}

// The label follows the selection, also when it comes from the page's URL
watch(
  () => props.filter,
  (updatedFilter) => {
    const selectedCriteria = updatedFilter.criteria.find(
      (criteria) => criteria.id === updatedFilter.temporalSelection,
    );

    selectedFilter.value = selectedCriteria ? selectedCriteria.name : '';
  },
  { immediate: true },
);

onMounted(() => document.addEventListener('click', handleClickOutside));
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside));
</script>

<template>
  <div ref="root" class="filter-selector">
    <button @focus="handleClickOnButton()" :class="{ set: selectedFilter }">
      {{ selectedFilter || $t('research.setFilter') }}
    </button>

    <div v-show="isMenuOpen" class="drop-down">
      <div class="search">
        <input
          type="text"
          class=""
          :placeholder="$t('common.search')"
          v-model="searchInFilter"
          ref="searchInput"
        />
      </div>

      <menu>
        <li
          v-for="criteria in filter.criteria"
          :key="criteria.id"
          v-show="criteria.name.toUpperCase().includes(searchInFilter.toUpperCase())"
          :class="{ selected: criteria.id == filter.temporalSelection }"
          @click="selectAndUpdateFilter(criteria.id, criteria.name)"
        >
          {{ criteria.name }}
        </li>
      </menu>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.filter-selector {
  $filterselector-fnt-size: $font-size-m;

  position: relative;
  width: 100%;

  & > * {
    border-radius: $btn-border-radius;
    border: 1px solid var(--clr-brand-primary);
    font-size: $filterselector-fnt-size;
    width: 100%;
  }

  button {
    position: relative;
    z-index: 11;
    padding: calc($filterselector-fnt-size / 4);
    outline: none;
    background-color: var(--clr-bg);
    font-weight: 700;
    color: var(--clr-text-muted);
    box-shadow: inset 0 0 calc($filterselector-fnt-size / 2)
      translucent(var(--clr-brand-primary), 0.25);
    cursor: pointer;

    &.set {
      color: var(--clr-heading);
      box-shadow: inset 0 0 calc($filterselector-fnt-size / 2) var(--clr-brand-primary);
    }
  }

  .drop-down {
    position: absolute;
    z-index: 10;
    background-color: var(--clr-brand-primary);
    top: 0;
    padding-top: calc(($filterselector-fnt-size * 3) / 2);
    left: 0;
    overflow: hidden;

    .search {
      padding: calc($filterselector-fnt-size / 4);

      input {
        padding: calc($filterselector-fnt-size / 8) 0;
        outline: 0;
        border: 0;
        border-bottom: 1px solid var(--clr-divider);
        font-size: $filterselector-fnt-size;
        background-color: transparent;
        color: var(--clr-on-brand);
        width: 100%;

        &::placeholder {
          color: var(--clr-text-faint);
        }
      }
    }

    menu {
      overflow-y: auto;
      width: 100%;
      max-height: calc((($filterselector-fnt-size * 3) / 2) * 9 + 9px);
      scrollbar-color: var(--clr-on-brand) var(--clr-brand-primary);
      scrollbar-width: thin;

      li {
        line-height: 1;
        padding: calc($filterselector-fnt-size / 4);
        cursor: pointer;
        overflow-x: hidden;
        text-wrap: nowrap;
        border-bottom: 0;
        border: 1px 0;
        background-color: var(--clr-bg);
        color: var(--clr-text-muted);
        border-top: 1px solid var(--clr-brand-primary);

        &:hover {
          color: var(--clr-heading);
        }

        &.selected {
          background-color: var(--clr-brand-primary);
          color: var(--clr-on-brand);
        }
      }
    }
  }
}
</style>
