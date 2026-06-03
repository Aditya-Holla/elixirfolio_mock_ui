<script setup lang="ts">
// Rebalance: a countdown to the next tune-up and the exact trades Darwin wants to
// place this cycle. Darwin proposes, you confirm. Trades route to your linked
// brokerage to place (stubbed for this build, no orders are sent).
import { REBALANCE_OPTIONS } from '~/stores/riskProfile'

const portfolio = usePortfolioStore()
const riskProfile = useRiskProfileStore()

const model = computed(() => portfolio.model)
const trades = computed(() => model.value?.trades ?? [])

const cadence = computed(() => REBALANCE_OPTIONS.find(o => o.value === riskProfile.rebalanceFrequency) ?? REBALANCE_OPTIONS[0]!)

// Per-trade decision state.
const skipped = ref<Set<string>>(new Set())
const toggleSkip = (ticker: string) => {
  const next = new Set(skipped.value)
  if (next.has(ticker)) next.delete(ticker)
  else next.add(ticker)
  skipped.value = next
}
const accepted = computed(() => trades.value.filter(t => !skipped.value.has(t.ticker)))

// Live countdown to the next rebalance date, based on the cadence.
const now = ref(new Date())
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  timer = setInterval(() => (now.value = new Date()), 1000)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

const nextDate = computed(() => {
  const d = now.value
  const y = d.getFullYear()
  const m = d.getMonth()
  if (riskProfile.rebalanceFrequency === 'A') return new Date(y + 1, 0, 1)
  if (riskProfile.rebalanceFrequency === 'Q') return new Date(y, Math.floor(m / 3) * 3 + 3, 1)
  return new Date(y, m + 1, 1)
})

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const nextDateLabel = computed(() => `${MONTHS[nextDate.value.getMonth()]} ${nextDate.value.getDate()}, ${nextDate.value.getFullYear()}`)

const remaining = computed(() => {
  const ms = Math.max(0, nextDate.value.getTime() - now.value.getTime())
  const days = Math.floor(ms / 86400000)
  const hours = Math.floor((ms % 86400000) / 3600000)
  const mins = Math.floor((ms % 3600000) / 60000)
  const secs = Math.floor((ms % 60000) / 1000)
  return { days, hours, mins, secs }
})
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        {{ cadence.label }} rebalance
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        Darwin re-checks your team {{ cadence.label.toLowerCase() }} and proposes the
        trades to keep it sized right and inside your limit. You confirm, your
        brokerage places them.
      </p>
    </header>

    <!-- No team -->
    <EfCard
      v-if="!model"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-timer size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl font-bold text-ink">
          No team to rebalance yet
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Lock in a team and Darwin will start proposing tune-ups here on your cadence.
        </p>
        <UButton
          to="/build"
          color="primary"
          class="mt-5"
        >
          Build your team
        </UButton>
      </div>
    </EfCard>

    <div
      v-else
      class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]"
    >
      <!-- Trades to place -->
      <div class="space-y-6">
        <!-- Countdown -->
        <EfCard
          tone="forest"
          padded
          class="ef-reveal ef-reveal-1"
        >
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="ef-label text-white/50">
                Next {{ cadence.label.toLowerCase() }} rebalance
              </p>
              <p class="mt-1 text-sm text-white/70">
                {{ nextDateLabel }}
              </p>
            </div>
            <div class="flex items-end gap-3">
              <div class="text-center">
                <span class="ef-num text-3xl font-bold text-white">{{ remaining.days }}</span>
                <p class="ef-label text-white/50">
                  days
                </p>
              </div>
              <span class="ef-num pb-2 text-2xl text-white/40">:</span>
              <div class="text-center">
                <span class="ef-num text-3xl font-bold text-white">{{ String(remaining.hours).padStart(2, '0') }}</span>
                <p class="ef-label text-white/50">
                  hrs
                </p>
              </div>
              <span class="ef-num pb-2 text-2xl text-white/40">:</span>
              <div class="text-center">
                <span class="ef-num text-3xl font-bold text-white">{{ String(remaining.mins).padStart(2, '0') }}</span>
                <p class="ef-label text-white/50">
                  min
                </p>
              </div>
              <span class="ef-num pb-2 text-2xl text-white/40">:</span>
              <div class="text-center">
                <span class="ef-num text-3xl font-bold text-sage">{{ String(remaining.secs).padStart(2, '0') }}</span>
                <p class="ef-label text-white/50">
                  sec
                </p>
              </div>
            </div>
          </div>
        </EfCard>

        <!-- Trades -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-2"
        >
          <div class="mb-3 flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-ink">
              Trades to place
              <span class="ml-1 text-sm font-normal text-faint">{{ trades.length }} proposed</span>
            </h2>
            <span
              v-if="model.derived"
              class="ef-label"
            >Proposed</span>
          </div>

          <div
            v-if="!trades.length"
            class="py-8 text-center text-sm text-soft"
          >
            No changes this cycle. Your team is sized about right. Darwin will check
            again at the next rebalance.
          </div>

          <ul
            v-else
            class="space-y-2.5"
          >
            <li
              v-for="t in trades"
              :key="t.ticker"
              class="rounded-xl border p-3.5 transition-colors"
              :class="skipped.has(t.ticker) ? 'border-hairline opacity-50' : t.action === 'Trim' ? 'border-loss/30' : 'border-sage/30'"
            >
              <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                  <span
                    class="rounded-md px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide"
                    :class="t.action === 'Trim' ? 'bg-[#fce9e6] text-loss' : 'bg-sage-soft text-sage-deep'"
                  >{{ t.action }}</span>
                  <span class="ef-num font-bold text-ink">{{ t.ticker }}</span>
                  <span class="ef-num text-sm text-soft">{{ pct1(t.fromWeight) }} → {{ pct1(t.toWeight) }}</span>
                </div>
                <div class="flex items-center gap-3">
                  <span
                    class="ef-num text-sm font-semibold"
                    :class="t.deltaValue >= 0 ? 'text-gain' : 'text-loss'"
                  >{{ t.deltaValue >= 0 ? '+' : '' }}{{ money(t.deltaValue) }}</span>
                  <button
                    type="button"
                    class="text-xs text-faint hover:text-ink"
                    @click="toggleSkip(t.ticker)"
                  >
                    {{ skipped.has(t.ticker) ? 'Include' : 'Skip' }}
                  </button>
                </div>
              </div>
              <p class="mt-1.5 text-sm leading-relaxed text-soft">
                {{ t.reason }}
              </p>
            </li>
          </ul>

          <div
            v-if="trades.length"
            class="mt-4 flex items-center justify-between gap-3 border-t border-hairline pt-4"
          >
            <p class="text-xs text-faint">
              Est. taxes: $0 · trades settle T+1 · placed through your linked brokerage
            </p>
            <UButton
              to="/settings"
              color="primary"
              :disabled="!accepted.length"
            >
              Place {{ accepted.length }} trade{{ accepted.length === 1 ? '' : 's' }}
            </UButton>
          </div>
        </EfCard>
      </div>

      <!-- Right: coach record + activity -->
      <aside class="space-y-5">
        <EfCard
          padded
          class="ef-reveal ef-reveal-2"
        >
          <div class="flex items-center justify-between">
            <span class="ef-label">Coach's record</span>
            <span class="ef-label">2026 season</span>
          </div>
          <div class="mt-2 flex items-baseline gap-1">
            <span class="ef-num text-3xl font-bold text-gain">{{ model.coachRecord.wins }}</span>
            <span class="ef-num text-2xl font-bold text-faint">-</span>
            <span class="ef-num text-3xl font-bold text-loss">{{ model.coachRecord.losses }}</span>
          </div>
          <p class="ef-label mt-1">
            Winning calls, losing calls
          </p>
          <div class="mt-4 grid grid-cols-2 gap-3 border-t border-hairline pt-3">
            <div>
              <p class="ef-label">
                Win rate
              </p>
              <p class="ef-num mt-0.5 font-semibold text-sage-deep">
                {{ model.coachRecord.winRate }}%
              </p>
            </div>
            <div>
              <p class="ef-label">
                Avg edge
              </p>
              <p class="ef-num mt-0.5 font-semibold text-ink">
                +{{ pct1(model.coachRecord.avgEdge) }}
              </p>
            </div>
          </div>
        </EfCard>

        <EfCard
          padded
          class="ef-reveal ef-reveal-3"
        >
          <div class="flex items-center justify-between">
            <h2 class="font-display text-base font-bold text-ink">
              Recent activity
            </h2>
            <NuxtLink
              to="/coach-activity"
              class="text-sm text-sage-deep hover:text-sage"
            >
              See all
            </NuxtLink>
          </div>
          <div class="mt-3">
            <CoachActivityList :entries="model.activity.slice(0, 4)" />
          </div>
        </EfCard>
      </aside>
    </div>
  </div>
</template>
