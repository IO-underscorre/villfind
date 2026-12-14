<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMonth, formatNumber } from '@/i18n/format';

/**
 * One measure over twelve months, as columns: a single series, so one hue and
 * no legend (the heading names it). Built with plain HTML so the text stays
 * crisp at any width. Hovering or focusing a column shows its month and
 * value; the page offers the same numbers as a table.
 */
const props = defineProps({
  title: { type: String, required: true },
  // "2026-01" … "2026-12", oldest first
  months: { type: Array, required: true },
  values: { type: Array, required: true },
  // The key of a count's text, singular and plural: "{n} view | {n} views"
  unit: { type: String, required: true },
});

/** A month's name, with the year when written in full. */
const monthName = (key, length) =>
  formatMonth(key, { month: length, ...(length === 'long' ? { year: 'numeric' } : {}) });
const { t } = useI18n();
/** A count in words, with the unit's plural: "3 views". */
const countLabel = (value) => t(props.unit, { n: formatNumber(value) }, value);

/**
 * Round ticks (1, 2 or 5 times a power of ten), at most four steps above zero.
 */
const ticks = computed(() => {
  const max = Math.max(...props.values, 0);
  if (max === 0) return [0, 1];

  const rough = max / 4;
  const power = 10 ** Math.floor(Math.log10(rough));
  const step = Math.max(
    1,
    [1, 2, 5, 10].map((m) => m * power).find((s) => s >= rough),
  );
  const top = Math.ceil(max / step) * step;

  return Array.from({ length: top / step + 1 }, (_, i) => i * step);
});
const top = computed(() => ticks.value.at(-1));

const columns = computed(() =>
  props.months.map((month, index) => ({
    month,
    value: props.values[index] ?? 0,
    short: monthName(month, 'short'),
    long: monthName(month, 'long'),
    height: `${((props.values[index] ?? 0) / top.value) * 100}%`,
  })),
);
const isEmpty = computed(() => props.values.every((value) => value === 0));
const total = computed(() => props.values.reduce((sum, value) => sum + value, 0));

const active = ref(null);
</script>

<template>
  <figure class="monthly-columns">
    <figcaption>
      <span class="title">{{ title }}</span>
      <span class="total">{{
        t('dashboard.statistics.inTwelveMonths', { count: countLabel(total) })
      }}</span>
    </figcaption>

    <div class="plot">
      <div class="y-axis" aria-hidden="true">
        <span v-for="tick in ticks" :key="tick" :style="{ bottom: `${(tick / top) * 100}%` }">{{
          formatNumber(tick)
        }}</span>
      </div>

      <div class="area">
        <span
          v-for="tick in ticks"
          :key="tick"
          class="gridline"
          :class="{ baseline: tick === 0 }"
          :style="{ bottom: `${(tick / top) * 100}%` }"
          aria-hidden="true"
        ></span>

        <div
          v-for="(column, index) in columns"
          :key="column.month"
          class="slot"
          :class="{ active: active === index }"
          tabindex="0"
          :aria-label="`${column.long}: ${countLabel(column.value)}`"
          @pointerenter="active = index"
          @pointerleave="active = null"
          @focus="active = index"
          @blur="active = null"
        >
          <span v-if="column.value" class="column" :style="{ height: column.height }"></span>
          <!-- The current month is the one labelled on its cap -->
          <span
            v-if="index === columns.length - 1 && column.value"
            class="cap-label"
            :style="{ bottom: column.height }"
            aria-hidden="true"
            >{{ formatNumber(column.value) }}</span
          >
          <div
            v-if="active === index"
            class="tooltip"
            role="tooltip"
            :style="{ bottom: `calc(${column.height} + 0.5em)` }"
          >
            <strong>{{ countLabel(column.value) }}</strong>
            <span>{{ column.long }}</span>
          </div>
        </div>

        <p v-if="isEmpty" class="empty">{{ t('dashboard.statistics.nothingYet') }}</p>
      </div>
    </div>

    <div class="x-axis" aria-hidden="true">
      <span v-for="column in columns" :key="column.month">{{ column.short }}</span>
    </div>
  </figure>
</template>

<style scoped lang="scss">
$plot-height: 11rem;
$axis-width: 2.6rem;

.monthly-columns {
  margin: 0;
}

figcaption {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: baseline;
  gap: 0.3em 1em;
  margin-bottom: 1em;

  .title {
    font-size: $font-size-m;
    font-weight: 700;
    color: var(--clr-heading);
  }

  .total {
    color: var(--clr-text-muted);
    font-size: $font-size-s;
  }
}

.plot {
  display: grid;
  grid-template-columns: $axis-width 1fr;
  height: $plot-height;
  // Room for the label on the tallest cap
  margin-top: 1.2em;
}

.y-axis {
  position: relative;

  span {
    position: absolute;
    right: 0.6em;
    transform: translateY(50%);
    font-size: $font-size-xs;
    font-variant-numeric: tabular-nums;
    color: var(--clr-text-muted);
  }
}

.area {
  position: relative;
  display: flex;
  align-items: flex-end;
}

// Hairline, solid and recessive: the data is the loud part
.gridline {
  position: absolute;
  left: 0;
  right: 0;
  height: 1px;
  background-color: translucent(var(--clr-border), 0.6);

  &.baseline {
    background-color: var(--clr-border);
  }
}

.slot {
  position: relative;
  flex: 1;
  height: 100%;
  display: flex;
  justify-content: center;
  align-items: flex-end;
  outline: none;
  cursor: default;

  &:focus-visible {
    background-color: translucent(var(--clr-brand-secondary), 0.06);
  }
}

// At most 24px wide, rounded at the data end, square on the baseline
.column {
  position: relative;
  width: min(24px, 60%);
  border-radius: 4px 4px 0 0;
  background-color: var(--clr-brand-secondary);
  transition: filter 0.15s;

  .active & {
    filter: brightness(1.35);
  }
}

.cap-label {
  position: absolute;
  margin-bottom: 0.25em;
  font-size: $font-size-xs;
  font-weight: 700;
  color: var(--clr-text);
}

.tooltip {
  // Just above its column (bottom is set inline)
  position: absolute;
  left: 50%;
  transform: translateX(-50%);
  z-index: 2;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0.4em 0.7em;
  white-space: nowrap;
  font-size: $font-size-s;
  color: var(--clr-text);
  background-color: var(--clr-surface);
  border-radius: $btn-border-radius;
  box-shadow: 0 4px 16px translucent(var(--clr-brand-primary), 0.18);
  pointer-events: none;

  span {
    color: var(--clr-text-muted);
    font-size: $font-size-xs;
  }
}

.empty {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--clr-text-muted);
  font-size: $font-size-s;
}

.x-axis {
  display: flex;
  margin-left: $axis-width;
  margin-top: 0.4em;

  span {
    flex: 1;
    text-align: center;
    font-size: $font-size-xs;
    color: var(--clr-text-muted);
  }
}

// Every other month on narrow screens, so the names never collide
@media (max-width: 520px) {
  .x-axis span:nth-child(even) {
    visibility: hidden;
  }
}
</style>
