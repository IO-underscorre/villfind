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
    <h1>Thank you! Your message has been successfully sent</h1>
  </div>
  <div class="loader" v-else-if="status === 'sending'">
    <AppLoader />
  </div>
  <div v-else-if="status === 'failed'">
    <h1>Error Message not sent!</h1>
  </div>
  <div class="contact-form" v-else>
    <h2>Contact: {{ villainData.name }}</h2>
    <p v-if="auth.isAuthenticated" class="hint">
      <RouterLink :to="{ name: 'AccountHome' }">Confirm your email address</RouterLink>
      to keep a conversation with {{ villainData.name }} and read the replies on Villfind.
    </p>
    <p v-else class="hint">
      <RouterLink :to="{ name: 'AccountLogin', query: { redirect: $route.path } }"
        >Sign in</RouterLink
      >
      to keep a conversation with {{ villainData.name }} and read the replies on Villfind.
    </p>

    <form @submit.prevent="sendMessage" method="POST">
      <!-- Name -->
      <div class="form-group">
        <label for="full_name">Full Name: *</label>
        <input
          type="text"
          name="full_name"
          id="full_name"
          pattern=".{3,}"
          required
          title="The name must be at least 3 characters long"
          v-model="form.full_name"
          placeholder="Enter your full name"
        />
      </div>
      <!-- Email -->
      <div class="form-group">
        <label for="email">Email: *</label>
        <input
          type="email"
          name="email"
          id="email"
          pattern="^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
          title="Please enter a valid lowercase email address."
          required
          v-model="form.email"
          placeholder="Enter your email"
        />
      </div>
      <!-- Phone -->
      <div class="form-group">
        <label for="phone">Phone: *</label>
        <input
          type="text"
          name="phone"
          id="phone"
          pattern="^\+?[0-9\s]{10,15}$"
          maxlength="15"
          title="The phone must be numbers and max 15"
          required
          v-model="form.phone"
          placeholder="Enter your phone number"
        />
      </div>
      <!-- Content -->
      <div class="form-group">
        <label for="content">Message: *</label>
        <textarea
          id="content"
          rows="8"
          pattern=".{8,}"
          title="The message must be at least 8 characters long"
          required
          v-model="form.content"
          placeholder="Enter your message"
        ></textarea>
      </div>

      <button class="btn btn-primary" type="submit">Send Message</button>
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
