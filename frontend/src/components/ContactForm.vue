<script setup>
import { reactive, ref } from 'vue';
import { showcaseApi } from '@/api/showcase';
import { useAuthStore } from '@/stores/auth';
import AppLoader from './common/AppLoader.vue';

/**
 * The form that sends a one-off message to a villain, for visitors without an
 * account: the backend emails its owner. Signed-in accounts write through a
 * conversation instead (ConversationStarter), with replies.
 */
const props = defineProps({
  villainData: {
    type: Object,
    required: true,
  },
});

const auth = useAuthStore();

const form = reactive({
  full_name: '',
  email: '',
  phone: '',
  content: '',
});
// idle, sending, sent or failed
const status = ref('idle');

/** Sends the form to the API; the status tells the template what to show. */
async function sendMessage() {
  status.value = 'sending';

  try {
    await showcaseApi.sendMessage({ ...form, villain_id: props.villainData.id });
    status.value = 'sent';
  } catch (error) {
    console.error(error);
    status.value = 'failed';
  }
}
</script>

<template>
  <div class="message_sent" v-if="status === 'sent'">
    <h1>{{ $t('contact.sent') }}</h1>
  </div>
  <div class="loader" v-else-if="status === 'sending'">
    <AppLoader />
  </div>
  <div v-else-if="status === 'failed'">
    <h1>{{ $t('contact.failed') }}</h1>
  </div>
  <div class="contact-form" v-else>
    <h2>{{ $t('contact.title', { name: villainData.name }) }}</h2>
    <i18n-t keypath="contact.hint" tag="p" class="hint">
      <template #link>
        <RouterLink v-if="auth.isAuthenticated" :to="{ name: 'AccountHome' }">{{
          $t('contact.confirmEmail')
        }}</RouterLink>
        <RouterLink v-else :to="{ name: 'AccountLogin', query: { redirect: $route.path } }">{{
          $t('common.signIn')
        }}</RouterLink>
      </template>
      <template #name>{{ villainData.name }}</template>
    </i18n-t>

    <form @submit.prevent="sendMessage" method="POST">
      <!-- Name -->
      <div class="form-group">
        <label for="full_name">{{ $t('contact.fullName') }}</label>
        <input
          type="text"
          name="full_name"
          id="full_name"
          pattern=".{3,}"
          required
          :title="$t('contact.fullNameTitle')"
          v-model="form.full_name"
          :placeholder="$t('contact.fullNamePlaceholder')"
        />
      </div>
      <!-- Email -->
      <div class="form-group">
        <label for="email">{{ $t('contact.email') }}</label>
        <input
          type="email"
          name="email"
          id="email"
          pattern="^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
          :title="$t('contact.emailTitle')"
          required
          v-model="form.email"
          :placeholder="$t('contact.emailPlaceholder')"
        />
      </div>
      <!-- Phone -->
      <div class="form-group">
        <label for="phone">{{ $t('contact.phone') }}</label>
        <input
          type="text"
          name="phone"
          id="phone"
          pattern="^\+?[0-9\s]{10,15}$"
          maxlength="15"
          :title="$t('contact.phoneTitle')"
          required
          v-model="form.phone"
          :placeholder="$t('contact.phonePlaceholder')"
        />
      </div>
      <!-- Content -->
      <div class="form-group">
        <label for="content">{{ $t('contact.message') }}</label>
        <textarea
          id="content"
          rows="8"
          pattern=".{8,}"
          :title="$t('contact.messageTitle')"
          required
          v-model="form.content"
          :placeholder="$t('contact.messagePlaceholder')"
        ></textarea>
      </div>

      <button class="btn btn-primary" type="submit">{{ $t('contact.send') }}</button>
    </form>
  </div>
</template>

<style scoped lang="scss">
.contact-form {
  background-color: var(--clr-bg);
  padding: 2em;
  border-radius: $btn-border-radius;
  max-width: 90%;
  margin: 4em auto;

  button {
    float: right;
  }

  h2 {
    color: var(--clr-heading);
  }

  .hint {
    margin-top: 0.4em;
    color: var(--clr-text-muted);

    a {
      color: var(--clr-accent);
      font-weight: 700;
    }
  }

  .form-group {
    margin: 1.2rem 0;

    label {
      color: var(--clr-text-muted);
      font-weight: 700;
    }

    input,
    select,
    textarea {
      background-color: var(--clr-bg);
      border: 1px solid var(--clr-border);
      border-radius: $btn-border-radius;
      padding: 0.8rem;
      width: 100%;
      font-size: $font-size-m;
      color: var(--clr-text);

      &::placeholder {
        color: var(--clr-text-muted);
      }
    }
  }
}

.message_sent {
  @include text-clipping;
  min-height: 50vh;
  display: flex;
  justify-content: center;
  align-items: center;
  width: 100%;
  text-align: center;
}

@media screen and (max-width: 786px) {
  .contact-form {
    padding: 0 0.5em;
  }
}
</style>
