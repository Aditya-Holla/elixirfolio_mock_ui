<script setup lang="ts">
definePageMeta({
  layout: 'auth',
})

useCsrfToken()
</script>

<template>
  <UContainer class="flex flex-1 flex-col items-center justify-center">
    <Motion
      as-child
      :initial="{ opacity: 0, translateX: '100px' }"
      :animate="{ opacity: 1, translateX: 0 }"
    >
      <LoginForm
        class="w-96 mt-8"
        @authenticated="navigateTo('/dashboard')"
      />
    </Motion>
  </UContainer>
</template>

<style scoped>

</style>
