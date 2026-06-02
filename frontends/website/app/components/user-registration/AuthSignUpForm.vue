<template>
  <div class="flex flex-col items-center">
    <h2 class="-mt-8 text-lg font-bold lg:text-2xl">
      Create An Account
    </h2>
    <UForm
      ref="signUpForm"
      :state="state"
      class="mt-8 flex flex-col text-sm space-y-4 w-72"
      @submit="onSubmit"
    >
      <InputField
        v-model="state.name"
        field-key="name"
        placeholder="Name"
        icon="i-lucide-id-card"
        required
      />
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
        icon="i-lucide-key-round"
        required
        field-key="password"
        type="password"
      />
      <InputField
        v-model="state.password_confirmation"
        placeholder="Confirm Password"
        required
        field-key="password_confirmation"
        type="password"
      />
      <SubmitButton
        :loading="processing"
        type="submit"
      >
        Sign Up
      </SubmitButton>
    </UForm>

    <span
      class="mt-8 text-xs text-slate-600"
    >
      <span>Already have an account? </span>
      <button
        class="text-blue-500 hover:text-blue-400"
        @click.stop="() => $emit('toggle')"
      >
        Login
      </button>
    </span>
  </div>
</template>

<script setup lang="ts">
const emit = defineEmits(['done', 'toggle'])

const { submit, state, processing } = useForm('signUpForm', {
  name: null,
  email: null,
  password: null,
  password_confirmation: null,
})

const onSubmit = async () => {
  try {
    await submit('POST', '/auth/register', { baseURL: '', key: 'signup-form' })
    emit('done')
  }
  catch {
    // noop
  }
}
</script>
