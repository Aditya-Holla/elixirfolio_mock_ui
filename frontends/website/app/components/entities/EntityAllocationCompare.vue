<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'

interface Player {
  player_id: string | number
  player_type: string
}

interface PlayerAllocation {
  player_id: number
  player_type: string
  player_name: string
  allocation: number
  allocation_id: string
  allocation_name: string
  allocation_type: string
  scaled_allocation: number
  ticker_allocation: number
  ticker_name: string
  ticker_symbol: string
  ticker_tag: string
  ticker_type: string
  price_latest: string | null
  price_previous_close: string | null
}

type ViewType = 'table' | 'heatmap'

const props = withDefaults(defineProps<{
  players: Player[]
  title?: string
  defaultPivoted?: boolean
  defaultView?: ViewType
  hideViewSelector?: boolean
}>(), {
  defaultPivoted: false,
  defaultView: 'table',
  hideViewSelector: false,
})

const UButton = resolveComponent('UButton')

const viewType = ref<ViewType>(props.defaultView)
const allocations = ref<PlayerAllocation[]>([])
const loading = ref(false)

const viewTypeOptions = [
  { label: 'Table', value: 'table' },
  { label: 'Heatmap', value: 'heatmap' },
]

const sortableHeader = ({ column }: object, label: string, align: string = '') => {
  const isSorted = column.getIsSorted()
  const sortButton = h(UButton, {
    color: 'neutral',
    variant: 'ghost',
    size: 'xs',
    icon: isSorted
      ? isSorted === 'asc'
        ? 'i-lucide-arrow-up-narrow-wide'
        : 'i-lucide-arrow-down-wide-narrow'
      : 'i-lucide-arrow-up-down',
    onClick: () => column.toggleSorting(column.getIsSorted() === 'asc'),
  })
  return h('div', { class: `flex items-center text-nowrap ${align}` }, [sortButton, label])
}

const formatPercentage = (value: number): string => {
  if (value === null || value === undefined || Number.isNaN(value)) {
    return '-'
  }
  return (value * 100).toFixed(2) + '%'
}

const formatTagLabel = (tag: string): string => {
  if (!tag || tag === 'unknown' || tag === 'undefined') return 'OTHER'
  return tag.replace(/-/g, ' ').toUpperCase()
}

const getPriceChange = (allocation: PlayerAllocation): number => {
  if (!allocation.price_latest || !allocation.price_previous_close) return 0
  const latest = parseFloat(allocation.price_latest)
  const previousClose = parseFloat(allocation.price_previous_close)
  if (!previousClose || isNaN(latest) || isNaN(previousClose)) return 0
  return ((latest - previousClose) / previousClose) * 100
}

// Nested table columns (inside expanded row)
const nestedColumns = computed<TableColumn<PlayerAllocation>[]>(() => [
  {
    accessorKey: 'ticker_symbol',
    header: 'Symbol',
    cell: ({ row }) => {
      return h('div', { class: 'font-semibold' }, row.getValue('ticker_symbol'))
    },
  },
  {
    accessorKey: 'ticker_name',
    header: 'Name',
    cell: ({ row }) => {
      return h('div', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, row.getValue('ticker_name'))
    },
  },
  {
    accessorKey: tablePivoted.value ? 'player_name' : 'ticker_tag',
    header: tablePivoted.value ? 'Player' : 'Tag',
    cell: ({ row }) => {
      const value = row.getValue(tablePivoted.value ? 'player_name' : 'ticker_tag') as string
      return h('span', {}, tablePivoted.value ? value : formatTagLabel(value))
    },
  },
  {
    accessorKey: 'scaled_allocation',
    header: () => h('div', { class: 'text-right' }, 'Allocation'),
    cell: ({ row }) => {
      const allocation = row.getValue('scaled_allocation') as number
      return h('div', { class: 'text-right font-medium' }, formatPercentage(allocation))
    },
  },
])

// Table view: players vs tags pivot table
const tablePivoted = ref(props.defaultPivoted)

const uniqueTags = computed(() => {
  const tags = new Set<string>()
  allocations.value.forEach((a) => {
    tags.add(a.ticker_tag || 'unknown')
  })
  return Array.from(tags).sort()
})

const uniquePlayers = computed(() => {
  const players = new Map<string, string>()
  allocations.value.forEach((a) => {
    const key = `${a.player_id}-${a.player_type}`
    if (!players.has(key)) {
      players.set(key, a.player_name || `Player ${a.player_id}`)
    }
  })
  return Array.from(players.entries())
})

interface TableRow {
  _label: string
  _items?: PlayerAllocation[]
  [key: string]: unknown
}

const tableExpanded = ref({})
const tableSorting = ref([])

// Rows = players, Columns = tags
const tableByPlayer = computed<TableRow[]>(() => {
  const playerMap: Record<string, TableRow> = {}

  allocations.value.forEach((a) => {
    const key = `${a.player_id}-${a.player_type}`
    if (!playerMap[key]) {
      playerMap[key] = { _label: a.player_name || `Player ${a.player_id}`, _items: [] }
      uniqueTags.value.forEach(tag => playerMap[key][tag] = 0)
    }
    const tag = a.ticker_tag || 'unknown'
    playerMap[key][tag] = (playerMap[key][tag] as number || 0) + (a.scaled_allocation || 0)
    playerMap[key]._items!.push(a)
  })

  return Object.values(playerMap)
})

// Rows = tags, Columns = players
const tableByTag = computed<TableRow[]>(() => {
  const tagMap: Record<string, TableRow> = {}

  uniqueTags.value.forEach((tag) => {
    tagMap[tag] = { _label: formatTagLabel(tag), _items: [] }
    uniquePlayers.value.forEach(([key]) => tagMap[tag][key] = 0)
  })

  allocations.value.forEach((a) => {
    const tag = a.ticker_tag || 'unknown'
    const playerKey = `${a.player_id}-${a.player_type}`
    tagMap[tag][playerKey] = (tagMap[tag][playerKey] as number || 0) + (a.scaled_allocation || 0)
    tagMap[tag]._items!.push(a)
  })

  return Object.values(tagMap)
})

const tableData = computed(() => tablePivoted.value ? tableByTag.value : tableByPlayer.value)

const tableColumns = computed<TableColumn<TableRow>[]>(() => {
  if (tablePivoted.value) {
    return [
      {
        accessorKey: '_label',
        header: headerData => sortableHeader(headerData, 'Tag'),
        cell: ({ row }) => h('div', { class: 'font-semibold text-nowrap' }, row.getValue('_label')),
      },
      ...uniquePlayers.value.map(([key, name]) => ({
        accessorKey: key,
        header: headerData => sortableHeader(headerData, name, 'text-right justify-end'),
        cell: ({ row }) => {
          const value = row.getValue(key) as number
          return h('div', { class: 'text-right font-medium' }, value ? formatPercentage(value) : '-')
        },
      })),
    ]
  }

  return [
    {
      accessorKey: '_label',
      header: headerData => sortableHeader(headerData, 'Player'),
      cell: ({ row }) => h('div', { class: 'font-semibold text-nowrap' }, row.getValue('_label')),
    },
    ...uniqueTags.value.map(tag => ({
      accessorKey: tag,
      header: headerData => sortableHeader(headerData, formatTagLabel(tag), 'text-right justify-end'),
      cell: ({ row }) => {
        const value = row.getValue(tag) as number
        return h('div', { class: 'text-right font-medium' }, value ? formatPercentage(value) : '-')
      },
    })),
  ]
})

// Treemap data for stock market heatmap
// Compare mode (multiple players): Player → Tag → Ticker with equal weight per player
// Single player: Tag → Ticker
const treemapData = computed(() => {
  const items = allocations.value
  if (!items.length) return []

  const isCompare = uniquePlayers.value.length > 1

  const ids: string[] = ['portfolio']
  const labels: string[] = ['Portfolio']
  const parents: string[] = ['']
  const values: number[] = [0]
  const colors: (number | string)[] = ['rgba(0,0,0,0)']
  const text: string[] = ['']
  const customdata: number[][] = [[0, 0]]

  if (isCompare) {
    // Player → Tag → Ticker hierarchy with equal weights across players
    const playerCount = uniquePlayers.value.length
    const equalWeight = 1 / playerCount

    for (const [playerKey, playerName] of uniquePlayers.value) {
      const playerId = `player-${playerKey}`
      const playerItems = items.filter(a => `${a.player_id}-${a.player_type}` === playerKey)
      const playerAvgChange = playerItems.reduce((sum, a) => sum + getPriceChange(a), 0) / (playerItems.length || 1)

      ids.push(playerId)
      labels.push(playerName)
      parents.push('portfolio')
      values.push(0)
      colors.push(playerAvgChange)
      text.push(playerName)
      customdata.push([playerAvgChange, equalWeight * 100])

      // Group player items by tag
      const tagGroups: Record<string, PlayerAllocation[]> = {}
      for (const a of playerItems) {
        const tag = a.ticker_tag || 'unknown'
        if (!tagGroups[tag]) tagGroups[tag] = []
        tagGroups[tag].push(a)
      }

      for (const [tag, tagItems] of Object.entries(tagGroups)) {
        const tagId = `tag-${playerKey}-${tag}`
        const tagLabel = formatTagLabel(tag)
        const tagAvgChange = tagItems.reduce((sum, a) => sum + getPriceChange(a), 0) / (tagItems.length || 1)
        const tagAllocation = tagItems.reduce((sum, a) => sum + (a.scaled_allocation || 0), 0)

        ids.push(tagId)
        labels.push(tagLabel)
        parents.push(playerId)
        values.push(0)
        colors.push(tagAvgChange)
        text.push(tagLabel)
        customdata.push([tagAvgChange, tagAllocation * equalWeight * 100])

        for (const item of tagItems) {
          const change = getPriceChange(item)
          const tickerId = `ticker-${playerKey}-${tag}-${item.allocation_id}`

          ids.push(tickerId)
          labels.push(item.ticker_symbol)
          parents.push(tagId)
          values.push(item.scaled_allocation * equalWeight * 100)
          colors.push(change)
          text.push(`<b>${item.ticker_symbol}</b><br>${change >= 0 ? '+' : ''}${change.toFixed(2)}%<br>${formatPercentage(item.scaled_allocation * equalWeight)}`)
          customdata.push([change, item.scaled_allocation * equalWeight * 100])
        }
      }
    }
  }
  else {
    // Single player: Tag → Ticker hierarchy
    const tagGroups: Record<string, PlayerAllocation[]> = {}
    for (const a of items) {
      const tag = a.ticker_tag || 'unknown'
      if (!tagGroups[tag]) tagGroups[tag] = []
      tagGroups[tag].push(a)
    }

    const sortedTags = Object.entries(tagGroups).sort(
      ([, a], [, b]) => b.reduce((s, i) => s + (i.scaled_allocation || 0), 0) - a.reduce((s, i) => s + (i.scaled_allocation || 0), 0),
    )

    for (const [tag, tagItems] of sortedTags) {
      const tagLabel = formatTagLabel(tag)
      const avgChange = tagItems.reduce((sum, item) => sum + getPriceChange(item), 0) / (tagItems.length || 1)
      const totalAllocation = tagItems.reduce((sum, item) => sum + (item.scaled_allocation || 0), 0)

      ids.push(`group-${tag}`)
      labels.push(tagLabel)
      parents.push('portfolio')
      values.push(0)
      colors.push(avgChange)
      text.push(tagLabel)
      customdata.push([avgChange, totalAllocation * 100])

      for (const item of tagItems) {
        const change = getPriceChange(item)
        ids.push(`ticker-${tag}-${item.allocation_id}`)
        labels.push(item.ticker_symbol)
        parents.push(`group-${tag}`)
        values.push(item.scaled_allocation * 100)
        colors.push(change)
        text.push(`<b>${item.ticker_symbol}</b><br>${change >= 0 ? '+' : ''}${change.toFixed(2)}%<br>${formatPercentage(item.scaled_allocation)}`)
        customdata.push([change, item.scaled_allocation * 100])
      }
    }
  }

  return [{
    type: 'treemap',
    ids,
    labels,
    parents,
    values,
    branchvalues: 'remainder',
    text,
    textinfo: 'text',
    texttemplate: '%{text}',
    hovertemplate: '%{label}<br>Change: %{customdata[0]:.2f}%<br>Allocation: %{customdata[1]:.2f}%<extra></extra>',
    customdata,
    marker: {
      colors,
      colorscale: [
        [0, '#991b1b'],
        [0.25, '#dc2626'],
        [0.4, '#fca5a5'],
        [0.5, '#737373'],
        [0.6, '#86efac'],
        [0.75, '#16a34a'],
        [1, '#14532d'],
      ],
      cmid: 0,
      cmin: -5,
      cmax: 5,
      showscale: true,
      colorbar: {
        title: 'Change %',
        ticksuffix: '%',
        len: 0.6,
      },
    },
    textfont: {
      color: 'white',
      size: 13,
    },
    pathbar: {
      visible: true,
      textfont: { size: 12 },
    },
    tiling: {
      packing: 'squarify',
      pad: 3,
    },
  }]
})

const treemapLayout = computed(() => ({
  margin: { t: 30, r: 0, b: 0, l: 0 },
  height: 500,
}))

const treemapConfig = {
  displayModeBar: false,
  responsive: true,
}

// Fetch subscription allocations
const fetchAllocations = async (): Promise<void> => {
  if (props.players.length === 0) {
    allocations.value = []
    return
  }

  loading.value = true
  try {
    const { data, error } = await usePost(`/subscriptions/allocations`, {
      real_time: true,
      format: 'json',
      report_type: 'complete',
      debug: false,
      players: props.players,
    })

    if (!error && data?.data) {
      allocations.value = data.data
    }
    else {
      console.error('Error fetching subscription allocations:', error)
    }
  }
  catch (err) {
    console.error('Failed to fetch subscription allocations:', err)
  }
  finally {
    loading.value = false
  }
}

const onRowSelect = (_e: Event, row: TableRow<TableRow>) => {
  row.toggleExpanded()
}

watch(tablePivoted, () => {
  tableExpanded.value = {}
  tableSorting.value = []
})

// Refetch when players change
watch(() => props.players, () => {
  fetchAllocations()
}, { deep: true })

onMounted(() => {
  fetchAllocations()
})
</script>

<template>
  <div>
    <div class="flex items-center justify-between mb-4">
      <h3
        class="text-lg font-semibold"
      >
        {{ title }}
      </h3>
      <div
        v-if="!hideViewSelector"
        class="flex items-center gap-2 ml-auto"
      >
        <span class="text-sm text-gray-600">View</span>
        <USelect
          v-model="viewType"
          :items="viewTypeOptions"
          class="w-28"
        />
      </div>
    </div>

    <!-- Table View -->
    <div v-if="viewType === 'table'">
      <div class="flex justify-end mb-2">
        <UButton
          icon="i-lucide-arrow-left-right"
          size="xs"
          color="neutral"
          variant="ghost"
          :label="tablePivoted ? 'Tags as rows' : 'Players as rows'"
          @click="tablePivoted = !tablePivoted"
        />
      </div>
      <UTable
        :key="`${tablePivoted}-${uniqueTags.length}`"
        v-model:sorting="tableSorting"
        v-model:expanded="tableExpanded"
        :data="tableData"
        :columns="tableColumns"
        :loading="loading"
        sticky
        :ui="{ tr: 'cursor-pointer' }"
        @select="onRowSelect"
      >
        <template #expanded="{ row }">
          <div class="bg-neutral-100/50 dark:bg-neutral-800/50 -mx-4 p-4">
            <UTable
              :data="row.original._items"
              :columns="nestedColumns"
              class="shadow-sm rounded"
            />
          </div>
        </template>
      </UTable>
    </div>

    <!-- Heatmap View -->
    <div v-else-if="viewType === 'heatmap'">
      <div
        v-if="loading"
        class="flex justify-center p-8"
      >
        <USkeleton class="h-64 w-full" />
      </div>
      <PlotlyChart
        v-else-if="allocations.length > 0"
        :key="allocations.length"
        :data="treemapData"
        :layout="treemapLayout"
        :config="treemapConfig"
      />
      <div
        v-else
        class="flex justify-center p-8 text-gray-500"
      >
        No allocations available
      </div>
    </div>
  </div>
</template>
