<template>
  <RestrictedContentOverlay
    :is-restricted="!_isLoggedIn"
  >
    <template #content>
      <slot
        name="content"
        :show-login-modal="showLoginModal"
      >
        <span class="inline-block rounded-full bg-red-50 p-4">
          <UIcon
            name="i-lucide-lock-keyhole"
            class="text-2xl text-red-300"
          />
        </span>
        <h3 class="mt-4 text-lg font-bold">
          Restricted Content
        </h3>
        <p class="mt-2">
          {{ message }}.
        </p>
        <SubmitButton
          class="mt-4"
          @click.stop="showLoginModal"
        >
          Login
        </SubmitButton>
      </slot>
    </template>
    <slot />
  </RestrictedContentOverlay>

  <VueModal
    v-model="isShowLoginForm"
    hide-close-button
    disable-actions
  >
    <UserRegistration
      class="mt-8"
      @done="onLoggedIn"
    />
  </VueModal>
</template>

<script setup lang="ts">
import VueModal from '~/components/app/ui/VueModal.vue'
import UserRegistration from '~/components/user-registration/UserRegistration.vue'
import SubmitButton from '~/components/app/form/SubmitButton.vue'

const props = defineProps({
  message: {
    type: String,
    default: 'Please login to view content',
  },
  bypass: {
    type: Boolean,
    default: false,
  },
})

const { isLoggedIn } = useAuth()

const _isLoggedIn = computed(() => {
  if (props.bypass) {
    return true
  }
  return isLoggedIn.value
})
const emit = defineEmits(['loggedIn'])

const isShowLoginForm = ref(false)

const onLoggedIn = () => {
  isShowLoginForm.value = false
  emit('loggedIn')
}

const showLoginModal = () => {
  isShowLoginForm.value = true
}
</script>
