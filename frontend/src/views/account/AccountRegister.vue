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

/** Creates the client account, signed in, and welcomes it on the account page. */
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
  <AccountCard :title="$t('auth.createAccount')">
    <template #subtitle>{{ $t('auth.registerSubtitle') }}</template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="submit">
      <FormField
        id="name"
        v-model="form.name"
        :label="$t('auth.yourName')"
        autocomplete="name"
        required
        :hint="$t('auth.nameHint')"
        :errors="errors.name"
      />
      <FormField
        id="email"
        v-model="form.email"
        :label="$t('form.email')"
        type="email"
        autocomplete="email"
        required
        :hint="$t('auth.emailHint')"
        :errors="errors.email"
      />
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

      <button class="btn btn-primary submit" type="submit" :disabled="busy">
        {{ $t(busy ? 'auth.creatingAccount' : 'auth.createMyAccount') }}
      </button>
    </form>

    <template #footer>
      <span>{{ $t('auth.alreadyRegistered') }}</span>
      <RouterLink :to="{ name: 'AccountLogin' }">{{ $t('common.signIn') }}</RouterLink>
      <span>{{ $t('auth.villainYourself') }}</span>
      <RouterLink :to="{ name: 'AccountRegisterVillain' }">{{
        $t('auth.createYourVillain')
      }}</RouterLink>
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
