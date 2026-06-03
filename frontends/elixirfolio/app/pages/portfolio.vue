<script setup lang="ts">
// The Roster dashboard: the home base. Your live team after Darwin has sized it.
// Total value and season record up top, performance over time, the starting
// lineup with weights, the bench you are watching, and the coach's latest call.
const portfolio = usePortfolioStore()
const subscription = useSubscriptionStore()
const roster = useRosterStore()
const { user } = useAuth()

const model = computed(() => portfolio.model)

const teamName = computed(() => {
  const first = user.value?.name?.split(' ')[0]
  return first ? `${first}'s` : 'Your'
})

// YTD per ticker, from each player's history-based CAGR (a proxy for the preview).
const ytdByTicker = computed(() => {
  const m = new Map<string, number>()
  for (const p of roster.players) m.set(p.ticker, p.cagr)
  return m
})

const lineup = computed(() => model.value?.lineup.filter(l => !l.benched) ?? [])
const investedPct = computed(() => Math.round((1 - (model.value?.cashWeight ?? 0)) * 100))

// The bench: candidates you are watching but not currently fielding.
const bench = computed(() => roster.players.filter(p => !p.onTeam))

// Performance timeframe (cosmetic slice of the derived series).
const timeframes = ['1W', '1M', '3M', 'YTD', '1Y', 'ALL']
const timeframe = ref('ALL')
const sliceFor: Record<string, number> = { '1W': 3, '1M': 4, '3M': 6, 'YTD': 10, '1Y': 12, 'ALL': 99 }
const series = computed(() => {
  const s = model.value?.series ?? []
  const n = sliceFor[timeframe.value] ?? 99
  return s.slice(Math.max(0, s.length - n))
})

const recentActivity = computed(() => model.value?.activity.slice(0, 5) ?? [])
</script>

<template>
  <div class="px-8 py-8">
    <!-- Subscription gate -->
    <EfCard
      v-if="!subscription.active"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-lock size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl font-bold text-ink">
          Your team lives here
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Coaching and your live roster come with the flat 14.99 per month plan. The
          same product whether your team is worth 1,000 or 1,000,000.
        </p>
        <UButton
          to="/settings#subscription"
          color="primary"
          size="lg"
          class="mt-5"
        >
          See the plan
        </UButton>
      </div>
    </EfCard>

    <!-- Coaching in progress -->
    <EfCard
      v-else-if="portfolio.coaching"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-16 text-center">
        <span class="i-lucide-loader-circle size-8 animate-spin text-sage" />
        <p class="mt-4 font-display text-lg font-bold text-ink">
          Darwin is coaching your team
        </p>
        <p class="mt-1 text-sm text-soft">
          Sizing each player and setting the risk inside your limit.
        </p>
      </div>
    </EfCard>

    <!-- No team yet -->
    <EfCard
      v-else-if="!model"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-users size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl font-bold text-ink">
          No team on the floor yet
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Head to Build your team: scout players, pick who starts, and lock it in.
          Your live roster shows up here.
        </p>
        <UButton
          to="/build"
          color="primary"
          size="lg"
          class="mt-5"
        >
          {{ roster.hasPlayers ? 'Build your team' : 'Start scouting' }}
        </UButton>
      </div>
    </EfCard>

    <!-- The live roster dashboard -->
    <template v-else>
      <!-- Header -->
      <div class="mb-6 flex flex-wrap items-start justify-between gap-6">
        <div>
          <p class="ef-label">
            Your team
          </p>
          <h1 class="font-display text-4xl font-bold text-ink">
            {{ teamName }} <span class="text-sage-deep">Team</span>
          </h1>
        </div>
        <div class="flex items-center gap-8">
          <div>
            <p class="ef-label">
              Total value
            </p>
            <p class="ef-num text-3xl font-bold text-ink">
              {{ money(model.value) }}
            </p>
            <p class="ef-num text-sm text-gain">
              +{{ money(Math.round(model.value * 0.0178)) }} today (+1.78%)
            </p>
          </div>
          <div>
            <p class="ef-label">
              Season record
            </p>
            <p class="ef-num text-3xl font-bold text-ink">
              {{ model.seasonWins }} <span class="text-faint">-</span> {{ model.seasonLosses }}
            </p>
            <p class="ef-label mt-0.5">
              winning days · losing
            </p>
          </div>
          <div>
            <p class="ef-label">
              Drawdown budget
            </p>
            <p class="ef-num text-3xl font-bold text-gain">
              -{{ model.currentDrawdown }}%
            </p>
            <p class="ef-label mt-0.5">
              of your -{{ model.drawdownLimit }}% limit
            </p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <!-- Main column -->
        <div class="space-y-6">
          <!-- Performance -->
          <EfCard
            padded
            class="ef-reveal ef-reveal-1"
          >
            <div class="mb-3 flex items-center justify-between">
              <h2 class="font-display text-lg font-bold text-ink">
                Performance
              </h2>
              <div class="flex gap-1 rounded-lg border border-hairline bg-card p-1">
                <button
                  v-for="tf in timeframes"
                  :key="tf"
                  type="button"
                  class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                  :class="timeframe === tf ? 'bg-sage text-white' : 'text-soft hover:text-ink'"
                  @click="timeframe = tf"
                >
                  {{ tf }}
                </button>
              </div>
            </div>
            <PerformanceChart :series="series" />
          </EfCard>

          <!-- Starting lineup -->
          <EfCard
            padded
            class="ef-reveal ef-reveal-2"
          >
            <div class="mb-3 flex items-center justify-between">
              <h2 class="font-display text-lg font-bold text-ink">
                Starting lineup
                <span class="ml-1 text-sm font-normal text-faint">{{ lineup.length }} positions · {{ investedPct }}% of cap</span>
              </h2>
              <NuxtLink
                to="/build"
                class="text-sm text-sage-deep hover:text-sage"
              >
                Manage
              </NuxtLink>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
              <NuxtLink
                v-for="entry in lineup"
                :key="entry.ticker"
                :to="`/asset/${entry.ticker}`"
                class="block rounded-xl border border-hairline p-3 transition-shadow hover:border-sage/50 hover:shadow-sm"
              >
                <div class="flex items-center justify-between">
                  <span class="ef-num font-bold text-ink">{{ entry.ticker }}</span>
                  <RoleBadge :player="entry" />
                </div>
                <p class="ef-num mt-1 text-lg font-bold text-ink">
                  {{ money(Math.round(model.value * entry.weight)) }}
                </p>
                <p
                  class="ef-num text-xs"
                  :class="(ytdByTicker.get(entry.ticker) ?? 0) >= 0 ? 'text-gain' : 'text-loss'"
                >
                  {{ (ytdByTicker.get(entry.ticker) ?? 0) >= 0 ? '+' : '' }}{{ pct1(ytdByTicker.get(entry.ticker) ?? 0) }} YTD
                </p>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-card-2">
                  <div
                    class="h-full rounded-full bg-sage"
                    :style="{ width: pct(entry.weight) }"
                  />
                </div>
                <p class="ef-label mt-1">
                  {{ pct1(entry.weight) }} of team
                </p>
              </NuxtLink>
            </div>
          </EfCard>

          <!-- Bench -->
          <EfCard
            padded
            class="ef-reveal ef-reveal-3"
          >
            <div class="mb-3 flex items-center justify-between">
              <h2 class="font-display text-lg font-bold text-ink">
                Bench
                <span class="ml-1 text-sm font-normal text-faint">{{ bench.length }} watching</span>
              </h2>
              <NuxtLink
                to="/build"
                class="text-sm text-sage-deep hover:text-sage"
              >
                View all
              </NuxtLink>
            </div>
            <div
              v-if="!bench.length"
              class="py-4 text-center text-sm text-soft"
            >
              No one benched. Everyone you drafted is in the lineup.
            </div>
            <div
              v-else
              class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6"
            >
              <NuxtLink
                v-for="p in bench"
                :key="p.ticker"
                :to="`/asset/${p.ticker}`"
                class="block rounded-lg border border-hairline px-2.5 py-2 transition-shadow hover:border-sage/50 hover:shadow-sm"
              >
                <span class="ef-num text-sm font-semibold text-ink">{{ p.ticker }}</span>
                <p
                  class="ef-num text-xs"
                  :class="p.cagr >= 0 ? 'text-gain' : 'text-loss'"
                >
                  {{ p.cagr >= 0 ? '+' : '' }}{{ pct1(p.cagr) }}
                </p>
              </NuxtLink>
            </div>
          </EfCard>
        </div>

        <!-- Right rail -->
        <aside class="space-y-5">
          <CoachCallCard
            v-if="model.coachCall"
            :call="model.coachCall"
            class="ef-reveal ef-reveal-2"
          />

          <EfCard
            padded
            class="ef-reveal ef-reveal-3"
          >
            <div class="flex items-center justify-between">
              <h2 class="font-display text-base font-bold text-ink">
                Recent activity
              </h2>
              <NuxtLink
                to="/coach-activity"
                class="text-sm text-sage-deep hover:text-sage"
              >
                See all
              </NuxtLink>
            </div>
            <div class="mt-3">
              <CoachActivityList :entries="recentActivity" />
            </div>
          </EfCard>

          <!-- Annual review entry point (lives here, not in the nav) -->
          <EfCard
            padded
            class="ef-reveal ef-reveal-4"
          >
            <div class="flex items-start gap-3">
              <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sage-soft text-sage-deep">
                <span class="i-lucide-calendar-check size-5" />
              </span>
              <div class="min-w-0">
                <h2 class="font-display text-base font-bold text-ink">
                  Annual review
                </h2>
                <p class="mt-0.5 text-sm leading-relaxed text-soft">
                  Once a year, re-decide who holds a spot: cut the players that no
                  longer earn it, promote the ones you have been watching.
                </p>
                <NuxtLink
                  to="/annual-review"
                  class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-sage-deep hover:text-sage"
                >
                  Start your review
                  <span class="i-lucide-arrow-right size-4" />
                </NuxtLink>
              </div>
            </div>
          </EfCard>
        </aside>
      </div>
    </template>
  </div>
</template>
