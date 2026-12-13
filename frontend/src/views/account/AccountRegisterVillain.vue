<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { showcaseApi } from '@/api/showcase';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import ChipPicker from '@/components/account/ChipPicker.vue';
import FormField from '@/components/account/FormField.vue';
import SelectField from '@/components/account/SelectField.vue';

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

onMounted(async () => {
  try {
    const [universeResponse, skillResponse] = await Promise.all([
      showcaseApi.universes(),
      showcaseApi.skills(),
    ]);
    universes.value = universeResponse.data.universes;
    skills.value = skillResponse.data.skills;
  } catch (error) {
    failure.value = errorMessage(error);
  } finally {
    loadingOptions.value = false;
  }
});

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
    await auth.registerVillain(form);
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

      <SelectField
        id="universe"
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

      <ChipPicker
        id="skills"
        v-model="form.skills"
        legend="Skills"
        :options="skills"
        :loading="loadingOptions"
        placeholder="Search a skill: teleportation, mind control…"
        :errors="skillErrors"
      />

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
      <span>· Only hiring?</span>
      <RouterLink :to="{ name: 'AccountRegister' }">Create an account</RouterLink>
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

.submit {
  width: 100%;
  margin-top: 0.5rem;

  &:disabled {
    opacity: 0.7;
    cursor: wait;
  }
}
</style>
