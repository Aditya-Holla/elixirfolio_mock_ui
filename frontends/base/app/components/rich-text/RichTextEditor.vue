<script setup lang="ts">
import type { OutputData } from '@editorjs/editorjs'
import EditorJS from '@editorjs/editorjs'
import SimpleImage from '@editorjs/simple-image'
import Header from '@editorjs/header'
import Checklist from '@editorjs/checklist'
import Warning from '@editorjs/warning'
import NestedList from '@editorjs/nested-list'
import Delimiter from '@editorjs/delimiter'
import Quote from '@editorjs/quote'

const props = withDefaults(defineProps<{
  modelValue?: OutputData
  name: string
  label?: string
  readOnly?: boolean
  showPreview?: boolean
}>(), {
  showPreview: false,
})

const emit = defineEmits(['update:modelValue'])
const preview = ref(props.showPreview)

let editor: EditorJS | null = null

const save = useDebounceFn(async () => {
  const data = await editor?.save()

  emit('update:modelValue', data)
}, 500)

onMounted(() => {
  try {
    editor = new EditorJS({
      holder: props.name,
      onChange: save,
      data: props.modelValue ?? null,
      readOnly: props.readOnly,
      tools: {
        image: {
          class: SimpleImage,
          inlineToolbar: true,
        },
        header: Header,
        list: {
          class: NestedList,
          inlineToolbar: true,
          config: {
            defaultStyle: 'unordered',
          },
        },
        checklist: {
          class: Checklist,
          inlineToolbar: true,
        },
        warning: {
          class: Warning,
          inlineToolbar: true,
          config: {
            titlePlaceholder: 'Title',
            messagePlaceholder: 'Message',
          },
        },
        delimiter: Delimiter,
        quote: {
          class: Quote,
          inlineToolbar: true,
          config: {
            quotePlaceholder: 'Enter a quote',
            captionPlaceholder: 'Quote\'s author',
          },
        },
      },
    })
  }
  catch (e) {}
})
</script>

<template>
  <div>
    <div
      class="flex"
      :class="label ? 'justify-between' : 'justify-end'"
    >
      <label
        v-if="label"
        class="text-sm"
      >{{ label }}</label>
      <button
        class="text-sm text-blue-500 print:hidden"
        @click="preview = !preview"
      >
        {{ preview ? 'edit' : 'preview' }}
      </button>
    </div>
    <RichTextRenderer
      v-if="modelValue !=null"
      :content="modelValue"
      class="mt-4 print:block"
      :class="{ hidden: !preview }"
    />
    <div
      class="print:hidden"
      :class="{ hidden: preview }"
    >
      <div
        :id="name"
        :class="{ 'rounded border p-2': !readOnly }"
        v-bind="$attrs"
        class="mt-1"
      />
    </div>
  </div>
</template>

<style lang="css">
@reference "~~/../base/app/assets/styles/main.css";
.codex-editor .ce-header {
  @apply font-bold;
}

.codex-editor h1.ce-header {
  @apply text-5xl;
}

.codex-editor h2.ce-header {
  @apply text-4xl;
}

.codex-editor h3.ce-header {
  @apply text-3xl;
}

.codex-editor h4.ce-header {
  @apply text-2xl;
}

.codex-editor h5.ce-header {
  @apply text-xl;
}

.codex-editor h6.ce-header {
  @apply text-base;
}

.ce-delimiter:before {
  display: none;
  content: '***';
  font-size: 30px;
  line-height: 65px;
  height: 30px;
  letter-spacing: 0.2em;
}

.ce-delimiter {
  @apply my-8 border-t;
}
</style>
