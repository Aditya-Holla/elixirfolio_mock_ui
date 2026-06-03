<script setup lang="ts">
// Coach Darwin's lead monthly rebalance call: a swap proposal (trim a top-heavy
// player, promote a steadier as cover) with a one-line reason. The v0.6 "from
// the coach" card. Reviewing opens the full Rebalance screen.
defineProps<{ call: CoachCall }>()
</script>

<template>
  <EfCard padded>
    <div class="flex items-center gap-2">
      <span class="flex size-7 items-center justify-center rounded-lg bg-sage text-sm font-bold text-white">D</span>
      <span class="ef-label">From the coach</span>
      <span class="ml-auto rounded-full bg-[#fce9e6] px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-loss">Lead call</span>
    </div>

    <h3 class="mt-3 font-display text-base font-bold text-ink">
      {{ call.title }}
    </h3>

    <!-- The swap -->
    <div class="mt-3 flex items-stretch gap-2">
      <div class="flex-1 rounded-xl border border-loss/30 bg-[#fdf3f1] p-3">
        <p class="ef-label text-loss">
          Bench from starting
        </p>
        <p class="ef-num mt-1 font-bold text-ink">
          {{ call.benchTicker }}
        </p>
        <p class="ef-num mt-0.5 text-xs text-soft">
          {{ pct1(call.benchFrom) }} → {{ pct1(call.benchTo) }}
        </p>
      </div>
      <div class="flex items-center">
        <span class="i-lucide-arrow-right size-4 text-faint" />
      </div>
      <div class="flex-1 rounded-xl border border-sage/30 bg-sage-soft/60 p-3">
        <p class="ef-label text-sage-deep">
          Promote to starting
        </p>
        <p class="ef-num mt-1 font-bold text-ink">
          {{ call.promoteTicker }}
        </p>
        <p class="ef-num mt-0.5 text-xs text-soft">
          {{ pct1(call.promoteFrom) }} → {{ pct1(call.promoteTo) }}
        </p>
      </div>
    </div>

    <p class="mt-3 text-sm leading-relaxed text-soft">
      {{ call.reasons[0] }}
    </p>

    <div class="mt-4 flex items-center gap-2">
      <UButton
        to="/coach-activity"
        color="primary"
        class="flex-1 justify-center"
      >
        Review trade
      </UButton>
      <UButton
        to="/coach-activity"
        color="neutral"
        variant="outline"
        class="justify-center"
      >
        Skip
      </UButton>
    </div>
  </EfCard>
</template>
