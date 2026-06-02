<script setup lang="ts">
const emit = defineEmits(['open'])
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Can a <span class="text-secondary-500">portfolio</span> be built like a team — where players
      <span class="text-secondary-500">compete</span> to qualify and then
      <span class="text-secondary-500">collaborate</span> to perform?
      <br>

      <span class="text-base text-gray-500 lg:text-xl">
        Inspired by a
        <button
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          @click="emit('open', { url: '/widgets/moneyball-investing-book?container=false' })"
        >
          Moneyball
        </button>
        mindset, components are evaluated using predefined rules and then assessed collectively to illustrate how they interact as a portfolio.
      </span>

      <div class="mt-8 items-center justify-self-center place-items-center">
        <img
          src="/presentation/origami-moneyball.png"
          class="w-120"
        >
      </div>
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_4.wav"
      class="self-center mt-8"
    />
  </div>
</template>
