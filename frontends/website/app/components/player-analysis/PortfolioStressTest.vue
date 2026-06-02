<script setup lang="ts">
const props = defineProps({
  optimizationId: {
    type: String,
    required: true,
  },
})

const toast = useToast()

const isLoading = ref(false)
const stressTestResult = ref({})

const performStressTest = async () => {
  isLoading.value = true

  try {
    const { data, error } = await usePost(
      `/player-analysis`,
      {
        optimization_id: props.optimizationId,
        analysis_type: 'portfolio_stress_test',
      },
      {
        options: {
          key: 'player-analysis',
        },
      },
    )

    if (error) {
      toast.add({ title: 'Something went wrong.', color: 'error' })
      return
    }

    stressTestResult.value = JSON.parse(data?.data || {})
  }
  finally {
    isLoading.value = false
  }
}

const headers = ref([
  { name: 'Events' },
  { name: 'Stress Period Start' },
  { name: 'Stress Period End' },
  { name: 'Portfolio Return (%)', align: 'right' },
  { name: 'SPY Return (%)', align: 'right' },
])

onMounted(async () => {
  await performStressTest()
})

const performanceStyle = (entity: string | number): string => {
  if (entity?.constructor === Number) {
    let style = 'text-right font-bold'
    if (entity > 0) {
      style += ' text-green-600'
    }
    if (entity < 0) {
      style += ' text-red-500'
    }
    return style
  }
  return 'text-left'
}
</script>

<template>
  <div class="overflow-x-auto">
    <h3 class="text-lg font-bold text-gray-700">
      Stress Test
    </h3>

    <table
      v-if="!isLoading"
      id="portfolio_stress_test"
      class="mt-4 w-full border text-sm"
    >
      <thead>
        <tr>
          <td
            v-for="header in headers"
            :key="header.name"
            class="bg-gray-100 p-2 font-bold"
            :class="header?.align === 'right' ? 'text-right' : 'text-left'"
          >
            {{ header.name }}
          </td>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(event, index) in stressTestResult?.index"
          :key="index"
        >
          <td class="bg-gray-100 p-2 font-bold">
            {{ event }}
          </td>
          <td
            v-for="entity in stressTestResult?.data[index]"
            :key="entity"
            class="relative p-2"
            :class="performanceStyle(entity)"
          >
            {{ entity }}
          </td>
        </tr>
        <tr v-if="stressTestResult?.index?.length === 0">
          <td
            colspan="5"
            class="py-8 text-center"
          >
            Stress test data not available.
          </td>
        </tr>
      </tbody>
    </table>
    <div
      v-else
      class="my-24 text-center"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="animate-spin text-5xl text-blue-500"
      />
    </div>
  </div>
</template>
