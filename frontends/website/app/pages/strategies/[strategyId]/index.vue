<template>
  <div class="container">
    <PartnerPortfolio
      :portfolio-id="String(route.params.strategyId)"
      :index-page-link="{
        name: 'Strategies',
        to: '/strategies',
      }"
      entity-type="signal-account"
      account-type="signal-account"
      :disable-breadcrumb-links="layout != 'default'"
      allow-performance-chart-indicators
    >
      <template #additional_options>
        <UTooltip text="Share">
          <UButton
            color="primary"
            variant="ghost"
            size="sm"
            icon="i-lucide-share-2"
            @click="isShareOpen = true"
          />
        </UTooltip>
        <ShareComposerModal
          v-model:open="isShareOpen"
          :canonical-url="shareUrl"
          :title="entity?.name ?? 'myStockDNA'"
          :summary-text="shareSummaryText"
          :get-image-file="getShareImageFile"
        />
        <UTooltip text="Performance, holdings & historical data">
          <UButton
            label="FactSheet"
            color="primary"
            variant="subtle"
            size="sm"
            icon="i-lucide-download"
            @click="navigateTo(`/strategies/${route.params.strategyId}/report`, { open: { target: '_blank' } })"
          />
        </UTooltip>
      </template>
    </PartnerPortfolio>
  </div>
</template>

<script setup lang="ts">
provide('configuration', ref({ exchange: 'usa' }))

definePageMeta({
  middleware(to) {
    to.meta.layout = to.query?.minimal_layout === '1' ? false : 'default'
  },
})

const route = useRoute()
const layout = computed(() => route.query?.minimal_layout === '1' ? false : 'default')

const { entity } = useEntitySeoMeta(route.params.strategyId, 'signal-account')

const isShareOpen = ref(false)

const shareUrl = computed(() => {
  if (!import.meta.client) return ''
  const domain = window.location.host
  const scheme = domain.endsWith('.test') ? 'http' : 'https'
  return `${scheme}://${domain}/strategies/${encodeURIComponent(String(route.params.strategyId))}`
})

const shareSummaryText = computed(() =>
  buildShareText('Check out this strategy performance on myStockDNA.'),
)

const getShareImageFile = async (): Promise<File | null> => {
  if (!import.meta.client) return null
  try {
    const res = await fetch(`/entity-og-image/${encodeURIComponent(String(route.params.strategyId))}?type=signal-account`)
    if (!res.ok) return null
    const blob = await res.blob()
    return new File([blob], `${entity.value?.name ?? 'strategy'}-sparkline.png`, { type: 'image/png' })
  }
  catch {
    return null
  }
}
</script>
