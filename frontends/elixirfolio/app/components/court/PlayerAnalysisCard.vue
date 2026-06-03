<script setup lang="ts">
// The selected player's analysis. Leads with plain stats; the finance jargon
// lives behind an Advanced toggle, collapsed by default. The primary action
// drops or adds the player from the team (benches, never deletes).
const roster = useRosterStore()

const player = computed(() => roster.selectedPlayer)
const meta = computed(() => (player.value ? clusterMeta(player.value.cluster_label) : null))
const quadrant = computed(() =>
  player.value
    ? courtQuadrant(player.value.defensive_contribution, player.value.offensive_contribution)
    : null,
)

const showAdvanced = ref(false)

const plainStats = computed(() => {
  const p = player.value
  if (!p) return []
  return [
    { label: 'Offensive', value: pct(p.offensive_contribution), hint: 'adds to returns' },
    { label: 'Defensive', value: pct(p.defensive_contribution), hint: 'cushions losses' },
    { label: 'How far it falls', value: pct1(p.max_drawdown), hint: 'worst drop, historically' },
    { label: 'Coverage', value: pct(p.confidence), hint: 'price history behind the score' },
  ]
})

const advancedStats = computed(() => {
  const p = player.value
  if (!p) return []
  return [
    { label: 'CAGR', value: pct1(p.cagr) },
    { label: 'Annualized volatility', value: pct1(p.annualized_volatility) },
    { label: 'Sharpe', value: dec2(p.sharpe_ratio) },
    { label: 'MAR', value: dec2(p.mar_ratio) },
  ]
})
</script>

<template>
  <EfCard
    v-if="player"
    padded
  >
    <div class="flex items-start justify-between gap-4">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span
            class="size-3 rounded-full"
            :style="{ backgroundColor: meta?.color }"
          />
          <h3 class="ef-num text-2xl font-bold text-ink">
            {{ player.ticker }}
          </h3>
          <RoleBadge :player="player" />
          <span
            v-if="player.partial_history"
            class="rounded-full bg-[#f6efe0] px-2 py-0.5 text-xs text-gold"
          >
            Thinner history
          </span>
        </div>
        <p class="mt-1 truncate text-sm text-soft">
          {{ player.fullName || player.player || player.ticker }}
        </p>
        <p class="mt-1 text-xs text-faint">
          {{ useAssetRole().role(player).label }}, {{ meta?.name }} cluster, sits in {{ quadrant }}
        </p>
      </div>

      <div class="shrink-0 text-right">
        <div
          class="flex size-16 flex-col items-center justify-center rounded-2xl"
          :class="mvpTierClasses(player.mvp_score)"
        >
          <span class="font-display text-2xl font-semibold leading-none">{{ Math.round(player.mvp_score) }}</span>
        </div>
        <p class="mt-1 text-[11px] uppercase tracking-wide text-faint">
          MVP
        </p>
      </div>
    </div>

    <!-- Plain stats lead -->
    <div class="mt-5 grid grid-cols-2 gap-3">
      <div
        v-for="stat in plainStats"
        :key="stat.label"
        class="rounded-xl bg-card-2 p-3"
      >
        <p class="text-xs text-faint">
          {{ stat.label }}
        </p>
        <p class="mt-0.5 font-display text-lg text-ink">
          {{ stat.value }}
        </p>
        <p class="text-[11px] text-faint">
          {{ stat.hint }}
        </p>
      </div>
    </div>

    <!-- Advanced (jargon) behind a toggle, collapsed by default -->
    <button
      type="button"
      class="mt-4 flex items-center gap-1.5 text-sm text-sage-deep hover:text-sage"
      @click="showAdvanced = !showAdvanced"
    >
      <span
        class="size-4"
        :class="showAdvanced ? 'i-lucide-chevron-down' : 'i-lucide-chevron-right'"
      />
      Advanced
    </button>
    <div
      v-if="showAdvanced"
      class="mt-3 grid grid-cols-2 gap-3"
    >
      <div
        v-for="stat in advancedStats"
        :key="stat.label"
        class="flex items-center justify-between rounded-lg border border-hairline px-3 py-2"
      >
        <span class="text-xs text-soft">{{ stat.label }}</span>
        <span class="font-medium text-ink">{{ stat.value }}</span>
      </div>
    </div>

    <!-- Primary action: bench or add back -->
    <button
      type="button"
      class="mt-5 w-full rounded-xl py-3 text-[15px] font-medium transition-colors"
      :class="roster.isExcluded(player.ticker)
        ? 'bg-sage text-white hover:bg-sage-deep'
        : 'border border-hairline bg-card text-ink hover:bg-card-2'"
      @click="roster.toggleExcluded(player.ticker)"
    >
      {{ roster.isExcluded(player.ticker) ? 'Add back to team' : 'Drop from team' }}
    </button>
    <p
      v-if="roster.isExcluded(player.ticker)"
      class="mt-2 text-center text-xs text-faint"
    >
      Benched, not deleted. It stays on the court, dimmed, and can earn its spot back.
    </p>
  </EfCard>

  <EfCard
    v-else
    padded
  >
    <div class="flex flex-col items-center justify-center py-10 text-center">
      <span class="i-lucide-mouse-pointer-click size-7 text-faint" />
      <p class="mt-3 font-display text-lg text-ink">
        Pick a player to read its analysis
      </p>
      <p class="mt-1 max-w-xs text-sm text-soft">
        Click any bubble on the court to see how it scores and decide if it earns a spot.
      </p>
    </div>
  </EfCard>
</template>
