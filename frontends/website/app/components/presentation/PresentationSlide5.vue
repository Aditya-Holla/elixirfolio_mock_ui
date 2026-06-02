<script setup lang="ts">
const emit = defineEmits(['open'])
</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Can players be
      <span class="text-secondary-500">systematically constructed</span>
      to serve defensive, market-neutral, or aggressive roles?
      <br>

      <span class="text-base text-gray-500 lg:text-xl">
        <button
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          to="/widgets/strategies"
          @click="emit('open', { url: '/widgets/strategies?container=false' })"
        >
          SMAi strategies
        </button>
        apply predefined quantitative rules to generate simulated exposures aligned with distinct analytical risk profiles.
      </span>
    </div>

    <div class=" mt-8 items-center justify-self-center place-items-center">
      <img
        src="/presentation/risk-level-origami.png"
        class="w-250"
      >
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_5.wav"
      class="self-center mt-8"
    />
  </div>
</template>
