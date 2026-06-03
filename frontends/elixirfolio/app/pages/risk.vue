<script setup lang="ts">
// Risk profile tab. The one dial that matters, shown as a backtest comparison:
// how each profile would have performed against the market across return, risk,
// and recovery. Pick yours here. Figures are illustrative.
import { PERIOD_OPTIONS, useRiskComparison } from '~/composables/useRiskComparison'

const riskProfile = useRiskProfileStore()
const comparison = useRiskComparison()

const period = ref(0) // 0 = MAX
const compareTickers = ref<string[]>([])
const tickerInput = ref('')

const rows = computed(() =>
  [...comparison.build(period.value, compareTickers.value)].sort((a, b) => b.stats.cagr - a.stats.cagr),
)

const chartSeries = computed(() =>
  rows.value.map(r => ({ name: r.label, color: r.color, values: r.values, isBenchmark: r.isBenchmark })),
)

const addTicker = () => {
  const t = tickerInput.value.trim().toUpperCase()
  if (t && !compareTickers.value.includes(t)) compareTickers.value = [...compareTickers.value, t]
  tickerInput.value = ''
}
const removeTicker = (t: string) => {
  compareTickers.value = compareTickers.value.filter(x => x !== t)
}

const selectable = (row: { key: string, isBenchmark?: boolean }) => !row.isBenchmark && !row.key.startsWith('cmp-')
const choose = (key: string) => riskProfile.setRiskLevel(key)
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        Risk profile
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        The one dial that matters. Here is how each profile would have performed
        against the market: more risk buys more return, and a deeper drop that takes
        longer to climb back from. Pick the one you can hold through the rough years.
      </p>
    </header>

    <!-- Performance parameters -->
    <EfCard
      padded
      class="ef-reveal ef-reveal-1"
    >
      <div class="flex items-center gap-2">
        <span class="i-lucide-sliders-horizontal size-4 text-sage-deep" />
        <span class="ef-label">Performance parameters</span>
      </div>
      <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-3">
        <div class="flex items-center gap-2">
          <span class="text-sm text-soft">Show the last</span>
          <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
            <button
              v-for="opt in PERIOD_OPTIONS"
              :key="opt.value"
              type="button"
              class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
              :class="period === opt.value ? 'bg-sage text-white' : 'text-soft hover:text-ink'"
              @click="period = opt.value"
            >
              {{ opt.label }}
            </button>
          </div>
          <span class="text-sm text-soft">period.</span>
        </div>

        <div class="flex items-center gap-2">
          <span class="ef-label">Compare with</span>
          <div class="flex items-center gap-1 rounded-lg border border-hairline bg-card px-2 py-1">
            <input
              v-model="tickerInput"
              type="text"
              placeholder="e.g. AAPL"
              class="w-24 bg-transparent text-sm uppercase text-ink outline-none placeholder:text-faint placeholder:normal-case"
              @keydown.enter.prevent="addTicker"
            >
            <button
              type="button"
              class="rounded bg-sage px-1.5 py-0.5 text-white hover:bg-sage-deep"
              @click="addTicker"
            >
              <span class="i-lucide-plus size-3.5" />
            </button>
          </div>
          <span
            v-for="t in compareTickers"
            :key="t"
            class="ef-num flex items-center gap-1 rounded-full bg-card-2 px-2 py-0.5 text-xs text-ink"
          >
            {{ t }}
            <button
              type="button"
              class="text-faint hover:text-loss"
              @click="removeTicker(t)"
            >
              <span class="i-lucide-x size-3" />
            </button>
          </span>
        </div>
      </div>
    </EfCard>

    <!-- Comparison table -->
    <EfCard
      padded
      class="ef-reveal ef-reveal-2 mt-5"
    >
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
          <thead>
            <tr class="border-b border-hairline text-faint">
              <th class="p-2 text-left font-medium">
                Profile
              </th>
              <th class="p-2 text-right font-medium">
                CAGR
              </th>
              <th class="p-2 text-right font-medium">
                Std dev
              </th>
              <th class="p-2 text-right font-medium">
                Peak drop
              </th>
              <th class="p-2 text-right font-medium">
                Recovery
              </th>
              <th class="p-2 text-right font-medium">
                Sharpe
              </th>
              <th class="p-2 text-right font-medium">
                MAR
              </th>
              <th class="p-2" />
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in rows"
              :key="row.key"
              class="border-b border-hairline/60 transition-colors"
              :class="[
                selectable(row) ? 'cursor-pointer hover:bg-card-2' : '',
                riskProfile.riskLevel === row.key ? 'bg-sage-soft/50' : '',
              ]"
              @click="selectable(row) && choose(row.key)"
            >
              <td class="p-2">
                <span class="flex items-center gap-2">
                  <span
                    class="h-3 w-1 rounded-full"
                    :style="{ backgroundColor: row.color }"
                  />
                  <span
                    class="font-medium"
                    :class="row.isBenchmark ? 'text-soft' : 'text-ink'"
                  >{{ row.label }}</span>
                  <span
                    v-if="row.isBenchmark"
                    class="ef-label"
                  >benchmark</span>
                </span>
              </td>
              <td class="ef-num p-2 text-right font-semibold text-ink">
                {{ pct(row.stats.cagr, 2) }}
              </td>
              <td class="ef-num p-2 text-right text-soft">
                {{ pct(row.stats.std, 2) }}
              </td>
              <td class="ef-num p-2 text-right text-loss">
                -{{ pct(row.stats.peakDD, 2) }}
              </td>
              <td class="ef-num p-2 text-right text-soft">
                {{ row.stats.recoveryMonths }} mo
              </td>
              <td class="ef-num p-2 text-right text-soft">
                {{ dec2(row.stats.sharpe) }}
              </td>
              <td class="ef-num p-2 text-right text-soft">
                {{ dec2(row.stats.mar) }}
              </td>
              <td class="p-2 text-right">
                <span
                  v-if="riskProfile.riskLevel === row.key"
                  class="ef-label text-sage-deep"
                >Yours</span>
                <button
                  v-else-if="selectable(row)"
                  type="button"
                  class="rounded-md border border-hairline px-2 py-1 text-xs text-ink hover:bg-sage-soft"
                  @click.stop="choose(row.key)"
                >
                  Choose
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </EfCard>

    <!-- Growth of $100 -->
    <EfCard
      padded
      class="ef-reveal ef-reveal-3 mt-5"
    >
      <div class="mb-2 flex items-center justify-between">
        <h2 class="font-display text-lg font-bold text-ink">
          Growth of $100
        </h2>
        <span class="ef-label">Illustrative</span>
      </div>
      <MultiLineChart
        :series="chartSeries"
        :start-year="comparison.startYear"
      />
      <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
        <span
          v-for="r in rows"
          :key="r.key"
          class="flex items-center gap-1.5 text-xs text-soft"
        >
          <span
            class="size-2.5 rounded-full"
            :style="{ backgroundColor: r.color }"
          />
          {{ r.label }}
        </span>
      </div>
    </EfCard>
  </div>
</template>
