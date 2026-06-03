<script setup lang="ts">
// Player stats: the selected player's full read. Leads with a plain-English
// scouting note and the headline stats; the finance jargon lives behind an
// Advanced toggle. The primary action drops or adds the player (benches, never
// deletes).
const roster = useRosterStore()
const universe = useTickerUniverse()

const player = computed(() => roster.selectedPlayer)
const meta = computed(() => (player.value ? clusterMeta(player.value.cluster_label) : null))
const role = computed(() => (player.value ? useAssetRole().role(player.value) : null))
const asset = computed(() => (player.value ? universe.lookup(player.value.ticker) : undefined))
const quadrant = computed(() =>
  player.value
    ? courtQuadrant(player.value.defensive_contribution, player.value.offensive_contribution)
    : null,
)

const KIND_LABEL: Record<string, string> = {
  stock: 'Stock', etf: 'ETF', bond: 'Bond', commodity: 'Commodity',
}
const kindLabel = computed(() => (asset.value ? KIND_LABEL[asset.value.kind] : 'Asset'))

// A plain-English scouting note in Darwin's voice, keyed to the player's role.
const scoutingNote = computed(() => {
  const p = player.value
  if (!p || !role.value) return ''
  const t = p.ticker
  let note: string
  switch (role.value.key) {
    case 'GS':
      note = `Carries the offense. ${t} is here to grow the team, and it earns its keep when the market runs. The trade-off is a sharper fall when things turn, which is why Darwin caps how large it gets.`
      break
    case 'IA':
      note = `An anchor. ${t} holds the line and tends to keep paying while you wait. It will not win the season on its own, but it steadies everything around it.`
      break
    case 'DP':
      note = `Pure cushion. ${t} tends to hold up, sometimes even rise, when your growth names fall. It is the player you are glad to have on a bad day.`
      break
    default:
      note = `A two-way player. ${t} contributes on both ends, offense and defense, which makes it easy to build a team around.`
  }
  if (p.partial_history) {
    note += ' Its score leans on thinner price history, so read it with a little caution.'
  }
  return note
})

const showAdvanced = ref(false)

const plainStats = computed(() => {
  const p = player.value
  if (!p) return []
  return [
    { label: 'Offensive', value: pct(p.offensive_contribution), hint: 'adds to returns' },
    { label: 'Defensive', value: pct(p.defensive_contribution), hint: 'cushions losses' },
    { label: 'Typical year', value: pct1(p.cagr), hint: 'growth a year, historically' },
    { label: 'How far it falls', value: pct1(p.max_drawdown), hint: 'worst drop, historically' },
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
    <p class="ef-label mb-3">
      Player stats
    </p>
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
          <RoleBadge
            :player="player"
            with-label
          />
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
          {{ kindLabel }} · {{ meta?.name }} cluster · sits in {{ quadrant }}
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

    <!-- Scouting note in Darwin's voice -->
    <div class="mt-4 flex gap-2.5 rounded-xl bg-sage-soft/60 p-3.5">
      <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-sage text-xs font-bold text-white">D</span>
      <p class="text-sm leading-relaxed text-soft">
        {{ scoutingNote }}
      </p>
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

    <!-- Primary action: add to / remove from the team -->
    <button
      type="button"
      class="mt-5 w-full rounded-xl py-3 text-[15px] font-medium transition-colors"
      :class="roster.isOnTeam(player.ticker)
        ? 'border border-hairline bg-card text-ink hover:bg-card-2'
        : 'bg-sage text-white hover:bg-sage-deep'"
      @click="roster.toggleTeam(player.ticker)"
    >
      {{ roster.isOnTeam(player.ticker) ? 'Remove from team' : 'Add to team' }}
    </button>
    <p
      class="mt-2 text-center text-xs text-faint"
    >
      {{ roster.isOnTeam(player.ticker)
        ? 'On your team. Remove it to keep it as a candidate you are watching.'
        : 'A candidate in your pool. Add it to field it on your team.' }}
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
