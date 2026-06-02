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

const { riskLevelOptions, slippageOptions } = useDarwin5ParameterOptions()

const {
  state,
  isProcessing,
  isShowResult,
  optimizationResult,
  warnings,
  portfolioHandler,
  onOptimize,
  onLoadDarwinResult,
} = useDarwin5Engine({}, props.loadShareLink)

const {
  isPortfolioLoading,
  currentCorePlayerType,
  portfolioDescription,
  isAllocationAccessible,
  onChangeCorePlayerType,
  onPortfolioChanged,
  onPortfolioLoading,
  onChangeAllocationAccessibility,
} = portfolioHandler()

const showAdvancedOptions = ref(false)
const playerListViewMode = ref<'quick-add' | 'players-list'>('players-list')

const onChangeRiskLevel = (riskLevels: string[]) => {
  state.value.configuration.risk_levels = riskLevels
}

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
  <div class="text-sm">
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
          <div class="grid grid-cols-none gap-x-10 gap-y-4 lg:grid-cols-2">
            <DarwinParameterField
              v-model="state.configuration.start_date"
              type="date"
              field-key="start_date"
              label="Start Date"
              field-type="input-field"
              tool-tip-message="Start Date is the date from which Darwin starts analyzing the data. Typically there is a warm-up period of around a year, prior to calculating returns."
            />
            <DarwinParameterField
              v-model="state.configuration.slippage"
              placeholder="Defaults"
              type="number"
              field-key="slippage"
              label="Fees & Slippage %"
              field-type="select-field"
              :options="slippageOptions"
            >
              <template #toolTipMessage>
                <p>
                  Use this setting to estimate how trading costs and advisory fees may impact returns.
                  Figures shown will adjust based on your selection. Actual costs vary by account, platform, and market.
                  Default is 0% (gross).
                </p>
                <p>
                  For illustration only — past performance is hypothetical and not a guarantee of future results.
                </p>
              </template>
            </DarwinParameterField>
            <SelectField
              v-model="state.configuration.risk_levels"
              field-key="risk_levels"
              mode="tags"
              :can-clear="false"
              :can-deselect="false"
              label="Risk levels"
              :options="riskLevelOptions"
              class="min-w-50"
              @change="onChangeRiskLevel"
            />
          </div>

          <div class="mt-4 border-t border-gray-100 pt-3">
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
            <Darwin5ParameterSection v-model:configuration="state.configuration" />
          </div>
        </div>
      </div>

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
        :default-max-value="100"
        enable-custom-player
        :load-share-link="loadShareLink"
        class="mt-6"
        @optimize="onOptimize"
      >
        <template #additional>
          <UButton
            :disabled="state.players.length === 0 || state.configuration.risk_levels.length === 0"
            :loading="isProcessing"
            color="primary"
            icon="i-lucide-trending-up"
            label="Optimize"
            @click.stop="onOptimize"
          />
        </template>
      </Darwin4PlayerList>
    </form>

    <!-- DO NOT REMOVE -->
    <div id="results" />

    <div
      v-if="!isProcessing && isShowResult"
      id="graphs"
      class="mt-8"
    >
      <Darwin5Result
        :optimization-result="optimizationResult"
        :warnings="warnings"
        :is-allocation-accessible="isAllocationAccessible"
        :saved-configuration-id="savedConfigurationId"
      />
    </div>

    <slot
      name="loading"
      :is-optimizing="isProcessing"
    />
  </div>
</template>
