<script setup lang="ts">
import { PresentationSlide1, PresentationSlide2, PresentationSlide3, PresentationSlide4, PresentationSlide5, PresentationSlide6, PresentationSlide7, PresentationSlide8 } from '#components'

definePageMeta({
  layout: false,
})

const route = useRoute()
const query = route.query

const isAutoplay = ref(!(query?.autoplay == 'false'))

const items = [
  PresentationSlide1,
  PresentationSlide2,
  PresentationSlide3,
  PresentationSlide4,
  PresentationSlide5,
  PresentationSlide6,
  PresentationSlide7,
  PresentationSlide8,
]

const isSliderOpened = ref(false)
const websiteSource: Ref<string | null> = ref(null)
// If autoplay is disabled, consider it "started"
const isPresentationStarted = ref(!isAutoplay.value)

// Audio management - track all audio controllers
const audioControllers: AudioController[] = []
const currentSlideIndex = ref(0)

const resetAllAudio = () => {
  audioControllers.forEach(controller => controller.reset())
}

const playCurrentSlideAudio = () => {
  const controller = audioControllers[currentSlideIndex.value]
  if (controller && isAutoplay.value) {
    controller.play()
  }
}

const registerAudio = (controller: AudioController) => {
  audioControllers.push(controller)
}

const unregisterAudio = (controller: AudioController) => {
  const index = audioControllers.indexOf(controller)
  if (index > -1) {
    audioControllers.splice(index, 1)
  }
}

const onAudioComplete = () => {
  if (!isAutoplay.value || !isPresentationStarted.value) return

  // Go to next slide when audio completes
  const emblaApi = carouselRef.value?.emblaApi
  if (emblaApi) {
    emblaApi.scrollNext()
    // Audio will auto-play after slide change via the 'select' event handler
  }
}

const startPresentation = () => {
  isPresentationStarted.value = true
  playCurrentSlideAudio()
}

provide('registerAudio', registerAudio)
provide('unregisterAudio', unregisterAudio)
provide('onAudioComplete', onAudioComplete)

// Use template ref to access carousel's Embla API
const carouselRef = useTemplateRef('carousel')

onMounted(() => {
  // Watch for emblaApi to be available, then attach slide change listener
  let listenerAttached = false
  watch(
    () => carouselRef.value?.emblaApi,
    (emblaApi) => {
      if (emblaApi && !listenerAttached) {
        listenerAttached = true
        emblaApi.on('select', () => {
          resetAllAudio()
          // Update current slide index
          currentSlideIndex.value = emblaApi.selectedScrollSnap()
          // Auto-play audio on new slide after a short delay (only if presentation started)
          if (isAutoplay.value && isPresentationStarted.value) {
            setTimeout(() => {
              playCurrentSlideAudio()
            }, 300)
          }
        })
      }
    },
    { immediate: true },
  )
})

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
    <div
      v-if="isAutoplay && !isPresentationStarted"
      class="absolute inset-0 z-20 flex items-center justify-center bg-black/50 backdrop-blur-sm"
    >
      <UButton
        size="xl"
        icon="i-lucide-play"
        class="px-8 py-4 text-xl"
        @click="startPresentation"
      >
        Start Presentation
      </UButton>
    </div>

    <UCarousel
      ref="carousel"
      v-slot="{ item }"
      class-names
      loop
      :items="items"
      :autoplay="false"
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
