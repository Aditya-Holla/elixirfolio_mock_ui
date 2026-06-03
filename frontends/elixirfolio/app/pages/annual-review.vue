<script setup lang="ts">
// Annual review (the annual cuts). Once a year or so, you sit down and re-decide
// who stays. Companies change: a player that earned its spot last year may have
// broken down, and a candidate you have been watching may have grown into one.
// This is your call, not Darwin's. Cut who no longer fits, promote from your pool,
// then hand the refreshed team back to the coach.
//
// Distinct from Darwin's monthly rebalance, which only adjusts weights. This is
// about which assets you hold at all.
const roster = useRosterStore()
const portfolio = usePortfolioStore()

const BENCHMARK = 0.105 // S&P 500 long-run, for the vs-benchmark read

const cut = ref<Set<string>>(new Set())
const promote = ref<Set<string>>(new Set())

const team = computed(() => [...roster.includedPlayers].sort((a, b) => b.cagr - a.cagr))
const candidates = computed(() =>
  roster.players.filter(p => !p.onTeam).sort((a, b) => b.cagr - a.cagr),
)

const toggleCut = (t: string) => {
  const next = new Set(cut.value)
  if (next.has(t)) next.delete(t)
  else next.add(t)
  cut.value = next
}
const togglePromote = (t: string) => {
  const next = new Set(promote.value)
  if (next.has(t)) next.delete(t)
  else next.add(t)
  promote.value = next
}

const netCount = computed(() => team.value.length - cut.value.size + promote.value.size)
const hasChanges = computed(() => cut.value.size > 0 || promote.value.size > 0)

const applying = ref(false)
const applyReview = async () => {
  for (const t of cut.value) if (roster.isOnTeam(t)) roster.toggleTeam(t)
  for (const t of promote.value) roster.addToTeam(t)
  cut.value = new Set()
  promote.value = new Set()
  if (portfolio.coached) {
    applying.value = true
    await portfolio.recoach()
    applying.value = false
  }
  navigateTo('/portfolio')
}

const vsBench = (cagr: number) => cagr - BENCHMARK
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        Annual review
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        Once a year, re-decide who holds a spot. This is your call: cut the players
        that no longer earn it, promote the ones you have been watching. Darwin keeps
        managing risk month to month, but which assets you own is up to you.
      </p>
    </header>

    <EfCard
      v-if="!roster.hasTeam"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-calendar-check size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl font-bold text-ink">
          No team to review yet
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Build a team first. Once you have been running it for a while, come back
          here to review and refresh it.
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

    <template v-else>
      <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Current team: keep or cut -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-1"
        >
          <h2 class="font-display text-lg font-bold text-ink">
            Your team this year
          </h2>
          <p class="mt-0.5 text-sm text-soft">
            How each player has done. Cut the ones that no longer fit.
          </p>
          <ul class="mt-4 space-y-2">
            <li
              v-for="p in team"
              :key="p.ticker"
              class="flex items-center gap-3 rounded-xl border p-3 transition-colors"
              :class="cut.has(p.ticker) ? 'border-loss/40 bg-[#fdf3f1]' : 'border-hairline'"
            >
              <span class="flex min-w-0 flex-1 items-center gap-2">
                <span class="ef-num font-semibold text-ink">{{ p.ticker }}</span>
                <RoleBadge :player="p" />
              </span>
              <span class="text-right">
                <span
                  class="ef-num block text-sm font-semibold"
                  :class="p.cagr >= 0 ? 'text-gain' : 'text-loss'"
                >{{ p.cagr >= 0 ? '+' : '' }}{{ pct1(p.cagr) }}</span>
                <span class="ef-label">{{ vsBench(p.cagr) >= 0 ? '+' : '' }}{{ pct1(vsBench(p.cagr)) }} vs market</span>
              </span>
              <button
                type="button"
                class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors"
                :class="cut.has(p.ticker)
                  ? 'bg-loss text-white'
                  : 'border border-hairline text-ink hover:bg-card-2'"
                @click="toggleCut(p.ticker)"
              >
                {{ cut.has(p.ticker) ? 'Cutting' : 'Cut' }}
              </button>
            </li>
          </ul>
        </EfCard>

        <!-- Promote from pool -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-2"
        >
          <h2 class="font-display text-lg font-bold text-ink">
            Promote from your pool
          </h2>
          <p class="mt-0.5 text-sm text-soft">
            Candidates you have been watching. Promote the ones that have earned it.
          </p>
          <div
            v-if="!candidates.length"
            class="py-8 text-center text-sm text-soft"
          >
            No candidates waiting. Draft a few more to have options at review time.
          </div>
          <ul
            v-else
            class="mt-4 space-y-2"
          >
            <li
              v-for="p in candidates"
              :key="p.ticker"
              class="flex items-center gap-3 rounded-xl border p-3 transition-colors"
              :class="promote.has(p.ticker) ? 'border-sage/40 bg-sage-soft/50' : 'border-hairline'"
            >
              <span class="flex min-w-0 flex-1 items-center gap-2">
                <span class="ef-num font-semibold text-ink">{{ p.ticker }}</span>
                <RoleBadge :player="p" />
              </span>
              <span class="text-right">
                <span
                  class="ef-num block text-sm font-semibold"
                  :class="p.cagr >= 0 ? 'text-gain' : 'text-loss'"
                >{{ p.cagr >= 0 ? '+' : '' }}{{ pct1(p.cagr) }}</span>
                <span class="ef-label">{{ vsBench(p.cagr) >= 0 ? '+' : '' }}{{ pct1(vsBench(p.cagr)) }} vs market</span>
              </span>
              <button
                type="button"
                class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors"
                :class="promote.has(p.ticker)
                  ? 'bg-sage text-white'
                  : 'border border-hairline text-ink hover:bg-card-2'"
                @click="togglePromote(p.ticker)"
              >
                {{ promote.has(p.ticker) ? 'Promoting' : 'Promote' }}
              </button>
            </li>
          </ul>
        </EfCard>
      </div>

      <!-- Apply bar -->
      <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-forest p-5 text-white">
        <p class="text-sm">
          <span class="text-white/60">Net team change:</span>
          <span class="ef-num ml-1 font-medium">{{ cut.size }} cut</span>,
          <span class="ef-num font-medium">{{ promote.size }} promoted</span>
          <span class="text-white/60"> &rarr; new team of </span>
          <span class="ef-num font-medium">{{ netCount }}</span>
        </p>
        <UButton
          color="primary"
          size="lg"
          :loading="applying"
          :disabled="!hasChanges"
          @click="applyReview"
        >
          Apply review and re-coach
        </UButton>
      </div>
    </template>
  </div>
</template>
