<template>
  <div class="mt-4">
    <h1 class="text-2xl font-bold">
      {{ symbol }}
    </h1>

    <Tabs class="mt-4">
      <TabItem title="Performance">
        <PerformanceChart
          :highlight-entity="highlightEntity"
          default-start-date="2005-01-01"
          allow-add-indicator
        />
      </TabItem>

      <TabItem title="Monthly Returns">
        <IndexMonthlyReturns :symbol="symbol" />
      </TabItem>
    </Tabs>
  </div>
</template>

<script setup lang="ts">
import Tabs from '~/components/app/ui/tabs/Tabs.vue'
import TabItem from '~/components/app/ui/tabs/TabItem.vue'
import PerformanceChart from '~/components/chart/PerformanceChart.vue'

const props = defineProps<{
  symbol: string
}>()

const symbol = computed(() => String(props.symbol || '').toUpperCase())

const highlightEntity = computed(() => ({
  id: symbol.value,
  type: 'ticker',
  name: symbol.value,
}))
</script>
