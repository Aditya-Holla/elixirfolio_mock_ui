<script setup lang="ts">
// The full log of Darwin's decisions, in plain English. Where the optimization
// result does not yet expose a per-rebalance decision log, entries are derived
// from the latest output and clearly labelled.
const portfolio = usePortfolioStore()
const model = computed(() => portfolio.model)
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-medium text-ink">
        Coach activity
      </h1>
      <p class="mt-1.5 max-w-xl text-soft">
        Every move the coach made, and why. Darwin forecasts risk and reacts to it,
        like a thermostat, rather than predicting which way the market turns.
      </p>
    </header>

    <EfCard
      v-if="!model"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-activity size-7 text-faint" />
        <p class="mt-3 font-display text-lg text-ink">
          No activity yet
        </p>
        <p class="mt-1 max-w-sm text-soft">
          Once you hand a team to Darwin, every decision it makes shows up here.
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

    <EfCard
      v-else
      padded
      class="ef-reveal max-w-2xl"
    >
      <div
        v-if="model.derived"
        class="mb-4 rounded-lg bg-card-2 px-3 py-2 text-xs text-faint"
      >
        These entries are derived from your latest optimization to show the coach's
        reasoning. A live account streams each rebalance as it happens.
      </div>
      <CoachActivityList :entries="model.activity" />

      <p class="mt-6 border-t border-hairline pt-4 text-sm leading-relaxed text-soft">
        One honest note on the tradeoff: protecting your downside means Darwin can lag
        a sharp, V-shaped recovery. That is the price of not riding a drop all the way
        down. Over a full cycle, staying inside your limit is what keeps you invested
        to collect the compounding.
      </p>
    </EfCard>
  </div>
</template>
