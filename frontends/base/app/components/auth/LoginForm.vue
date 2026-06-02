<script lang="ts" setup>
const emit = defineEmits(['authenticated'])
const toast = useToast()

const { state, processing, submit } = useForm('login-form', {
  email: null,
  password: null,
})

const login = async () => {
  try {
    await submit('POST', '/auth/login', { baseURL: '' })

    emit('authenticated')
  }
  catch (error) {
    if (error.statusCode === 422) {
      toast.add({ title: 'Login Failed!', description: 'Please check your credentials.', color: 'error' })
    }
  }
}
</script>

<template>
  <div>
    <slot name="header">
      <h1 class="font-bold text-2xl">
        Welcome back!
      </h1>
    </slot>
    <UForm
      ref="login-form"
      :state="state"
      class="mt-4"
      @submit="login"
    >
      <UFormField
        name="email"
        size="lg"
      >
        <UInput
          v-model="state.email"
          icon="i-lucide-mail"
          placeholder="Your email"
          class="w-full"
        />
      </UFormField>
      <UFormField
        name="password"
        class="mt-4"
        size="lg"
      >
        <UInput
          v-model="state.password"
          icon="i-lucide-key-round"
          placeholder="Enter your password"
          type="password"
          class="w-full"
        />
      </UFormField>

      <UButton
        :loading="processing"
        block
        class="mt-2 font-bold"
        size="lg"
        type="submit"
      >
        <span v-show="!processing">Login</span>
      </UButton>
    </UForm>
  </div>
</template>
