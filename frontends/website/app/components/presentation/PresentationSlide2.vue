<script setup lang="ts">
const emit = defineEmits(['open'])
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      What happens when
      <span class="text-secondary-500">random</span> stocks are disciplined by risk-focused rules? <br>

      <span class="text-base text-gray-500 lg:text-xl">
        Our
        <button
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          @click="emit('open', { url: '/widgets/blind-folded-chimp?container=false' })"
        >
          Blindfolded Chimp
        </button>
        simulation shows how structured evaluation can alter historical risk-adjusted outcomes.
      </span>

      <div class="mt-8 items-center justify-self-center place-items-center">
        <img
          src="/presentation/origami-monkey.png"
          class="w-120"
        >
      </div>
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_2.wav"
      class="self-center mt-8"
    />
  </div>
</template>
