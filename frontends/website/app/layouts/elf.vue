<template>
  <div
    class="flex min-h-screen flex-col font-sans tracking-[0.3px] text-gray-700 antialiased"
  >
    <div class="flex-1">
      <slot />
    </div>

    <PerformanceDisclaimer
      v-if="showPerformanceDisclaimer"
      class="my-8"
    />
    <AppNewsletter />

    <AppFooter />
  </div>
</template>

<script setup lang="ts">
import PerformanceDisclaimer from '~/components/app/global/PerformanceDisclaimer.vue'

const route = useRoute()

const showPerformanceDisclaimer = computed(() => {
  return ![
    '/',
    '/about-us',
    '/contact-us',
    '/privacy-policy',
    '/terms-of-service',
  ].includes(route.path)
})
</script>
