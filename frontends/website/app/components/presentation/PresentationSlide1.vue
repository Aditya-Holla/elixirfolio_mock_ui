<script setup lang="ts">
const partners = ref([
  { name: 'UT Austin', title: 'Research Partner', image: '/partners/mccomb-school-of-business-ut-austin.svg', info: 'We are collaborating with Prof. Kumar Muthuraman at the University of Texas at Austin to improve and enhance Darwin.', link: 'https://www.mccombs.utexas.edu/', imageClass: 'w-full' },
  { name: 'myStockDNA', title: 'Fin-Tech Company', image: '/MSD-logo.png', info: '', link: 'https://www.myStockDNA.com/' },
  { name: 'Ai Alpha', title: 'Registered Signal Provider Firm', image: '/partners/ai-alpha-logo.png', info: 'A signal provider firm that provides advisors, RIAs, TAMPs, and platforms with tactical, risk-aware, and intelligently constructed portfolios without the need to build the infrastructure themselves. Common ownership exists between MyStockDNA and AiAlpha. This affiliation is disclosed in AiAlpha’s Form ADV.', link: '/ai-alpha' },
])
</script>

<template>
  <div class="flex flex-col">
    <div class=" text-center text-6xl">
      UMAi
      <span class="text-secondary-500">Multi-Strategy</span>
      Portfolio Models
    </div>

    <div class="mt-12 flex gap-8 place-content-center">
      <PartnerCard
        v-for="(partner, index) in partners"
        :key="index"
        :partner="partner"
        class="lg:w-100"
      />
    </div>
    <PresentationAudio
      src="assets/mystockdna-presentation-audios/presentation_slide_1.wav"
      class="self-center mt-8"
    />
  </div>
</template>
