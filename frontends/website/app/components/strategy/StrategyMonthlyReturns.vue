<template>
  <span class="flex justify-end text-xs">Updated daily at 9 PM EST</span>
  <PerformanceTable
    v-if="monthlyReturns"
    class="mt-4"
    :performances="monthlyReturns"
    :default-period="defaultPeriod"
  />
  <div
    v-if="pending"
    class="flex justify-center"
  >
    <UIcon
      name="i-lucide-loader-circle"
      class="animate-spin text-3xl text-blue-500"
    />
  </div>
</template>

<script setup lang="ts">
import PerformanceTable from '~/components/performance-table/PerformanceTable.vue'

const props = withDefaults(
  defineProps<{
    version: object
    strategy: object
    defaultPeriod?: number
  }>(),
  { defaultPeriod: 5 },
)

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const headers = {
  Authorization: `Bearer ${MTE_TOKEN}`,
}

const { data: monthlyReturns, pending } = useResource(
  `${MTE_BASE_URL}/strategies/${props.strategy.id}/monthly-returns`,
  { headers, params: { version: props.version?.id } },
)
</script>
