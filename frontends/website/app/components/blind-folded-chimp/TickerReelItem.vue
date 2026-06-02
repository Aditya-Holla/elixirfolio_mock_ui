<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core'

defineProps<{
  ticker: object
}>()

const emit = defineEmits(['setCustomSymbol'])

const tickerRef = ref()
const isEditing = ref(false)

const onEdit = () => {
  isEditing.value = true
}

const onKeyDown = useDebounceFn(() => {
  emit('setCustomSymbol', tickerRef.value.innerText)
}, 300)
</script>

<template>
  <span
    ref="tickerRef"
    :contenteditable="isEditing"
    class="uppercase text-gray-500"
    :class="isEditing ? '' : 'cursor-text'"
    @click="onEdit"
    @keydown="onKeyDown"
    @keydown.enter="isEditing = false"
  >
    {{ ticker.symbol }}
  </span>
</template>

<style scoped></style>
