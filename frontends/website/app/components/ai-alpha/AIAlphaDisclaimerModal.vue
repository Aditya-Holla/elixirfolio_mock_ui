<script setup lang="ts">
const props = withDefaults(defineProps<{
  onAccept?: () => void
  onReject?: () => void
}>(), {})

const open = defineModel('open', { type: Boolean, required: true })

const onOpenAIAlphaPage = () => {
  open.value = false
  navigateTo('https://www.my-aialpha.com/', { external: true, open: { target: '_blank' } })
}

const _onReject = () => {
  if (props.onReject) {
    props.onReject()
    return
  }
  open.value = false
}

const _onAccept = () => {
  if (props.onAccept) {
    props.onAccept()
    return
  }

  onOpenAIAlphaPage()
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Disclaimer"
    description="Please read the AI Alpha disclaimer before proceeding"
    :dismissible="false"
    :ui="{ content: 'lg:min-w-1/2 p-4 lg:p-8', overlay: 'bg-black/80 ' }"
  >
    <template #content>
      <div>
        <h2 class="font-bold text-2xl">
          Disclaimer
        </h2>

        <div class="mt-4 text-gray-500 space-y-4">
          <p>
            AiAlpha is a separate registered investment adviser that may access MyStockDNA’s research tools for its own internal use. MyStockDNA is not an investment adviser and does not provide investment advice, recommendations, or portfolio management services.
          </p>
          <p>
            MyStockDNA does not recommend any specific adviser or assess the suitability of any adviser or strategy. Any advisory services are provided solely by AiAlpha.
          </p>

          <p>
            There is common ownership between MyStockDNA and AiAlpha, as disclosed in AiAlpha’s Form ADV.
          </p>

          <p>By clicking Accept, you acknowledge that any advisory services are provided only by AiAlpha.</p>

          <p>Do you wish to proceed?</p>
        </div>

        <div class="mt-8 space-x-4 flex justify-end">
          <UButton
            label="Cancel"
            color="neutral"
            variant="subtle"
            @click="_onReject"
          />
          <UButton
            label="I accept"
            color="info"
            variant="solid"
            @click="_onAccept"
          />
        </div>
      </div>
    </template>
  </UModal>
</template>
