<script setup lang="ts">
const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
})
const darwinState = inject('configuration')
const { isLoggedIn } = useAuth()
const toast = useToast()
const router = useRouter()
const { selectedRiskLevelOptions } = useDarwin5ParameterOptions()

const isShowModal = ref(false)
const isLoading = ref(false)
const riskLevelsOptions = ref(selectedRiskLevelOptions(darwinState?.value?.configuration?.risk_levels || []))
const reportTypeOptions = computed(() => [
  { label: 'Fact Sheet - PDF', value: 'analysis_report', disabled: !isLoggedIn.value },
  { label: 'Model Report - Excel', value: 'complete_report' },
  { label: 'Performance Report - CSV', value: 'performance_report' },
  { label: 'Allocation Report - CSV', value: 'allocation_report' },
])

const selectedRiskLevel = ref(riskLevelsOptions.value[0]?.value)
const selectedReportType = ref(reportTypeOptions.value[0]?.value)
const allocationDate = ref<string>(new Date().toISOString().split('T')[0])

const downloadFile = (filename: string, fileContent: Blob) => {
  const downloadURL = window.URL.createObjectURL(fileContent)

  const link = document.createElement('a')
  link.style.display = 'none'
  link.href = downloadURL
  link.download = filename
  link.click()
  link.remove()

  window.URL.revokeObjectURL(downloadURL)
}

const onDownload = async () => {
  if (selectedReportType.value === 'analysis_report') {
    const routeData = router.resolve({
      name: 'darwin-report',
      query: {
        optimization_id: props.optimizationId,
        engine: 5,
        risk_level: String(selectedRiskLevel.value),
      },
    })
    window.open(routeData.href, '_blank')
    isShowModal.value = false
    return
  }

  isLoading.value = true
  let filename: string | undefined = 'analysis-report'
  try {
    const { data, error } = await usePost(
      '/optimize/darwin-v5/analysis-report',
      {
        optimization_id: props.optimizationId,
        report_type: selectedReportType.value,
        report_configuration: {
          risk_level: selectedRiskLevel.value,
          ...(selectedReportType.value === 'allocation_report' ? { allocation_date: allocationDate.value } : {}),
        },
        report_data: null,
      },
      {
        onResponse: (event) => {
          const response: Response = event.response
          const contentDisposition: string | null = response.headers.get('content-disposition')
          if (contentDisposition) {
            const _contentDisposition: string[] = contentDisposition.split('filename=')
            if (_contentDisposition.length > 0) {
              filename = _contentDisposition[1]
            }
          }
          response?.headers?.get('content-disposition')
        },
      },
    )

    if (data?.constructor == Blob) {
      downloadFile(filename, data)
    }

    if (data?.constructor == String) {
      const blob = new Blob([data], { type: 'text/csv' })
      downloadFile(filename, blob)
    }

    if (error) {
      toast.add({ title: 'Failed to generate report.', color: 'error' })
      return
    }
    isShowModal.value = false
  }
  finally {
    isLoading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="isShowModal"
    title="Download Report"
    description="Select and download your curated portfolio report"
    :ui="{ footer: 'justify-end gap-4', content: 'lg:min-w-fit' }"
  >
    <template #body>
      <form @submit.prevent="">
        <div class="grid grid-cols-none gap-4 lg:grid-cols-2">
          <SelectField
            v-model="selectedRiskLevel"
            label="Risk Level"
            class="lg:w-52"
            :options="riskLevelsOptions"
            :can-clear="false"
          />

          <SelectField
            v-model="selectedReportType"
            label="Report Type"
            class="lg:w-64"
            :options="reportTypeOptions"
            :can-clear="false"
          />

          <InputField
            v-if="selectedReportType === 'allocation_report'"
            v-model="allocationDate"
            label="Allocation Date"
            type="date"
            class="lg:w-52"
          />
        </div>
      </form>
    </template>

    <template #footer>
      <UButton
        color="neutral"
        label="Cancel"
        @click="isShowModal = false"
      />
      <UButton
        :label="selectedReportType === 'analysis_report'? 'Review':'Download'"
        :loading="isLoading"
        :icon="selectedReportType === 'analysis_report'? 'i-lucide-scan-eye':'i-lucide-download'"
        @click="onDownload"
      />
    </template>

    <UTooltip text="Performance, holdings & historical data">
      <UButton
        label="Factsheets"
        color="primary"
        variant="subtle"
        size="sm"
        icon="i-lucide-download"
      />
    </UTooltip>
  </UModal>
</template>
