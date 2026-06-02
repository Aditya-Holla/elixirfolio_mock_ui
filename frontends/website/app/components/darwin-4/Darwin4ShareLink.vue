<template>
  <UButton
    :color="copied?'success':'neutral'"
    icon="i-lucide-share-2"
    :label="copied?'Copied':'Share Link'"
    variant="soft"
    :ui="{ base: 'w-32 justify-center py-3' }"
    @click="copy(link)"
  />
</template>

<script setup lang="ts">
const props = defineProps<{
  parameters: object
  indicators: object[]
}>()

const link = computed(() =>
  useDarwin4ShareLink(props.parameters, props.indicators),
)

const { copy, copied } = useClipboard()
</script>
