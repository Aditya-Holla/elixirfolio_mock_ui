<script setup lang="ts">
definePageMeta({
  layout: false,
})

const config = useRuntimeConfig()
const { isLoggedIn } = useAuth()

const iframe = useTemplateRef('agent-iframe')

const authenticateSSO = async () => {
  if (!isLoggedIn.value) {
    return
  }

  const { data, error } = await usePost('/sso/authenticate', {
    app_type: 'elf',
  })

  if (error) {
    return
  }
  const tokenData = data?.data

  iframe.value?.addEventListener('load', function () {
    window.addEventListener('message', function handler(event) {
      if (event.data?.type === 'sso-ready') {
        iframe.value?.contentWindow.postMessage({
          type: 'sso-session',
          token: tokenData.token,
          tokenType: 'magiclink',
        }, '*')
      }

      if (event.data?.type === 'sso-result') {
        console.log('SSO result:', event.data)
        window.removeEventListener('message', handler)
      }
    })
  })
}

onMounted(async () => {
  await authenticateSSO()
})
</script>

<template>
  <AuthenticationOverlay
    @logged-in="authenticateSSO"
  >
    <iframe
      v-if="isLoggedIn"
      ref="agent-iframe"
      :src="config.public.RELEVANCE_AI_AGENT_URL"
      width="100%"
      height="100%"
      class="h-screen"
      frameborder="0"
      allow="microphone; camera; screen-wake-lock; autoplay"
      allowfullscreen
    />
  </AuthenticationOverlay>
</template>
