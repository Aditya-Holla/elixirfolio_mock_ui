<script setup lang="ts">
const props = withDefaults(defineProps<{
  players: Array<Record<string, unknown>>
  excludedPlayers?: string[]
  onExcludePlayers?: (tickers: string[]) => void
  onIncludePlayers?: (tickers: string[]) => void
}>(), {
  excludedPlayers: () => [],
  onExcludePlayers: undefined,
  onIncludePlayers: undefined,
})

const {
  ROW_H,
  HEADER_H,
  hasInteraction,
  excludedSet,
  clusters,
  maxClusterSize,
  sliderTrackHeight,
  topN,
  sliderModelValue,
  overrideTickers,
  includedCount,
  avgMvp,
  railHeight,
  applyTopN,
  togglePlayer,
} = useDraftBoardView(
  computed(() => props.players),
  computed(() => props.excludedPlayers ?? []),
  {
    onExcludePlayers: tickers => props.onExcludePlayers?.(tickers),
    onIncludePlayers: tickers => props.onIncludePlayers?.(tickers),
  },
)
</script>

<template>
  <div>
    <div class="flex gap-3">
      <!-- Vertical slider: min=1 at top (fewest), max at bottom (all included) -->
      <div
        v-if="maxClusterSize > 1"
        class="flex shrink-0 items-start justify-center"
        :style="{ height: `${railHeight}px`, paddingTop: `${HEADER_H + ROW_H}px` }"
      >
        <USlider
          v-model="sliderModelValue"
          orientation="vertical"
          inverted
          :min="1"
          :max="maxClusterSize"
          :step="1"
          tooltip
          :disabled="!hasInteraction"
          :style="{ height: `${sliderTrackHeight}px` }"
        />
      </div>

      <!-- Cluster grid -->
      <div class="relative min-w-0 flex-1 overflow-x-auto">
        <div
          class="grid gap-2"
          :style="{ gridTemplateColumns: `repeat(${Math.max(1, clusters.length)}, minmax(100px, 1fr))` }"
        >
          <div
            v-for="cluster in clusters"
            :key="cluster.label"
            class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
          >
            <div
              class="flex items-center justify-between px-2"
              :class="cluster.tintClass"
              :style="{ height: `${HEADER_H}px` }"
            >
              <div class="flex min-w-0 items-center gap-1.5">
                <span :class="[cluster.dotClass, 'inline-block h-2 w-2 shrink-0 rounded-full']" />
                <span class="truncate text-xs font-semibold text-gray-700 dark:text-gray-200">
                  {{ cluster.name }}
                </span>
              </div>
              <span class="ml-1 shrink-0 text-[10px] tabular-nums text-gray-500 dark:text-gray-400">
                {{ Math.min(topN, cluster.players.length) }}/{{ cluster.players.length }}
              </span>
            </div>

            <button
              v-for="p in cluster.players"
              :key="p.ticker"
              :title="excludedSet.has(p.ticker)
                ? `Restore ${p.fullName || p.ticker}`
                : `${p.fullName || p.ticker} — click to exclude`"
              :disabled="!hasInteraction"
              class="flex w-full items-center justify-between border-t border-gray-100 px-2 text-left text-xs transition-colors dark:border-gray-700/60"
              :class="[
                excludedSet.has(p.ticker)
                  ? 'bg-gray-50 opacity-50 dark:bg-gray-800/50'
                  : p.is_foundation
                    ? 'bg-blue-50/50 hover:bg-blue-50 dark:bg-blue-950/20 dark:hover:bg-blue-950/40'
                    : 'bg-white hover:bg-gray-50 dark:bg-gray-900 dark:hover:bg-gray-800',
                hasInteraction ? 'cursor-pointer' : 'cursor-default',
              ]"
              :style="{ height: `${ROW_H}px` }"
              @click="togglePlayer(p.ticker)"
            >
              <span
                class="flex min-w-0 items-center gap-1 tracking-wide"
                :class="excludedSet.has(p.ticker) ? 'text-gray-400 line-through dark:text-gray-600' : 'text-gray-800 dark:text-gray-100'"
              >
                <span class="truncate">{{ p.ticker }}</span>
                <UIcon
                  v-if="p.is_foundation"
                  name="i-lucide-star"
                  class="h-2.5 w-2.5 shrink-0 fill-current text-amber-400"
                />
              </span>
              <span class="ml-1 flex shrink-0 items-center gap-1">
                <span class="tabular-nums text-[10px] text-gray-400">
                  {{ p.mvp_score > 0 ? Math.round(p.mvp_score) : '' }}
                </span>
                <span
                  v-if="overrideTickers.includes(p.ticker)"
                  class="inline-block h-1.5 w-1.5 shrink-0 rounded-full bg-orange-400"
                  title="Manual override — differs from slider"
                />
              </span>
            </button>
          </div>
        </div>

        <div
          v-if="topN >= 1 && topN < maxClusterSize"
          class="pointer-events-none absolute left-0 right-0 border-t-2 border-dashed border-primary/50"
          :style="{ top: `${HEADER_H + topN * ROW_H}px` }"
        />
      </div>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
      <UBadge
        color="neutral"
        variant="subtle"
      >
        Top N:
        <span class="ml-1 font-bold tabular-nums text-primary">{{ topN }}</span>
      </UBadge>
      <UBadge variant="outline">
        <span class="tabular-nums">{{ includedCount }} / {{ props.players.length }}</span>
        &nbsp;selected
      </UBadge>
      <UBadge
        color="neutral"
        variant="subtle"
      >
        Avg MVP
        <span class="ml-1 tabular-nums">{{ avgMvp.toFixed(2) }}</span>
      </UBadge>
      <UButton
        v-if="overrideTickers.length > 0"
        size="xs"
        variant="ghost"
        color="warning"
        icon="i-lucide-rotate-ccw"
        :label="`Reset · ${overrideTickers.length} override${overrideTickers.length > 1 ? 's' : ''}`"
        @click="applyTopN(topN)"
      />
      <span class="ml-auto hidden text-gray-400 sm:block">
        Drag slider to cut the include/exclude line. Click a player to override.
      </span>
    </div>
  </div>
</template>
