<script setup>
import { computed, ref } from 'vue';
import { dashboardApi } from '@/api/dashboard';
import { errorMessage } from '@/api/session';
import FormAlert from '@/components/account/FormAlert.vue';
import AppLoader from '@/components/common/AppLoader.vue';
import DashboardPage from '@/components/dashboard/DashboardPage.vue';
import DashboardPanel from '@/components/dashboard/DashboardPanel.vue';
import MonthlyColumns from '@/components/dashboard/MonthlyColumns.vue';
import StatTile from '@/components/dashboard/StatTile.vue';

/**
 * Twelve months of the villain's activity: this month against the last one,
 * then one chart per measure. Views, reviews and messages have different
 * scales, so each gets its own chart and axis. The table shows every number.
 */
const statistics = ref(null);
const failure = ref('');
const showTable = ref(false);

const measures = [
  { key: 'views', title: 'Profile views', unit: ['view', 'views'] },
  { key: 'messages', title: 'Messages', unit: ['message', 'messages'] },
  { key: 'reviews', title: 'Reviews', unit: ['review', 'reviews'] },
];

(async () => {
  try {
    statistics.value = (await dashboardApi.statistics()).data.data;
  } catch (error) {
    failure.value = errorMessage(error);
  }
})();

const monthName = (key, options) => new Date(`${key}-01T12:00:00`).toLocaleString('en-GB', options);
const previousMonth = computed(() =>
  statistics.value ? monthName(statistics.value.months.at(-2), { month: 'long' }) : '',
);
</script>

<template>
  <DashboardPage title="Statistics">
    <template #description>
      How clients found you over the last twelve months. A profile view counts once a day per
      visitor.
    </template>

    <FormAlert v-if="failure" variant="error">{{ failure }}</FormAlert>
    <AppLoader v-else-if="!statistics" />
    <template v-else>
      <section class="tiles" aria-label="This month">
        <StatTile
          v-for="measure in measures"
          :key="measure.key"
          :label="`${measure.title} this month`"
          :value="statistics[measure.key].at(-1)"
          :previous="statistics[measure.key].at(-2)"
          :previous-label="`vs ${previousMonth}`"
        />
      </section>

      <div class="table-toggle">
        <button
          type="button"
          class="btn btn-ghost"
          :aria-pressed="showTable"
          @click="showTable = !showTable"
        >
          <i
            :class="showTable ? 'fa-solid fa-chart-column' : 'fa-solid fa-table'"
            aria-hidden="true"
          ></i>
          {{ showTable ? 'Show the charts' : 'Show as a table' }}
        </button>
      </div>

      <DashboardPanel v-if="showTable">
        <div class="table-wrapper">
          <table>
            <caption>
              Monthly activity, oldest month first
            </caption>
            <thead>
              <tr>
                <th scope="col">Month</th>
                <th v-for="measure in measures" :key="measure.key" scope="col">
                  {{ measure.title }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(month, index) in statistics.months" :key="month">
                <th scope="row">{{ monthName(month, { month: 'long', year: 'numeric' }) }}</th>
                <td v-for="measure in measures" :key="measure.key">
                  {{ statistics[measure.key][index].toLocaleString('en-GB') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </DashboardPanel>

      <template v-else>
        <DashboardPanel v-for="measure in measures" :key="measure.key">
          <MonthlyColumns
            :title="measure.title"
            :months="statistics.months"
            :values="statistics[measure.key]"
            :unit="measure.unit"
          />
        </DashboardPanel>
      </template>
    </template>
  </DashboardPage>
</template>

<style scoped lang="scss">
.tiles {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1em;
  margin-bottom: 1.2em;

  @media (max-width: 700px) {
    grid-template-columns: 1fr;
  }
}

.table-toggle {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 1em;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  font-size: $font-size-s;

  caption {
    text-align: left;
    color: var(--clr-text-muted);
    margin-bottom: 0.8em;
  }

  th,
  td {
    padding: 0.55em 0.8em;
    border-bottom: 1px solid var(--clr-divider);
    text-align: right;
  }

  th:first-child {
    text-align: left;
  }

  thead th {
    color: var(--clr-heading);
    border-bottom-color: var(--clr-border);
  }

  tbody th {
    font-weight: 400;
    color: var(--clr-text-muted);
  }

  td {
    font-variant-numeric: tabular-nums;
  }
}
</style>
