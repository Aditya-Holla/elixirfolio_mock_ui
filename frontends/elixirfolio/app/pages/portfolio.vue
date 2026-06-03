<script setup lang="ts">
// The live team after Darwin has sized it. Value, drawdown budget against the
// user's limit (the proof of fit), coach posture, the sized lineup with benched
// players, and a compact coach activity feed.
const portfolio = usePortfolioStore()
const subscription = useSubscriptionStore()
const roster = useRosterStore()

const model = computed(() => portfolio.model)

// Drawdown budget: how much of the limit the current drawdown is using.
const budgetUsedPct = computed(() => {
  if (!model.value) return 0
  return Math.min(100, (model.value.currentDrawdown / model.value.drawdownLimit) * 100)
})

const recentActivity = computed(() => model.value?.activity.slice(0, 3) ?? [])
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6 flex items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-3xl font-bold text-ink">
          Portfolio
        </h1>
        <p class="mt-1.5 text-soft">
          Your team, sized and managed by the coach.
        </p>
      </div>
      <span
        v-if="portfolio.source === 'mock' && portfolio.coached"
        class="rounded-full bg-[#eceadf] px-3 py-1 text-xs text-soft"
      >
        Preview figures
      </span>
    </header>

    <!-- Subscription gate -->
    <EfCard
      v-if="!subscription.active"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-10 text-center">
        <span class="i-lucide-lock size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl text-ink">
          Your Portfolio is part of the plan
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Coaching and the live Portfolio come with the flat 14.99 per month plan.
          The same product whether your team is worth 1,000 or 1,000,000.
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
        <p class="mt-4 font-display text-lg text-ink">
          Darwin is coaching your team
        </p>
        <p class="mt-1 text-sm text-soft">
          Sizing each player and setting the risk inside your limit.
        </p>
      </div>
    </EfCard>

    <!-- Not coached yet -->
    <EfCard
      v-else-if="!model"
      padded
      class="ef-reveal"
    >
      <div class="flex flex-col items-center py-12 text-center">
        <span class="i-lucide-clipboard-list size-7 text-faint" />
        <h2 class="mt-3 font-display text-xl text-ink">
          No team on the floor yet
        </h2>
        <p class="mt-1.5 max-w-sm text-soft">
          Draft your players, then hand the team to Darwin. The sized lineup and
          your drawdown budget show up here.
        </p>
        <UButton
          to="/build"
          color="primary"
          size="lg"
          class="mt-5"
        >
          {{ roster.hasPlayers ? 'Back to your team' : 'Build your team' }}
        </UButton>
      </div>
    </EfCard>

    <!-- The live portfolio -->
    <template v-else>
      <!-- KPI row -->
      <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
        <!-- Value -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-1"
        >
          <p class="ef-label">
            Portfolio value
          </p>
          <div class="mt-1 flex items-end gap-2">
            <span class="ef-num text-3xl font-bold text-ink">{{ money(model.value) }}</span>
            <span class="ef-num mb-1 rounded-full bg-sage-soft px-2 py-0.5 text-xs font-medium text-sage-deep">
              +{{ pct1(model.changePct) }}
            </span>
          </div>
          <div class="mt-2 flex items-center justify-between">
            <p class="text-xs text-faint">
              From {{ money(model.startValue) }}
            </p>
            <p class="ef-label">
              Season {{ model.seasonWins }}-{{ model.seasonLosses }}
            </p>
          </div>
        </EfCard>

        <!-- Drawdown budget: the proof of fit -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-2"
        >
          <p class="ef-label">
            Drawdown budget
          </p>
          <div class="mt-1 flex items-end gap-1.5">
            <span class="ef-num text-3xl font-bold text-ink">-{{ model.currentDrawdown }}%</span>
            <span class="mb-1 text-sm text-soft">of your -{{ model.drawdownLimit }}% limit</span>
          </div>
          <div class="relative mt-3 h-2.5 overflow-hidden rounded-full bg-card-2">
            <div
              class="h-full rounded-full bg-gain"
              :style="{ width: `${budgetUsedPct}%` }"
            />
            <!-- The cliff: the user's limit, at the right edge. -->
            <div class="absolute right-0 top-0 h-full w-0.5 bg-loss" />
          </div>
          <p class="mt-2 text-xs text-faint">
            You are well inside the drop you can live with.
          </p>
        </EfCard>

        <!-- Coach posture -->
        <EfCard
          padded
          class="ef-reveal ef-reveal-3"
        >
          <p class="ef-label">
            Coach posture
          </p>
          <div class="mt-1 font-display text-3xl font-bold text-ink">
            {{ model.posture.calm ? 'Fully invested' : `${model.posture.investedPct}% invested` }}
          </div>
          <div class="mt-3 flex h-2.5 overflow-hidden rounded-full">
            <div
              class="h-full bg-sage"
              :style="{ width: `${model.posture.investedPct}%` }"
            />
            <div
              class="h-full bg-hairline"
              :style="{ width: `${model.posture.cashPct}%` }"
            />
          </div>
          <p class="mt-2 text-xs leading-relaxed text-faint">
            {{ model.posture.reason }}
          </p>
        </EfCard>
      </div>

      <!-- Performance -->
      <EfCard
        padded
        class="ef-reveal ef-reveal-2 mt-5"
      >
        <div class="mb-2 flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-ink">
            Value over time
          </h2>
          <span
            v-if="model.derived"
            class="text-xs text-faint"
          >Illustrative path</span>
        </div>
        <PerformanceChart :series="model.series" />
      </EfCard>

      <!-- Lineup + coach column -->
      <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
        <EfCard
          padded
          class="ef-reveal ef-reveal-3"
        >
          <h2 class="font-display text-lg font-bold text-ink">
            The lineup
          </h2>
          <p class="mt-0.5 text-sm text-soft">
            Darwin's weights for each player.
          </p>

          <ul class="mt-4 space-y-3">
            <li
              v-for="entry in model.lineup"
              :key="entry.ticker"
              :class="{ 'opacity-55': entry.benched }"
            >
              <div class="flex items-center justify-between gap-3">
                <span class="flex items-center gap-2.5">
                  <span
                    class="size-2.5 rounded-full"
                    :style="{ backgroundColor: clusterColor(entry.cluster_label) }"
                  />
                  <span class="ef-num font-semibold text-ink">{{ entry.ticker }}</span>
                  <RoleBadge :player="entry" />
                  <span class="truncate text-xs text-faint">{{ entry.name }}</span>
                </span>
                <span class="ef-num font-semibold text-ink">{{ pct1(entry.weight) }}</span>
              </div>
              <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-card-2">
                <div
                  class="h-full rounded-full"
                  :class="entry.benched ? 'bg-loss/40' : 'bg-sage'"
                  :style="{ width: pct(Math.max(entry.weight, entry.benched ? 0.02 : entry.weight)) }"
                />
              </div>
              <p
                v-if="entry.benched"
                class="mt-1 text-xs text-loss"
              >
                {{ entry.note }}
              </p>
            </li>

            <!-- Cash held back as defense -->
            <li>
              <div class="flex items-center justify-between gap-3">
                <span class="flex items-center gap-2.5">
                  <span class="size-2.5 rounded-full border border-hairline bg-card-2" />
                  <span class="font-medium text-ink">Cash</span>
                  <span class="text-xs text-faint">held back as defense</span>
                </span>
                <span class="font-medium text-ink">{{ pct1(model.cashWeight) }}</span>
              </div>
              <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-card-2">
                <div
                  class="h-full rounded-full bg-faint/40"
                  :style="{ width: pct(model.cashWeight) }"
                />
              </div>
            </li>
          </ul>

          <p class="mt-4 border-t border-hairline pt-3 text-xs leading-relaxed text-faint">
            Darwin sizes by risk-adjusted contribution, not by conviction. The player you
            love most is not always the one that carries the most weight.
          </p>
        </EfCard>

        <div class="space-y-5">
          <!-- Coach's lead rebalance call -->
          <CoachCallCard
            v-if="model.coachCall"
            :call="model.coachCall"
            class="ef-reveal ef-reveal-3"
          />

          <!-- Coach's record -->
          <EfCard
            padded
            class="ef-reveal ef-reveal-4"
          >
            <div class="flex items-center justify-between">
              <span class="ef-label">Coach's record</span>
              <span class="ef-label">2026 season</span>
            </div>
            <div class="mt-2 flex items-baseline gap-1">
              <span class="ef-num text-3xl font-bold text-gain">{{ model.coachRecord.wins }}</span>
              <span class="ef-num text-2xl font-bold text-faint">-</span>
              <span class="ef-num text-3xl font-bold text-loss">{{ model.coachRecord.losses }}</span>
            </div>
            <p class="ef-label mt-1">
              Winning calls, losing calls
            </p>
            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-hairline pt-3">
              <div>
                <p class="ef-label">
                  Win rate
                </p>
                <p class="ef-num mt-0.5 font-semibold text-sage-deep">
                  {{ model.coachRecord.winRate }}%
                </p>
              </div>
              <div>
                <p class="ef-label">
                  Avg edge
                </p>
                <p class="ef-num mt-0.5 font-semibold text-ink">
                  +{{ pct1(model.coachRecord.avgEdge) }}
                </p>
              </div>
            </div>
          </EfCard>

          <!-- Recent activity (compact) -->
          <EfCard padded>
            <div class="flex items-center justify-between">
              <h2 class="font-display text-lg font-bold text-ink">
                Recent activity
              </h2>
              <NuxtLink
                to="/coach-activity"
                class="text-sm text-sage-deep hover:text-sage"
              >
                See all
              </NuxtLink>
            </div>
            <div class="mt-4">
              <CoachActivityList :entries="recentActivity" />
            </div>
          </EfCard>
        </div>
      </div>
    </template>
  </div>
</template>
