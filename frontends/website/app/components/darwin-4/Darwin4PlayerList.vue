<template>
  <div
    class="relative overflow-hidden rounded-xl border shadow-sm"
    :class="error ? 'border-error-300' : 'border-gray-200'"
  >
    <!-- Toggle header -->
    <div
      class="flex items-center justify-between border-b px-4 py-3"
      :class="error ? 'border-error-200 bg-error-50' : 'border-gray-100 bg-white'"
    >
      <div class="flex items-center gap-2">
        <UIcon
          :name="viewMode === 'quick-add' ? 'i-lucide-list-plus' : 'i-lucide-users'"
          class="text-base text-gray-400"
        />
        <span class="text-sm font-semibold text-gray-700">
          {{ viewMode === 'quick-add' ? 'Quick Add Tickers' : 'Players' }}
        </span>
      </div>
      <div
        v-if="!hideViewMode"
        class="flex items-center gap-0.5 rounded-lg bg-gray-100 p-0.5"
      >
        <UButton
          icon="i-lucide-list-plus"
          variant="ghost"
          color="neutral"
          size="xs"
          :class="viewMode === 'quick-add'
            ? 'bg-white text-gray-800 shadow-sm ring-1 ring-gray-200 hover:bg-white'
            : 'text-gray-500'"
          @click="viewMode = 'quick-add'"
        >
          <span class="hidden sm:inline">Quick Add</span>
        </UButton>
        <UButton
          icon="i-lucide-users"
          variant="ghost"
          color="neutral"
          size="xs"
          :class="viewMode === 'players-list'
            ? 'bg-white text-gray-800 shadow-sm ring-1 ring-gray-200 hover:bg-white'
            : 'text-gray-500'"
          @click="viewMode = 'players-list'"
        >
          <span class="hidden sm:inline">Players</span>
        </UButton>
      </div>
    </div>

    <!-- Loading overlay -->
    <div
      v-if="isLoading"
      class="absolute inset-0 z-10 flex items-center justify-center bg-white/60 backdrop-blur-xs"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="animate-spin text-5xl text-blue-500"
      />
    </div>

    <!-- Quick Add view -->
    <DarwinQuickAddTickers
      v-show="viewMode === 'quick-add'"
      v-model:players="players"
      :default-max-value="defaultMaxValue"
    />

    <!-- Players table view -->
    <div
      v-show="viewMode === 'players-list'"
      class="relative overflow-auto"
    >
      <table class="w-full table-auto bg-white">
        <thead>
          <tr
            class="border-b text-xs font-semibold uppercase tracking-wide text-gray-500"
            :class="error ? 'border-error-200 bg-error-50' : 'border-gray-200 bg-gray-50'"
          >
            <th class="px-3 py-2.5 text-left">
              Player
            </th>
            <th
              v-if="!isShowOnlyAllocation"
              class="px-3 py-2.5 text-right"
            >
              Min %
            </th>
            <th class="px-3 py-2.5 text-right">
              {{ isShowOnlyAllocation ? 'Allocation %' : 'Max %' }}
            </th>
          </tr>
        </thead>
        <tbody
          class="divide-y text-sm text-gray-700"
          :class="error ? 'divide-error-100 bg-error-50' : 'divide-gray-100'"
        >
          <tr
            v-for="(player, index) in players"
            :key="player.uuid"
            class="transition-opacity hover:bg-gray-50"
            :class="[isExistInAssets(player.id) ? 'bg-error-50' : '', player.isExcluded ? 'opacity-50' : '']"
          >
            <Darwin4PlayerListItem
              :player="player"
              :is-show-only-allocation="isShowOnlyAllocation"
              :disable-type-selector="isShowOnlyAllocation"
              :default-max-value="defaultMaxValue"
              @update:player="onPlayerUpdate(index, $event)"
              @clear="removePlayer"
            />
          </tr>
        </tbody>
        <tfoot
          v-if="isShowOnlyAllocation"
          class="border-t border-gray-200"
        >
          <tr>
            <th class="px-3 py-2.5 text-left text-sm font-medium text-gray-600">
              Total Allocations:
            </th>
            <th
              class="px-3 py-2.5 text-right text-sm font-semibold"
              :class="totalAllocation != 100 && totalAllocation != 0 ? 'text-red-500' : 'text-gray-700'"
              colspan="2"
            >
              {{ totalAllocation }}%
            </th>
          </tr>
        </tfoot>
      </table>
    </div>

    <AlertBanner
      v-if="players.some(p => p.isExcluded)"
      type="warning"
      message="Excluded players are skipped during optimization but remain in your list."
    />

    <AlertBanner
      v-if="error"
      type="error"
      message="At least one player is required to optimize."
    />

    <div class="flex items-end justify-between border-t border-gray-200 bg-gray-50 px-4 py-3">
      <div class="flex flex-col gap-3 lg:flex-row">
        <UButton
          v-if="viewMode === 'players-list'"
          icon="i-lucide-plus"
          variant="soft"
          label="Add Players"
          @click="addPlayers(5)"
        />

        <Darwin5UploadPerformanceModal
          v-if="enableCustomPlayer && viewMode === 'players-list'"
          @add:player="onAddCustomPlayers"
        />
      </div>
      <slot name="additional" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = withDefaults(defineProps<{
  corePlayerType: string
  isShowOnlyAllocation?: boolean
  defaultMaxValue?: number
  enableCustomPlayer?: boolean
  loadShareLink?: boolean
  hideViewMode?: boolean
}>(), {
  isShowOnlyAllocation: false,
  defaultMaxValue: 30,
  enableCustomPlayer: false,
  loadShareLink: false,
  hideViewMode: false,
})

const players = defineModel<Player[]>('players', { required: true, type: Array })
const isLoading = defineModel('isLoading', { type: Boolean })
const emit = defineEmits(['optimize'])

const viewMode = defineModel<'quick-add' | 'players-list'>('viewMode', { default: 'quick-add' })

const route = useRoute()
const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const query = route.query
const darwinState = inject('configuration')

const sourceURLs = ref({
  'mte-strategy': `${MTE_BASE_URL}/strategies`,
  'mte-portfolio': `/listing-codes/${runtimeConfig.public.L1_DROPDOWN_LISTING_CODE}/entities`,
  'ux-wealth-strategy': `${MTE_BASE_URL}/ux-wealth-strategies`,
})

const newPlayer = (id: string | null, name: string | null, type: string, min: number, max: number): Player => (
  { uuid: uuidv4(), id, name, type, min, max }
)

const createPlayers = (noOfPlayers: number): Player[] =>
  Array.from({ length: noOfPlayers }, () => newPlayer(null, null, props.corePlayerType, 0, 0))

const buildTickerPlayers = (tickers: string[], min: number, max: number): Player[] => {
  return tickers.map(ticker => newPlayer(ticker, ticker, 'ticker', min, max))
}

const addPlayers = (noOfPlayers: number) => {
  players.value = [...players.value, ...createPlayers(noOfPlayers)]
}

const removePlayer = (player: Player) => {
  players.value.splice(
    players.value.findIndex((p: Player) => p.uuid === player.uuid),
    1,
  )
}

const onPlayerUpdate = (index: number, player: Player) => {
  if (props.isShowOnlyAllocation) {
    player.min = Number(player.max)
    player.max = Number(player.max)
  }
  else {
    player.min = Number(player.min)
    player.max = Number(player.max)
  }

  players.value[index] = player
}

const fetchPlayersData = async (playerType: string): Promise<object[]> => {
  const sourceURL: string = sourceURLs.value[playerType]
  const { data, error } = await useGet(sourceURL, {
    headers: {
      Authorization: `Bearer ${MTE_TOKEN}`,
    },
    params: {
      per_page: 9999,
    },
  })

  if (error) return []

  return data?.data || []
}

const buildPlayersFromQueryString = async (): Promise<Player[]> => {
  const queryPlayers = query?.players?.toString().split('|') || []
  const _players: Player[] = []

  const isPlayerExist = (playerType: string): boolean => {
    const playerIndex = queryPlayers.findIndex(player => player.split(',')[3] === playerType)
    return playerIndex != -1
  }

  const allMTEStrategies: object[] = isPlayerExist('mte-strategy') ? await fetchPlayersData('mte-strategy') : []
  const allUxStrategies: object[] = isPlayerExist('ux-wealth-strategy') ? await fetchPlayersData('ux-wealth-strategy') : []
  const allPortfolios: object[] = isPlayerExist('mte-portfolio') ? await fetchPlayersData('mte-portfolio') : []

  queryPlayers.forEach((player) => {
    const id = player.split(',')[0]
    const type = String(player.split(',')[3])
    const min = Number(player.split(',')[1])
    const max = Number(player.split(',')[2])
    let playerName = null

    if (type === 'ux-wealth-strategy') {
      playerName = allUxStrategies.find(p => p.id === parseInt(id))?.name
    }
    if (type === 'mte-strategy') {
      playerName = allMTEStrategies.find(p => p.id === parseInt(id))?.name
    }
    if (type === 'mte-portfolio') {
      playerName = allPortfolios.find(p => p?.entity?.id === parseInt(id))?.entity?.name
    }
    if (type === 'ticker') {
      playerName = id
    }

    _players.push(newPlayer(id, playerName, type, min, max))
  })
  return _players
}

const isExistInAssets = (playerId: string | number | null) => {
  return darwinState?.value?.assets?.some(({ id }) =>
    playerId ? playerId === id : false,
  )
}

const totalAllocation = computed(() => {
  let _totalAllocation = 0
  players.value.forEach((player: Player) => {
    if (player?.max) {
      _totalAllocation += Number(player?.max)
    }
  })

  return _totalAllocation
})

const onAddCustomPlayers = (customPlayer: object) => {
  const playerIndex = players.value.findIndex((_player: Player) => _player.id == null)
  const type = 'custom-strategy'

  if (playerIndex != -1) {
    const _player = players.value[playerIndex]

    _player.id = customPlayer?.id
    _player.name = customPlayer?.name
    _player.min = 0
    _player.type = type
    _player.max = props.defaultMaxValue
    return
  }

  players.value.push(newPlayer(customPlayer?.id, customPlayer?.name, type, 0, props.defaultMaxValue))
}

watch(
  () => props.corePlayerType,
  () => {
    players.value = createPlayers(5)
  },
)

onMounted(async () => {
  players.value = createPlayers(5)

  if (!props.loadShareLink) {
    return
  }

  if (query?.players) {
    try {
      isLoading.value = true

      players.value = await buildPlayersFromQueryString()

      if (query?.result_mode == 'true') {
        emit('optimize')
      }
    }
    finally {
      isLoading.value = false
    }
  }

  if (query?.test_players) {
    try {
      isLoading.value = true

      const queryPlayers = query?.test_players?.toString().split(',') || []
      const min = Number(query?.min || 0)
      const max = Number(query?.max || 100)

      players.value = buildTickerPlayers(queryPlayers, min, max)
    }
    finally {
      isLoading.value = false
    }
  }
})

const error = useInputError('players')
</script>
