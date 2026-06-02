<script setup lang="ts">
const emit = defineEmits(['open'])
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Introducing
      <span class="text-secondary-500">Darwin:</span>
      A Quantitative Portfolio Coach
      <br>

      <span class="text-base text-gray-500 lg:text-xl">

        <button
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          @click="emit('open', { url: '/widgets/darwin-latest?container=false' })"
        >
          Darwin
        </button>
        applies systematic criteria to transform market data into disciplined analytical models.

      </span>
    </div>
    <div class="mt-8 items-center justify-self-center place-items-center">
      <img
        src="/presentation/darwin-strategy.png"
        class="w-250"
      >
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_7.wav"
      class="self-center mt-8"
    />
  </div>
</template>
