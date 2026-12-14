<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { dashboardApi } from '@/api/dashboard';
import { formatDate } from '@/i18n/format';
import { i18n } from '@/i18n';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';

/**
 * One message, with the client's contacts, a reply by email and deletion.
 */
const route = useRoute();
const router = useRouter();

const message = ref(null);
const failure = ref('');
const deleting = ref(false);
const confirming = ref(false);

const replyLink = computed(() =>
  message.value
    ? `mailto:${message.value.email}?subject=${encodeURIComponent(i18n.global.t('dashboard.messages.replySubject'))}`
    : '',
);

(async () => {
  try {
    message.value = (await dashboardApi.message(route.params.id)).data.data;
  } catch (error) {
    failure.value =
      error.response?.status === 404
        ? i18n.global.t('dashboard.messages.doesNotExist')
        : errorMessage(error);
  }
})();

/** Deletes the message and goes back to the list. */
async function remove() {
  deleting.value = true;
  failure.value = '';
  try {
    await dashboardApi.deleteMessage(message.value.id);
    router.replace({ name: 'DashboardMessages' });
  } catch (error) {
    failure.value = errorMessage(error);
    deleting.value = false;
  }
}
</script>

<template>
  <DashboardPage
    :title="
      message ? $t('dashboard.messages.from', { name: message.full_name }) : $t('titles.message')
    "
  >
    <template v-if="message" #description>
      <i18n-t keypath="dashboard.messages.sentOn">
        <template #date>
          <time :datetime="message.sent_at">{{ formatDate(message.sent_at, true) }}</time>
        </template>
      </i18n-t>
    </template>
    <template #actions>
      <RouterLink :to="{ name: 'DashboardMessages' }" class="btn btn-ghost">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        {{ $t('dashboard.messages.all') }}
      </RouterLink>
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <AppLoader v-if="!message && !failure" />

    <template v-if="message">
      <DashboardPanel>
        <dl class="contacts">
          <div>
            <dt>{{ $t('common.email') }}</dt>
            <dd>
              <a :href="`mailto:${message.email}`">{{ message.email }}</a>
            </dd>
          </div>
          <div v-if="message.phone">
            <dt>{{ $t('common.phone') }}</dt>
            <dd>
              <a :href="`tel:${message.phone.replace(/[^\d+]/g, '')}`">{{ message.phone }}</a>
            </dd>
          </div>
        </dl>
        <p class="content">{{ message.content }}</p>

        <div class="actions">
          <a :href="replyLink" class="btn btn-primary">{{ $t('dashboard.messages.reply') }}</a>
          <button v-if="!confirming" type="button" class="btn btn-ghost" @click="confirming = true">
            {{ $t('dashboard.messages.delete') }}
          </button>
          <template v-else>
            <button type="button" class="btn btn-danger" :disabled="deleting" @click="remove">
              {{ $t(deleting ? 'common.deleting' : 'dashboard.messages.deleteForGood') }}
            </button>
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="deleting"
              @click="confirming = false"
            >
              {{ $t('common.keepIt') }}
            </button>
          </template>
        </div>
      </DashboardPanel>
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.contacts {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6em 2.5em;
  margin-bottom: 1.4em;
  padding-bottom: 1.2em;
  border-bottom: 1px solid var(--clr-border);

  dt {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }

  dd a {
    color: var(--clr-accent);
    font-weight: 700;
    word-break: break-all;
  }
}

.content {
  white-space: pre-line;
  line-height: 1.6;
  margin-bottom: 1.6em;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.8em;
}
</style>
