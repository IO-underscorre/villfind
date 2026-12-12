<script setup>
import { useAuthStore } from '@/stores/auth';
import AccountCard from '@/components/account/AccountCard.vue';
import DeleteAccount from '@/components/account/settings/DeleteAccount.vue';
import EmailSettings from '@/components/account/settings/EmailSettings.vue';
import PasswordSettings from '@/components/account/settings/PasswordSettings.vue';

const auth = useAuthStore();
</script>

<template>
  <!-- The user becomes null a moment before the router leaves the page
       (sign out, account deleted, session ended): render nothing meanwhile -->
  <AccountCard v-if="auth.user" title="Account settings" wide>
    <template #subtitle>How you sign in to Villfind.</template>

    <EmailSettings />
    <PasswordSettings />
    <DeleteAccount />

    <template #footer>
      <RouterLink :to="{ name: 'AccountHome' }">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to my account
      </RouterLink>
    </template>
  </AccountCard>
</template>
