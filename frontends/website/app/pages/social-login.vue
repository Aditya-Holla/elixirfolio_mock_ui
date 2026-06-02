<template>
  <NuxtLayout name="mte-shared">
    <div
      class="container flex min-h-screen flex-col items-center justify-center"
    >
      <WebsiteAppLogo class="h-[85px]" />
      <h1 class="mt-4">
        Please wait...
      </h1>
    </div>
  </NuxtLayout>
</template>

<script setup lang="ts">
definePageMeta({
  layout: false,
})

onMounted(() => {
  window.opener.onSocialLogin()
  window.close()
})
</script>
