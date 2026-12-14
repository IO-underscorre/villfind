<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

/**
 * A file input for the villain's image or CV. It shows the current file (a
 * preview of the image, a link to the CV), the one just chosen, and a way to
 * remove the current one. `file` holds the chosen File, `remove` asks the API
 * to delete the current file when no new one is sent.
 *
 * The size is checked here only to answer at once: the API checks it again.
 */
const file = defineModel('file', { type: File, default: null });
const remove = defineModel('remove', { type: Boolean, default: false });

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  kind: { type: String, default: 'image', validator: (value) => ['image', 'pdf'].includes(value) },
  accept: { type: String, required: true },
  maxKb: { type: Number, required: true },
  currentUrl: { type: String, default: null },
  hint: { type: String, default: '' },
  errors: { type: Array, default: () => [] },
});
const { t } = useI18n();

const input = ref(null);
const tooLarge = ref('');
const preview = ref(null);

// An object URL holds the file in memory until it is revoked
watch(file, (chosen, previous) => {
  if (previous && preview.value) URL.revokeObjectURL(preview.value);
  preview.value = chosen && props.kind === 'image' ? URL.createObjectURL(chosen) : null;
});
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value));

const shownImage = computed(() => preview.value ?? (remove.value ? null : props.currentUrl));
const allErrors = computed(() => (tooLarge.value ? [tooLarge.value] : props.errors));

/** Takes the chosen file, or refuses it here when it is over the size limit. */
function choose(event) {
  const chosen = event.target.files[0] ?? null;
  tooLarge.value = '';

  if (chosen && chosen.size > props.maxKb * 1024) {
    tooLarge.value = t('dashboard.villain.media.tooLarge', { size: props.maxKb / 1024 });
    event.target.value = '';
    return;
  }

  file.value = chosen;
  if (chosen) remove.value = false;
}

/** Forgets the chosen file: the stored one stays. */
function clearChoice() {
  file.value = null;
  input.value.value = '';
}
</script>

<template>
  <div class="media-field">
    <label :for="id">{{ label }}</label>

    <div class="media-row">
      <div v-if="kind === 'image'" class="thumb" :class="{ empty: !shownImage }">
        <img v-if="shownImage" :src="shownImage" alt="" />
        <i v-else class="fa-solid fa-image" aria-hidden="true"></i>
      </div>

      <div class="media-controls">
        <input
          :id="id"
          ref="input"
          type="file"
          :accept="accept"
          :class="{ 'is-invalid': allErrors.length }"
          :aria-invalid="allErrors.length > 0"
          :aria-describedby="allErrors.length ? `${id}-errors` : hint ? `${id}-hint` : undefined"
          @change="choose"
        />

        <p v-if="file" class="current">
          {{ t('dashboard.villain.media.chosen', { name: file.name }) }}
          <button type="button" class="link" @click="clearChoice">
            {{ t('dashboard.villain.media.keepCurrent') }}
          </button>
        </p>
        <template v-else-if="currentUrl">
          <p v-if="kind === 'pdf' && !remove" class="current">
            <a :href="currentUrl" target="_blank" rel="noopener">
              <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
              {{ t('dashboard.villain.media.openCv') }}
            </a>
          </p>
          <label class="remove">
            <input v-model="remove" type="checkbox" />
            {{
              t(
                kind === 'image'
                  ? 'dashboard.villain.media.removeImage'
                  : 'dashboard.villain.media.removeCv',
              )
            }}
          </label>
        </template>
      </div>
    </div>

    <div v-if="allErrors.length" :id="`${id}-errors`" class="errors" role="alert">
      <small v-for="error in allErrors" :key="error">{{ error }}</small>
    </div>
    <small v-else-if="hint" :id="`${id}-hint`" class="hint">{{ hint }}</small>
  </div>
</template>

<style scoped lang="scss">
.media-field {
  margin-bottom: 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;

  > label {
    color: var(--clr-text-muted);
    font-weight: 700;
  }
}

.media-row {
  display: flex;
  gap: 1em;
  align-items: center;
}

.thumb {
  width: 84px;
  height: 104px;
  flex-shrink: 0;
  border-radius: $btn-border-radius;
  overflow: hidden;
  border: 1px solid var(--clr-border);

  img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  &.empty {
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--clr-text-faint);
    font-size: 2rem;
    background-color: var(--clr-bg);
  }
}

.media-controls {
  display: flex;
  flex-direction: column;
  gap: 0.4em;
  min-width: 0;

  input[type='file'] {
    font-family: inherit;
    max-width: 100%;

    &.is-invalid {
      outline: 1px solid var(--clr-danger);
    }
  }
}

.current,
.remove {
  font-size: $font-size-s;
  color: var(--clr-text-muted);

  a {
    color: var(--clr-accent);
    font-weight: 700;
  }
}

.remove {
  display: flex;
  align-items: center;
  gap: 0.4em;
  cursor: pointer;
}

.link {
  background: none;
  border: none;
  padding: 0;
  font: inherit;
  color: var(--clr-accent);
  text-decoration: underline;
  cursor: pointer;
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
