<template>
  <div class="flex gap-4">
    <div
      class="flex flex-col gap-4 lg:flex-row items-start lg:items-center"
    >
      <UPopover>
        <UButton
          :loading="pending"
          icon="i-lucide-layers"
          trailing-icon="i-lucide-chevron-down"
          variant="outline"
          :color="selectedPortfolioGroup ? 'info' : 'neutral'"
          :ui="{ base: 'transition-all duration-300', label: selectedPortfolioGroup ? 'font-bold text-blue-500' : '' }"
          :label="selectedPortfolioGroup ? selectedPortfolioGroup?.name : 'Choose predefined portfolio'"
        />
        <template #content="{ close }">
          <UFieldGroup
            orientation="vertical"
            :ui="{ base: 'divide-y border' }"
          >
            <UButton
              v-if="!isBlindfoldedChimpDisabled"
              :ui="{ base: 'p-4 w-full', label: 'whitespace-pre-line' }"
              variant="ghost"
              label="Blind-folded Chimp"
              icon="i-emojione-monotone-monkey"
              @click.stop="onSelectBlindfoldedChimp(close)"
            />
            <UButton
              v-for="portfolioGroup in portfolioGroups"
              :key="portfolioGroup.code"
              :ui="{ base: 'p-4 w-full', label: 'whitespace-pre-line' }"
              variant="ghost"
              icon="i-lucide-list"
              @click.stop="onSelect(portfolioGroup, close)"
            >
              <div class="flex flex-col text-start">
                <span class="whitespace-pre-line">
                  {{ portfolioGroup.name }}
                </span>
                <span
                  v-if="portfolioGroup?.sub_text"
                  class="text-[10px]"
                >
                  {{ portfolioGroup?.sub_text }}
                </span>
              </div>
            </UButton>
          </UFieldGroup>
        </template>
      </UPopover>

      <UPopover v-if="portfolioOptions.length > 1">
        <UButton
          trailing-icon="i-lucide-chevron-down"
          variant="outline"
          color="info"
          :ui="{ base: 'font-bold' }"
          :label="getPortfolioLabel(selectedPortfolio)"
        />
        <template #content="{ close }">
          <UFieldGroup
            orientation="vertical"
            :ui="{ base: 'divide-y border' }"
          >
            <UButton
              v-for="portfolio in portfolioOptions"
              :key="portfolio.code"
              :ui="{ base: 'p-4 w-full', label: 'whitespace-pre-line text-start' }"
              variant="ghost"
              :label="getPortfolioLabel(portfolio)"
              @click.stop="onSelectPortfolio(portfolio, close)"
            />
          </UFieldGroup>
        </template>
      </UPopover>

      <UButton
        v-if="selectedPortfolioGroup"
        icon="i-lucide-x"
        variant="subtle"
        color="error"
        @click.stop="onReset"
      />
    </div>
    <UButton
      v-if="isBlindfoldedChimpSelected"
      icon="i-lucide-dices"
      variant="ghost"
      color="info"
      @click="setBlindfoldedChimp(corePlayerType)"
    />
  </div>
</template>

<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = defineProps({
  corePlayerType: {
    type: String,
    required: true,
  },
  engineType: {
    type: [String, Number],
    required: true,
  },
  isBlindfoldedChimpDisabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['changed', 'loading', 'allocationAccessibility'])

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const toast = useToast()
const route = useRoute()
const query = route.query

const selectedPortfolioGroup = ref(null)
const selectedPortfolio = ref({})
const portfolioOptions = ref([])
const isBlindfoldedChimpSelected = ref(false)

const {
  data: _data,
  filters,
  pending,
} = useResourceCollection(`/listing-codes/predefined-portfolios/entities`, {
  params: {
    per_page: 999,
  },
  filters: {
    player_type: props.corePlayerType,
    engines: props.engineType,
  },
  keys: {
    cache: `/listing-codes/predefined-portfolios/entities:${props.corePlayerType}:${props.engineType}`,
  },
})

const _portfolioGroups = computed(() => _data.value?.data ?? [])

const portfolioGroups = computed(() => {
  return _portfolioGroups.value?.map((portfolioGroup: object) => {
    try {
      const darwinPortfolios: object[] = portfolioGroup?.entity?.darwin_portfolios

      portfolioGroup.entity.darwin_portfolios = darwinPortfolios.filter((darwinPortfolio: object) => {
        return Number(darwinPortfolio?.engine?.version) === props.engineType
      })

      return portfolioGroup?.entity
    }
    catch {
      return []
    }
  })
})

const resetPortfolioGroup = () => {
  selectedPortfolioGroup.value = null
  selectedPortfolio.value = {}
  portfolioOptions.value = []
}

const onReset = () => {
  isBlindfoldedChimpSelected.value = false
  resetPortfolioGroup()
  emit('changed')
}

const fetchPortfolio = async (portfolio: object) => {
  let portfolioData = null
  let portfolioMeta = null
  emit('loading', true)

  const { data, error } = await useGet(
    `/darwin-portfolios/${portfolio.id}`,
  )
  emit('loading', false)

  if (error) {
    toast.add({ title: 'Failed to load portfolio.', color: 'error' })
    return { portfolioData, portfolioMeta }
  }

  portfolioData = data?.data
  portfolioMeta = data?.meta

  return { portfolioData, portfolioMeta }
}

const fetchBlindfoldedChimp = async (
  playerType: string,
  limit: number = 10,
) => {
  emit('loading', true)
  const { data, error } = await useGet(`${MTE_BASE_URL}/blind-folded-chimp`, {
    params: {
      type: playerType,
      limit,
    },
  })
  emit('loading', false)

  if (error) {
    toast.add({ title: 'Failed to load portfolio.', color: 'error' })
    return
  }

  return data?.data
}

const setPortfolio = async (portfolio: object) => {
  const { portfolioData, portfolioMeta } = await fetchPortfolio(portfolio)

  emit('allocationAccessibility', Boolean(portfolioMeta?.is_allocation_accessible))

  if (portfolioData == null) {
    onReset()
    return
  }

  if (Number(portfolioData?.engine?.version) != props.engineType) {
    toast.add({ title: 'Invalid engine type.', color: 'error' })
    onReset()
    return
  }

  emit('changed', portfolioData)
}

const onSelect = async (portfolioGroup: object, close) => {
  isBlindfoldedChimpSelected.value = false
  close()
  selectedPortfolioGroup.value = portfolioGroup

  portfolioOptions.value = portfolioGroup.darwin_portfolios?.sort(
    (a, b) => b?.version - a?.version,
  )

  if (portfolioGroup?.darwin_portfolios?.length === 0) {
    toast.add({ title: 'Portfolio not available.', color: 'error' })
    onReset()
    return
  }

  selectedPortfolio.value = portfolioOptions.value[0]
}

const onSelectPortfolio = (portfolio: object, close) => {
  close()
  selectedPortfolio.value = portfolio
}

const setBlindfoldedChimp = async (corePlayerType: string) => {
  const data = await fetchBlindfoldedChimp(corePlayerType)

  if (data == null) {
    return
  }

  const portfolio = {
    players: [],
    asset_diversification_control: 'ticker' === corePlayerType ? 'L1' : 'none',
  }

  const _assets = ['TLT', 'IEF', 'GLD', 'USDU', 'JEPI']

  const assets = _assets.map((asset: string) => {
    return {
      type: 'ticker',
      player_id: uuidv4(),
      name: asset,
      min: 0,
      max: 30,
      symbol: asset,
      is_diversified_asset: true,
    }
  })

  portfolio.players = data.map((player: object) => {
    return {
      ...player,
      type: corePlayerType,
      player_id: player.id,
      min: 0,
      max: 15,
    }
  })

  portfolio.players.push(...assets)

  emit('changed', portfolio)
}

const onSelectBlindfoldedChimp = async (close) => {
  close()
  isBlindfoldedChimpSelected.value = true
  portfolioOptions.value = []
  selectedPortfolioGroup.value = {
    code: 'blind-folded-chimp',
    name: 'Blind-folded Chimp',
  }

  await setBlindfoldedChimp(props.corePlayerType)
}

const getPortfolioLabel = (portfolio: object): string => {
  if (portfolio?.label) {
    return `v${portfolio?.version} - ${portfolio?.label}`
  }
  return `v${portfolio?.version}`
}

watch(
  () => props.corePlayerType,
  () => {
    filters.value.player_type = props.corePlayerType
    selectedPortfolio.value = {}
    selectedPortfolioGroup.value = null
    portfolioOptions.value = []
    isBlindfoldedChimpSelected.value = false
  },
)

watch(
  () => selectedPortfolio.value,
  async (_selectedPortfolio) => {
    if (Object.keys(_selectedPortfolio).length === 0) {
      return
    }

    await setPortfolio(_selectedPortfolio)
  },
)

watch(
  () => pending.value,
  (_isPending) => {
    emit('loading', _isPending)
  },
)

onMounted(async () => {
  if (query?.id) {
    const portfolio = { id: query.id }
    await setPortfolio(portfolio)
  }
})
</script>
