<script setup lang="ts">
import InputField from '~/components/app/form/InputField.vue'
import SelectField from '~/components/app/form/SelectField.vue'

const props = defineProps({
  player: {
    type: Object,
    required: true,
  },
  playerType: {
    type: String,
    required: true,
  },
  country: {
    type: String,
    required: true,
  },
})

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const emit = defineEmits(['update:player', 'clear'])

const currentPlayer = ref(props.player)

const route = useRoute()

const filters = ref({
  term: null,
})

const typeOfPlayers = ref([
  { label: 'UX Wealth Strategy', value: 'ux_wealth_strategy' },
  {
    label: 'MTE Strategy',
    value: 'mte_strategy',
  },
])

const _playerType = ref(props.player?.type || typeOfPlayers.value[0].value)

const getPlayer = async (term) => {
  filters.value.term = term

  if (!term) {
    return []
  }

  if (['ticker', 'agent'].includes(props.playerType)) {
    const _filters = ref({
      term,
      type: route.query.mutual_funds_enabled == 'yes' ? null : ['stock', 'etf'],
      countries: props.country,
    })
    const { data: tickers } = await useGet(`${MTE_BASE_URL}/tickers`, {
      filters: _filters,
      params: {
        per_page: 500,
      },
    })

    return tickers?.data
  }

  if (['c2_strategy'].includes(props.playerType)) {
    return []
  }

  let source = 'strategies'

  if (props.playerType == 'uxwp_strategies') {
    if (_playerType.value == 'ux_wealth_strategy') {
      source = 'ux-wealth-strategies'
    }
  }

  const { data: strategies } = await useGet(`${MTE_BASE_URL}/${source}`, {
    filters,
    headers: {
      Authorization: `Bearer ${MTE_TOKEN}`,
    },
  })

  return strategies?.data
}

const onChange = () => emit('update:player', currentPlayer.value)

const onTickerChange = (ticker) => {
  if (!ticker) {
    return
  }

  currentPlayer.value.min = 0
  currentPlayer.value.max = props.playerType === 'agent' ? 40 : 30
  currentPlayer.value.type
    = props.playerType == 'uxwp_strategies' ? _playerType.value : props.playerType

  if (['ticker', 'agent'].includes(props.playerType)) {
    const extension = ticker?.exchange?.yahoo_extension

    currentPlayer.value.label = ticker.label
    currentPlayer.value.id = ticker.symbol

    if (extension != null) {
      currentPlayer.value.id = ticker.symbol + '.' + extension
    }
  }
  if (
    ['strategy', 'c2_strategy', 'uxwp_strategies'].includes(props.playerType)
  ) {
    currentPlayer.value.label = ticker.name

    currentPlayer.value.id = ticker?.iux_wealth_portfolio_id
      ? currentPlayer.value.type == 'ux_wealth_strategy'
      : ticker.id
  }
  emit('update:player', currentPlayer.value)
}

const onClear = () => emit('clear', props.player)

const addPlayerManually = (option) => {
  const symbol = option.id.toUpperCase()

  return { id: symbol, label: symbol, name: symbol, symbol: symbol }
}

const optionLabel = computed(() => {
  if (props.playerType === 'ux_wealth_strategy') {
    return 'name'
  }

  return ['ticker', 'agent'].includes(props.playerType) ? 'label' : 'name'
})
</script>

<template>
  <td
    class="p-1"
    :class="playerType == 'uxwp_strategies' ? 'flex' : ''"
  >
    <SelectField
      v-if="playerType == 'uxwp_strategies'"
      v-model="_playerType"
      :can-clear="false"
      :options="typeOfPlayers"
      class="mr-2 w-32 lg:mr-8 lg:w-48"
    />
    <SelectField
      :value="currentPlayer"
      :filter-results="false"
      object
      searchable
      :delay="500"
      :options="getPlayer"
      placeholder="Select Player"
      :option-label="optionLabel"
      value-prop="id"
      class="w-[13.5rem] md:w-96"
      create-option
      :on-create="addPlayerManually"
      @change="onTickerChange"
      @clear="onClear"
    />
  </td>
  <td class="p-1">
    <div class="flex justify-end">
      <InputField
        v-model="currentPlayer.min"
        class="w-12 text-right lg:w-32"
        type="number"
        @change="onChange"
      />
    </div>
  </td>
  <td class="p-1">
    <div class="flex justify-end">
      <InputField
        v-model="currentPlayer.max"
        class="w-12 text-right lg:w-32"
        type="number"
        @change="onChange"
      />
    </div>
  </td>
</template>
