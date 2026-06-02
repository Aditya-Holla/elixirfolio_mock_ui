<template>
  <div class="container flex-1 py-4 text-sm">
    <PortfolioHeader
      title="MTE Portfolios"
      img-src="/partners/my-time-equity.png"
    >
      <template #description>
        <p>
          These are the portfolios that are available through our partner
          myTimeEquity (<a
            href="https://www.mytimeequity.com"
            target="_blank"
            class="text-blue-500"
          >
            www.mytimeequity.com </a>). Portfolios include ones that are quantitatively managed and ones
          that are managed actively by the mytimeequity portfolio management
          team.
        </p>
      </template>
    </PortfolioHeader>

    <PortfolioBody
      v-model:view-type="viewType"
      class="mt-8"
      :index-name-transformer="indexNameTransformer"
    >
      <PortfoliosList
        v-model:view-type="viewType"
        partner-type="my-time-equity"
        title="MTE Models (Pai)"
        :name-transformer="nameTransformer"
        disable-view-switching
        class="mt-8"
        @select="navigateTo(`${route.path}/${$event?.id}`)"
      />

      <PortfoliosList
        v-model:view-type="viewType"
        partner-type="my-stock-dna"
        title="MyStockDNA Quant Models"
        disable-view-switching
        class="mt-8"
        @select="navigateTo(`${route.path}/${$event?.id}`)"
      />
    </PortfolioBody>
  </div>
</template>

<script setup lang="ts">
const route = useRoute()
const viewType = ref('1')

const nameTransformer = (portfolio: object) => {
  return portfolio?.name?.replace('M - ', '')
}

const indexNameTransformer = (ticker: object) => `${ticker?.symbol}`
</script>
