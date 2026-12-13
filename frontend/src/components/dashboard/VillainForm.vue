<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { http } from '@/api/http';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage, validationErrors } from '@/api/session';
import { store } from '@/store/store';
import ChipPicker from '@/components/account/ChipPicker.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';
import SelectField from '@/components/account/SelectField.vue';
import MediaField from './MediaField.vue';

/**
 * The villain's profile form: creates the villain when `villain` is null,
 * edits it otherwise. Emits `submitting` when sent, then `saved` with the
 * villain the API returns.
 */
const props = defineProps({
  villain: { type: Object, default: null },
});
const emit = defineEmits(['submitting', 'saved']);

const form = reactive({
  name: props.villain?.name ?? '',
  universe_id: props.villain?.universe.id ?? '',
  skills: props.villain?.skills.map((skill) => skill.id) ?? [],
  services: props.villain?.services.map((service) => service.id) ?? [],
  country_code: props.villain?.phone?.country_code ?? '',
  phone: props.villain?.phone?.number ?? '',
  contact_email: props.villain?.contact_email ?? '',
  image: null,
  image_delete: false,
  cv: null,
  cv_delete: false,
});
const errors = ref({});
const failure = ref('');
const busy = ref(false);

// Universes, skills and services come from the public API
const universes = ref([]);
const skills = ref([]);
const services = ref([]);
const loadingOptions = ref(true);

onMounted(async () => {
  try {
    const [universeResponse, skillResponse, serviceResponse] = await Promise.all([
      http.get(`${store.urlApi}universes`),
      http.get(`${store.urlApi}skills`),
      http.get(`${store.urlApi}services`),
    ]);
    universes.value = universeResponse.data.universes;
    skills.value = skillResponse.data.skills;
    services.value = serviceResponse.data.services;
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    loadingOptions.value = false;
  }
});

// The API reports a wrong item as "skills.0": show them with their list
const listErrors = (field) =>
  Object.entries(errors.value)
    .filter(([key]) => key === field || key.startsWith(`${field}.`))
    .flatMap(([, messages]) => messages);
const skillErrors = computed(() => listErrors('skills'));
const serviceErrors = computed(() => listErrors('services'));

async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';
  emit('submitting');

  try {
    const { data } = props.villain
      ? await dashboardApi.updateVillain(form)
      : await dashboardApi.createVillain(form);

    // The files are saved: the next save must not send them again
    Object.assign(form, { image: null, image_delete: false, cv: null, cv_delete: false });
    emit('saved', data.data);
  } catch (error) {
    errors.value = validationErrors(error);
    failure.value = Object.keys(errors.value).length
      ? 'Some fields need your attention.'
      : errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <form novalidate @submit.prevent="submit">
    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <div class="columns">
      <FormField
        id="villain-name"
        v-model="form.name"
        label="Villain name"
        autocomplete="off"
        required
        hint="How clients see you, 3 to 250 characters. Changing it changes your public address."
        :errors="errors.name"
      />
      <SelectField
        id="villain-universe"
        v-model="form.universe_id"
        label="Universe"
        required
        :disabled="loadingOptions"
        :errors="errors.universe_id"
      >
        <option value="" disabled>
          {{ loadingOptions ? 'Loading universes…' : 'Choose your universe' }}
        </option>
        <option v-for="universe in universes" :key="universe.id" :value="universe.id">
          {{ universe.name }}
        </option>
      </SelectField>
    </div>

    <ChipPicker
      id="villain-skills"
      v-model="form.skills"
      legend="Skills"
      :options="skills"
      :loading="loadingOptions"
      placeholder="Search a skill: teleportation, mind control…"
      :errors="skillErrors"
    />
    <ChipPicker
      id="villain-services"
      v-model="form.services"
      legend="Services (optional)"
      :options="services"
      :loading="loadingOptions"
      placeholder="Search a service: revenge, heist…"
      :errors="serviceErrors"
    />

    <div class="columns">
      <MediaField
        id="villain-image"
        v-model:file="form.image"
        v-model:remove="form.image_delete"
        label="Image (optional)"
        kind="image"
        accept="image/jpeg,image/png,image/webp"
        :max-kb="4096"
        :current-url="villain?.image_url"
        hint="JPEG, PNG or WebP, up to 4 MB and 4000 pixels per side."
        :errors="errors.image"
      />
      <MediaField
        id="villain-cv"
        v-model:file="form.cv"
        v-model:remove="form.cv_delete"
        label="CV (optional)"
        kind="pdf"
        accept="application/pdf"
        :max-kb="2048"
        :current-url="villain?.cv_url"
        hint="A PDF up to 2 MB."
        :errors="errors.cv"
      />
    </div>

    <fieldset class="contact">
      <legend>Public contacts (optional)</legend>
      <div class="phone">
        <FormField
          id="villain-country-code"
          v-model="form.country_code"
          label="Country code"
          placeholder="+39"
          inputmode="tel"
          autocomplete="tel-country-code"
          :errors="errors.country_code"
        />
        <FormField
          id="villain-phone"
          v-model="form.phone"
          label="Phone"
          inputmode="tel"
          autocomplete="tel-national"
          hint="8 to 15 digits."
          :errors="errors.phone"
        />
      </div>
      <FormField
        id="villain-contact-email"
        v-model="form.contact_email"
        label="Contact email"
        type="email"
        autocomplete="off"
        hint="Shown on your public profile: it can differ from the one you sign in with."
        :errors="errors.contact_email"
      />
    </fieldset>

    <button class="btn btn-primary" type="submit" :disabled="busy || loadingOptions">
      {{ busy ? 'Saving…' : villain ? 'Save changes' : 'Create my villain' }}
    </button>
  </form>
</template>

<style scoped lang="scss">
.columns {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 1.4rem;
}

.contact {
  border: none;
  margin-bottom: 0.6rem;

  legend {
    color: $clr-brand-primary;
    font-weight: 700;
    margin-bottom: 0.8rem;
  }
}

.phone {
  display: grid;
  grid-template-columns: 8rem 1fr;
  gap: 0 1rem;
}

button[type='submit']:disabled {
  opacity: 0.7;
  cursor: wait;
}

@media (max-width: 700px) {
  .columns {
    grid-template-columns: 1fr;
  }
}
</style>
