<script setup lang="ts">
// The Inspo board: your scouting list across categories. Unlike the court (which
// is only offense vs defense), this groups ideas by the themes investors
// actually shop by. Tap any asset to draft it onto the team.
const roster = useRosterStore()
const themes = useThemes()

const expanded = ref<string | null>(themes.list()[0]?.key ?? null)
const toggle = (key: string) => {
  expanded.value = expanded.value === key ? null : key
}

const isOn = (ticker: string) => roster.tickers.some(t => t.ticker === ticker.toUpperCase())
</script>

<template>
  <EfCard padded>
    <div class="flex items-center justify-between">
      <h3 class="font-display text-lg font-bold text-ink">
        Inspo board
      </h3>
      <span class="ef-label">Scout by category</span>
    </div>
    <p class="mt-1 text-sm text-soft">
      Ideas across themes. Tap to draft.
    </p>

    <div class="mt-3 space-y-1.5">
      <div
        v-for="t in themes.list()"
        :key="t.key"
        class="overflow-hidden rounded-xl border border-hairline"
      >
        <button
          type="button"
          class="flex w-full items-center gap-2.5 px-3 py-2.5 text-left transition-colors hover:bg-card-2"
          @click="toggle(t.key)"
        >
          <span
            class="flex size-7 shrink-0 items-center justify-center rounded-lg"
            :style="{ backgroundColor: `${t.accent}1a`, color: t.accent }"
          >
            <span :class="[t.icon, 'size-4']" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-medium text-ink">{{ t.name }}</span>
            <span class="block truncate text-xs text-faint">{{ t.assets.length }} ideas</span>
          </span>
          <span
            class="size-4 shrink-0 text-faint"
            :class="expanded === t.key ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
          />
        </button>

        <div
          v-if="expanded === t.key"
          class="border-t border-hairline px-3 py-2.5"
        >
          <p class="mb-2 text-xs leading-relaxed text-soft">
            {{ t.blurb }}
          </p>
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="a in t.assets"
              :key="a.ticker"
              type="button"
              :disabled="isOn(a.ticker)"
              class="ef-num flex items-center gap-1 rounded-lg border px-2 py-1 text-xs transition-colors"
              :class="isOn(a.ticker)
                ? 'border-sage/40 bg-sage-soft text-sage-deep'
                : 'border-hairline text-ink hover:border-sage hover:bg-sage-soft'"
              :title="a.name"
              @click="roster.addTicker(a.ticker, a.name)"
            >
              <span
                class="size-3"
                :class="isOn(a.ticker) ? 'i-lucide-check' : 'i-lucide-plus'"
              />
              {{ a.ticker }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </EfCard>
</template>
