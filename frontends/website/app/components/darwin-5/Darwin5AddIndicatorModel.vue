<script setup lang="ts">
const props = defineProps({
  indicators: {
    type: Array,
    required: true,
  },
  maxLimit: {
    type: Number,
    default: 5,
  },
})

const emit = defineEmits(['update:indicators'])
const _indicators = ref([...props.indicators])
const runtimeConfig = useRuntimeConfig()
const darwinState = inject('configuration')

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const toast = useToast()

const processing = ref(false)
const showAddIndicatorModal = ref(false)
const selectedIndicator = ref({})

const indicatorTypeOptions = [
  { label: 'Ticker', value: 'ticker' },
  { label: 'MSD Strategy', value: 'mte-strategy' },
  { label: 'Ux Wealth Strategy', value: 'ux-wealth-strategy' },
  { label: 'Player', value: 'darwin-player' },
]

const selectedType = ref(indicatorTypeOptions[0]?.value)

const isMaxLimitReached = computed(() => _indicators.value.length >= props.maxLimit)

const addPlayerManually = (option: object) => {
  const symbol = option.id.toUpperCase()

  return { id: symbol, label: symbol, name: symbol, symbol: symbol }
}

const sourceURLMap: Record<string, string> = {
  'ticker': `${MTE_BASE_URL}/tickers`,
  'mte-strategy': `${MTE_BASE_URL}/strategies`,
  'ux-wealth-strategy': `${MTE_BASE_URL}/ux-wealth-strategies`,
}

let abortController: AbortController | null = null

const getPlayers = async (term: string) => {
  abortController?.abort()

  if (!term) return []
  if (selectedType.value === 'darwin-player') return darwinState?.value?.players || []

  abortController = new AbortController()

  const { data, error } = await useGet(sourceURLMap[selectedType.value], {
    filters: { term },
    signal: abortController.signal,
    ...(selectedType.value !== 'ticker' && { headers: { Authorization: `Bearer ${MTE_TOKEN}` } }),
  })

  if (error?.name === 'AbortError') return []
  return data?.data ?? []
}

const onRemoveIndicator = (index: number) => {
  if (index >= 0 && index < _indicators.value.length) {
    _indicators.value.splice(index, 1)
  }
}

const onChange = (_selectedIndicator: object) => {
  if (_selectedIndicator == null || !_selectedIndicator?.id) {
    return
  }

  selectedIndicator.value = {}

  if (isMaxLimitReached.value) {
    toast.add({ title: `Maximum ${props.maxLimit} players can add.`, color: 'error' })
    return
  }

  _indicators.value.push({
    id: selectedType.value === 'ticker' ? _selectedIndicator?.symbol : _selectedIndicator?.id,
    name: selectedType.value === 'ticker' ? _selectedIndicator?.label : _selectedIndicator?.name,
    type: selectedType.value === 'darwin-player' ? _selectedIndicator?.type : selectedType.value,
  })
}

const onConfirm = () => {
  emit('update:indicators', _indicators.value)
  showAddIndicatorModal.value = false
}

const onClose = () => {
  _indicators.value = [...props.indicators]
  showAddIndicatorModal.value = false
}

watch(
  () => props.indicators,
  (newIndicators) => {
    _indicators.value = [...newIndicators]
  },
  { deep: 2 },
)
</script>

<template>
  <div>
    <UButton
      v-bind="$attrs"
      label="Compare"
      icon="i-lucide-plus"
      variant="subtle"
      size="sm"
      @click="showAddIndicatorModal=true"
    />

    <VueModal
      v-model="showAddIndicatorModal"
      :processing="processing"
      :dismissible="false"
      title="Compare"
      @close="onClose"
      @confirm="onConfirm"
    >
      <div>
        <span
          class="text-sm"
          :class="_indicators.length > 0?'text-gray-600':'text-red-500'"
        >{{ _indicators.length > 0 ? 'Selected players': 'Please select the player' }}</span>
        <div class="flex gap-2 flex-wrap lg:max-w-screen-md max-h-52 lg:max-h-64 overflow-y-auto">
          <UButton
            v-for="(indicator, index) in _indicators"
            :key="index"
            size="sm"
            color="success"
            trailing-icon="i-lucide-x"
            :label="indicator?.name"
            @click.stop="onRemoveIndicator(index)"
          />
        </div>
        <div class="flex flex-col lg:flex-row gap-4 mt-4">
          <SelectField
            v-model="selectedType"
            :can-clear="false"
            :options="indicatorTypeOptions"
            class="w-40"
          />
          <SelectField
            :key="selectedType"
            :value="selectedIndicator"
            :filter-results="false"
            object
            :create-option="selectedType === 'ticker'"
            :on-create="addPlayerManually"
            searchable
            :delay="500"
            :options="getPlayers"
            placeholder="Select player"
            :option-label="selectedType === 'ticker' ? 'label' : 'name'"
            value-prop="id"
            class="w-80"
            @change="onChange"
          />
        </div>
      </div>
      <span
        v-if="isMaxLimitReached"
        class="text-red-500 text-sm"
      />
    </VueModal>
  </div>
</template>
