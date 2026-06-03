<script setup lang="ts">
// The player detail (asset) page. Reached by clicking a holding on the Roster.
// Left: identity, coach rating, your position. Right: price chart, the stat
// sheet, and Coach Darwin's scouting note.
const route = useRoute()
const roster = useRosterStore()

const ticker = computed(() => String(route.params.ticker || '').toUpperCase())
const detail = computed(() => useAssetDetail().build(ticker.value))

const timeframes = [
  { key: '1D', n: 2 },
  { key: '1W', n: 6 },
  { key: '1M', n: 22 },
  { key: '3M', n: 63 },
  { key: '1Y', n: 252 },
  { key: 'ALL', n: 252 },
]
const timeframe = ref('3M')
const series = computed(() => {
  const all = detail.value?.series ?? []
  const n = timeframes.find(t => t.key === timeframe.value)?.n ?? 63
  return all.slice(Math.max(0, all.length - n))
})

const benchOrStart = () => {
  if (detail.value) roster.toggleTeam(detail.value.player.ticker)
}
</script>

<template>
  <div
    v-if="detail"
    class="grid grid-cols-1 lg:grid-cols-[360px_minmax(0,1fr)]"
  >
    <!-- Left: identity + position -->
    <div class="border-l-4 border-sage px-8 py-8">
      <NuxtLink
        to="/portfolio"
        class="ef-label inline-flex items-center gap-1 text-soft hover:text-ink"
      >
        <span class="i-lucide-arrow-left size-3.5" />
        Back to roster
      </NuxtLink>

      <div class="mt-4 flex items-center gap-3">
        <h1 class="ef-num text-5xl font-bold tracking-tight text-ink">
          {{ detail.player.ticker }}
        </h1>
        <span class="rounded-md bg-sage px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-white">
          {{ detail.roleLabel }}
        </span>
      </div>
      <p class="mt-1 text-soft">
        {{ detail.player.fullName }}
      </p>

      <div class="mt-5 flex items-end gap-2">
        <span class="ef-num text-4xl font-bold text-ink">{{ money(detail.price, 2) }}</span>
        <span
          class="ef-num mb-1 text-sm font-medium"
          :class="detail.dayChangePct >= 0 ? 'text-gain' : 'text-loss'"
        >
          {{ detail.dayChangePct >= 0 ? '▲' : '▼' }} {{ pct1(detail.dayChangePct) }}<br>
          {{ detail.dayChangeDollar >= 0 ? '+' : '' }}{{ money(detail.dayChangeDollar, 2) }} today
        </span>
      </div>

      <!-- Coach rating -->
      <div class="mt-6 rounded-2xl border border-hairline p-4">
        <div class="flex items-center justify-between">
          <span class="ef-label">Coach rating</span>
          <span class="text-sage-deep">
            <span
              v-for="i in 5"
              :key="i"
              :class="i <= detail.stars ? 'i-lucide-star' : 'i-lucide-star'"
              class="inline-block size-3.5"
              :style="{ opacity: i <= detail.stars ? 1 : 0.25 }"
            />
          </span>
        </div>
        <div class="mt-1 flex items-end justify-between">
          <span class="font-display text-4xl font-bold text-sage-deep">{{ detail.rating }}</span>
          <span class="text-xs text-faint">Rank {{ detail.rank }} of {{ detail.rankOf }} {{ detail.roleLabel }}s</span>
        </div>
      </div>

      <!-- Your position -->
      <div class="mt-6 grid grid-cols-2 gap-x-6 gap-y-5 border-t border-hairline pt-5">
        <div>
          <p class="ef-label">
            In lineup since
          </p>
          <p class="ef-num mt-0.5 font-semibold text-ink">
            {{ detail.inLineupSince }}
          </p>
          <p class="text-xs text-faint">
            {{ detail.daysOnRoster }} days on roster
          </p>
        </div>
        <div>
          <p class="ef-label">
            Avg cost basis
          </p>
          <p class="ef-num mt-0.5 font-semibold text-ink">
            {{ money(detail.avgCostBasis, 2) }}
          </p>
          <p class="text-xs text-faint">
            {{ detail.shares }} shares
          </p>
        </div>
        <div>
          <p class="ef-label">
            Current value
          </p>
          <p class="ef-num mt-0.5 font-semibold text-ink">
            {{ money(detail.currentValue) }}
          </p>
          <p class="text-xs text-faint">
            {{ detail.pctOfTeam > 0 ? `${pct1(detail.pctOfTeam)} of team` : 'on the bench' }}
          </p>
        </div>
        <div>
          <p class="ef-label">
            Lifetime return
          </p>
          <p
            class="ef-num mt-0.5 font-semibold"
            :class="detail.lifetimeReturn >= 0 ? 'text-gain' : 'text-loss'"
          >
            {{ detail.lifetimeReturn >= 0 ? '+' : '' }}{{ pct1(detail.lifetimeReturn) }}
          </p>
          <p class="text-xs text-faint">
            {{ detail.lifetimeGain >= 0 ? '+' : '' }}{{ money(detail.lifetimeGain) }}
          </p>
        </div>
      </div>

      <!-- Actions -->
      <div class="mt-6 flex gap-2">
        <UButton
          to="/settings"
          color="neutral"
          variant="outline"
          class="flex-1 justify-center"
        >
          Trade
        </UButton>
        <UButton
          color="neutral"
          variant="outline"
          class="flex-1 justify-center"
          @click="benchOrStart"
        >
          {{ detail.onTeam ? 'Bench' : 'Start' }}
        </UButton>
        <UButton
          to="/settings"
          color="primary"
          class="flex-1 justify-center"
        >
          Add more
        </UButton>
      </div>
    </div>

    <!-- Right: chart + stat sheet + scouting note -->
    <div class="space-y-6 px-8 py-8">
      <EfCard padded>
        <div class="mb-3 flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-ink">
            Price · {{ timeframe === 'ALL' ? 'all time' : timeframe === '3M' ? '3 months' : timeframe }}
          </h2>
          <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
            <button
              v-for="tf in timeframes"
              :key="tf.key"
              type="button"
              class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
              :class="timeframe === tf.key ? 'bg-sage text-white' : 'text-soft hover:text-ink'"
              @click="timeframe = tf.key"
            >
              {{ tf.key }}
            </button>
          </div>
        </div>
        <PerformanceChart :series="series" />
      </EfCard>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Stat sheet -->
        <EfCard padded>
          <div class="mb-3 flex items-center gap-2">
            <h2 class="font-display text-lg font-bold text-ink">
              Stat sheet
            </h2>
            <span class="ef-label rounded bg-sage-soft px-1.5 py-0.5 text-sage-deep">Fundamentals</span>
          </div>
          <dl class="divide-y divide-hairline text-sm">
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                Market cap
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ detail.fundamentals.marketCap }}
              </dd>
            </div>
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                P/E ratio
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ detail.fundamentals.pe }}
              </dd>
            </div>
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                Revenue (TTM)
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ detail.fundamentals.revenue }}
              </dd>
            </div>
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                EPS (TTM)
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ money(detail.fundamentals.eps, 2) }}
              </dd>
            </div>
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                Beta
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ detail.fundamentals.beta }}
              </dd>
            </div>
            <div class="flex items-center justify-between py-2.5">
              <dt class="text-soft">
                Next earnings
              </dt>
              <dd class="ef-num font-semibold text-ink">
                {{ detail.fundamentals.nextEarnings }}
              </dd>
            </div>
          </dl>
        </EfCard>

        <!-- Scouting note -->
        <EfCard
          padded
          class="border-sage/30 bg-sage-soft/30"
        >
          <div class="mb-2 flex items-center gap-2">
            <h2 class="font-display text-lg font-bold text-ink">
              From Coach Darwin
            </h2>
            <span class="ef-label rounded bg-sage-soft px-1.5 py-0.5 text-sage-deep">Scouting note</span>
          </div>
          <p class="text-sm leading-relaxed text-soft">
            {{ detail.scoutingNote }}
          </p>
          <div class="mt-4 flex items-center gap-2 border-t border-sage/20 pt-3">
            <span class="flex size-6 items-center justify-center rounded-lg bg-sage text-xs font-bold text-white">D</span>
            <span class="ef-label">Updated 2 hours ago · 5-yr signal active</span>
          </div>
        </EfCard>
      </div>
    </div>
  </div>

  <div
    v-else
    class="px-8 py-16 text-center text-soft"
  >
    <p>That player is not on your roster.</p>
    <UButton
      to="/portfolio"
      color="primary"
      class="mt-4"
    >
      Back to roster
    </UButton>
  </div>
</template>
