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

/**
 * Registering an account together with its villain: the villain's name,
 * universe and skills, then the address and password.
 */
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

/** Creates the account with its villain, signed in, and welcomes it on the account page. */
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
  <AccountCard :title="$t('titles.becomeVillain')" wide>
    <template #subtitle>{{ $t('auth.villainSubtitle') }}</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <div class="columns">
        <FormField
          id="name"
          v-model="form.name"
          :label="$t('auth.villainName')"
          autocomplete="nickname"
          required
          :hint="$t('auth.villainNameHint')"
          :errors="errors.name"
        />
        <FormField
          id="email"
          v-model="form.email"
          :label="$t('form.email')"
          type="email"
          autocomplete="email"
          required
          :hint="$t('auth.villainEmailHint')"
          :errors="errors.email"
        />
      </div>

      <SelectField
        id="universe"
        v-model="form.universe_id"
        :label="$t('auth.universe')"
        required
        :disabled="loadingOptions"
        :errors="errors.universe_id"
      >
        <option value="" disabled>
          {{ $t(loadingOptions ? 'auth.loadingUniverses' : 'auth.chooseUniverse') }}
        </option>
        <option v-for="universe in universes" :key="universe.id" :value="universe.id">
          {{ universe.name }}
        </option>
      </SelectField>

      <ChipPicker
        id="skills"
        v-model="form.skills"
        :legend="$t('auth.skills')"
        :options="skills"
        :loading="loadingOptions"
        :placeholder="$t('auth.skillsPlaceholder')"
        :errors="skillErrors"
      />

      <div class="columns">
        <FormField
          id="password"
          v-model="form.password"
          :label="$t('form.password')"
          type="password"
          autocomplete="new-password"
          required
          :hint="$t('form.passwordHint')"
          :errors="errors.password"
        />
        <FormField
          id="password_confirmation"
          v-model="form.password_confirmation"
          :label="$t('form.confirmPassword')"
          type="password"
          autocomplete="new-password"
          required
        />
      </div>

      <button class="btn btn-primary submit" type="submit" :disabled="busy || loadingOptions">
        {{ $t(busy ? 'auth.creatingVillain' : 'auth.createMyVillain') }}
      </button>
    </form>

    <template #footer>
      <span>{{ $t('auth.alreadyOneOfUs') }}</span>
      <RouterLink :to="{ name: 'AccountLogin' }">{{ $t('common.signIn') }}</RouterLink>
      <span>{{ $t('auth.onlyHiring') }}</span>
      <RouterLink :to="{ name: 'AccountRegister' }">{{ $t('auth.createAccount') }}</RouterLink>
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
