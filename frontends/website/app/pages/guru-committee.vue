<script setup lang="ts">
definePageMeta({
  layout: false,
})

const { isLoggedIn } = useAuth()

const iframe = templateRef('agent-iframe')

const authenticateSSO = async () => {
  if (!isLoggedIn.value) {
    return
  }

  const { data, error } = await usePost('/sso/authenticate', {
    app_type: 'elf',
  })

  if (error.value) {
    return
  }
  const tokenData = data.value?.data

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
    message="Please login to view the guru committee."
    @logged-in="authenticateSSO"
  >
    <iframe
      v-if="isLoggedIn"
      ref="agent-iframe"
      src="https://msdagentsv1.lovable.app/?embed=full&agentId=7e474b75-6c92-409c-b850-7942fbcf7812&orgId=00000000-0000-0000-0000-000000000001&lockAgent=true"
      title="Guru Tracker"
      width="100%"
      height="100%"
      class="h-screen"
      allowfullscreen
      frameborder="0"
    />

    <template #content="{ showLoginModal }">
      <div class="">
        <UIcon
          name="i-noto-unlocked"
          class="size-10 lg:size-12 text-red-300"
        />
        <h2 class="text-xl font-bold mt-4">
          Free Access – Just One Click Away
        </h2>
        <p class="text-gray-600">
          Sign in with your Google account to view the full guru committee insights.
        </p>

        <SubmitButton
          class="mt-6"
          @click.stop="showLoginModal"
        >
          Unlock Free Access
        </SubmitButton>
      </div>
    </template>
  </AuthenticationOverlay>
</template>
