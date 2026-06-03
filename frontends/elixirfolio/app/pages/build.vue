<script setup lang="ts">
// The draft room. Search and add players, read their analysis on the court, set
// the roster, and hand the team to Darwin. The court is the default view; the
// advanced table and draft board sit behind the view switcher (phase 6).
const roster = useRosterStore()

type BuildView = 'court' | 'table' | 'board'
const view = ref<BuildView>('court')

const views: Array<{ key: BuildView, label: string, icon: string }> = [
  { key: 'court', label: 'Court', icon: 'i-lucide-scatter-chart' },
  { key: 'table', label: 'Table', icon: 'i-lucide-table' },
  { key: 'board', label: 'Draft board', icon: 'i-lucide-layout-grid' },
]
</script>

<template>
  <div class="px-8 py-8">
    <header class="mb-6">
      <h1 class="font-display text-3xl font-bold text-ink">
        Build your team
      </h1>
      <p class="mt-1.5 max-w-2xl text-soft">
        Pick the players you believe in. Darwin will coach them: sizing each one,
        managing the risk, and keeping the team inside the drop you can live with.
      </p>
    </header>

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-[minmax(0,1fr)_400px]">
      <!-- Main column -->
      <div class="space-y-5">
        <AddDraftPick class="ef-reveal ef-reveal-1" />

        <!-- View switcher: court is the default; the others are opt-in. -->
        <div class="flex items-center gap-1 rounded-xl border border-hairline bg-card p-1">
          <button
            v-for="v in views"
            :key="v.key"
            type="button"
            class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm transition-colors"
            :class="view === v.key ? 'bg-sage-soft font-medium text-sage-deep' : 'text-soft hover:text-ink'"
            @click="view = v.key"
          >
            <span :class="[v.icon, 'size-4']" />
            {{ v.label }}
          </button>
        </div>

        <!-- Player analysis sits on top; the court below it. -->
        <PlayerAnalysisCard
          v-if="view === 'court'"
          class="ef-reveal ef-reveal-2"
        />

        <div class="ef-reveal ef-reveal-3">
          <PlayerCourt v-if="view === 'court'" />
          <AdvancedTable v-else-if="view === 'table'" />
          <DraftBoard v-else />
        </div>
      </div>

      <!-- Right rail -->
      <aside class="space-y-5">
        <InspoBoard class="ef-reveal ef-reveal-1" />
        <RosterRail class="ef-reveal ef-reveal-2" />
        <TeamBalance
          v-if="roster.hasPlayers"
          class="ef-reveal ef-reveal-3"
        />
        <LockInCard class="ef-reveal ef-reveal-4" />
      </aside>
    </div>
  </div>
</template>
