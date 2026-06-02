<script setup lang="ts">
import type { Component } from 'vue'
import { RichTextParagraph, RichTextImage, RichTextHeader, RichTextDelimiter, RichTextWarning, RichTextNestedList, RichTextQuote } from '#components'

defineProps<{
  content: object
}>()

const components: Component = {
  paragraph: RichTextParagraph,
  image: RichTextImage,
  header: RichTextHeader,
  delimiter: RichTextDelimiter,
  warning: RichTextWarning,
  list: RichTextNestedList,
  quote: RichTextQuote,
}

const editorContent = ref(null)

const { externalizeAllLinks } = useRichTextHelpers()

onMounted(() => {
  externalizeAllLinks(editorContent.value)
})
</script>

<template>
  <div
    ref="editorContent"
    class="editor-content space-y-4"
  >
    <Component
      :is="components[block.type]"
      v-for="block in content.blocks"
      :key="block.id"
      :data="block.data"
    />
  </div>
</template>

<style>
.editor-content a {
  color: var(--color-blue-500);
}
</style>
