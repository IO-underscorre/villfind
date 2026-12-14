<script setup>
import { ref } from 'vue';
import { conversationsApi } from '@/api/conversations';
import { errorMessage, validationErrors } from '@/api/session';
import FormAlert from './account/FormAlert.vue';

/**
 * Writing to a villain from its page, for a signed-in account: the first
 * message starts a conversation, a later one continues it. The villain's
 * replies arrive in the account's conversations, and by email.
 */
const props = defineProps({
  villainData: {
    type: Object,
    required: true,
  },
});

const body = ref('');
const sending = ref(false);
const failure = ref('');
const errors = ref({});
// The conversation the message went to, once sent
const conversation = ref(null);

/** Sends the message, unless it is blank, and keeps the conversation it went to. */
async function send() {
  if (!body.value.trim()) return;

  sending.value = true;
  failure.value = '';
  errors.value = {};

  try {
    conversation.value = (await conversationsApi.start(props.villainData.id, body.value)).data.data;
    body.value = '';
  } catch (error) {
    errors.value = validationErrors(error);
    if (!errors.value.body) failure.value = errorMessage(error);
  } finally {
    sending.value = false;
  }
}
</script>

<template>
  <div class="contact-form">
    <h2>{{ $t('conversationStarter.title', { name: villainData.name }) }}</h2>

    <FormAlert v-if="conversation" variant="success">
      <i18n-t keypath="conversationStarter.sent">
        <template #link>
          <RouterLink :to="{ name: 'AccountConversation', params: { id: conversation.id } }">{{
            $t('conversationStarter.open')
          }}</RouterLink>
        </template>
      </i18n-t>
    </FormAlert>
    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>

    <form novalidate @submit.prevent="send">
      <div class="form-group">
        <label for="conversation-body">{{ $t('conversationStarter.message') }}</label>
        <textarea
          id="conversation-body"
          v-model="body"
          rows="6"
          maxlength="2000"
          :placeholder="$t('conversationStarter.placeholder')"
          :aria-invalid="Boolean(errors.body)"
        ></textarea>
        <small v-if="errors.body" class="error-message">{{ errors.body[0] }}</small>
      </div>

      <div class="actions">
        <span class="hint">{{ $t('conversationStarter.hint') }}</span>
        <button class="btn btn-primary" type="submit" :disabled="sending || !body.trim()">
          {{ $t(sending ? 'common.sending' : 'conversationStarter.send') }}
        </button>
      </div>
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

  h2 {
    color: var(--clr-heading);
    margin-bottom: 1em;
  }

  .form-group {
    margin: 1.2rem 0;

    label {
      color: var(--clr-text-muted);
      font-weight: 700;
    }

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

    .error-message {
      display: block;
      color: var(--clr-danger);
    }
  }

  .actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1em;
  }

  .hint {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

@media screen and (max-width: 786px) {
  .contact-form {
    padding: 0 0.5em;

    .actions {
      flex-direction: column;
      align-items: flex-end;
    }
  }
}
</style>
