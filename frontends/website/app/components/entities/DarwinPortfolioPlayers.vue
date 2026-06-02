<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'

interface Tag {
  id: number
  name: string
  slug: string
  type: string
}

interface DarwinPlayer {
  id: number
  type: string
  player_id: number
  name: string
  symbol: string
  min: number
  max: number
  is_diversified_asset: number
  tags: Tag[]
}

defineProps<{
  players: DarwinPlayer[]
}>()

const columns: TableColumn<DarwinPlayer>[] = [
  {
    accessorKey: 'symbol',
    header: 'Symbol',
    cell: ({ row }) => h('span', { class: 'font-semibold' }, row.getValue('symbol')),
  },
  {
    accessorKey: 'name',
    header: 'Name',
    cell: ({ row }) => h('span', { class: 'text-wrap lg:text-nowrap line-clamp-2' }, row.getValue('name')),
  },
  {
    id: 'assetType',
    header: 'Type',
    cell: ({ row }) => {
      const tag = (row.original.tags || []).find((t: Tag) => t.type === 'asset-type')
      const label = tag?.name || (row.original.type === 'mte-strategy' ? 'MSD Strategy' : row.original.type)
      return h('span', { class: 'capitalize' }, label)
    },
  },
  {
    id: 'tags',
    header: 'Sector',
    cell: ({ row }) => {
      const tags = (row.original.tags || []).filter((t: Tag) => t.type === 'sector')
      if (!tags.length) return h('span', { class: 'text-gray-400' }, '-')
      return h('div', { class: 'flex flex-wrap gap-1' },
        tags.map((tag: Tag) => h('span', { class: 'text-xs bg-primary-50 text-primary-700 dark:bg-primary-900 dark:text-primary-200 px-2 py-0.5 rounded-full' }, tag.name)),
      )
    },
  },
]
</script>

<template>
  <UTable
    :data="players"
    :columns="columns"
  />
</template>
