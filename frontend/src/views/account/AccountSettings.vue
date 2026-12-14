<script setup>
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import DeleteAccount from '@/components/account/settings/DeleteAccount.vue';
import NameSettings from '@/components/account/settings/NameSettings.vue';
import EmailSettings from '@/components/account/settings/EmailSettings.vue';
import PasswordSettings from '@/components/account/settings/PasswordSettings.vue';

/**
 * The account's settings: its name, address and password, and deleting it.
 */
const auth = useAuthStore();
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page
       (sign out, account deleted, session ended): render nothing meanwhile -->
  <AccountCard v-if="auth.user" :title="$t('account.settings')" wide>
    <template #subtitle>{{ $t('settings.subtitle') }}</template>

    <NameSettings />
    <EmailSettings />
    <PasswordSettings />
    <DeleteAccount />

    <template #footer>
      <RouterLink :to="{ name: 'AccountHome' }">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        {{ $t('settings.backToAccount') }}
      </RouterLink>
    </template>
  </AccountCard>
</template>
