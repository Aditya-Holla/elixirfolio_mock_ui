<script setup lang="ts">
const {
  state,
  optimizationResult,
  warnings,
  isProcessing,
  isShowResult,
  resetResult,
  onOptimize,
  portfolioHandler,
} = useDarwin4Engine({
  asset_volatility_control: false,
  portfolio_volatility_control: false,
  trend_risk_control: false,
  how_often_to_optimize: 'Q',
})

const {
  isPortfolioLoading,
  portfolioDescription,
  onPortfolioChanged,
  onPortfolioLoading,
} = portfolioHandler()

const rebalancingFrequencyMap = {
  monthly: {
    lookback_period: 7,
    risk_control_periods: 12,
    sharpe_threshold: 0,
    risk_control_setting: 1,
    how_often_to_optimize: 'M',
  },
  quarterly: {
    lookback_period: 24,
    risk_control_periods: 24,
    sharpe_threshold: 0,
    risk_control_setting: 1,
    how_often_to_optimize: 'Q',
  },
  yearly: {
    lookback_period: 24,
    risk_control_periods: 24,
    sharpe_threshold: -1,
    risk_control_setting: 0,
    how_often_to_optimize: 'Y',
  },
}

const rebalancingFrequencyOptions = Object.keys(rebalancingFrequencyMap).map(
  frequency => ({
    label: useLabelFormat(frequency),
    value: frequency,
  }),
)

const rebalancingFrequency = computed({
  get() {
    return Object.keys(rebalancingFrequencyMap).find(
      (_rebalancingFrequency: string) =>
        rebalancingFrequencyMap[_rebalancingFrequency].how_often_to_optimize
        === state.value.configuration.how_often_to_optimize,
    )
  },
  set(newRebalancingFrequency: string) {
    const controlPeriodMap = rebalancingFrequencyMap[newRebalancingFrequency]

    state.value.configuration.how_often_to_optimize
      = controlPeriodMap.how_often_to_optimize
    state.value.configuration.lookback_period = controlPeriodMap.lookback_period
    state.value.configuration.risk_control_periods
      = controlPeriodMap.risk_control_periods
    state.value.configuration.sharpe_threshold
      = controlPeriodMap.sharpe_threshold
    state.value.configuration.risk_control_setting
      = controlPeriodMap.risk_control_setting

    resetResult()
  },
})

provide('configuration', state)
</script>

<template>
  <div>
    <form @submit.prevent="">
      <div class="grid grid-cols-none gap-4 lg:grid-cols-2">
        <DarwinParameterField
          v-model="rebalancingFrequency"
          :can-clear="false"
          field-key="rebalancing_frequency"
          :options="rebalancingFrequencyOptions"
          :can-deselect="false"
          label="Rebalancing Frequency"
          field-type="select-field"
          tool-tip-message="Indicates the frequency at which the portfolio is rebalanced."
        />
        <DarwinPortfolioSelector
          class="lg:justify-end"
          is-blindfolded-chimp-disabled
          :engine-type="4"
          core-player-type="simple-portfolio-visualizer"
          @changed="onPortfolioChanged"
          @loading="onPortfolioLoading"
        />
      </div>
    </form>

    <RichTextRenderer
      v-if="portfolioDescription"
      class="mt-4 text-sm"
      :content="portfolioDescription"
    />

    <Darwin4PlayerList
      v-model:players="state.players"
      view-mode="players-list"
      class="mt-8"
      core-player-type="ticker"
      :is-loading="isPortfolioLoading"
      is-show-only-allocation
      hide-view-mode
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
      />
    </div>

    <p class="mt-8">
      It's important to note that all portfolio management, whether manual or
      AI-driven, carries inherent risks, and past performance is not necessarily
      indicative of future results. Also the draw-downs indicated are calculated
      on a monthly basis. Daily draw-down would typically be higher.
    </p>

    <DarwinLoadingModal
      v-model:open="isProcessing"
      title="Portfolio visualizer is crunching numbers"
      subtitle="Please wait for it to finish."
    />
  </div>
</template>
