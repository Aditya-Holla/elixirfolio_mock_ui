<script setup lang="ts">
// A live backtest of the current team. It recomputes whenever you add, bench, or
// drop a player, so you can swap teammates and watch the numbers move before you
// lock anything in. An estimate, clearly labelled.
const roster = useRosterStore()
const riskProfile = useRiskProfileStore()
const backtester = useBacktest()

const periods = [
  { value: 1, label: '1Y' },
  { value: 2, label: '2Y' },
  { value: 3, label: '3Y' },
  { value: 5, label: '5Y' },
  { value: 10, label: 'MAX' },
]
const years = ref(10)

const result = computed(() => backtester.run(roster.includedPlayers, riskProfile.drawdownLimit, years.value))

const beatsMarket = computed(() => !!result.value && result.value.cagr >= result.value.benchmarkCagr)
</script>

<template>
  <EfCard padded>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-xl font-bold text-ink">
          Backtest
        </h2>
        <p class="mt-1 text-sm text-soft">
          How this exact team would have held up. Swap players and watch it move.
        </p>
      </div>
      <div class="flex items-center gap-3">
        <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
          <button
            v-for="p in periods"
            :key="p.value"
            type="button"
            class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
            :class="years === p.value ? 'bg-sage text-white' : 'text-soft hover:text-ink'"
            @click="years = p.value"
          >
            {{ p.label }}
          </button>
        </div>
        <span
          v-if="result"
          class="rounded-full px-3 py-1 text-xs font-medium"
          :class="result.withinLimit ? 'bg-sage-soft text-sage-deep' : 'bg-[#fce9e6] text-loss'"
        >
          {{ result.withinLimit ? 'Within your limit' : 'Above your limit' }}
        </span>
      </div>
    </div>

    <div
      v-if="!result"
      class="py-8 text-center text-sm text-soft"
    >
      Add a player to see the backtest.
    </div>

    <template v-else>
      <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl bg-card-2 p-3.5">
          <p class="ef-label">
            Growth a year
          </p>
          <p class="ef-num mt-1 text-2xl font-bold text-ink">
            {{ pct1(result.cagr) }}
          </p>
        </div>
        <div class="rounded-xl bg-card-2 p-3.5">
          <p class="ef-label">
            Worst drop
          </p>
          <p
            class="ef-num mt-1 text-2xl font-bold"
            :class="result.withinLimit ? 'text-ink' : 'text-loss'"
          >
            -{{ pct1(result.maxDrawdown) }}
          </p>
          <p class="ef-label mt-0.5">
            limit -{{ result.years ? riskProfile.drawdownLimit : 0 }}%
          </p>
        </div>
        <div class="rounded-xl bg-card-2 p-3.5">
          <p class="ef-label">
            $10k becomes
          </p>
          <p class="ef-num mt-1 text-2xl font-bold text-ink">
            {{ money(10000 * result.finalMultiple) }}
          </p>
          <p class="ef-label mt-0.5">
            over {{ result.years }} years
          </p>
        </div>
        <div class="rounded-xl bg-card-2 p-3.5">
          <p class="ef-label">
            Vs the market
          </p>
          <p
            class="ef-num mt-1 text-2xl font-bold"
            :class="beatsMarket ? 'text-gain' : 'text-ink'"
          >
            {{ beatsMarket ? '+' : '' }}{{ pct1(result.cagr - result.benchmarkCagr) }}
          </p>
          <p class="ef-label mt-0.5">
            a year vs S&P 500
          </p>
        </div>
        <div class="rounded-xl bg-card-2 p-3.5">
          <p class="ef-label">
            Steadiness
          </p>
          <p class="ef-num mt-1 text-2xl font-bold text-ink">
            {{ dec2(result.sharpe) }}
          </p>
          <p class="ef-label mt-0.5">
            return per unit of risk
          </p>
        </div>
      </div>

      <p class="mt-3 text-xs leading-relaxed text-faint">
        An estimate built from each player's own history and how differently they
        move together, modeled over {{ result.years }} years. It updates as you change
        the team. Darwin then manages the live risk inside your limit. Past results
        do not predict the future.
      </p>
    </template>
  </EfCard>
</template>
