<template>
  <div class="relative">
    <div
      v-if="isRestricted"
      class="absolute top-0 left-0 right-0 bottom-0 z-50 flex flex-col items-center justify-center bg-transparent"
    >
      <div class="rounded-sm bg-white p-8 text-center shadow-md">
        <slot
          name="content"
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
          <div class="mt-4 text-slate-500">
            <slot name="message">
              <p>
                Please contact us at <strong>tellmemore@mystockdna.com</strong> to access this data.
              </p>
            </slot>
          </div>
        </slot>
      </div>
    </div>

    <div :class="{ 'blur-[6px] min-h-60': isRestricted }">
      <slot>
        <div
          v-if="isRestricted"
          class="h-96 bg-gray-50"
        />
      </slot>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps({
  isRestricted: {
    type: Boolean,
    required: true,
  },
})
</script>
