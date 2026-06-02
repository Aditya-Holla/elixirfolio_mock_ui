<script setup lang="ts">
const configuration = defineModel('configuration', { required: true, type: Object })
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-gray-100">
    <div class="border-b border-gray-100 bg-gray-50 px-4 py-2">
      <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
        Advanced Parameters
      </p>
    </div>
    <div class="grid grid-cols-none gap-x-8 gap-y-3 px-4 py-4 lg:grid-cols-2">
      <DarwinParameterField
        v-model="configuration.optimization_type"
        placeholder="Defaults"
        field-key="optimization_type"
        label="Optimization Type"
        field-type="input-field"
        :maxlength="4"
      />
      <DarwinParameterField
        v-model="configuration.sampling_frequency"
        placeholder="Defaults"
        field-key="sampling_frequency"
        label="Sampling Frequency"
        field-type="input-field"
        :maxlength="1"
      />
      <DarwinParameterField
        v-model="configuration.rebalancing_frequency"
        placeholder="Defaults"
        field-key="rebalancing_frequency"
        label="Rebalancing Frequency"
        field-type="input-field"
        :maxlength="1"
      />
      <DarwinParameterField
        v-model="configuration.benchmark"
        placeholder="Defaults"
        field-key="benchmark"
        label="Benchmark"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.risk_free_rate"
        placeholder="Defaults"
        type="number"
        field-key="risk_free_rate"
        label="Risk Free Rate"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.leverage_cost"
        placeholder="Defaults"
        type="number"
        field-key="leverage_cost"
        label="Leverage Cost"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.leverage"
        placeholder="Defaults"
        type="number"
        field-key="leverage"
        label="Leverage"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.max_number_of_players"
        placeholder="Defaults"
        type="number"
        field-key="max_number_of_players"
        label="Max Number Of Players"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.target_player_volatility"
        placeholder="Defaults"
        type="number"
        field-key="target_player_volatility"
        label="Target Player Volatility"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.target_portfolio_volatility"
        placeholder="Defaults"
        type="number"
        field-key="target_portfolio_volatility"
        label="Target Portfolio Volatility"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.lookback_periods"
        placeholder="Defaults"
        type="number"
        field-key="lookback_periods"
        label="Lookback Periods"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.volatility_control_setting"
        placeholder="Defaults"
        type="number"
        field-key="volatility_control_setting"
        label="Volatility Control Setting"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.seasonality_risk_control"
        placeholder="Defaults"
        type="number"
        field-key="seasonality_risk_control"
        label="Seasonality Risk Control"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.trend_risk_control_setting"
        placeholder="Defaults"
        type="number"
        field-key="trend_risk_control_setting"
        label="Trend Risk Control Setting"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.risk_control_periods"
        placeholder="Defaults"
        type="number"
        field-key="risk_control_periods"
        label="Risk Control Periods"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.lifetime_risk_control"
        placeholder="Defaults"
        type="number"
        field-key="lifetime_risk_control"
        label="Lifetime Risk Control"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.return_risk_trade_off"
        placeholder="Defaults"
        type="number"
        field-key="return_risk_trade_off"
        label="Return Risk Trade Off"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.seasonal_pattern"
        placeholder="Defaults"
        field-key="seasonal_pattern"
        label="Seasonal Pattern"
        field-type="input-field"
      />
      <DarwinParameterField
        v-model="configuration.risk_pattern_map"
        placeholder="Defaults"
        field-key="risk_pattern_map"
        label="Risk Pattern Map"
        field-type="input-field"
      />

      <DarwinParameterField
        v-model="configuration.reporting_frequency"
        placeholder="Defaults"
        field-key="reporting_frequency"
        label="Reporting Frequency"
        field-type="input-field"
        :maxlength="1"
      />
    </div>
  </div>
</template>
