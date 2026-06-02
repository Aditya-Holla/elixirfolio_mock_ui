<script setup lang="ts">
const props = withDefaults(defineProps<{
  open: boolean
  group?: object
}>(), {})
const emit = defineEmits(['refresh', 'update:open', 'close'])
const toast = useToast()

const isOpened = computed({
  get() {
    return props.open
  },
  set(isOpen) {
    emit('update:open', isOpen)
  },
})

const { state, processing, form, submit } = useForm('group-form', {
  name: props.group?.name || null,
  description: props.group?.description || null,
})

const onSubmit = async () => {
  let url = '/groups'
  let method = 'POST'
  let description = 'Created new group.'

  if (props.group) {
    url = `/groups/${props.group?.id}`
    method = 'PUT'
    description = 'Group updated successfully.'
  }

  try {
    await submit(method, url)
  }
  catch (error) {
    toast.add({ title: 'Error', description: 'Failed to submit the form.', color: 'error' })
    return
  }

  toast.add({ title: 'Success', description, color: 'success' })

  isOpened.value = false
  emit('close', true)
}

const onClose = () => {
  isOpened.value = false
  emit('close', false)
}
</script>

<template>
  <UModal
    v-model:open="isOpened"
    :title="group?'Update Group':'Add Group'"
    :ui="{ footer: 'justify-end' }"
    :close="{ onClick: onClose }"
  >
    <template #body>
      <UForm
        ref="group-form"
        class="space-y-4"
        :state="state"
      >
        <UFormField
          label="Name"
          name="name"
        >
          <UInput v-model="state.name" />
        </UFormField>

        <UFormField
          name="description"
        >
          <RichTextEditor
            v-model="state.description"
            :show-preview="state.description!=null"
            name="Description"
            field-key="description"
            label="Description"
            class="mt-4"
          />
        </UFormField>
      </UForm>
    </template>

    <template #footer>
      <div class="flex gap-2">
        <UButton
          color="neutral"
          label="Cancel"
          @click="onClose"
        />
        <UButton
          :label="group?'Update':'Create'"
          :loading="processing"
          @click="onSubmit"
        />
      </div>
    </template>
  </UModal>
</template>
