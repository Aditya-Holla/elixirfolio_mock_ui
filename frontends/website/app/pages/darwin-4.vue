<script setup lang="ts">
definePageMeta({
  layout: false,
})

const route = useRoute()

const query = route.query
const isLoadShareLink = ref(true)
const isResultModeEnabled = ref(query?.result_mode == 'true' || false)

const { corePlayerTypeOptions } = useDarwin4ParameterOptions()

const layout = computed(() =>
  isResultModeEnabled.value ? 'darwin-only-result' : 'default',
)

onMounted(() => {
  isLoadShareLink.value = false
})
</script>

<template>
  <NuxtLayout :name="layout">
    <div
      class="text-sm"
      :class="!isResultModeEnabled ? 'container' : ''"
    >
      <Darwin4Header
        v-show="!isResultModeEnabled"
        class="mt-4"
      />

      <Darwin4Console
        ref="darwin4-console-ref"
        :enable-result-mode="isResultModeEnabled"
        :load-share-link="isLoadShareLink"
      >
        <template #top-section="{ currentCorePlayerType, onChangeAllocationAccessibility, updateCorePlayerType, onPortfolioChanged, onPortfolioLoading }">
          <div class="grid grid-cols-none gap-y-4 gap-x-10 lg:grid-cols-2">
            <DarwinParameterField
              :value="currentCorePlayerType"
              label="Core Player Type"
              field-type="select-field"
              field-key="core_player_type"
              :can-clear="false"
              :can-deselect="false"
              :options="corePlayerTypeOptions"
              @change="updateCorePlayerType"
            />
            <div class="flex lg:justify-end">
              <DarwinPortfolioSelector
                :core-player-type="currentCorePlayerType"
                :engine-type="4"
                @changed="onPortfolioChanged"
                @loading="onPortfolioLoading"
                @allocation-accessibility="onChangeAllocationAccessibility"
              />
            </div>
          </div>
        </template>

        <template #loading="{ isOptimizing }">
          <DarwinLoadingModal :model-value="isOptimizing" />
        </template>
      </Darwin4Console>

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
    </div>
  </NuxtLayout>
</template>
