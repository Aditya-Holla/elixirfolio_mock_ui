<script setup lang="ts">
// Choosing the rebalance cadence is a real decision, not a quick toggle. We
// explain what each cadence means and the trade-off before the user picks. This
// is the rhythm Darwin coaches your team on.
const riskProfile = useRiskProfileStore()

const options = [
  {
    value: 'M',
    label: 'Monthly tune-up',
    icon: 'i-lucide-calendar-clock',
    summary: 'Darwin reviews the team every month.',
    detail: 'Small, frequent adjustments: trim what has run hot, top up what has lagged, bench a player that breaks down. The tightest grip on risk, and the most trades.',
    forWho: 'Best if you want the risk managed closely.',
  },
  {
    value: 'Q',
    label: 'Quarterly review',
    icon: 'i-lucide-calendar-range',
    summary: 'Darwin reviews every three months.',
    detail: 'A lighter touch. Fewer trades and less turnover, with a bit more drift between check-ins. A middle path between control and patience.',
    forWho: 'Best if you want a balance of both.',
  },
  {
    value: 'A',
    label: 'Annual cuts',
    icon: 'i-lucide-calendar',
    summary: 'Darwin does one full review a year.',
    detail: 'Once a year, every position is reviewed: who stays, who gets cut, who gets promoted from your inspo. The least activity, the most patience, the lowest costs.',
    forWho: 'Best if you prefer a hands-off, long-horizon team.',
  },
]
</script>

<template>
  <EfCard padded>
    <h3 class="font-display text-lg font-bold text-ink">
      Rebalance cadence
    </h3>
    <p class="mt-1 text-sm leading-relaxed text-soft">
      How often the coach steps in. More often means tighter risk control but more
      trades. Less often means more patience and lower costs. Darwin always holds
      your drawdown limit in between. Pick the rhythm that fits you.
    </p>

    <div class="mt-4 space-y-2.5">
      <button
        v-for="opt in options"
        :key="opt.value"
        type="button"
        class="flex w-full gap-3 rounded-xl border p-3.5 text-left transition-colors"
        :class="riskProfile.rebalanceFrequency === opt.value
          ? 'border-sage bg-sage-soft/50'
          : 'border-hairline hover:border-sage/50'"
        @click="riskProfile.rebalanceFrequency = opt.value"
      >
        <span
          class="flex size-9 shrink-0 items-center justify-center rounded-lg"
          :class="riskProfile.rebalanceFrequency === opt.value ? 'bg-sage text-white' : 'bg-card-2 text-soft'"
        >
          <span :class="[opt.icon, 'size-5']" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="flex items-center justify-between gap-2">
            <span class="font-semibold text-ink">{{ opt.label }}</span>
            <span
              class="flex size-4 shrink-0 items-center justify-center rounded-full border"
              :class="riskProfile.rebalanceFrequency === opt.value ? 'border-sage bg-sage' : 'border-hairline'"
            >
              <span
                v-if="riskProfile.rebalanceFrequency === opt.value"
                class="size-2 rounded-full bg-white"
              />
            </span>
          </span>
          <span class="mt-0.5 block text-sm text-soft">{{ opt.summary }}</span>
          <span class="mt-1.5 block text-xs leading-relaxed text-faint">{{ opt.detail }}</span>
          <span class="mt-1.5 block text-xs font-medium text-sage-deep">{{ opt.forWho }}</span>
        </span>
      </button>
    </div>
  </EfCard>
</template>
