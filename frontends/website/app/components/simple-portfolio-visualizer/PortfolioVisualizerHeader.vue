<template>
  <div class="space-y-4">
    <div
      v-if="!hideTitle"
      class="flex items-center space-x-4"
    >
      <UIcon
        name="i-lucide-file-bar-chart"
        class="text-4xl text-secondary-500"
      />
      <h1 class="text-2xl font-bold text-slate-700">
        Simple Portfolio Visualizer
      </h1>
    </div>

    <ExpandableTextView is-collapse-only-mobile-view>
      <div class="mt-2 space-y-4">
        <p>
          The Simple Portfolio Visualizer is a simple rebalancing educational tool that generates hypothetical illustrations based on user-selected inputs and historical data. The tool was creating as an aid to our book
          <NuxtLink
            class="text-blue-500 transition-all duration-300 hover:text-blue-700"
            to="/moneyball-investing-book"
            target="_blank"
          >
            "Moneyball Investing"
          </NuxtLink>
          and helps to recreate some of the simpler portfolios in the book.
        </p>
        <p>
          If you are looking for aur advanced optimizer and AI agent Darwin,
          click
          <NuxtLink
            class="text-blue-500 transition-all duration-300 hover:text-blue-700"
            to="/darwin-latest"
            target="_blank"
          >
            here</NuxtLink>.
        </p>

        <p>
          When entering the allocations in tool below, remember that the
          allocations get normalized to a maximum of 100.
        </p>
      </div>
    </ExpandableTextView>
  </div>
</template>

<script setup lang="ts">
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'

withDefaults(defineProps<{
  hideTitle?: boolean
}>(), {
  hideTitle: false,
})
</script>
