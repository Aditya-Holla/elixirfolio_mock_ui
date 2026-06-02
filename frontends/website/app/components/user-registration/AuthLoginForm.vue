<template>
  <div class="flex flex-col items-center">
    <h2 class="-mt-8 mb-8 text-lg font-bold lg:text-2xl">
      Login
    </h2>
    <div
      v-if="!isLoginWithEmail"
      class="flex flex-col"
    >
      <GoogleButton @click.stop="onLogIn('google')" />
    </div>

    <UForm
      v-else
      ref="loginForm"
      :state="state"
      class="flex w-72 flex-col space-y-4 text-sm"
      @submit="onSubmit"
    >
      <InputField
        v-model="state.email"
        field-key="email"
        placeholder="Email"
        icon="i-lucide-mail"
        required
        type="email"
      />
      <InputField
        v-model="state.password"
        placeholder="Password"
        required
        field-key="password"
        icon="i-lucide-key-round"
        type="password"
      />
      <SubmitButton
        :loading="processing"
        type="submit"
      >
        Login
      </SubmitButton>
    </UForm>

    <span
      v-if="isLoginWithEmail"
      class="mt-8 text-xs text-slate-600"
    >
      Don't have an account?
      <button
        class="text-blue-500 hover:text-blue-400"
        @click.stop="() => $emit('toggle')"
      >
        Sign Up
      </button>
    </span>

    <div class="my-8 flex w-5/6 items-center">
      <div class="h-0.5 grow bg-gray-200" />
      <span class="mx-2 grow-0 font-semibold text-gray-700 lg:mx-6">
        Or
      </span>
      <div class="h-0.5 grow bg-gray-200" />
    </div>

    <button
      class="text-sm text-blue-500 hover:text-blue-400"
      @click.stop="() => (isLoginWithEmail = !isLoginWithEmail)"
    >
      {{ isLoginWithEmail ? 'Login with Google' : 'Login with email' }}
    </button>
  </div>
</template>

<script lang="ts" setup>
const emit = defineEmits(['done', 'toggle'])

const auth = useAuth()

const isLoginWithEmail = ref(false)
const isLogInDisabled = ref(false)

const { submit, state, processing } = useForm('loginForm', {
  email: null,
  password: null,
})

const onSubmit = async () => {
  await useCsrfCookie()
  try {
    await submit('POST', '/auth/login', { baseURL: '', key: 'login-form' })
    await auth.setUser()
    emit('done')
  }
  catch {
    // noop
  }
}

const onLogIn = async (provider: string) => {
  isLogInDisabled.value = true
  const width = 600
  const height = 600
  const left = (window.screen.width - width) / 2
  const top = (window.screen.height - height) / 2

  window.onSocialLogin = () => {
    isLogInDisabled.value = false
    emit('done')

    delete window.onSocialLogin
  }

  window.open(
    `/auth/${provider}/redirect`,
    '_blank',
    `width=${width},height=${height},left=${left},top=${top}`,
  )
}
</script>
