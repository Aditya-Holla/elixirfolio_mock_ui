<template>
  <div
    class="flex flex-col font-sans tracking-[0.3px] text-gray-700 antialiased"
  >
    <div
      v-if="!isLoggedIn"
      id="g_id_onload"
      :data-client_id="GOOGLE_CLIENT_ID"
      data-context="signin"
      data-login_uri="/api/login/google"
      data-auto_select="false"
      data-itp_support="true"
      class="z-99999"
    />
    <AppHeader />
    <CollapsibleDisclaimer class="top-(--ui-header-height) sticky z-49 backdrop-blur-md bg-transparent" />

    <UMain>
      <slot />
    </UMain>

    <PerformanceDisclaimer
      v-if="showPerformanceDisclaimer"
      class="my-8"
    />
    <AppNewsletter />

    <AppFooter />
    <elevenlabs-convai :agent-id="ELEVEN_LABS_AGENT_ID" />
  </div>
</template>

<script setup lang="ts">
import PerformanceDisclaimer from '~/components/app/global/PerformanceDisclaimer.vue'

const route = useRoute()
const runtimeConfig = useRuntimeConfig()

const GOOGLE_CLIENT_ID = runtimeConfig.public.GOOGLE_CLIENT_ID
const ELEVEN_LABS_AGENT_ID = runtimeConfig.public.ELEVEN_LABS_AGENT_ID

const { isLoggedIn } = useAuth()

useHead({
  script: [
    { src: 'https://accounts.google.com/gsi/client', defer: true },
    // { src: getBundleUrl(), defer: true },
    { src: 'https://elevenlabs.io/convai-widget/index.js', async: true },
  ],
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
