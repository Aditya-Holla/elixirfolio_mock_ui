<script setup lang="ts">
const partners = ref([
  { name: 'UT Austin', title: 'Research Partner', image: '/partners/mccomb-school-of-business-ut-austin.svg', info: 'We are collaborating with Prof. Kumar Muthuraman at the University of Texas at Austin to improve and enhance Darwin.', link: 'https://www.mccombs.utexas.edu/', imageClass: 'w-full' },
  { name: 'myStockDNA', title: 'Fin-Tech Company', image: '/MSD-logo.png', info: '', link: 'https://www.myStockDNA.com/' },
  { name: 'FINIAT', title: 'Next-Gen Wealthtech Platform', image: '/partners/finiat.png', info: 'A customizable wealthtech platform that enables advisors to create, manage, and expand personalized investment strategies through the use of AI-powered portfolio tools, white-labeled TAMP infrastructure, and client engagement features.', link: 'https://www.finiat.com/', imageClass: 'lg:w-1/2' },
])
</script>

<template>
  <div>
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
  </div>
</template>
