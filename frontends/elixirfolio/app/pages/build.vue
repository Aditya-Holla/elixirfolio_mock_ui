<script setup lang="ts">
// Build your team. From the candidates you drafted, decide who actually earns a
// spot. A methodical process: read each player's stats, see where they sit on the
// court, watch the backtest and team balance respond as you add or cut, then lock
// the team in. Drafting new candidates happens on the Draft screen.
const roster = useRosterStore()
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-3xl font-bold text-ink">
          Build your team
        </h1>
        <p class="mt-1.5 max-w-2xl text-soft">
          Decide who earns a spot. Add candidates to your team and watch the backtest
          and balance respond. Take your time: this is the team Darwin will coach.
        </p>
      </div>
      <UButton
        v-if="!roster.hasPlayers"
        to="/draft"
        color="primary"
      >
        Draft players first
      </UButton>
    </header>

    <!-- No candidates yet -->
    <EfCard
      v-if="!roster.hasPlayers"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-clipboard-list size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl font-bold text-ink">
          No candidates drafted yet
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Head to the Draft screen and scout some players from any source. Then come
          back here to pick who makes the team.
        </p>
        <UButton
          to="/draft"
          color="primary"
          size="lg"
          class="mt-5"
        >
          Go to the Draft
        </UButton>
      </div>
    </EfCard>

    <div
      v-else
      class="grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1fr)_400px]"
    >
      <!-- Main column -->
      <div class="space-y-5">
        <PlayerAnalysisCard class="ef-reveal ef-reveal-1" />
        <PlayerCourt
          dim-mode="offTeam"
          class="ef-reveal ef-reveal-2"
        />
        <BacktestPanel
          v-if="roster.hasTeam"
          class="ef-reveal ef-reveal-3"
        />
      </div>

      <!-- Right rail -->
      <aside class="space-y-5">
        <!-- Team selection toolbar -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-1"
        >
          <div class="flex items-center justify-between">
            <div>
              <h3 class="font-display text-lg font-bold text-ink">
                Choose your team
              </h3>
              <p class="ef-label mt-0.5">
                {{ roster.includedPlayers.length }} of {{ roster.tickers.length }} on the team
              </p>
            </div>
            <div class="flex gap-2">
              <button
                type="button"
                class="rounded-lg border border-hairline px-2.5 py-1.5 text-xs text-ink hover:bg-card-2"
                @click="roster.addAllToTeam()"
              >
                Add all
              </button>
              <button
                type="button"
                class="rounded-lg border border-hairline px-2.5 py-1.5 text-xs text-ink hover:bg-card-2"
                @click="roster.clearTeam()"
              >
                Clear
              </button>
            </div>
          </div>
        </EfCard>

        <RosterRail class="ef-reveal ef-reveal-2" />
        <TeamBalance
          v-if="roster.hasTeam"
          class="ef-reveal ef-reveal-3"
        />
        <LockInCard class="ef-reveal ef-reveal-4" />
      </aside>
    </div>
  </div>
</template>
