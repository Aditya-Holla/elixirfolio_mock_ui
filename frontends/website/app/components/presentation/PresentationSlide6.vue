<script setup lang="ts">
const emit = defineEmits(['open'])
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Is it possible to design a portfolio where players
      <span class="text-secondary-500">compete</span> and
      <span class="text-secondary-500">collaborate</span>
      within a structured framework?
      <br>

      <span class="text-base text-gray-500 lg:text-xl">
        <button
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          @click="emit('open', { url: '/widgets/portfolios?container=false' })"
        >
          UMAi portfolios
        </button>
        evaluate multiple SMAi strategies collectively to illustrate how distinct risk roles interact under predefined rules.
      </span>
    </div>

    <div class="mt-8 items-center justify-self-center place-items-center">
      <img
        src="/presentation/collaborate.png"
        class="w-250"
      >
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_6.wav"
      class="self-center mt-8"
    />
  </div>
</template>
