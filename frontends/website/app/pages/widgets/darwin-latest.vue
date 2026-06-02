<script setup lang="ts">
import { Darwin4Console, Darwin5Console } from '#components'

const route = useRoute()
const toast = useToast()

const { isLessThenLarge } = useScreenBreakPoints()

const query = route.query

const engineOptions = ref([
  {
    label: 'Darwin 5',
    value: 5,
  },
  {
    label: 'Darwin 4',
    value: 4,
  },
])

const defaultEngineType = (): number => {
  if (query?.risk_levels) {
    return 5
  }

  if (query?.hmm_map) {
    return 4
  }

  if (query?.engine) {
    const queryEngineType = Number(query?.engine)

    if (engineOptions.value.findIndex((option: object) => option.value === queryEngineType) != -1) {
      return queryEngineType
    }
    else {
      toast.add({
        title: 'Error',
        description: 'Invalid engine type.',
        color: 'error',
      })
    }
  }

  return 5
}

const selectedEngine = ref(defaultEngineType())

const isDarwinPortfolioModalOpened = ref(false)
const isLoadShareLink = ref(true)
const darwinConsoleRef = useTemplateRef('darwin-console-ref')
const darwinConsoleKey = ref(`darwin-console-${new Date().getTime()}`)
const selectedPortfolio = ref(null)

const isContainerEnabled = computed(() => {
  if (query?.container == 'false') {
    return false
  }
  return true
})

const reRenderConsole = () => {
  darwinConsoleKey.value = `darwin-console-${new Date().getTime()}`
  selectedPortfolio.value = null
}

const onSelectPortfolio = async (event: object) => {
  if (event == null) {
    return
  }

  selectedEngine.value = event?.engine

  selectedPortfolio.value = event?.portfolio
  await nextTick(() => {
    darwinConsoleRef.value?.onPortfolioChanged(event?.portfolio)
  })
}

const getDarwinConsole = (engineType: number): Component => {
  const darwinConsoles: object = {
    5: Darwin5Console,
    4: Darwin4Console,
  }
  return darwinConsoles[engineType]
}

const onPortfolioLoading = async (isPortfolioLoading: boolean) => {
  darwinConsoleRef.value?.onPortfolioLoading(isPortfolioLoading)
}

const onChangeAllocationAccessibility = async (isAllocationAccessible: boolean) => {
  await nextTick(() => {
    darwinConsoleRef.value?.onChangeAllocationAccessibility(isAllocationAccessible)
  })
}

const onChangeEngine = () => {
  reRenderConsole()
}

onMounted(() => {
  if (!isLoadShareLink.value) {
    return
  }

  isLoadShareLink.value = false
})

definePageMeta({
  layout: 'minimal',
})
</script>

<template>
  <div
    class="text-sm"
    :class="{ container: isContainerEnabled }"
  >
    <Darwin5Header class="mt-4" />

    <div class="mt-8 lg:flex space-y-4 lg:space-y-0 justify-between">
      <UFieldGroup :orientation="isLessThenLarge?'vertical':'horizontal'">
        <UButton
          label="Curated Portfolios"
          color="neutral"
          variant="subtle"
          size="xl"
          icon="i-lucide-layers"
          @click.stop="isDarwinPortfolioModalOpened = true"
        />
        <UBadge
          v-if="selectedPortfolio != null"
          size="lg"
          color="info"
          class=""
        >
          {{ selectedPortfolio?.group?.name }}
        </UBadge>
        <UButton
          v-if="selectedPortfolio != null && !isLessThenLarge"
          color="info"
          variant="subtle"
          icon="i-lucide-x"
          @click="reRenderConsole"
        />
      </UFieldGroup>

      <UFieldGroup>
        <USelect
          v-model="selectedEngine"
          :items="engineOptions"
          class="w-48"
          size="xl"
          @change="onChangeEngine"
        />

        <UTooltip text="Reset all the parameters to default values.">
          <UButton
            icon="i-lucide-refresh-cw"
            size="lg"
            color="neutral"
            variant="outline"
            @click.stop="reRenderConsole"
          />
        </UTooltip>
      </UFieldGroup>
    </div>

    <div

      class="mt-12"
    >
      <component
        :is="getDarwinConsole(selectedEngine)"
        ref="darwin-console-ref"
        :key="darwinConsoleKey"
        :load-share-link="isLoadShareLink"
      >
        <template #loading="{ isOptimizing }">
          <UModal
            :open="isOptimizing"
            :dismissible="false"
          >
            <template #content>
              <div class="flex flex-col items-center justify-center m-12">
                <h3 class="mt-4 text-center text-xl font-bold">
                  Darwin is crunching numbers
                </h3>
                <p class="mt-4 text-center">
                  Please wait for optimization to finish.
                </p>
                <UProgress
                  animation="swing"
                  class="mt-8"
                  color="secondary"
                />
              </div>
            </template>
          </UModal>
        </template>
      </component>
    </div>

    <p class="mt-8">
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
      @allocation-accessibility="onChangeAllocationAccessibility"
    />
  </div>
</template>
