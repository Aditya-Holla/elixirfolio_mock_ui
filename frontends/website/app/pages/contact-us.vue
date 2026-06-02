<template>
  <div class="container flex h-full flex-1 flex-col items-center justify-center py-24">
    <h3 class="text-center text-4xl">
      Contact Us
    </h3>

    <TheDivider class="mt-4 w-24" />

    <address class="mt-8 space-y-8 text-lg not-italic">
      <div class="flex items-center space-x-4">
        <UIcon
          name="i-lucide-mail"
          class="text-xl text-primary-500"
        />

        <div>
          <label class="text-base text-gray-600">Email:</label>
          <a
            href="mailto:tellmemore@mystockdna.com"
            class="block"
          >
            tellmemore@mystockdna.com
          </a>
        </div>
      </div>

      <div class="flex items-center space-x-4">
        <UIcon
          name="i-lucide-phone"
          class="text-xl text-primary-500"
        />
        <div>
          <label class="text-base text-gray-600">Phone:</label>
          <div>+1-214-621-3605</div>
        </div>
      </div>
    </address>
  </div>
</template>

<script setup lang="ts"></script>

<script>
import TheDivider from '../components/app/ui/TheDivider'

export default {
  components: { TheDivider },
}
</script>
