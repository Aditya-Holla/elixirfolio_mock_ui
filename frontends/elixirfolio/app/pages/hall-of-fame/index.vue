<script setup lang="ts">
// Famous investors, sourced from public 13F filings. Study what the greats own,
// then copy a lineup or cherry-pick names into your own roster.
const { list } = useHallOfFame()
const investors = list()
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-medium text-ink">
        Hall of Fame
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        What the greats actually own, from their public filings. Use it to learn.
        Copy a whole lineup, cherry-pick a few names, or just let it sharpen your own research.
      </p>
    </header>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
      <NuxtLink
        v-for="(inv, i) in investors"
        :key="inv.slug"
        :to="`/hall-of-fame/${inv.slug}`"
        class="ef-reveal block"
        :class="`ef-reveal-${Math.min(i + 1, 4)}`"
      >
        <EfCard
          padded
          class="h-full transition-shadow hover:shadow-md"
        >
          <div class="flex items-start justify-between">
            <div>
              <h2 class="font-display text-xl font-medium text-ink">
                {{ inv.name }}
              </h2>
              <p class="text-sm text-soft">
                {{ inv.firm }}
              </p>
            </div>
            <span class="i-lucide-trophy size-5 text-gold" />
          </div>
          <p class="mt-3 text-sm leading-relaxed text-soft">
            {{ inv.blurb }}
          </p>
          <div class="mt-4 flex items-center gap-5 border-t border-hairline pt-3 text-sm">
            <div>
              <p class="font-display text-lg text-ink">
                {{ inv.holdings.length }}
              </p>
              <p class="text-xs text-faint">
                top holdings
              </p>
            </div>
            <div>
              <p class="font-display text-lg text-ink">
                {{ money(inv.equityAum, 0) }}
              </p>
              <p class="text-xs text-faint">
                equity portfolio
              </p>
            </div>
          </div>
        </EfCard>
      </NuxtLink>
    </div>

    <p class="mt-6 text-xs leading-relaxed text-faint">
      13F filings are reported with a delay of up to 45 days, so these are not live
      positions. Use them to learn, not to follow. Figures are approximate.
    </p>
  </div>
</template>
