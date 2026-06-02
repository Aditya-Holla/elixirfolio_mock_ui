<template>
  <div class="-mt-32 flex-1">
    <section
      class="relative flex min-h-screen flex-1 flex-col items-center justify-center space-y-32 overflow-hidden py-16 lg:overflow-visible"
    >
      <HeaderSwitcher class="container -mt-24 lg:mt-0" />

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

      <ScrollToSection :section="video" />
    </section>

    <div
      id="#intro-video"
      ref="video"
      class="flex min-h-screen flex-col items-center justify-center space-y-16"
    >
      <p class="px-8 text-center text-3xl">
        Watch the video to learn more.
      </p>
      <div
        v-if="!playbackStarted"
        class="group relative flex w-full cursor-pointer items-center justify-center transition-all duration-300"
        @click="playbackStarted = true"
      >
        <UIcon
          name="i-lucide-circle-play"
          class="text-[12rem] text-secondary-500 transition-all duration-300 group-hover:text-secondary-600"
        />
        <div
          class="absolute left-1/2 top-1/2 -mt-16 -ml-16 h-32 w-32 animate-ping rounded-full bg-secondary-500 opacity-50 duration-1000"
        />
      </div>
      <div
        v-else
        class="lg:container"
      >
        <iframe
          class="z-30 aspect-video w-screen lg:w-full"
          src="https://www.youtube.com/embed/3Kw1RC452H4?autoplay=1&iv_load_policy=0&modestbranding=1&loop=1&playlist=3Kw1RC452H4,60mqiRrrTRA&rel=0"
          title="MyStockDna Intro"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
        />
      </div>
    </div>

    <NewsDistributor class="mb-24" />
  </div>
</template>

<script setup lang="ts">
import HeaderSwitcher from '~/components/home/HeaderSwitcher'
import NewsDistributor from '~/components/about-us/NewsDistributor.vue'

const playbackStarted = ref(false)
const video = useTemplateRef('video')
</script>
