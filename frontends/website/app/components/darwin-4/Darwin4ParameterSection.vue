<template>
  <div class="overflow-hidden rounded-lg border border-gray-100">
    <div class="border-b border-gray-100 bg-gray-50 px-4 py-2">
      <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
        Advanced Parameters
      </p>
    </div>
    <div class="px-4 py-4">
      <Tabs>
        <TabItem title="Parameters">
          <div class="mt-4 grid grid-cols-none gap-x-10 gap-y-4 lg:grid-cols-2">
            <DarwinParameterField
              v-model="configuration.max_number_of_players"
              type="number"
              field-key="max_number_of_players"
              label="Max number of players"
              field-type="input-field"
            >
              <template #toolTipMessage>
                This determines the size of the portfolio in terms of number of
                players. A higher number provides higher diversification but for
                smaller accounts, it impacts the number of actual positions you can
                hold because of rounding-down.

                <p class="mt-4 text-slate-500">
                  Default value: 10 players
                </p>
              </template>
            </DarwinParameterField>

            <DarwinParameterField
              v-model="configuration.start_date"
              type="date"
              field-key="start_date"
              label="Start Date"
              field-type="input-field"
              tool-tip-message="Start Date is the date from which Darwin starts analyzing the data. Typically there is a warm-up period of around a year, prior to calculating returns."
            />

            <DarwinParameterField
              v-model="configuration.chaos_monkey_percentage"
              type="number"
              :can-clear="false"
              field-key="chaos_monkey_percentage"
              :value="configuration.chaos_monkey_percentage"
              :options="chaosMonkeyPercentageOptions"
              label="Chaos Monkey Percentage"
              field-type="select-field"
            >
              <template #toolTipMessage>
                Invoking the chaos monkey will randomly change the players
                performance from positive returns to negative returns. The idea is
                to check the model for resiliency to accommodate random events.
                Percentage specified here indicates the percentage of positive
                returns to be changed to negative.

                <p class="mt-4 text-slate-500">
                  Default value: 0
                </p>
              </template>
            </DarwinParameterField>

            <DarwinParameterField
              v-model="dataSampling"
              :can-clear="false"
              field-key="data_sampling"
              :options="dataSamplingOptions"
              :can-deselect="false"
              label="Data Sampling"
              field-type="select-field"
              tool-tip-message="The first letter indicates the data sampling frequency and the second letter the optimization frequency. Should be used in conjunction with the control period settings."
              @change="onChangeDataSampling"
            />

            <DarwinParameterField
              v-model="configuration.leverage"
              label="Maximum Leverage"
              field-type="input-field"
              field-key="leverage"
              type="number"
              step="0.1"
              tool-tip-message="This field allows you to specify the maximum leverage you can use in
                  the portfolio. Since Darwin is risk-based, it is the equivalent of
                  putting more money in the markets when the risk is low. Default
                  leverage of 1 assumes that you are not using any additional leverage."
            />
          </div>
        </TabItem>

        <TabItem title="Volatility Risk Controls">
          <div class="mt-4 grid grid-cols-none gap-x-10 gap-y-4 lg:grid-cols-2">
            <DarwinParameterField
              v-model="configuration.asset_volatility_control"
              field-key="asset_volatility_control"
              :can-clear="false"
              :options="booleanOptions"
              label="Player Volatility Control"
              field-type="select-field"
              tool-tip-message="Used to control whether Volatility Risk Controls are applicable at the player level."
            />

            <DarwinParameterField
              v-model="configuration.portfolio_volatility_control"
              field-key="portfolio_volatility_control"
              :can-clear="false"
              :options="booleanOptions"
              label="Portfolio Volatility Control"
              field-type="select-field"
              tool-tip-message="Used to control whether Volatility Risk Controls are applicable at the portfolio level."
            />

            <DarwinParameterField
              v-model="configuration.target_volatility"
              label="Volatility Factor %"
              type="number"
              field-key="target_volatility"
              field-type="input-field"
              :value="configuration.target_volatility"
            >
              <template #toolTipMessage>
                <p>
                  This is used by Darwin as a measure of the consistency of the
                  players and teams.
                </p>
                <p>Higher volatility = Less consistent.</p>
                <p>
                  Lack of consistency of the players is addressed by reducing the
                  amount of exposure to the player. Lack of consistency by the
                  entire team is addressed by increasing cash in the portfolio.
                </p>
              </template>
            </DarwinParameterField>

            <DarwinParameterField
              v-model="configuration.lookback_period"
              type="number"
              field-key="look_back_period"
              min="3"
              max="12"
              label="Control Period"
              field-type="input-field"
              tool-tip-message="Input to the Volatility Risk Controls; defined as the number of periods of historical volatility to be considered."
            />

            <DarwinParameterField
              v-model="configuration.lifetime_risk_control"
              :can-clear="false"
              field-key="lifetime_risk_control"
              :options="booleanOptions"
              label="Lifetime Risk Control"
              field-type="select-field"
              tool-tip-message="Consider this as a way of managing the recruitment and retirement
                  of players. Players that were doing well in the past but now are
                  not performing will be gradually reduced before being finally
                  eliminated from the team."
            />

            <DarwinParameterField
              v-model="configuration.sharpe_threshold"
              type="number"
              field-key="sharpe_threshold"
              step="0.1"
              :value="configuration.sharpe_threshold"
              label="Lifetime Risk Threshold"
              field-type="input-field"
              tool-tip-message="This represents the &quot;modified&quot; Sharpe threshold below which the
                    players are not considered for the portfolio."
            />

            <DarwinParameterField
              v-model="configuration.seasonality_risk_control"
              type="number"
              field-key="seasonality_risk_control"
              step="0.1"
              :value="configuration.seasonality_risk_control"
              label="Seasonality Risk Control"
              field-type="input-field"
              tool-tip-message="Advanced setting to control the impact of annual seasonality in the markets; values from 0 to 1."
            />
          </div>
        </TabItem>

        <TabItem title="Trend Risk Controls">
          <div class="mt-4 grid grid-cols-none gap-x-10 gap-y-4 lg:grid-cols-2">
            <DarwinParameterField
              v-model="configuration.trend_risk_control"
              field-key="trend_risk_control"
              :can-clear="false"
              :options="booleanOptions"
              label="Trend Risk Control"
              field-type="select-field"
              tool-tip-message="Is the player in-form or out-of-form? This control is used to
                  manage the &quot;field&quot; time of players based on how well they have
                  been performing in the recent past."
            />

            <DarwinParameterField
              v-model="configuration.risk_control_setting"
              type="number"
              field-key="risk_control_setting"
              label="Risk Control Setting"
              step="0.01"
              min="0"
              max="1"
              field-type="input-field"
              tool-tip-message="Determines the sensitivity of Trend Risk Controls ; values from 0 to 1; lower values indicate lower sensitivity."
            />

            <DarwinParameterField
              v-model="configuration.risk_control_periods"
              type="number"
              field-key="risk_control_periods"
              label="Control Period"
              field-type="input-field"
              tool-tip-message="Input to the Trend Risk Controls; defined as the number of periods of historical trends to be considered."
            />

            <DarwinParameterField
              v-model="configuration.trend_risk_mechanism"
              field-key="trend_risk_mechanism"
              :can-clear="false"
              :options="trendRiskMechanismOptions"
              label="Trend Risk Mechanism"
              field-type="select-field"
            />

            <DarwinParameterField
              v-model="configuration.risk_map"
              field-key="risk_map"
              label="Pattern Map"
              field-type="input-field"
              tool-tip-message="Pattern Recognition Advanced controls."
            />

            <DarwinParameterField
              v-model="configuration.hmm_map"
              field-key="hmm_map"
              label="HMM Map"
              field-type="input-field"
              tool-tip-message="Hidden Markov Models Advanced controls."
            />
          </div>
        </TabItem>

        <TabItem title="Asset Diversification Controls">
          <div class="mt-4 grid grid-cols-none gap-x-10 gap-y-4 lg:grid-cols-2">
            <DarwinParameterField
              v-model="configuration.asset_diversification_control"
              :can-clear="false"
              field-key="asset_diversification_control"
              :options="assetDiversificationControlOptions"
              label="Asset Diversification Control"
              field-type="select-field"
              @change="onChangeAssetDiversificationControl"
            >
              <template #toolTipMessage>
                <p>A team is made of players who can complement each other.</p>

                <p class="mt-2">
                  <strong>Level 1</strong> diversification control adds a few
                  non-correlated assets to the portfolio including bonds, gold,
                  commodities, US dollar and crypto among others.
                </p>
              </template>
            </DarwinParameterField>
          </div>

          <Darwin4AssetList
            v-if="configuration.asset_diversification_control === 'L1'"
            v-model:assets="assets"
            class="mt-4"
            :default-assets="defaultAssets"
            :load-share-link="loadShareLink"
          />
        </TabItem>
      </Tabs>
    </div>
  </div>
</template>

<script setup lang="ts">
import Tabs from '~/components/app/ui/tabs/Tabs.vue'
import TabItem from '~/components/app/ui/tabs/TabItem.vue'

withDefaults(
  defineProps<{
    defaultAssets?: string[]
    loadShareLink?: boolean
  }>(), {
    defaultAssets: () => ['TLT', 'IEF', 'GLD', 'USDU', 'JEPI'],
    loadShareLink: false,
  },
)

const configuration = defineModel('configuration', { required: true, type: Object })
const assets = defineModel<Player[]>('assets', { required: true, type: Array })

const {
  dataSamplingMap,
  booleanOptions,
  assetDiversificationControlOptions,
  chaosMonkeyPercentageOptions,
  dataSamplingOptions,
  trendRiskMechanismOptions,
} = useDarwin4ParameterOptions()

const dataSampling = computed({
  get() {
    return (
      configuration.value.resample_frequency
      + configuration.value.how_often_to_optimize
    )
  },

  set(newDataSampling: string) {
    configuration.value.resample_frequency = newDataSampling[0]
    configuration.value.how_often_to_optimize = newDataSampling[1]
  },
})

const setControlPeriod = (dataSampling: string) => {
  const controlPeriodMap = dataSamplingMap[dataSampling]

  configuration.value.lookback_period = controlPeriodMap.lookback_period
  configuration.value.risk_control_periods
    = controlPeriodMap.risk_control_periods
  configuration.value.sharpe_threshold = controlPeriodMap.sharpe_threshold
  configuration.value.risk_control_setting
    = controlPeriodMap.risk_control_setting
}

const onChangeDataSampling = (dataSampling: string) => {
  setControlPeriod(dataSampling)
}

const onChangeAssetDiversificationControl = (
  assetDiversificationControl: string,
) => {
  if (assetDiversificationControl == 'none') {
    assets.value = []
  }
}
</script>
