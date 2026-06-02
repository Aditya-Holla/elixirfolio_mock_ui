<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = withDefaults(defineProps<{
  defaultMaxValue?: number
}>(), {
  defaultMaxValue: 100,
})

const players = defineModel<Player[]>('players', { required: true })

const isOpen = ref(false)
const tickersText = ref('')
const min = ref(0)
const max = ref(props.defaultMaxValue)

const errors = reactive({
  tickers: '',
  min: '',
  max: '',
})

const resetErrors = () => {
  errors.tickers = ''
  errors.min = ''
  errors.max = ''
}

const resetForm = () => {
  tickersText.value = ''
  min.value = 0
  max.value = props.defaultMaxValue
  resetErrors()
}

const openModal = () => {
  resetErrors()
  isOpen.value = true
}

const closeModal = () => {
  isOpen.value = false
}

const normalizeTickerInput = (input: string): string[] => {
  const seen = new Set<string>()

  return input
    .split(/[\s,]+/)
    .map(token => token.trim().toUpperCase())
    .filter(Boolean)
    .filter((ticker) => {
      if (seen.has(ticker)) return false
      seen.add(ticker)
      return true
    })
}

const getExistingTickerIds = (): Set<string> => {
  return new Set(
    players.value
      .filter(player => player.type === 'ticker' && player.id != null)
      .map(player => String(player.id).toUpperCase()),
  )
}

const insertPlayersIntoList = (incomingPlayers: Player[]) => {
  if (!incomingPlayers.length) return

  const nextPlayers = [...players.value]
  let incomingIndex = 0

  for (let i = 0; i < nextPlayers.length && incomingIndex < incomingPlayers.length; i++) {
    if (nextPlayers[i]?.id == null) {
      nextPlayers[i] = incomingPlayers[incomingIndex++]
    }
  }

  if (incomingIndex < incomingPlayers.length) {
    nextPlayers.push(...incomingPlayers.slice(incomingIndex))
  }

  players.value = nextPlayers
}

const validate = (): { tickers: string[], isValid: boolean } => {
  resetErrors()

  const parsedTickers = normalizeTickerInput(tickersText.value)
  const minValue = Number(min.value)
  const maxValue = Number(max.value)

  if (!parsedTickers.length) {
    errors.tickers = 'Enter at least one ticker'
  }

  if (Number.isNaN(minValue) || minValue < 0) {
    errors.min = 'Min % must be 0 or greater'
  }

  if (Number.isNaN(maxValue) || maxValue > 100) {
    errors.max = 'Max % must be 100 or less'
  }

  if (!errors.min && !errors.max && minValue > maxValue) {
    errors.min = 'Min % cannot be greater than Max %'
  }

  return {
    tickers: parsedTickers,
    isValid: !errors.tickers && !errors.min && !errors.max,
  }
}

const submit = () => {
  const result = validate()
  if (!result.isValid) return

  const existingTickerIds = getExistingTickerIds()
  const newTickers = result.tickers.filter(ticker => !existingTickerIds.has(ticker))

  const newTickerPlayers: Player[] = newTickers.map(ticker => ({
    uuid: uuidv4(),
    id: ticker,
    name: ticker,
    type: 'ticker',
    min: Number(min.value),
    max: Number(max.value),
  }))

  insertPlayersIntoList(newTickerPlayers)
  closeModal()
  resetForm()
}
</script>

<template>
  <div>
    <UButton
      icon="i-lucide-list-plus"
      variant="soft"
      label="Quick Add"
      @click="openModal"
    />

    <VueModal
      v-model="isOpen"
      title="Quick Add Tickers"
      :button-text="{ confirm: 'Add Tickers' }"
      @confirm="submit"
    >
      <UFormField
        label="Tickers"
        :error="errors.tickers || undefined"
        help="Enter tickers separated by commas, spaces, or new lines."
      >
        <UTextarea
          v-model="tickersText"
          :rows="5"
          :ui="{ root: 'w-full' }"
          placeholder="AAPL, MSFT, NVDA"
        />
      </UFormField>

      <div class="grid grid-cols-2 gap-4 mt-4">
        <InputField
          v-model="min"
          label="Min %"
          :error="errors.min || undefined"
          type="number"
        />

        <InputField
          v-model="max"
          label="Max %"
          :error="errors.max || undefined"
          type="number"
        />
      </div>
    </VueModal>
  </div>
</template>
