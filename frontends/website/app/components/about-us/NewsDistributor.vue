<template>
  <div class="flex flex-col items-center justify-center">
    <div class="flex w-5/6 items-center lg:w-[50rem]">
      <div class="h-0.5 grow bg-gray-300" />
      <div
        class="mx-2 grow-0 text-base font-semibold text-primary-500 lg:mx-6 lg:text-xl"
      >
        AS SEEN ON
      </div>
      <div class="h-0.5 grow bg-gray-300" />
    </div>

    <div class="mt-8 flex space-x-6 lg:space-x-16">
      <img
        v-for="newsDistributor in newsDistributors"
        :key="newsDistributor.imgSrc"
        :src="newsDistributor.imgSrc"
        class="h-8 lg:h-16"
      >
    </div>
  </div>
</template>

<script setup lang="ts">
import ABCNews from '~/assets/images/news-distributor-logo/abc-news.svg'
import NBCNews from '~/assets/images/news-distributor-logo/NBC-news.png'
import foxNews from '~/assets/images/news-distributor-logo/fox-news.png'
import CBSNews from '~/assets/images/news-distributor-logo/CBS-news.png'

const newsDistributors = [
  {
    imgSrc: ABCNews,
  },
  {
    imgSrc: NBCNews,
  },
  {
    imgSrc: foxNews,
  },
  {
    imgSrc: CBSNews,
  },
]
</script>
