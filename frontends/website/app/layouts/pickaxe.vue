<template>
  <div
    class="flex min-h-screen flex-col font-sans tracking-[0.3px] text-gray-700 antialiased"
  >
    <div
      v-if="!isLoggedIn"
      id="g_id_onload"
      :data-client_id="GOOGLE_CLIENT_ID"
      data-context="signin"
      data-login_uri="/api/login/google"
      data-auto_select="false"
      data-itp_support="true"
      class="z-[99999]"
    />
    <AppHeader ref="topNavbarRef" />
    <div>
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
import { useCssVar, useResizeObserver } from '@vueuse/core'
import PerformanceDisclaimer from '~/components/app/global/PerformanceDisclaimer.vue'

const route = useRoute()

const runtimeConfig = useRuntimeConfig()

const GOOGLE_CLIENT_ID = runtimeConfig.public.GOOGLE_CLIENT_ID

const { isLoggedIn } = useAuth()

useHead({
  script: [{ src: 'https://accounts.google.com/gsi/client', defer: true }],
})

const topNavbarRef = ref(null)
const topNavbarHeight = useCssVar('--top-navbar-height')

useResizeObserver(topNavbarRef, (entries) => {
  const entry = entries[0]
  const { height } = entry.contentRect
  topNavbarHeight.value = `${height}px`
})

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
