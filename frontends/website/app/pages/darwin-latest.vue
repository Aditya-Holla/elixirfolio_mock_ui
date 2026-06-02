<script setup lang="ts">
import { Darwin4Console, Darwin5Console } from '#components'

const ENGINE_OPTIONS = [
  { label: 'Darwin 5', value: 5 },
  { label: 'Darwin 4', value: 4 },
]

const VALID_ENGINE_VALUES = ENGINE_OPTIONS.map(o => o.value)

const DARWIN_CONSOLES: Record<number, Component> = {
  4: Darwin4Console,
  5: Darwin5Console,
}

const route = useRoute()
const toast = useToast()
const { isLessThenLarge } = useScreenBreakPoints()

const query = route.query

const resolveDefaultEngine = (): number => {
  if (query.risk_levels) return 5
  if (query.hmm_map) return 4
  if (query.engine && VALID_ENGINE_VALUES.includes(Number(query.engine))) {
    return Number(query.engine)
  }
  return 5
}

const hasInvalidEngineQuery = Boolean(
  query.engine && !VALID_ENGINE_VALUES.includes(Number(query.engine)),
)
let consoleInstanceId = 0
let _portfolioAppliedEngine: number | undefined

const selectedEngine = ref(resolveDefaultEngine())
const selectedPortfolio = ref<DarwinPortfolio | null>(null)
const allocationAccessible = ref(false)
const isPortfolioLoading = ref(false)
const isDarwinPortfolioModalOpened = ref(false)
const isLoadShareLink = ref(true)
const darwinConsoleKey = ref(`darwin-console-${consoleInstanceId}`)

const isResultModeEnabled = computed(() => query.result_mode === 'true')

const optimizationId = computed(() =>
  isLoadShareLink.value && !hasInvalidEngineQuery && typeof query.optimization_id === 'string'
    ? query.optimization_id
    : undefined,
)

const savedConfigurationId = computed(() =>
  typeof query.saved_configuration_id === 'string'
    ? Number(query.saved_configuration_id)
    : undefined,
)

const darwinConsole = computed(() => DARWIN_CONSOLES[selectedEngine.value])

const reRenderConsole = () => {
  darwinConsoleKey.value = `darwin-console-${++consoleInstanceId}`
  selectedPortfolio.value = null
  allocationAccessible.value = false
  isPortfolioLoading.value = false
}

const onSelectPortfolio = (event: DarwinPortfolioSelectEvent | null) => {
  if (!event) return
  _portfolioAppliedEngine = event.engine
  selectedEngine.value = event.engine
  selectedPortfolio.value = event.portfolio
  allocationAccessible.value = Boolean(event.allocationAccessibility)
}

const onChangeEngine = () => {
  if (selectedEngine.value === _portfolioAppliedEngine) {
    _portfolioAppliedEngine = undefined
    return
  }
  _portfolioAppliedEngine = undefined
  reRenderConsole()
}

const onPortfolioLoading = (loading: boolean) => {
  isPortfolioLoading.value = loading
}

onMounted(() => {
  if (hasInvalidEngineQuery) {
    toast.add({ title: 'Error', description: 'Invalid engine type.', color: 'error' })
  }

  isLoadShareLink.value = false
})

definePageMeta({
  middleware(to) {
    to.meta.layout = to.query?.minimal_layout === '1' ? false : 'default'
  },
})
</script>

<template>
  <div class="text-sm container">
    <Darwin5Header
      v-show="!isResultModeEnabled"
      class="mt-4"
    />

    <div class="mt-8 lg:flex space-y-4 lg:space-y-0 justify-between">
      <UFieldGroup
        size="lg"
        :orientation="isLessThenLarge ? 'vertical' : 'horizontal'"
      >
        <UButton
          label="Curated Portfolios"
          variant="subtle"
          icon="i-lucide-layers"
          @click.stop="isDarwinPortfolioModalOpened = true"
        />
        <UButton
          v-if="selectedPortfolio !== null"
          :label="selectedPortfolio.group?.name"
          color="info"
          trailing-icon="i-lucide-x"
          title="Click to clear the parameters"
          @click="reRenderConsole"
        />
      </UFieldGroup>

      <UFieldGroup size="lg">
        <USelect
          v-model="selectedEngine"
          :items="ENGINE_OPTIONS"
          class="w-48"
          @change="onChangeEngine"
        />

        <UTooltip text="Reset all the parameters to default values.">
          <UButton
            icon="i-lucide-refresh-cw"
            color="neutral"
            variant="outline"
            @click.stop="reRenderConsole"
          />
        </UTooltip>
      </UFieldGroup>
    </div>

    <component
      :is="darwinConsole"
      :key="darwinConsoleKey"
      :enable-result-mode="isResultModeEnabled"
      :load-share-link="isLoadShareLink"
      :portfolio="selectedPortfolio"
      :allocation-accessible="allocationAccessible"
      :portfolio-loading="isPortfolioLoading"
      :optimization-id="optimizationId"
      :saved-configuration-id="savedConfigurationId"
    >
      <template #loading="{ isOptimizing }">
        <DarwinLoadingModal :model-value="isOptimizing" />
      </template>
    </component>

    <p
      v-show="!isResultModeEnabled"
      class="mt-8"
    >
      It's important to note that all portfolio management, whether manual or
      AI-driven, carries inherent risks, and past performance is not
      necessarily indicative of future results. Also the draw-downs indicated
      are calculated on a monthly basis. Daily draw-down would typically be
      higher.
    </p>

    <DarwinPredefinedPortfolioModal
      v-model:open="isDarwinPortfolioModalOpened"
      fullscreen
      class="lg:inset-2/12"
      @refresh.stop=""
      @changed="onSelectPortfolio"
      @loading="onPortfolioLoading"
    />
  </div>
</template>
