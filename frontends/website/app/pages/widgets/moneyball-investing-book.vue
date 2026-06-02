<template>
  <div :class="{ container: isContainerEnabled }">
    <UAccordion
      :items="items"
      :collapsible="false"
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
              Read the book, stay disciplined and beat the S&P 500.
            </p>
            <p>
              That's the goal. Even a small increase in your annual return can
              significantly impact your financial future. While many investors focus
              solely on achieving higher returns, this book takes a different
              approach. By emphasizing risk management and maintaining discipline,
              higher returns will naturally follow, ultimately allowing you to
              retire earlier.
            </p>
            <p>
              This book aims to equip you with the tools and knowledge to
              confidently navigate the financial markets. By focusing on avoiding
              significant losses, you can achieve superior returns over time. This
              approach is rooted in the belief that successful investing is more
              about discipline and data-driven decisions than about predicting
              market movements.
            </p>
            <p>
              You can view the updated performance results of the various sample
              portfolios referred in the book
              <NuxtLink
                class="text-blue-500 transition-all duration-300 hover:text-blue-700"
                to="/moneyball-investing-sample-portfolios"
                target="_blank"
              >here</NuxtLink>.
            </p>

            <p class="mt-8">
              You can buy the paperback or the kindle version of the book
              <NuxtLink
                class="text-blue-500 transition-all duration-300 hover:text-blue-700"
                to="https://www.amazon.com/Moneyball-Investing-Winning-not-Losing/dp/B0DDY3RQGC/"
                target="_blank"
              >here</NuxtLink>. Here is a brief podcast discussing the book.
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
const query = useRoute().query

const isContainerEnabled = computed(() => {
  if (query?.container == 'false') {
    return false
  }
  return true
})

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

definePageMeta({
  layout: 'minimal',
})
</script>
