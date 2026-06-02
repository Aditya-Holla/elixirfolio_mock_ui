<template>
  <div>
    <UTooltip text="Share">
      <UButton
        color="primary"
        variant="ghost"
        icon="i-lucide-share-2"
        @click="isModalOpen = true"
      />
    </UTooltip>

    <ShareComposerModal
      v-model:open="isModalOpen"
      :canonical-url="canonicalUrl"
      :title="title"
      :summary-text="summaryText"
      :get-image-file="getImageFile"
      @shared="emit('shared', $event)"
    />
  </div>
</template>

<script setup lang="ts">
defineProps<{
  canonicalUrl: string
  title: string
  summaryText: string
  getImageFile?: () => Promise<File | null>
}>()

const emit = defineEmits<{
  shared: [channel: string]
}>()

const isModalOpen = ref(false)
</script>
