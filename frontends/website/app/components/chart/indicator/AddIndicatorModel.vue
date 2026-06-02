<template>
  <VueModal
    v-bind="$attrs"
    :processing="processing"
    title="Add Indicator"
    @confirm="() => onAdd(player)"
  >
    <div class="">
      <div class="flex flex-col lg:flex-row gap-4">
        <SelectField
          v-model="selectedType"
          :can-clear="false"
          :options="type"
          class="w-32"
        />
        <SelectField
          :key="selectedType"
          v-model="player"
          :filter-results="false"
          object
          :create-option="selectedType === 'ticker'"
          :on-create="addPlayerManually"
          searchable
          :delay="500"
          :options="getPlayers"
          placeholder="Select Player"
          :option-label="selectedType === 'ticker' ? 'label' : 'name'"
          value-prop="id"
          class="w-80"
        />
      </div>
    </div>
  </VueModal>
</template>

<script setup lang="ts">
import VueModal from '~/components/app/ui/VueModal.vue'
import SelectField from '~/components/app/form/SelectField.vue'

defineProps({
  maxLimit: {
    type: Number,
    required: true,
  },
  chartPeriod: {
    type: String,
    default: 'monthly',
  },
})

const emit = defineEmits(['add'])

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const toast = useToast()

const processing = ref(false)

const player = ref(null)

const type = ref([
  { label: 'Tickers', value: 'ticker' },
  { label: 'Strategies', value: 'strategy' },
  { label: 'Ux Wealth', value: 'ux-wealth' },
])

const selectedType = ref(type.value[0].value)

const sourceURLMap: Record<string, string> = {
  'ticker': `${MTE_BASE_URL}/tickers`,
  'strategy': `${MTE_BASE_URL}/strategies`,
  'ux-wealth': `${MTE_BASE_URL}/ux-wealth-strategies`,
}

const addPlayerManually = (option: object) => {
  const symbol = option.id.toUpperCase()

  return { id: symbol, label: symbol, name: symbol, symbol: symbol }
}

const getPlayers = async (term: string) => {
  if (!term) return []

  const isTicker = selectedType.value === 'ticker'
  const url = sourceURLMap[selectedType.value]
  if (!url) return []

  const { data } = await useGet(url, {
    filters: { term },
    ...(isTicker ? {} : { headers: { Authorization: `Bearer ${MTE_TOKEN}` } }),
  })

  const items = (data as Record<string, unknown>)?.data as Record<string, unknown>[] | undefined
  if (isTicker) return items
  return items?.map(s => ({ id: s.id, name: s.name }))
}

const onAdd = (_player: Record<string, unknown> | null) => {
  if (!_player) {
    toast.add({ title: 'Select a player', color: 'error' })
    return
  }

  const isTicker = selectedType.value === 'ticker'
  const indicator = {
    id: isTicker ? _player.symbol : _player.id,
    name: isTicker ? _player.label : _player.name,
    type: selectedType.value,
    performances: null,
  }

  emit('add', indicator)
}
</script>
