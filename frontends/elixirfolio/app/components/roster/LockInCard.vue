<script setup lang="ts">
// Lock in your team. The final step of the build tab: choose how often Darwin
// rebalances, optionally backtest the strategy first, then lock it in (the
// handoff to Darwin). Locking and the Portfolio sit behind an active subscription.
import { REBALANCE_OPTIONS } from '~/stores/riskProfile'

const roster = useRosterStore()
const riskProfile = useRiskProfileStore()
const portfolio = usePortfolioStore()
const subscription = useSubscriptionStore()
const backtester = useBacktest()

const canLock = computed(() => roster.includedPlayers.length > 0)
const locking = computed(() => portfolio.coaching)

const backtest = ref<BacktestResult | null>(null)
const backtestPending = ref(false)

const runBacktest = () => {
  if (!canLock.value) return
  backtestPending.value = true
  // A tick of delay so the action reads as work being done.
  setTimeout(() => {
    backtest.value = backtester.run(roster.includedPlayers, riskProfile.drawdownLimit)
    backtestPending.value = false
  }, 350)
}

// Invalidate a stale backtest when the roster or cadence changes.
watch(
  () => [roster.includedPlayers.length, riskProfile.rebalanceFrequency, riskProfile.drawdownLimit],
  () => { backtest.value = null },
)

const lockIn = async () => {
  if (!canLock.value) return
  if (!subscription.active) {
    navigateTo('/settings#subscription')
    return
  }
  await portfolio.coachMyTeam()
  navigateTo('/portfolio')
}
</script>

<template>
  <EfCard
    tone="forest"
    padded
  >
    <h3 class="font-display text-lg font-bold text-white">
      Lock in your team
    </h3>
    <p class="mt-1.5 text-sm leading-relaxed text-white/70">
      You drafted the team. Pick how often Darwin tunes it, then lock it in and let
      the coach manage the risk inside your limit.
    </p>

    <!-- Rebalance cadence -->
    <p class="ef-label mt-4 text-white/50">
      Rebalance cadence
    </p>
    <div class="mt-1.5 flex gap-1 rounded-xl bg-white/10 p-1">
      <button
        v-for="opt in REBALANCE_OPTIONS"
        :key="opt.value"
        type="button"
        class="flex-1 rounded-lg px-2 py-1.5 text-sm transition-colors"
        :class="riskProfile.rebalanceFrequency === opt.value
          ? 'bg-sage font-medium text-white'
          : 'text-white/70 hover:text-white'"
        @click="riskProfile.rebalanceFrequency = opt.value"
      >
        {{ opt.label }}
      </button>
    </div>
    <p class="mt-1.5 text-xs text-white/50">
      {{ REBALANCE_OPTIONS.find(o => o.value === riskProfile.rebalanceFrequency)?.note }}
    </p>

    <!-- Backtest -->
    <button
      type="button"
      :disabled="!canLock || backtestPending"
      class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl border border-white/20 py-2.5 text-sm font-medium text-white transition-colors hover:bg-white/10 disabled:opacity-40"
      @click="runBacktest"
    >
      <span
        v-if="backtestPending"
        class="i-lucide-loader-circle size-4 animate-spin"
      />
      <span
        v-else
        class="i-lucide-flask-conical size-4"
      />
      {{ backtest ? 'Backtest again' : 'Backtest this strategy' }}
    </button>

    <div
      v-if="backtest"
      class="mt-3 rounded-xl bg-white/5 p-3.5"
    >
      <div class="flex items-center justify-between">
        <span class="ef-label text-white/50">Modeled over {{ backtest.years }} years</span>
        <span
          class="rounded-full px-2 py-0.5 text-[10px] font-medium"
          :class="backtest.withinLimit ? 'bg-sage/25 text-sage' : 'bg-loss/25 text-loss'"
        >
          {{ backtest.withinLimit ? 'Within your limit' : 'Above your limit' }}
        </span>
      </div>
      <div class="mt-2.5 grid grid-cols-2 gap-3">
        <div>
          <p class="ef-label text-white/40">
            Growth a year
          </p>
          <p class="ef-num mt-0.5 font-semibold text-white">
            {{ pct1(backtest.cagr) }}
          </p>
        </div>
        <div>
          <p class="ef-label text-white/40">
            Worst drop
          </p>
          <p class="ef-num mt-0.5 font-semibold text-white">
            -{{ pct1(backtest.maxDrawdown) }}
          </p>
        </div>
        <div>
          <p class="ef-label text-white/40">
            $10k becomes
          </p>
          <p class="ef-num mt-0.5 font-semibold text-white">
            {{ money(10000 * backtest.finalMultiple) }}
          </p>
        </div>
        <div>
          <p class="ef-label text-white/40">
            Vs the market
          </p>
          <p class="ef-num mt-0.5 font-semibold text-white">
            {{ pct1(backtest.cagr) }} / {{ pct1(backtest.benchmarkCagr) }}
          </p>
        </div>
      </div>
      <p class="mt-2.5 text-[11px] leading-relaxed text-white/40">
        An estimate from each player's own history and how differently they move.
        Past results do not predict the future.
      </p>
    </div>

    <!-- Lock in -->
    <button
      type="button"
      :disabled="!canLock || locking"
      class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-sage py-3 text-[15px] font-medium text-white transition-colors hover:bg-sage-deep disabled:cursor-not-allowed disabled:opacity-40"
      @click="lockIn"
    >
      <span
        v-if="locking"
        class="i-lucide-loader-circle size-4 animate-spin"
      />
      {{ locking ? 'Locking in your team' : subscription.active ? 'Lock in your team' : 'Subscribe to lock in' }}
    </button>

    <p
      v-if="!canLock"
      class="mt-2 text-center text-xs text-white/50"
    >
      Add at least one player to your team first.
    </p>
    <p
      v-else-if="!subscription.active"
      class="mt-2 text-center text-xs text-white/50"
    >
      Locking in and your Portfolio are part of the 14.99 per month plan.
    </p>
  </EfCard>
</template>
