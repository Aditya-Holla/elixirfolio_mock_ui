<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const showAdvancedOptions = ref(false)
const assets = ['IEF', 'GLD', 'UUP', 'SPY']

const {
  state,
  isProcessing,
  isShowResult,
  optimizationResult,
  warnings,
  resetResult,
  onOptimize,
} = useDarwin5Engine({ risk_levels: ['conservative', 'moderate', 'aggressive'] })

provide('configuration', state)

const optimize = async (players: Player[]) => {
  const _assets = assets.map((asset: string) => ({
    uuid: uuidv4(),
    id: asset.toUpperCase(),
    name: asset.toUpperCase(),
    type: 'ticker',
    min: 0,
    max: 100,
  }))

  state.value.players = [...players, ..._assets]

  await onOptimize()
}
</script>

<template>
  <div>
    <TickerReelController
      class="mt-8"
      @show-options="showAdvancedOptions = true"
      @optimize="optimize"
      @reset="resetResult"
    />

    <!-- DO NOT REMOVE -->
    <div id="results" />

    <DarwinLoadingModal v-model:open="isProcessing" />

    <UModal
      v-model:open="showAdvancedOptions"
      title="Advanced Settings"
      description="Configure advanced settings"
      :ui="{ footer: 'justify-end', content: 'min-w-7/12' }"
    >
      <template #footer>
        <UButton
          label="Done"
          class="px-8 py-2"
          color="info"
          @click.prevent="showAdvancedOptions = false"
        />
      </template>

      <template #body>
        <form
          class="text-sm lg:text-base"
          @submit.prevent=""
        >
          <div class="grid grid-cols-none gap-y-4 gap-x-10 lg:grid-cols-2">
            <DarwinParameterField
              v-model="state.configuration.start_date"
              class="lg:mt-4"
              type="date"
              field-key="start_date"
              label="Start Date"
              field-type="input-field"
              tool-tip-message="Start Date is the date from which Darwin starts analyzing the data. Typically there is a warm-up period of around a year, prior to calculating returns."
            />
          </div>

          <Darwin5ParameterSection
            v-model:configuration="state.configuration"
            class="mt-4"
          />
        </form>
      </template>
    </UModal>

    <div
      v-if="!isProcessing && isShowResult"
      id="graphs"
      class="mt-8"
    >
      <Darwin5Result
        :optimization-result="optimizationResult"
        :warnings="warnings"
      />
    </div>
  </div>
</template>
