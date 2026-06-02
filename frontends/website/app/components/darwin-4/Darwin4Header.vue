<template>
  <div class="space-y-4">
    <div class="flex items-center space-x-4">
      <UIcon
        name="i-lucide-cpu"
        class="text-5xl text-secondary-500"
      />
      <h1 class="text-2xl font-bold text-slate-700">
        Introducing Darwin: Your AI-powered Investment Co-Pilot
        <span class="text-lg font-normal"> (Version 4) </span>
      </h1>
    </div>

    <ExpandableTextView>
      <div class="mt-2 space-y-4">
        <p>
          Imagine an adaptive portfolio, like a championship team. Darwin, your
          AI investment coach is built on the radical idea that managing risk
          can potentially help achieve higher returns. This "evolutionary"
          approach rewards consistency, favoring consistent winners with
          increased allocation within the portfolio. Once selected, these
          'players' work together for the portfolio's success.
        </p>
        <p>
          Darwin can manage a portfolio of “players” that could be stocks or
          money-managers. By constantly analyzing data, Darwin allocates funds
          within the portfolio, but with a twist: the “players” compete for a
          spot on your portfolio's team, just like players vying for a starting
          position.
        </p>
      </div>

      <div class="mt-4">
        <p>
          <strong class="text-slate-700">
            Reduced Risk, Consistent Returns:
          </strong>
          Darwin isn't just about picking winners. It actively manages risk by
          diversifying across a team of collaborating players. This reduces
          reliance on any single "star player" and mitigates concentration risk.
          The goal? Consistent, risk-adjusted returns that strive to outperform
          traditional benchmarks like the S&P 500 on the Sharpe ratio.
        </p>
      </div>

      <div class="mt-4">
        <p>
          <strong class="text-slate-700">
            See Darwin in action below. Try it out with stocks, our in-house
            strategies or third-party strategies from our distribution partner
            UXWealth.
          </strong>
          Try out the "blind-folded chimp" portfolio, where Darwin manages a
          selection of randomly chosen stocks, proving its ability to outperform
          the market even with seemingly random picks.
        </p>
      </div>

      <div class="mt-4">
        <p>
          <strong class="text-slate-700"> Version Notes: </strong>
          Darwin-4 improves on Darwin-3 by providing the ability to mix and
          match players and additional parametrization to manage risk. Click
          <NuxtLink
            class="text-blue-500 transition-all duration-300 hover:text-blue-700"
            to="/darwin"
          >
            here
          </NuxtLink>
          for Darwin 3.1
        </p>
      </div>
    </ExpandableTextView>
  </div>
</template>

<script setup lang="ts">
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'
</script>
