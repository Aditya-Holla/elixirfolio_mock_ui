<script setup lang="ts">
// Rebalance: every month or quarter, Darwin's engine goes in and re-optimizes the
// portfolio for current market conditions, bounded by your risk profile. This is
// automatic, not a to-do list. The page shows when the next rebalance runs, what
// Darwin plans to change, and the engine's track record.
import { REBALANCE_OPTIONS } from '~/stores/riskProfile'

const portfolio = usePortfolioStore()
const riskProfile = useRiskProfileStore()

const model = computed(() => portfolio.model)
const adjustments = computed(() => model.value?.trades ?? [])
const cadence = computed(() => REBALANCE_OPTIONS.find(o => o.value === riskProfile.rebalanceFrequency) ?? REBALANCE_OPTIONS[0]!)

// Live countdown to the next automatic rebalance.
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
  if (riskProfile.rebalanceFrequency === 'Q') return new Date(y, Math.floor(m / 3) * 3 + 3, 1)
  return new Date(y, m + 1, 1)
})

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const nextDateLabel = computed(() => `${MONTHS[nextDate.value.getMonth()]} ${nextDate.value.getDate()}, ${nextDate.value.getFullYear()}`)

const remaining = computed(() => {
  const ms = Math.max(0, nextDate.value.getTime() - now.value.getTime())
  return {
    days: Math.floor(ms / 86400000),
    hours: Math.floor((ms % 86400000) / 3600000),
    mins: Math.floor((ms % 3600000) / 60000),
    secs: Math.floor((ms % 60000) / 1000),
  }
})
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-3xl font-bold text-ink">
          Rebalance
        </h1>
        <p class="mt-1.5 max-w-2xl text-soft">
          Every {{ cadence.label.toLowerCase().replace('ly', '') }}, Darwin's engine goes in
          and re-optimizes your portfolio for current market conditions, bounded by your
          risk profile. It happens automatically. You do not place a thing.
        </p>
      </div>
      <!-- Cadence: monthly or quarterly -->
      <div class="flex items-center gap-2">
        <span class="ef-label">Cadence</span>
        <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
          <button
            v-for="opt in REBALANCE_OPTIONS"
            :key="opt.value"
            type="button"
            class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
            :class="riskProfile.rebalanceFrequency === opt.value ? 'bg-sage text-white' : 'text-soft hover:text-ink'"
            @click="riskProfile.rebalanceFrequency = opt.value"
          >
            {{ opt.label }}
          </button>
        </div>
      </div>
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
          Lock in a team and Darwin starts rebalancing it on your cadence.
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
                Darwin's next rebalance
              </p>
              <p class="mt-1 text-sm text-white/70">
                {{ nextDateLabel }} · runs automatically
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

        <!-- Planned adjustments -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-2"
        >
          <div class="mb-1 flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-ink">
              What Darwin will adjust
              <span class="ml-1 text-sm font-normal text-faint">{{ adjustments.length }} change{{ adjustments.length === 1 ? '' : 's' }}</span>
            </h2>
            <span class="ef-label">Preview</span>
          </div>
          <p class="mb-3 text-sm text-soft">
            How the engine plans to reweight your team for current conditions at the
            next rebalance. Darwin applies these for you.
          </p>

          <div
            v-if="!adjustments.length"
            class="py-8 text-center text-sm text-soft"
          >
            Nothing to change right now. Your team is sized about right for current
            conditions. Darwin will re-check at the next rebalance.
          </div>

          <ul
            v-else
            class="space-y-2.5"
          >
            <li
              v-for="t in adjustments"
              :key="t.ticker"
              class="rounded-xl border p-3.5"
              :class="t.action === 'Trim' ? 'border-loss/30' : 'border-sage/30'"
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
                <span class="ef-label">auto</span>
              </div>
              <p class="mt-1.5 text-sm leading-relaxed text-soft">
                {{ t.reason }}
              </p>
            </li>
          </ul>

          <p class="mt-4 border-t border-hairline pt-3 text-xs leading-relaxed text-faint">
            Darwin runs the rebalance on {{ nextDateLabel }} and applies these
            automatically, always inside your {{ riskProfile.profile.label }} risk
            profile. You will see each move in your activity afterward.
          </p>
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
            Winning rebalances, losing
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
