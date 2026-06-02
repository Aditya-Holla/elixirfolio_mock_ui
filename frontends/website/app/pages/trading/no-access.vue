<template>
  <div class="min-h-screen bg-default flex items-center justify-center px-4">
    <div class="text-center max-w-md">
      <div class="relative inline-block mb-8">
        <div
          class="absolute inset-0 rounded-2xl blur-xl"
          :class="isLoggedIn ? 'bg-red-500/20' : 'bg-amber-500/20'"
        />
        <div
          class="relative w-20 h-20 rounded-2xl border flex items-center justify-center mx-auto"
          :class="isLoggedIn ? 'bg-red-50 border-red-100' : 'bg-amber-50 border-amber-100'"
        >
          <UIcon
            :name="isLoggedIn ? 'i-lucide-shield-off' : 'i-lucide-lock'"
            class="size-10"
            :class="isLoggedIn ? 'text-red-500' : 'text-amber-500'"
          />
        </div>
      </div>

      <template v-if="isLoggedIn">
        <h1 class="text-2xl font-semibold text-highlighted mb-3">
          Trading Access Restricted
        </h1>
        <p class="text-muted leading-relaxed mb-8">
          Your account does not have permission to access the trading module.
          Please contact your administrator to request trading access.
        </p>
      </template>

      <template v-else>
        <h1 class="text-2xl font-semibold text-highlighted mb-3">
          Authentication Required
        </h1>
        <p class="text-muted leading-relaxed mb-8">
          You need to be logged in to access the trading module.
          Please sign in to continue.
        </p>
      </template>

      <UButton
        color="neutral"
        variant="outline"
        to="/"
      >
        <UIcon
          name="i-lucide-arrow-left"
          class="size-4 mr-1.5"
        />
        Back to Home
      </UButton>
    </div>
  </div>
</template>

<script setup lang="ts">
const { isLoggedIn, user } = storeToRefs(useAuthStore())
const redirectCookie = useCookie('auth.redirect')

if (user.value?.settings?.trading_access_enabled) {
  const path = redirectCookie.value || '/trading'
  redirectCookie.value = null
  await navigateTo(path)
}
</script>
