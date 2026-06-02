<script setup lang="ts">
const props = withDefaults(defineProps<{
  country?: string | null
}>(), {
  country: null,
})

const player = defineModel<Player>('player', { required: true, type: Object })
const emit = defineEmits(['change'])
const runtimeConfig = useRuntimeConfig()
const route = useRoute()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL

const listingCodes = ref({
  'mte-strategy': runtimeConfig.public.L0_DROPDOWN_LISTING_CODE,
  'mte-portfolio': runtimeConfig.public.L1_DROPDOWN_LISTING_CODE,
})

const isOpen = ref(false)
const searchTerm = ref('')
const searchTermDebounced = refDebounced(searchTerm, 500)
const playerType = computed(() => player.value.type)

const sourceURL = computed(() => {
  if (playerType.value === 'ticker') {
    return `${MTE_BASE_URL}/tickers`
  }
  if (playerType.value === 'ux-wealth-strategy') {
    return `${MTE_BASE_URL}/ux-wealth-strategies`
  }
  const listingCode = listingCodes.value[playerType.value]

  return `/listing-codes/${listingCode}/entities`
})

const pending = ref(false)
const _players = ref<{ name: string, value: string | number, extension: string | null }[]>([])
let abortController: AbortController | null = null

const fetchPlayers = async (term: string) => {
  abortController?.abort()

  if (!term) {
    _players.value = []
    return
  }

  abortController = new AbortController()
  pending.value = true

  const filterParams: Record<string, unknown> = { term }
  if (playerType.value === 'ticker') {
    filterParams.type = route.query.mutual_funds_enabled == 'yes' ? null : ['stock', 'etf']
    if (props.country) filterParams.countries = props.country
  }

  const { data, error } = await useGet(sourceURL.value, {
    params: { per_page: 500 },
    filters: filterParams,
    signal: abortController.signal,
  })

  if (error?.name === 'AbortError') return

  pending.value = false

  if (error) {
    _players.value = []
    return
  }

  const raw = data?.data ?? []
  _players.value = raw.map((p: object) => {
    if (playerType.value === 'ticker') {
      return { name: p.label, value: p.symbol, extension: p?.exchange?.yahoo_extension ?? null }
    }
    if (playerType.value === 'ux-wealth-strategy') {
      return { name: p.name, value: p.id, extension: null }
    }
    return { name: p?.entity?.name, value: p?.entity?.id, extension: null }
  })
}

watch(searchTermDebounced, term => fetchPlayers(term))

const onChange = (selectedPlayer: { name: string, value: string | number, extension: string | null }) => {
  let playerID = selectedPlayer.value

  if (playerType.value === 'ticker' && selectedPlayer?.extension != null) {
    playerID = playerID + '.' + selectedPlayer?.extension
  }

  player.value.id = playerID
  player.value.name = selectedPlayer.name
  emit('change', player.value)
}

const addPlayerManually = (ticker: string) => {
  player.value.name = ticker.toUpperCase()
  player.value.id = ticker.toUpperCase()
  isOpen.value = false
  emit('change', player.value)
}
</script>

<template>
  <USelectMenu
    v-model:open="isOpen"
    v-model:search-term="searchTerm"
    :reset-search-term-on-select="false"
    :reset-search-term-on-blur="false"
    :model-value="player"
    :items="_players"
    :loading="pending"
    ignore-filter
    label-key="name"
    icon="i-lucide-search"
    placeholder="Select Player"
    class="w-24"
    :create-item="playerType === 'ticker'"
    @update:model-value="onChange"
    @create="addPlayerManually"
  >
    <template #trailing>
      <slot name="trailing" />
    </template>
  </USelectMenu>
</template>
