<script setup lang="ts">
const props = withDefaults(defineProps<{
  loadShareLink: boolean
  enableResultMode?: boolean
  portfolio?: DarwinPortfolio | null
  allocationAccessible?: boolean
  portfolioLoading?: boolean
  optimizationId?: string
  savedConfigurationId?: number
}>(), {
  enableResultMode: false,
  portfolio: null,
  allocationAccessible: false,
  portfolioLoading: false,
})

const showAdvancedOptions = ref(false)
const playerListViewMode = ref<'quick-add' | 'players-list'>('players-list')

const {
  state,
  optimizationResult,
  warnings,
  indicators,
  isProcessing,
  isShowResult,
  resetResult,
  onOptimize,
  onLoadDarwinResult,
  portfolioHandler,
} = useDarwin4Engine({}, props.loadShareLink)

const {
  isPortfolioLoading,
  portfolioDescription,
  currentCorePlayerType,
  isAllocationAccessible,
  onChangeCorePlayerType,
  onPortfolioChanged,
  onPortfolioLoading,
  onChangeAllocationAccessibility,
} = portfolioHandler()

onMounted(() => {
  if (props.portfolio) {
    onPortfolioChanged(props.portfolio)
    onChangeAllocationAccessibility(props.allocationAccessible ?? false)
    playerListViewMode.value = 'players-list'
  }
  if (props.optimizationId && props.loadShareLink) {
    onLoadDarwinResult(props.optimizationId)
  }
})

watch(
  [() => props.portfolio, () => props.allocationAccessible],
  ([portfolio, accessible]) => {
    if (portfolio) {
      onPortfolioChanged(portfolio)
      onChangeAllocationAccessibility(accessible)
      playerListViewMode.value = 'players-list'
    }
  },
)

watch(() => props.portfolioLoading, loading => onPortfolioLoading(loading))

defineExpose({
  onPortfolioChanged,
  onPortfolioLoading,
  onChangeAllocationAccessibility,
})

const updateCorePlayerType = (playerType: string) => {
  currentCorePlayerType.value = playerType
  onChangeCorePlayerType(playerType)
}

const onPortfolioChangedWithViewMode = (portfolio: DarwinPortfolio) => {
  onPortfolioChanged(portfolio)
  playerListViewMode.value = 'players-list'
}
</script>

<template>
  <div>
    <form
      v-show="!enableResultMode"
      @submit.prevent=""
    >
      <slot
        name="top-section"
        :is-optimizing="isProcessing"
        :current-core-player-type="currentCorePlayerType"
        :update-core-player-type="updateCorePlayerType"
        :on-portfolio-changed="onPortfolioChangedWithViewMode"
        :on-portfolio-loading="onPortfolioLoading"
        :on-change-allocation-accessibility="onChangeAllocationAccessibility"
      />

      <div class="mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="h-0.5 bg-linear-to-r from-blue-500 to-indigo-400" />
        <div class="px-5 py-4">
          <div class="border-t border-gray-100 pt-3">
            <UButton
              color="primary"
              :trailing-icon="showAdvancedOptions ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
              variant="ghost"
              size="sm"
              @click="showAdvancedOptions = !showAdvancedOptions"
            >
              {{ showAdvancedOptions ? 'Hide' : 'Show' }} advanced options
            </UButton>
          </div>

          <div
            v-show="showAdvancedOptions"
            class="mt-4"
          >
            <Darwin4ParameterSection
              v-model:configuration="state.configuration"
              v-model:assets="state.assets"
              :load-share-link="loadShareLink"
            />
          </div>
        </div>
      </div>
    </form>

    <RichTextRenderer
      v-if="portfolioDescription"
      class="mt-4 text-sm"
      :content="portfolioDescription"
    />

    <Darwin4PlayerList
      v-show="!enableResultMode"
      v-model:players="state.players"
      v-model:view-mode="playerListViewMode"
      :core-player-type="currentCorePlayerType"
      :is-loading="isPortfolioLoading"
      :load-share-link="loadShareLink"
      class="mt-6"
      @update="resetResult"
      @optimize="onOptimize"
    >
      <template #additional>
        <UButton
          :disabled="state.players.length === 0"
          :loading="isProcessing"
          color="primary"
          icon="i-lucide-trending-up"
          label="Optimize"
          @click.stop="onOptimize"
        />
      </template>
    </Darwin4PlayerList>

    <!-- DO NOT REMOVE -->
    <div id="results" />

    <div
      v-if="!isProcessing && isShowResult"
      id="graphs"
      class="mt-8"
    >
      <Darwin4Result
        :optimization-result="optimizationResult"
        :warnings="warnings"
        :is-allocation-accessible="isAllocationAccessible"
        :saved-configuration-id="savedConfigurationId"
        @update:indicators="indicators = $event"
      />
      <div class="text-center">
        <Darwin4ShareLink
          :parameters="state"
          :indicators="indicators"
        />
      </div>
    </div>

    <slot
      name="loading"
      :is-optimizing="isProcessing"
    />
  </div>
</template>
