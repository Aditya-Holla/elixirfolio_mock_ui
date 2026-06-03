<script setup lang="ts">
// The team sheet on the Build screen: a clear split between the starting lineup
// (on the team) and the bench (drafted candidates not currently fielded). Move a
// player between the two with one tap. Tap a name to read its stats.
const roster = useRosterStore()

const lineup = computed(() =>
  [...roster.includedPlayers].sort((a, b) => b.mvp_score - a.mvp_score),
)
const bench = computed(() =>
  roster.players.filter(p => !p.onTeam).sort((a, b) => b.mvp_score - a.mvp_score),
)
</script>

<template>
  <EfCard padded>
    <div class="flex items-center justify-between">
      <h3 class="font-display text-lg font-bold text-ink">
        Your team
      </h3>
      <span class="ef-label">{{ lineup.length }} starting · {{ bench.length }} benched</span>
    </div>

    <!-- Starting lineup -->
    <div class="mt-4">
      <div class="flex items-center justify-between">
        <p class="ef-label text-sage-deep">
          Starting lineup
        </p>
        <button
          v-if="bench.length"
          type="button"
          class="text-xs text-sage-deep hover:underline"
          @click="roster.addAllToTeam()"
        >
          Add all
        </button>
      </div>

      <div
        v-if="!lineup.length"
        class="mt-2 rounded-xl border border-dashed border-hairline py-6 text-center text-sm text-soft"
      >
        No one on the team yet. Move players up from the bench.
      </div>
      <ul
        v-else
        class="mt-2 space-y-1"
      >
        <li
          v-for="p in lineup"
          :key="p.ticker"
          class="flex items-center gap-1 rounded-lg bg-sage-soft/50 pr-1"
        >
          <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-2 rounded-lg px-2 py-2 text-left"
            @click="roster.select(p.ticker)"
          >
            <span
              class="size-2.5 shrink-0 rounded-full"
              :style="{ backgroundColor: clusterColor(p.cluster_label) }"
            />
            <span class="ef-num font-semibold text-ink">{{ p.ticker }}</span>
            <RoleBadge :player="p" />
            <span
              class="ef-num ml-auto rounded px-1.5 py-0.5 text-[11px] font-medium"
              :class="mvpTierClasses(p.mvp_score)"
            >{{ Math.round(p.mvp_score) }}</span>
          </button>
          <button
            type="button"
            class="flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-xs text-soft hover:bg-card hover:text-loss"
            title="Move to the bench"
            @click="roster.toggleTeam(p.ticker)"
          >
            <span class="i-lucide-arrow-down size-3.5" />
            Bench
          </button>
        </li>
      </ul>
    </div>

    <!-- Bench -->
    <div class="mt-5 border-t border-hairline pt-4">
      <div class="flex items-center justify-between">
        <p class="ef-label">
          Bench
        </p>
        <button
          v-if="lineup.length"
          type="button"
          class="text-xs text-soft hover:underline"
          @click="roster.clearTeam()"
        >
          Bench all
        </button>
      </div>

      <div
        v-if="!bench.length"
        class="mt-2 rounded-xl border border-dashed border-hairline py-6 text-center text-sm text-soft"
      >
        {{ roster.hasPlayers ? 'Everyone you drafted is in the lineup.' : 'Draft some candidates first.' }}
      </div>
      <ul
        v-else
        class="mt-2 space-y-1"
      >
        <li
          v-for="p in bench"
          :key="p.ticker"
          class="flex items-center gap-1 rounded-lg pr-1 opacity-80"
        >
          <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-2 rounded-lg px-2 py-2 text-left hover:bg-card-2"
            @click="roster.select(p.ticker)"
          >
            <span
              class="size-2.5 shrink-0 rounded-full"
              :style="{ backgroundColor: clusterColor(p.cluster_label) }"
            />
            <span class="ef-num font-semibold text-soft">{{ p.ticker }}</span>
            <RoleBadge :player="p" />
            <span
              class="ef-num ml-auto rounded px-1.5 py-0.5 text-[11px] font-medium"
              :class="mvpTierClasses(p.mvp_score)"
            >{{ Math.round(p.mvp_score) }}</span>
          </button>
          <button
            type="button"
            class="flex shrink-0 items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-sage-deep hover:bg-sage-soft"
            title="Add to the starting lineup"
            @click="roster.toggleTeam(p.ticker)"
          >
            <span class="i-lucide-arrow-up size-3.5" />
            Start
          </button>
        </li>
      </ul>
    </div>
  </EfCard>
</template>
