<script setup lang="ts">
const toast = useToast()

const emit = defineEmits(['add:player'])

const processing = ref(false)
const showModal = ref(false)
const selectedFiles: Ref<File[]> = ref([])

const onUpload = async () => {
  if (selectedFiles.value.length < 1) {
    toast.add({ title: 'Please select the csv file.', color: 'warning' })
    return
  }

  for (let index = 0; index < selectedFiles.value.length; index++) {
    const file = selectedFiles.value[index]

    if (!file) continue

    if (!file.name.endsWith('.csv')) continue

    const fileName = file.name

    const { data: S3Data, error: S3Error } = await useGet('/s3/upload-custom-player-performance', { params: { file_name: fileName, file_type: 'text/csv' } })

    if (S3Error) continue

    const reader = new FileReader()
    reader.onload = async (event: ProgressEvent<FileReader>) => {
      const csvData = event?.target?.result

      processing.value = true

      try {
        await $fetch(S3Data?.upload_url, { method: 'PUT', body: csvData, headers: { 'content-type': 'text/csv' } })
      }
      catch {
        processing.value = false
        toast.add({ title: `Failed to upload`, description: `${fileName}`, color: 'error' })
        return
      }

      processing.value = false

      const player = {
        id: S3Data?.player_id,
        name: fileName.replace('.csv', ''),
      }

      emit('add:player', player)
    }
    reader.readAsText(file)
  }

  onClose()
}

const onOpenModal = () => {
  showModal.value = true
}

const onClose = () => {
  showModal.value = false
  selectedFiles.value = []
}
</script>

<template>
  <div>
    <UButton
      icon="i-lucide-file-plus-corner"
      variant="soft"
      label="Custom Players"
      :loading="processing"
      @click.stop="onOpenModal"
    />

    <VueModal
      v-model="showModal"
      :button-text="{ confirm: 'Upload' }"
      v-bind="$attrs"
      :processing="processing"
      title="Upload Performance"
      @confirm="onUpload"
      @close="onClose"
    >
      <UFileUpload
        v-model="selectedFiles"
        icon="i-lucide-file-spreadsheet"
        label="Drop your files here"
        description="Only CSV file"
        layout="list"
        multiple
        :interactive="false"
        class="min-h-48"
        accept=".csv"
      >
        <template #actions="{ open }">
          <UButton
            label="Select files"
            icon="i-lucide-upload"
            color="neutral"
            variant="outline"
            @click="open()"
          />
        </template>

        <template #files-bottom="{ removeFile, files }">
          <UButton
            v-if="files?.length"
            label="Remove all files"
            color="error"
            @click="removeFile()"
          />
        </template>
      </UFileUpload>
    </VueModal>
  </div>
</template>
