<script setup lang="ts">
// The draft search. Typing searches the asset universe; selecting a result adds
// the player to the roster and triggers a player-analysis run so it appears on
// the court with its scores.
const roster = useRosterStore()
const universe = useTickerUniverse()

const query = ref('')
const open = ref(false)
const activeIndex = ref(0)

const results = computed(() => universe.search(query.value))

watch(query, () => {
  activeIndex.value = 0
  open.value = query.value.trim().length > 0
})

const draft = (asset: { ticker: string, name: string }) => {
  roster.addTicker(asset.ticker, asset.name)
  query.value = ''
  open.value = false
}

const onEnter = () => {
  const pick = results.value[activeIndex.value]
  if (pick) draft(pick)
}

const move = (delta: number) => {
  if (!results.value.length) return
  activeIndex.value = (activeIndex.value + delta + results.value.length) % results.value.length
}

const kindLabel: Record<string, string> = {
  stock: 'Stock',
  etf: 'ETF',
  bond: 'Bond',
  commodity: 'Commodity',
}
</script>

<template>
  <div class="relative">
    <div class="flex items-center gap-3 rounded-2xl border border-hairline bg-card px-4 py-3 shadow-sm focus-within:border-sage">
      <span class="i-lucide-search size-5 shrink-0 text-faint" />
      <input
        v-model="query"
        type="text"
        placeholder="Add a player. Search a stock, ETF, bond, or commodity."
        class="w-full bg-transparent text-[15px] text-ink outline-none placeholder:text-faint"
        @focus="open = query.trim().length > 0"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter.prevent="onEnter"
        @keydown.esc="open = false"
      >
      <span
        v-if="roster.analyzing"
        class="flex shrink-0 items-center gap-1.5 text-xs text-soft"
      >
        <span class="i-lucide-loader-circle size-3.5 animate-spin text-sage" />
        Darwin is analyzing
      </span>
    </div>

    <div
      v-if="open && results.length"
      class="absolute z-20 mt-2 w-full overflow-hidden rounded-2xl border border-hairline bg-card shadow-lg"
    >
      <button
        v-for="(asset, i) in results"
        :key="asset.ticker"
        type="button"
        class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors"
        :class="i === activeIndex ? 'bg-sage-soft' : 'hover:bg-card-2'"
        @mouseenter="activeIndex = i"
        @click="draft(asset)"
      >
        <span class="flex min-w-0 items-center gap-3">
          <span
            class="size-2.5 shrink-0 rounded-full"
            :style="{ backgroundColor: clusterColor(asset.cluster) }"
          />
          <span class="min-w-0">
            <span class="font-medium text-ink">{{ asset.ticker }}</span>
            <span class="ml-2 truncate text-sm text-soft">{{ asset.name }}</span>
          </span>
        </span>
        <span class="shrink-0 text-xs text-faint">{{ kindLabel[asset.kind] }}</span>
      </button>
    </div>
  </div>
</template>
