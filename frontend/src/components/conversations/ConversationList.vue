<script setup>
import { counterpartName, isMine } from '@/api/conversations';
import { formatDate } from '@/i18n/format';

/**
 * A list of conversations, latest first, each linking to its page: who is on
 * the other side, the start of the last message and how many are unread.
 * Shared by the client's account pages and the villain's dashboard.
 */
defineProps({
  conversations: { type: Array, required: true },
  // Who is looking: 'client' or 'villain'
  side: { type: String, required: true },
  // The route of one conversation, which takes its id
  linkName: { type: String, required: true },
});
</script>

<template>
  <ul class="conversation-list">
    <li v-for="conversation in conversations" :key="conversation.id">
      <RouterLink
        :to="{ name: linkName, params: { id: conversation.id } }"
        class="item"
        :class="{ unread: conversation.unread }"
      >
        <div class="item-head">
          <strong>{{ counterpartName(conversation, side) }}</strong>
          <span v-if="conversation.unread" class="badge">
            {{ $t('conversations.unread', conversation.unread) }}
          </span>
          <time :datetime="conversation.last_message_at">
            {{ formatDate(conversation.last_message_at, true) }}
          </time>
        </div>
        <p v-if="conversation.last_message" class="excerpt">
          <template v-if="isMine(conversation.last_message, side)">{{
            $t('conversations.youPrefix')
          }}</template>{{ conversation.last_message.body }}
        </p>
      </RouterLink>
    </li>
  </ul>
</template>

<style scoped lang="scss">
.conversation-list {
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 0.6em;
}

.item {
  display: block;
  padding: 1em 1.2em;
  background-color: var(--clr-surface);
  border-radius: 0.6em;
  border-left: 4px solid transparent;
  box-shadow: 0 2px 10px translucent(var(--clr-brand-primary), 0.06);
  color: inherit;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;

  &:hover,
  &:focus-visible {
    border-left-color: var(--clr-brand-secondary);
    box-shadow: 0 4px 16px translucent(var(--clr-brand-primary), 0.12);
  }

  &.unread {
    border-left-color: var(--clr-accent);

    .excerpt {
      color: var(--clr-text);
    }
  }
}

.item-head {
  display: flex;
  align-items: center;
  gap: 0.6em 1em;
  margin-bottom: 0.3em;

  strong {
    color: var(--clr-heading);
  }

  time {
    margin-left: auto;
    color: var(--clr-text-muted);
    font-size: $font-size-s;
    white-space: nowrap;
  }
}

.badge {
  padding: 0.1em 0.6em;
  border-radius: 1em;
  background-color: var(--clr-accent);
  color: var(--clr-on-brand);
  font-size: $font-size-s;
  font-weight: 700;
}

.excerpt {
  color: var(--clr-text-muted);
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
