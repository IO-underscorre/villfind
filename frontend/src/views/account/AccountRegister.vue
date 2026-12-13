<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { errorMessage, validationErrors } from '@/api/session';
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import FormAlert from '@/components/account/FormAlert.vue';
import FormField from '@/components/account/FormField.vue';

/**
 * A client account, to contact and review villains. A villain can be added
 * later from the dashboard; whoever wants one from the start registers on
 * AccountRegisterVillain.
 */
const auth = useAuthStore();
const router = useRouter();

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});
const errors = ref({});
const failure = ref('');
const busy = ref(false);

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
  <AccountCard title="Create an account">
    <template #subtitle>
      Hire villains, keep your conversations with them and review their work.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="name"
        v-model="form.name"
        label="Your name"
        autocomplete="name"
        required
        hint="Shown on your reviews and to the villains you contact."
        :errors="errors.name"
      />
      <FormField
        id="email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="email"
        required
        hint="For your login and our emails. It is never shown to others."
        :errors="errors.email"
      />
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

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ busy ? 'Creating your account…' : 'Create my account' }}
      </button>
    </form>

    <template #footer>
      <span>Already registered?</span>
      <RouterLink :to="{ name: 'AccountLogin' }">Sign in</RouterLink>
      <span>· A villain yourself?</span>
      <RouterLink :to="{ name: 'AccountRegisterVillain' }">Create your villain</RouterLink>
    </template>
  </AccountCard>
</template>

<style scoped lang="scss">
.submit {
  width: 100%;
  margin-top: 0.5rem;

  &:disabled {
    opacity: 0.7;
    cursor: wait;
  }
}
</style>
