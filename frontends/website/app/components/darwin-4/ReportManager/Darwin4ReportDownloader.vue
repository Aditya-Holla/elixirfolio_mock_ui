<template>
  <UDropdownMenu :items="downloadItems">
    <UTooltip text="Performance, holdings & historical data">
      <UButton
        :loading="isReportDownloading"
        label="Factsheets"
        color="primary"
        variant="subtle"
        size="xs"
        icon="i-lucide-download"
      />
    </UTooltip>
  </UDropdownMenu>

  <Darwin4AllocationReportModal
    v-model="isShowAllocationReportModel"
    :date-options="dateOptions"
    @download="onDownloadAllocationReport"
    @close="isShowAllocationReportModel = false"
  />
</template>

<script setup lang="ts">
const props = defineProps({
  result: {
    type: Object,
    required: true,
  },
  returnsUrl: {
    type: String,
    required: true,
  },
  optimizationId: {
    type: String,
    required: true,
  },
})

const { isLoggedIn } = useAuth()
const router = useRouter()

const {
  isReportDownloading,
  onDownloadFullReport,
  allocationReportDownloader,
} = useReportDownloader('Darwin_v4', props.result, props.returnsUrl)

const { onDownloadAllocationReport, dateOptions } = allocationReportDownloader()

const isShowAllocationReportModel = ref(false)

const downloadItems = computed(() => [
  {
    label: 'Model Report – PDF',
    disabled: !isLoggedIn.value,
    onSelect: () => {
      const routeData = router.resolve({
        name: 'darwin-report',
        query: {
          optimization_id: props.optimizationId,
          engine: 4,
        },
      })
      window.open(routeData.href, '_blank')
    },
  },
  {
    label: 'Model Report – Excel',
    onSelect: () => onDownloadFullReport(),
  },
  {
    label: 'Allocation Report - Excel',
    disabled: !isLoggedIn.value,
    onSelect: () => { isShowAllocationReportModel.value = true },
  },
])
</script>
