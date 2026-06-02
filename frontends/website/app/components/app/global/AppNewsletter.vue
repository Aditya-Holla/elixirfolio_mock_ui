<template>
  <div
    class="lg:items-center container z-30 -mb-10 rounded-lg border border-gray-200 bg-gray-50 p-12 shadow-lg lg:flex"
  >
    <div class="text-center lg:w-1/2 lg:text-left">
      <div class="flex items-center justify-center space-x-2 lg:justify-start">
        <UIcon
          name="i-lucide-mail"
          class="text-2xl text-gray-400"
        />
        <h3 class="text-xl font-semibold">
          Join Our Newsletter
        </h3>
      </div>
      <span class="text-sm text-gray-600">
        Stay updated on our market commentaries and join us as we explore how smarter risk management leads to better returns, even with average stocks.
      </span>
    </div>

    <div class="lg:max-w-auto mt-4 flex justify-center lg:mt-0 lg:w-1/2">
      <!-- <div class="lg:max-w-auto flex w-full max-w-[32rem] flex-col lg:flex-row">
        <InputField
          v-model="state.email"
          type="email"
          container-classes="w-full"
          class="h-full w-full flex-1 text-sm lg:rounded-r-none lg:border-r-0"
          placeholder="Enter your email address"
          field-key="email"
        />
        <button
          class="mt-4 rounded-sm bg-amber-500 px-14 py-2 text-sm font-bold text-white transition-all duration-300 hover:bg-amber-600 lg:mt-0 lg:rounded-l-none"
          @click.stop="onSubscriptionRequest"
        >
          Subscribe
        </button>
      </div> -->

      <iframe
        src="https://winningbynotlosing.substack.com/embed"
        frameborder="0"
        scrolling="no"
        height="160"
        class="w-full flex-1 rounded-lg"
      />
    </div>

    <VueModal
      v-model="isShowModal"
      :dismissible="false"
      hide-close-button
    >
      <div class="flex flex-col items-center justify-center">
        <UIcon
          name="i-lucide-mail"
          class="text-5xl text-amber-500"
        />
        <h3 class="mt-4 text-center text-xl font-bold">
          Thank you for subscribing.
        </h3>
      </div>

      <template #actions>
        <div class="flex justify-center">
          <SubmitButton
            class="mt-4 px-12"
            @click.stop="isShowModal = false"
          >
            Ok
          </SubmitButton>
        </div>
      </template>
    </VueModal>
  </div>
</template>

<script setup lang="ts">
import VueModal from '~/components/app/ui/VueModal.vue'
import SubmitButton from '~/components/app/form/SubmitButton.vue'

const toast = useToast()

const isShowModal = ref(false)

const { submit } = useForm('newsletterForm', { email: null })

const onSubscriptionRequest = async () => {
  try {
    await submit('POST', '/news-letter-subscription', { key: 'news-letter' })
    isShowModal.value = true
  }
  catch {
    toast.add({ title: 'Failed to subscribe.', color: 'error' })
  }
}
</script>
