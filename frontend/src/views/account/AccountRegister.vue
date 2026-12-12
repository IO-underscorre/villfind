<script setup>
import { http } from '@/api/http';
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { store } from '@/store/store';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

const auth = useAuthStore();
const router = useRouter();

const form = reactive({
  name: '',
  email: '',
  universe_id: '',
  skills: [],
  password: '',
  password_confirmation: '',
});
const errors = ref({});
const failure = ref('');
const busy = ref(false);

// Universes and skills come from the public API
const universes = ref([]);
const skills = ref([]);
const loadingOptions = ref(true);
const skillQuery = ref('');

onMounted(async () => {
  try {
    const [universeResponse, skillResponse] = await Promise.all([
      http.get(`${store.urlApi}universes`),
      http.get(`${store.urlApi}skills`),
    ]);
    universes.value = universeResponse.data.universes;
    skills.value = skillResponse.data.skills;
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    loadingOptions.value = false;
  }
});

const filteredSkills = computed(() => {
  const query = skillQuery.value.trim().toLowerCase();
  return query
    ? skills.value.filter((skill) => skill.name.toLowerCase().includes(query))
    : skills.value;
});
const selectedSkills = computed(() =>
  skills.value.filter((skill) => form.skills.includes(skill.id)),
);

const toggleSkill = (id) => {
  form.skills = form.skills.includes(id)
    ? form.skills.filter((skillId) => skillId !== id)
    : [...form.skills, id];
};

// The API reports a wrong skill as "skills.0": show every skill error together
const skillErrors = computed(() =>
  Object.entries(errors.value)
    .filter(([field]) => field === 'skills' || field.startsWith('skills.'))
    .flatMap(([, messages]) => messages),
);

async function submit() {
  busy.value = true;
  errors.value = {};
  failure.value = '';

  try {
    await auth.register(form);
    router.replace({ name: 'AccountHome', query: { welcome: '1' } });
  } catch (error) {
    errors.value = validationErrors(error);
    if (!Object.keys(errors.value).length) failure.value = errorMessage(error);
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <AccountCard title="Become a villain" wide>
    <template #subtitle>
      Create your account and your villain profile. Clients will find you by universe and skills.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <div class="columns">
        <FormField
          id="name"
          v-model="form.name"
          label="Villain name"
          autocomplete="nickname"
          required
          hint="How clients will see you, at least 3 characters."
          :errors="errors.name"
        />
        <FormField
          id="email"
          v-model="form.email"
          label="Email"
          type="email"
          autocomplete="email"
          required
          hint="For your login and our emails. It is never shown to clients."
          :errors="errors.email"
        />
      </div>

      <div class="form-group">
        <label for="universe">Universe</label>
        <select
          id="universe"
          v-model="form.universe_id"
          required
          :disabled="loadingOptions"
          :class="{ 'is-invalid': errors.universe_id }"
          :aria-invalid="Boolean(errors.universe_id)"
        >
          <option value="" disabled>
            {{ loadingOptions ? 'Loading universes…' : 'Choose your universe' }}
          </option>
          <option v-for="universe in universes" :key="universe.id" :value="universe.id">
            {{ universe.name }}
          </option>
        </select>
        <small v-for="error in errors.universe_id" :key="error" class="error" role="alert">{{
          error
        }}</small>
      </div>

      <fieldset class="form-group">
        <legend>Skills</legend>

        <div v-if="selectedSkills.length" class="selected" aria-label="Chosen skills">
          <button
            v-for="skill in selectedSkills"
            :key="skill.id"
            type="button"
            class="chip chosen"
            :aria-label="`Remove ${skill.name}`"
            @click="toggleSkill(skill.id)"
          >
            {{ skill.name }} <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
        </div>

        <input
          v-model="skillQuery"
          type="search"
          class="skill-search"
          placeholder="Search a skill: teleportation, mind control…"
          aria-label="Search skills"
          :disabled="loadingOptions"
        />

        <div class="skill-list" :class="{ 'is-invalid': skillErrors.length }">
          <label
            v-for="skill in filteredSkills"
            :key="skill.id"
            class="chip"
            :class="{ chosen: form.skills.includes(skill.id) }"
          >
            <input
              type="checkbox"
              :value="skill.id"
              :checked="form.skills.includes(skill.id)"
              @change="toggleSkill(skill.id)"
            />
            {{ skill.name }}
          </label>
          <p v-if="!loadingOptions && !filteredSkills.length" class="empty">
            No skill matches “{{ skillQuery }}”.
          </p>
        </div>
        <small v-for="error in skillErrors" :key="error" class="error" role="alert">{{
          error
        }}</small>
      </fieldset>

      <div class="columns">
        <FormField
          id="password"
          v-model="form.password"
          label="Password"
          type="password"
          autocomplete="new-password"
          required
          hint="8 to 32 characters, with upper and lower case letters, a number and a symbol."
          :errors="errors.password"
        />
        <FormField
          id="password_confirmation"
          v-model="form.password_confirmation"
          label="Confirm password"
          type="password"
          autocomplete="new-password"
          required
        />
      </div>

      <button class="btn btn-primary submit" type="submit" :disabled="busy || loadingOptions">
        {{ busy ? 'Creating your villain…' : 'Create my villain' }}
      </button>
    </form>

    <template #footer>
      <span>Already one of us?</span>
      <RouterLink :to="{ name: 'AccountLogin' }">Sign in</RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.columns {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 1.2rem;

  @media (max-width: 600px) {
    grid-template-columns: 1fr;
  }
}

.form-group {
  margin-bottom: 1.2rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  border: none;
}

label,
legend {
  color: $clr-neutral-dk;
  font-weight: 700;
}

legend {
  margin-bottom: 0.35rem;
}

select,
.skill-search {
  width: 100%;
  padding: 0.8rem;
  font-size: $font-size-m;
  font-family: inherit;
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

.selected {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  margin-bottom: 0.4rem;
}

.skill-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  max-height: 11rem;
  overflow-y: auto;
  padding: 0.6rem;
  border: 1px solid $clr-neutral-lt;
  border-radius: $btn-border-radius;

  &.is-invalid {
    border-color: $clr-utility-danger;
  }
}

.chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35em;
  padding: 0.35em 0.8em;
  font-size: $font-size-s;
  font-family: inherit;
  border: 1px solid $clr-neutral-lt;
  border-radius: 2em;
  background-color: #fff;
  color: $clr-neutral-dk;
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
    outline: 2px solid $clr-brand-secondary;
    outline-offset: 1px;
  }

  &.chosen {
    background-color: $clr-brand-secondary;
    border-color: $clr-brand-secondary;
    color: $clr-neutral-ltst;
  }
}

.empty {
  color: $clr-neutral-dk;
  font-size: $font-size-s;
}

.error {
  color: $clr-utility-danger;
  font-size: $font-size-s;
}

.submit {
  width: 100%;
  margin-top: 0.5rem;

  &:disabled {
    opacity: 0.7;
    cursor: wait;
  }
}
</style>
