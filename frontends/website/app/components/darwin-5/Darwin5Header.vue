<template>
  <div class="space-y-4">
    <div class="flex items-center space-x-4">
      <UIcon
        name="i-lucide-cpu"
        class="text-5xl text-secondary-500"
      />
      <h1 class="text-2xl font-bold text-slate-700">
        Introducing Darwin: A Quantitative Portfolio Coach
        <span class="text-lg font-normal"> (Version 5) </span>
      </h1>
    </div>

    <ExpandableTextView>
      <div class="mt-2 space-y-4">
        <p>
          Imagine constructing a portfolio the way a championship team is built — using data, discipline, and clearly defined roles rather than intuition alone. Inspired by a Moneyball mindset, Darwin applies predefined quantitative rules to evaluate how different “players” — whether stocks or analytical strategies — would have interacted within a structured model.
        </p>
        <p>
          At the core of Darwin is a risk-first philosophy. Instead of attempting to predict short-term winners, the framework evaluates historical stability, variability, and drawdown characteristics. Within this rules-based structure, components are assessed consistently, and simulated relative weightings are generated based on observed historical behavior. Once grouped together, these players are evaluated collectively to illustrate how they function as a team under changing market conditions.
        </p>
        <p>
          Darwin emphasizes diversification across complementary roles, reducing reliance on any single “star player.” The objective is to explore how systematic risk evaluation influences simulated portfolio characteristics, including volatility and risk-adjusted measures, rather than to predict or guarantee investment outcomes.
        </p>
        <p>
          You can explore Darwin using selected securities, predefined strategies, or the Blindfolded Chimp simulation — an exercise that demonstrates how structured rules can shape historical outcomes even when underlying selections are randomized.
        </p>
      </div>
    </ExpandableTextView>
  </div>
</template>

<script setup lang="ts">
</script>
