<script setup>
import { nextTick, ref, watch } from 'vue';
import { counterpartName, isMine } from '@/api/conversations';
import { formatDate } from '@/i18n/format';
import { errorMessage, validationErrors } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';

/**
 * The messages of a conversation, oldest first, with a box to reply at the
 * bottom. Shared by the client's account pages and the villain's dashboard,
 * which pass their own way of sending.
 */
const props = defineProps({
  // With its messages, as the API sends it
  conversation: { type: Object, required: true },
  // Who is looking: 'client' or 'villain'
  side: { type: String, required: true },
  // (body) => Promise of the API's answer, whose data.data is the new message
  send: { type: Function, required: true },
});

const messages = ref([...props.conversation.messages]);
const body = ref('');
const sending = ref(false);
const failure = ref('');
const errors = ref({});
const list = ref(null);

watch(
  () => props.conversation,
  (conversation) => {
    messages.value = [...conversation.messages];
  },
);

/** Brings the latest message into view, once it is on the page. */
async function scrollToLatest() {
  await nextTick();
  list.value?.lastElementChild?.scrollIntoView?.({ block: 'nearest' });
}

/** Sends the reply, unless it is blank, and adds it to the thread. */
async function reply() {
  if (!body.value.trim()) return;

  sending.value = true;
  failure.value = '';
  errors.value = {};

  try {
    const { data } = await props.send(body.value);
    messages.value.push(data.data);
    body.value = '';
    scrollToLatest();
  } catch (error) {
    errors.value = validationErrors(error);
    if (!errors.value.body) failure.value = errorMessage(error);
  } finally {
    sending.value = false;
  }
}

scrollToLatest();
</script>

<template>
  <div class="thread">
    <ol ref="list" class="messages">
      <li
        v-for="message in messages"
        :key="message.id"
        class="message"
        :class="{ mine: isMine(message, side) }"
      >
        <span class="sender">
          {{
            isMine(message, side) ? $t('conversations.you') : counterpartName(conversation, side)
          }}
        </span>
        <p class="body">{{ message.body }}</p>
        <time :datetime="message.sent_at">{{ formatDate(message.sent_at, true) }}</time>
      </li>
    </ol>

    <FormAlert v-if="!conversation.open" variant="info">
      {{
        $t(side === 'client' ? 'conversations.closedForClient' : 'conversations.closedForVillain')
      }}
    </FormAlert>

    <form v-else class="reply" novalidate @submit.prevent="reply">
      <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
      <textarea
        v-model="body"
        :aria-label="$t('conversations.yourReply')"
        rows="4"
        maxlength="2000"
        :placeholder="$t('conversations.replyPlaceholder')"
        :aria-invalid="Boolean(errors.body)"
        @keydown.ctrl.enter="reply"
      ></textarea>
      <small v-if="errors.body" class="error-message">{{ errors.body[0] }}</small>
      <div class="actions">
        <span class="hint">{{
          $t(side === 'client' ? 'conversations.villainGetsEmail' : 'conversations.clientGetsEmail')
        }}</span>
        <button type="submit" class="btn btn-primary" :disabled="sending || !body.trim()">
          {{ $t(sending ? 'common.sending' : 'conversations.send') }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped lang="scss">
.messages {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.8em;
  margin-bottom: 1.5em;
}

.message {
  max-width: 80%;
  align-self: flex-start;
  padding: 0.8em 1em;
  border-radius: 0.8em 0.8em 0.8em 0.2em;
  background-color: var(--clr-bg);
  border: 1px solid var(--clr-border);

  &.mine {
    align-self: flex-end;
    border-radius: 0.8em 0.8em 0.2em 0.8em;
    background-color: translucent(var(--clr-brand-secondary), 0.12);
    border-color: translucent(var(--clr-brand-secondary), 0.3);
  }

  .sender {
    display: block;
    font-weight: 700;
    font-size: $font-size-s;
    color: var(--clr-heading);
    margin-bottom: 0.2em;
  }

  .body {
    line-height: 1.5;
    white-space: pre-line;
    overflow-wrap: anywhere;
  }

  time {
    display: block;
    margin-top: 0.3em;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

.reply {
  textarea {
    width: 100%;
    padding: 0.8em;
    border-radius: $btn-border-radius;
    border: 1px solid var(--clr-border);
    background-color: var(--clr-bg);
    color: var(--clr-text);
    font: inherit;
    resize: vertical;
  }

  .error-message {
    display: block;
    color: var(--clr-danger);
  }

  .actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1em;
    margin-top: 0.6em;
  }

  .hint {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}
</style>
