<template>
  <div>
    <AuthLoginForm
      v-if="!isSigningUp"
      @done="setupUser"
      @toggle="() => (isSigningUp = true)"
    />
    <AuthSignUpForm
      v-else
      @done="setupUser"
      @toggle="() => (isSigningUp = false)"
    />
  </div>
</template>

<script setup lang="ts">
const emit = defineEmits(['done'])
const { setUser, isLoggedIn } = useAuth()

const isSigningUp = ref(false)

const setupUser = async () => {
  await setUser()

  if (isLoggedIn.value) {
    emit('done')
  }
}
</script>
