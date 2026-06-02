<script setup lang="ts">
const route = useRoute()

const isContainerEnabled = computed(() => {
  if (route?.query?.container == 'false') {
    return false
  }
  return true
})

definePageMeta({
  layout: 'minimal',
})
</script>

<template>
  <div
    class="text-sm"
    :class="{ container: isContainerEnabled }"
  >
    <div class="mt-4 space-y-4">
      <div class="flex items-center space-x-4">
        <UIcon
          name="i-lucide-cpu"
          class="text-5xl text-secondary-500"
        />
        <h1 class="text-2xl font-bold text-slate-700">
          Blind-folded Chimp Mode
        </h1>
      </div>

      <ExpandableTextView>
        <div class="space-y-4">
          <p>
            Shit Happens!! What if stocks go bankrupt? What if strategies fail?
            How can we be sure that the model will survive the test of time? How
            do we eliminate forward bias in the models?
          </p>

          <p>
            All models in the industry have a forward bias, including the
            traditional stocks: bonds portfolio which worked well for the last
            30 years and then failed in 2022.
            <strong>Forward bias cannot be eliminated, but it's probability can be
              reduced.</strong>
          </p>

          <p>
            Reducing forward bias involves throwing random data at the model to
            test the resilience of the model. Hence the Blind-folded chimp test
            and the Chaos monkey tests. Blind-folded chimp test is to confirm
            that the model works even with randomly selected stocks and the
            Chaos monkey test involves checking the model works when positive
            returns are randomly changed to negative.
          </p>

          <p>
            Try the blind-folded chimp challenge below. The goal is to “<span
              class="underline"
            >lose</span>” to the S&P 500 on <span class="underline">Sharpe Ratio</span>.
            Conditions are 1. Only Large Cap Stocks 2. Default parameters with
            risk controls turned on and 3. Minimum of 5 stocks.
          </p>
        </div>
      </ExpandableTextView>
    </div>

    <BlindFoldedChimpConsole />

    <p class="mt-8">
      It's important to note that all portfolio management, whether manual or
      AI-driven, carries inherent risks, and past performance is not necessarily
      indicative of future results. Also the draw-downs indicated are calculated
      on a monthly basis. Daily draw-down would typically be higher.
    </p>
  </div>
</template>
