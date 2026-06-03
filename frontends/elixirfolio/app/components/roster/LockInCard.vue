<script setup lang="ts">
// Lock in your team: the handoff to Darwin. Shows a recap of the strategy you
// built (players, cadence, drawdown limit), then commits it. Locking and the
// Portfolio sit behind an active subscription.
import { REBALANCE_OPTIONS } from '~/stores/riskProfile'

const roster = useRosterStore()
const riskProfile = useRiskProfileStore()
const portfolio = usePortfolioStore()
const subscription = useSubscriptionStore()

const canLock = computed(() => roster.includedPlayers.length > 0)
const locking = computed(() => portfolio.coaching)
const cadenceLabel = computed(() =>
  REBALANCE_OPTIONS.find(o => o.value === riskProfile.rebalanceFrequency)?.label ?? 'Monthly',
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
      Hand the team to Darwin. From here, the coach sizes each player and manages
      the risk inside your limit, on the cadence you chose.
    </p>

    <!-- Strategy recap -->
    <dl class="mt-4 space-y-2 rounded-xl bg-white/5 p-3.5 text-sm">
      <div class="flex items-center justify-between">
        <dt class="text-white/50">
          On the team
        </dt>
        <dd class="ef-num font-medium text-white">
          {{ roster.includedPlayers.length }} players
        </dd>
      </div>
      <div class="flex items-center justify-between">
        <dt class="text-white/50">
          Rebalance
        </dt>
        <dd class="font-medium text-white">
          {{ cadenceLabel }}
        </dd>
      </div>
      <div class="flex items-center justify-between">
        <dt class="text-white/50">
          Drawdown limit
        </dt>
        <dd class="ef-num font-medium text-white">
          -{{ riskProfile.drawdownLimit }}%
        </dd>
      </div>
    </dl>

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
