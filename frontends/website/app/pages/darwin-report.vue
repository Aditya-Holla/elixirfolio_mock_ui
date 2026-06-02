<script setup lang="ts">
import { Darwin4ReportTemplate, Darwin5ReportTemplate } from '#components'

definePageMeta({
  layout: false,
})

const { public: { REPORT_SERVER_SUBDOMAIN } } = useRuntimeConfig()

const toast = useToast()
const route = useRoute()
const query = route.query
const isDownloading = ref(false)
const isLoading = ref(true)
const reportTemplateID = 'report-result'

const isResultModeEnabled = ref(query?.result_mode == 'true' || false)
const optimizationId = ref(String(query?.optimization_id || ''))

const darwinReportTemplates: { [key: number]: Component } = {
  4: Darwin4ReportTemplate,
  5: Darwin5ReportTemplate,
}

const darwinReportTemplate: ComputedRef<Component | undefined> = computed(() =>
  darwinReportTemplates[Number(query?.engine)],
)
const layout = computed(() =>
  isResultModeEnabled.value ? 'darwin-only-result' : 'default',
)

const showErrorToast = () => {
  toast.add({
    title: 'Error',
    description: 'Failed to generate report.',
    color: 'error',
  })
}

const strategyName = ref(String(query?.strategy_name || 'Darwin Optimized Model Portfolio'))

const onGenerateReport = async () => {
  isDownloading.value = true
  try {
    const { capture } = useCapturePageContent(reportTemplateID)

    const content = await capture()
    if (!content) {
      showErrorToast()
      return
    }

    const { data, error } = await usePost(`https://${REPORT_SERVER_SUBDOMAIN}/render-pdf`,
      {
        html: content.html,
        styles: content.styles,
        pageSettings: {
          format: 'A4',
          displayHeaderFooter: true,
          margin: { top: '0px', bottom: '32px', left: '0px', right: '0px' },
          headerTemplate: '<div></div>',
          footerTemplate: `
            <style>
              #footer { padding: 0 !important; }
            </style>

            <div style="width: 100%; font-size: 9px; padding: 10px 20px; background-color: #334155; color: #f8fafc; display: flex; justify-content: space-between; align-items: center; -webkit-print-color-adjust: exact; print-color-adjust: exact;">
              <span>${strategyName.value} | Source: MyStockDNA | Past performance is not indicative of future results</span>
              <span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span>
            </div>
          `,
        },
      },
      {
        options: {
          key: 'render-pdf',
        },
      })

    if (data?.constructor === Blob) {
      const downloadURL = window.URL.createObjectURL(data)

      const link = document.createElement('a')
      link.style.display = 'none'
      link.href = downloadURL
      link.download = 'analysis_report.pdf'
      link.click()
      link.remove()

      window.URL.revokeObjectURL(downloadURL)
    }

    if (error) {
      showErrorToast()
      return
    }
  }
  catch {
    showErrorToast()
  }
  finally {
    isDownloading.value = false
  }
}
</script>

<template>
  <NuxtLayout :name="layout">
    <div
      class="container flex justify-center print:max-w-full"
    >
      <component
        :is="darwinReportTemplate"
        :id="reportTemplateID"
        v-model:is-loading="isLoading"
        v-model:title="strategyName"
        :optimization-id="optimizationId"
        :result-mode="isResultModeEnabled"
      >
        <template #additional_option>
          <UButton
            icon="i-lucide-download"
            size="sm"
            color="primary"
            variant="solid"
            label="Download PDF"
            :disabled="isLoading"
            :loading="isDownloading"
            @click.stop="onGenerateReport"
          />
        </template>
      </component>
    </div>

    <UModal
      :open="isDownloading"
      :dismissible="false"
    >
      <template #content>
        <div class="flex flex-col items-center justify-center p-10">
          <UIcon
            name="i-lucide-file-text"
            class="size-12 text-info-800 mb-4"
          />
          <h3 class="text-xl font-bold text-slate-800">
            Generating Analysis Report
          </h3>
          <p class="mt-2 text-slate-500">
            Please wait while we prepare your PDF...
          </p>

          <UProgress
            animation="swing"
            class="mt-8 w-full max-w-xs"
            color="primary"
          />
        </div>
      </template>
    </UModal>

    <UModal
      :open="isLoading"
      :dismissible="false"
    >
      <template #content>
        <div class="flex flex-col items-center justify-center p-10">
          <UIcon
            name="i-lucide-chart-line"
            class="size-12 text-info-800 mb-4"
          />
          <h3 class="text-xl font-bold text-slate-800">
            Analyzing
          </h3>
          <p class="mt-2 text-slate-500">
            Please wait till we generate the report...
          </p>

          <UProgress
            animation="swing"
            class="mt-8 w-full max-w-xs"
            color="primary"
          />
        </div>
      </template>
    </UModal>
  </NuxtLayout>
</template>
