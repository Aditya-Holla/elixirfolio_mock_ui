<script setup lang="ts">
import { FINIATPresentationSlide1, PresentationSlide2, PresentationSlide3, PresentationSlide4, PresentationSlide5, PresentationSlide6, PresentationSlide7, PresentationSlide8 } from '#components'

definePageMeta({
  layout: false,
})

const route = useRoute()
const query = route.query

const isAutoplay = ref(!(query?.autoplay == 'false'))

const items = [
  FINIATPresentationSlide1,
  PresentationSlide2,
  PresentationSlide3,
  PresentationSlide4,
  PresentationSlide5,
  PresentationSlide6,
  PresentationSlide7,
  PresentationSlide8,
]

const isSliderOpened = ref(false)
const websiteSource: Ref<string> = ref(null)

const generateURL = (url: string): string => {
  const URL = url.trim()
  if (URL.startsWith('https://')) {
    return URL
  }

  const domain = window.location.host
  const scheme = domain.endsWith('.test') ? 'http' : 'https'

  return `${scheme}://${domain}${URL}`
}

const onOpen = (data: { url: string }) => {
  websiteSource.value = generateURL(data.url)
  isSliderOpened.value = true
}
</script>

<template>
  <div
    class="flex min-h-screen flex-1 flex-col items-center justify-center overflow-hidden lg:overflow-visible"
  >
    <UCarousel
      v-slot="{ item }"
      class-names
      loop
      :items="items"
      :autoplay="isAutoplay"
      arrows
      auto-height
      :ui="{
        item: 'transition-opacity [&:not(.is-snapped)]:opacity-10',
      }"
      class="z-10 w-5/6"
    >
      <component
        :is="item"
        class="select-none rounded-lg p-8"
        @open="onOpen"
      />
    </UCarousel>

    <video
      class="absolute min-h-full w-auto min-w-full max-w-none"
      autoplay
      loop
      muted
      preload="metadata"
    >
      <source
        src="https://my-stock-dna-public-bucket.s3.us-west-1.amazonaws.com/assets/videos/MSD-background-video.mp4"
        type="video/mp4"
      >
    </video>

    <UDrawer
      v-model:open="isSliderOpened"
      title=""
      description=""
      direction="right"
      class="z-10"
      handle-only
      :ui="{ content: 'min-w-3/4' }"
    >
      <template #content>
        <iframe
          v-if="websiteSource!= null"
          :src="websiteSource"
          class="w-full h-full m-8"
        />
      </template>
    </UDrawer>
  </div>
</template>
