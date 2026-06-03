<script setup lang="ts">
// The handoff. Hands the included roster to Darwin, which sizes the team and
// manages the risk. Coaching and the Portfolio sit behind an active subscription.
const roster = useRosterStore()
const portfolio = usePortfolioStore()
const subscription = useSubscriptionStore()

const canCoach = computed(() => roster.includedPlayers.length > 0)
const coaching = computed(() => portfolio.coaching)

const onCoach = async () => {
  if (!canCoach.value) return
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
    <h3 class="font-display text-lg font-medium text-white">
      Hand it to Darwin
    </h3>
    <p class="mt-1.5 text-sm leading-relaxed text-white/70">
      You drafted the team. Darwin sizes each player, manages the risk, and keeps
      the whole thing inside the drop you can live with.
    </p>

    <button
      type="button"
      :disabled="!canCoach || coaching"
      class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-sage py-3 text-[15px] font-medium text-white transition-colors hover:bg-sage-deep disabled:cursor-not-allowed disabled:opacity-40"
      @click="onCoach"
    >
      <span
        v-if="coaching"
        class="i-lucide-loader-circle size-4 animate-spin"
      />
      {{ coaching ? 'Coaching your team' : subscription.active ? 'Coach my team' : 'Subscribe to coach my team' }}
    </button>

    <p
      v-if="!canCoach"
      class="mt-2 text-center text-xs text-white/50"
    >
      Add at least one player to your team first.
    </p>
    <p
      v-else-if="!subscription.active"
      class="mt-2 text-center text-xs text-white/50"
    >
      Coaching and your Portfolio are part of the 14.99 per month plan.
    </p>
  </EfCard>
</template>
