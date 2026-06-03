<script setup lang="ts">
// One investor's holdings, with weights. Three actions, stated plainly: copy the
// full lineup, cherry-pick individual names, or use it to inspire your own
// research. Copying drops the tickers into the roster and runs player-analysis on
// them like any other draft.
const route = useRoute()
const { get } = useHallOfFame()
const roster = useRosterStore()

const investor = computed(() => get(String(route.params.slug)))

// Largest holding, so the weight bars scale relative to the top position.
const maxWeight = computed(() => Math.max(0.01, ...(investor.value?.holdings.map(h => h.weight) ?? [0.01])))

const picked = ref<Set<string>>(new Set())

const togglePick = (ticker: string) => {
  const next = new Set(picked.value)
  if (next.has(ticker)) next.delete(ticker)
  else next.add(ticker)
  picked.value = next
}

const copyFullLineup = () => {
  const inv = investor.value
  if (!inv) return
  roster.addMany(inv.holdings.map(h => ({ ticker: h.ticker, name: h.name })))
  navigateTo('/build')
}

const addCherryPicked = () => {
  const inv = investor.value
  if (!inv) return
  const chosen = inv.holdings.filter(h => picked.value.has(h.ticker))
  if (!chosen.length) return
  roster.addMany(chosen.map(h => ({ ticker: h.ticker, name: h.name })))
  navigateTo('/build')
}
</script>

<template>
  <div
    v-if="investor"
    class="px-8 py-8"
  >
    <NuxtLink
      to="/hall-of-fame"
      class="mb-4 inline-flex items-center gap-1.5 text-sm text-soft hover:text-ink"
    >
      <span class="i-lucide-chevron-left size-4" />
      Hall of Fame
    </NuxtLink>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
      <!-- Holdings -->
      <div>
        <header class="mb-5">
          <h1 class="font-display text-3xl font-medium text-ink">
            {{ investor.name }}
          </h1>
          <p class="text-soft">
            {{ investor.firm }}, {{ money(investor.equityAum) }} equity portfolio
          </p>
          <p class="mt-2 max-w-xl text-sm leading-relaxed text-soft">
            {{ investor.blurb }}
          </p>
        </header>

        <EfCard padded>
          <div class="mb-3 flex items-center justify-between">
            <h2 class="font-display text-lg font-medium text-ink">
              Top holdings
            </h2>
            <span class="text-xs text-faint">{{ picked.size }} selected</span>
          </div>
          <ul class="space-y-2.5">
            <li
              v-for="h in investor.holdings"
              :key="h.ticker"
            >
              <button
                type="button"
                class="flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors"
                :class="picked.has(h.ticker) ? 'border-sage bg-sage-soft/60' : 'border-hairline hover:border-sage/50'"
                @click="togglePick(h.ticker)"
              >
                <span
                  class="flex size-5 shrink-0 items-center justify-center rounded border"
                  :class="picked.has(h.ticker) ? 'border-sage bg-sage text-white' : 'border-hairline'"
                >
                  <span
                    v-if="picked.has(h.ticker)"
                    class="i-lucide-check size-3.5"
                  />
                </span>
                <span class="w-16 font-medium text-ink">{{ h.ticker }}</span>
                <span class="min-w-0 flex-1 truncate text-sm text-soft">{{ h.name }}</span>
                <span class="w-28 shrink-0">
                  <span class="flex items-center justify-end gap-2">
                    <span class="hidden h-1.5 w-14 overflow-hidden rounded-full bg-card-2 sm:block">
                      <span
                        class="block h-full rounded-full bg-sage"
                        :style="{ width: `${(h.weight / maxWeight) * 100}%` }"
                      />
                    </span>
                    <span class="w-12 text-right text-sm font-medium text-ink">{{ pct1(h.weight) }}</span>
                  </span>
                </span>
              </button>
            </li>
          </ul>
        </EfCard>
      </div>

      <!-- Actions -->
      <aside class="space-y-4">
        <EfCard padded>
          <h3 class="font-display text-lg font-medium text-ink">
            Add to your team
          </h3>
          <p class="mt-1 text-sm text-soft">
            Bring these names onto your court. Darwin scores and sizes them like any
            other draft, bounded by your limit.
          </p>

          <button
            type="button"
            class="mt-4 w-full rounded-xl bg-sage py-2.5 text-[15px] font-medium text-white transition-colors hover:bg-sage-deep"
            @click="copyFullLineup"
          >
            Copy full lineup
          </button>
          <button
            type="button"
            :disabled="!picked.size"
            class="mt-2 w-full rounded-xl border border-hairline py-2.5 text-[15px] font-medium text-ink transition-colors hover:bg-card-2 disabled:opacity-40"
            @click="addCherryPicked"
          >
            Cherry-pick {{ picked.size ? `(${picked.size})` : '' }}
          </button>
        </EfCard>

        <div class="rounded-xl bg-card-2 p-4 text-xs leading-relaxed text-faint">
          13F filings are delayed up to 45 days, so this is not what they hold right
          now. Use it to learn and to inspire your own research, not to follow.
        </div>
      </aside>
    </div>
  </div>

  <div
    v-else
    class="px-8 py-16 text-center text-soft"
  >
    <p>That investor is not in the Hall of Fame.</p>
    <UButton
      to="/hall-of-fame"
      class="mt-4"
      color="primary"
    >
      Back to Hall of Fame
    </UButton>
  </div>
</template>
