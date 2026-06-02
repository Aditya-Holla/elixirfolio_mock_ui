<script setup lang="ts">
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Is beating the S&P every period an
      <span class="text-secondary-500">impossible</span>
      expectation?
      <br>

      <span class="text-base text-gray-500 lg:text-xl">
        The
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          href="https://winningbynotlosing.substack.com/p/the-impossible-ask"
          target="_blank"
        >
          “Impossible Ask”
        </NuxtLink>
        examines how managing risk and investor behavior may matter more than chasing short-term outperformance.
      </span>
    </div>
    <div class="mt-8 items-center justify-self-center place-items-center">
      <img
        src="/presentation/fear-greed-ego.png"
        class="w-250"
      >
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_8.wav"
      class="self-center mt-8"
    />
  </div>
</template>
