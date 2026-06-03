<script setup lang="ts">
// Team balance: average offense vs average defense of the players who are on the
// team (not benched), plus one plain line about whether the team is well spread
// or leaning on one cluster.
const roster = useRosterStore()

const included = computed(() => roster.includedPlayers)

const avgOffense = computed(() => avg(included.value.map(p => p.offensive_contribution)))
const avgDefense = computed(() => avg(included.value.map(p => p.defensive_contribution)))

function avg(values: number[]): number {
  if (!values.length) return 0
  return values.reduce((a, b) => a + b, 0) / values.length
}

// Cluster spread: how concentrated the team is in any single cluster.
const balanceNote = computed(() => {
  const players = included.value
  if (players.length < 2) return 'Add a few more players to see how your team balances.'
  const counts = new Map<string, number>()
  for (const p of players) {
    const key = clusterMeta(p.cluster_label).key
    counts.set(key, (counts.get(key) ?? 0) + 1)
  }
  const top = [...counts.entries()].sort((a, b) => b[1] - a[1])[0]!
  const share = top[1] / players.length
  const topName = CLUSTER_PALETTE.find(c => c.key === top[0])?.name ?? 'one cluster'

  if (share >= 0.7) {
    return `Your team leans heavily on ${topName.toLowerCase()}. A player that moves differently would steady it.`
  }
  if (avgDefense.value < 0.35) {
    return 'Lots of offense, little cushion. A defensive player would help you hold on in a drop.'
  }
  if (avgOffense.value < 0.35) {
    return 'Well cushioned, but light on offense. A growth player would add some upside.'
  }
  return 'Nicely spread. You have offense and defense, drawn from more than one cluster.'
})
</script>

<template>
  <EfCard padded>
    <h3 class="font-display text-lg font-medium text-ink">
      Team balance
    </h3>

    <div class="mt-4 space-y-4">
      <div>
        <div class="flex items-center justify-between text-sm">
          <span class="text-soft">Offense</span>
          <span class="font-medium text-ink">{{ pct(avgOffense) }}</span>
        </div>
        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-card-2">
          <div
            class="h-full rounded-full bg-sage"
            :style="{ width: pct(avgOffense) }"
          />
        </div>
      </div>
      <div>
        <div class="flex items-center justify-between text-sm">
          <span class="text-soft">Defense</span>
          <span class="font-medium text-ink">{{ pct(avgDefense) }}</span>
        </div>
        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-card-2">
          <div
            class="h-full rounded-full bg-[#3f7fb0]"
            :style="{ width: pct(avgDefense) }"
          />
        </div>
      </div>
    </div>

    <p class="mt-4 text-sm leading-relaxed text-soft">
      {{ balanceNote }}
    </p>
  </EfCard>
</template>
