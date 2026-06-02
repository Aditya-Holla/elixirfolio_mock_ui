<script setup lang="ts">

</script>

<template>
  <div class="flex flex-col">
    <div class="text-center text-6xl">
      Can focusing on
      <span class="text-secondary-500">risk</span> change the
      <span class="text-secondary-500">return</span> conversation?<br>

      <span class="text-base text-gray-500 lg:text-xl">
        Our
        <NuxtLink
          class="text-blue-500 transition-all duration-300 hover:text-blue-700"
          href="https://winningbynotlosing.substack.com/"
          target="_blank"
        >
          Winning by Not Losing
        </NuxtLink>
        philosophy illustrates how systematic rules respond to volatility and shifting market conditions.
      </span>

      <div class="mt-8 items-center justify-self-center place-items-center">
        <img
          src="/presentation/origami-roller-coaster.png"
          class="w-120"
        >
      </div>
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_3.wav"
      class="self-center mt-8"
    />
  </div>
</template>
