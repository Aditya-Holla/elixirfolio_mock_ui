<template>
  <div class="container">
    <UAccordion
      :items="items"
      :collapsible="false"
      :unmount-on-hide="false"
      default-value="0"
      :ui="{ leadingIcon: 'size-10 text-secondary-500', label: 'font-bold text-lg lg:text-2xl', trailingIcon: 'lg:size-7' }"
    >
      <template #moneyball-investing>
        <div class="flex flex-col lg:flex-row lg:space-x-8 my-4">
          <NuxtLink
            class="lg:w-[50%]"
            to="https://www.amazon.com/Moneyball-Investing-Winning-not-Losing/dp/B0DDY3RQGC/"
            target="_blank"
          >
            <img
              src="~assets/images/darwin-report/moneyball-book-cover.jpg"
            >
          </NuxtLink>

          <div class="space-y-4 mt-8 lg:mt-0">
            <p class="font-bold">
              Read the book and explore a disciplined, risk-focused approach to investing.
            </p>
            <p>
              Moneyball Investing introduces a framework centered on risk management, discipline, and data-driven decision-making. Rather than emphasizing short-term return forecasts, the book explores how managing drawdowns and maintaining consistency can influence long-term compounding.
            </p>
            <p>
              Sample portfolio illustrations discussed in the book are hypothetical and provided for educational purposes only. Updated model-based performance illustrations can be viewed
              <NuxtLink
                class="text-blue-500 transition-all duration-300 hover:text-blue-700"
                to="/moneyball-investing-sample-portfolios"
                target="_blank"
              >here</NuxtLink>.
            </p>

            <p class="mt-8">
              You can purchase the paperback or Kindle version of the book
              <NuxtLink
                class="text-blue-500 transition-all duration-300 hover:text-blue-700"
                to="https://www.amazon.com/Moneyball-Investing-Winning-not-Losing/dp/B0DDY3RQGC/"
                target="_blank"
              >here</NuxtLink>.
              A brief podcast discussing the themes of the book is available below.
            </p>

            <div class="flex justify-center mt-4">
              <audio
                controls
                class="lg:w-1/2"
              >
                <source
                  :src="`${S3_BUCKET_BASE_URL}/assets/moneyball-investing-podcast/moneyball-investing.mp3`"
                  type="audio/mpeg"
                >
                <source
                  :src="`${S3_BUCKET_BASE_URL}/assets/moneyball-investing-podcast/moneyball-investing.wav`"
                  type="audio/wav"
                >
                <source
                  :src="`${S3_BUCKET_BASE_URL}/assets/moneyball-investing-podcast/moneyball-investing.ogg`"
                  type="audio/ogg"
                >
              </audio>
            </div>
          </div>
        </div>
      </template>
      <template #simple-portfolio-visualizer>
        <div>
          <PortfolioVisualizerHeader hide-title />
          <PortfolioVisualizerConsole class="mt-12" />
        </div>
      </template>
    </UAccordion>
  </div>
</template>

<script setup lang="ts">
import type { AccordionItem } from '@nuxt/ui'

const show = ref(false)

const runtimeConfig = useRuntimeConfig()

const S3_BUCKET_BASE_URL = runtimeConfig.public.S3_BUCKET_BASE_URL

const items = ref<AccordionItem[]>([
  {
    label: 'Moneyball Investing: Winning by not Losing',
    icon: 'i-lucide-book-marked',
    slot: 'moneyball-investing' as const,
  },
  {
    label: 'Simple Portfolio Visualizer',
    icon: 'i-lucide-file-chart-column',
    slot: 'simple-portfolio-visualizer' as const,
  },
])

onMounted(() => {
  const timeoutId = setTimeout(() => {
    show.value = true
    clearTimeout(timeoutId)
  }, 1000)
})
</script>
