<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = withDefaults(defineProps<{
  defaultMaxValue?: number
}>(), {
  defaultMaxValue: 100,
})

const players = defineModel<Player[]>('players', { required: true })

const tickers = ref<string[]>([])
const min = ref(0)
const max = ref(props.defaultMaxValue)

const ownedTickers = ref(new Set<string>())

const formatTag = (symbol: string) => `${symbol} · ${min.value}–${max.value}`
const parseTagSymbol = (tag: string) => tag.split(' · ')[0]?.toUpperCase() ?? tag.toUpperCase()

const syncPlayers = (symbols: string[]) => {
  const newTickerSet = new Set(symbols)
  const prev = ownedTickers.value

  const toRemove = new Set([...prev].filter(t => !newTickerSet.has(t)))
  const toAdd = [...newTickerSet].filter(t => !prev.has(t))

  const nextPlayers = toRemove.size
    ? players.value.filter(p => !(p.type === 'ticker' && toRemove.has(String(p.id).toUpperCase())))
    : [...players.value]

  if (toAdd.length) {
    const incoming: Player[] = toAdd.map(ticker => ({
      uuid: uuidv4(),
      id: ticker,
      name: ticker,
      type: 'ticker',
      min: Number(min.value),
      max: Number(max.value),
    }))

    let idx = 0
    for (let i = 0; i < nextPlayers.length && idx < incoming.length; i++) {
      if (nextPlayers[i]?.id == null) {
        nextPlayers[i] = incoming[idx++]!
      }
    }
    if (idx < incoming.length) {
      nextPlayers.push(...incoming.slice(idx))
    }
  }

  ownedTickers.value = newTickerSet
  players.value = nextPlayers
}

const clearAll = () => {
  tickers.value = []
}

const minError = ref('')
const maxError = ref('')

const validateMinMax = (): boolean => {
  const minVal = Number(min.value)
  const maxVal = Number(max.value)

  minError.value = Number.isNaN(minVal) || minVal < 0 ? 'Must be 0 or greater' : ''
  maxError.value = Number.isNaN(maxVal) || maxVal > 100 ? 'Must be 100 or less' : ''

  if (!minError.value && !maxError.value && minVal > maxVal) {
    minError.value = 'Min cannot exceed Max'
  }

  return !minError.value && !maxError.value
}

onMounted(() => {
  const tickerPlayers = players.value.filter(p => p.type === 'ticker' && p.id != null)

  if (tickerPlayers.length) {
    const symbols = tickerPlayers.map(p => String(p.id).toUpperCase())
    ownedTickers.value = new Set(symbols)
    tickers.value = tickerPlayers.map(p =>
      `${String(p.id).toUpperCase()} · ${p.min}–${p.max}`,
    )
  }
})

watch(tickers, (newVal) => {
  const formatted = newVal.map((tag) => {
    if (tag.includes(' · ')) {
      return `${parseTagSymbol(tag)} · ${tag.split(' · ')[1]}`
    }
    return formatTag(tag.split(':')[0]?.toUpperCase() ?? tag.toUpperCase())
  })

  if (formatted.some((t, i) => t !== newVal[i])) {
    tickers.value = formatted
    return
  }

  syncPlayers(formatted.map(parseTagSymbol))
})

watch(players, (newPlayers) => {
  const tickerPlayers = newPlayers.filter(p => p.type === 'ticker' && p.id != null)
  const expectedTags = tickerPlayers.map(p => `${String(p.id).toUpperCase()} · ${p.min}–${p.max}`)

  const unchanged = expectedTags.length === tickers.value.length
    && expectedTags.every((tag, i) => tag === tickers.value[i])
  if (unchanged) return

  tickers.value = expectedTags
  ownedTickers.value = new Set(tickerPlayers.map(p => String(p.id).toUpperCase()))
}, { deep: true })

const onPaste = (e: ClipboardEvent) => {
  e.preventDefault()
  const text = e.clipboardData?.getData('text') ?? ''
  const parsed = text
    .split(/[\s,]+/)
    .map(t => t.trim().toUpperCase())
    .filter(Boolean)

  if (!parsed.length) return

  const existingSymbols = new Set(tickers.value.map(parseTagSymbol))
  const incoming = parsed
    .filter(t => !existingSymbols.has(t))
    .map(t => formatTag(t))

  if (incoming.length) {
    tickers.value = [...tickers.value, ...incoming]
  }
}

watch([min, max], () => {
  validateMinMax()
})
</script>

<template>
  <div class="p-4 sm:p-5">
    <div class="flex flex-col items-start gap-4 lg:flex-row">
      <div class="min-w-0 w-full lg:flex-1">
        <div class="mb-2 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tickers</span>
            <span
              v-if="tickers.length"
              class="rounded-full bg-primary-100 px-1.5 py-0.5 text-xs font-semibold text-primary-700"
            >
              {{ tickers.length }}
            </span>
          </div>
          <UButton
            v-if="tickers.length"
            label="Clear all"
            variant="ghost"
            color="error"
            size="xs"
            icon="i-lucide-x"
            @click="clearAll"
          />
        </div>

        <UInputTags
          v-model="tickers"
          placeholder="e.g. AAPL, MSFT, NVDA"
          :ui="{ root: 'w-full' }"
          @paste="onPaste"
        />

        <p class="mt-2 flex flex-wrap items-center gap-1 text-xs text-gray-400">
          Press
          <kbd class="rounded border border-gray-200 bg-gray-100 px-1.5 py-px font-mono text-gray-600">Enter</kbd>
          or
          <kbd class="rounded border border-gray-200 bg-gray-100 px-1.5 py-px font-mono text-gray-600">,</kbd>
          to add a ticker · paste a comma-separated list to bulk import
        </p>
      </div>

      <div class="flex w-full shrink-0 items-start gap-2 border-t border-gray-100 pt-4 lg:w-auto lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
        <UFormField
          label="Min %"
          :error="minError || undefined"
        >
          <UInputNumber
            v-model="min"
            :step="0.1"
            :min="0"
            :max="100"
            class="w-28"
          />
        </UFormField>
        <span class="mt-7 select-none text-gray-300">—</span>
        <UFormField
          label="Max %"
          :error="maxError || undefined"
        >
          <UInputNumber
            v-model="max"
            :step="0.1"
            :min="0"
            :max="100"
            class="w-28"
          />
        </UFormField>
      </div>
    </div>
  </div>
</template>
