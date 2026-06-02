<script setup lang="ts">
const props = defineProps({
  configuration: {
    type: Object,
    required: true,
  },
})

const headers = ref([
  { name: 'Description' },
  { name: 'Type' },
])

const playerTypes = ref([
  { label: 'Ticker', value: 'ticker' },
  {
    label: 'myStockDNA Strategy',
    value: 'mte-strategy',
  },
  { label: 'UX Wealth Strategy', value: 'ux-wealth-strategy' },
])

const playerType = (playerCode: string) =>
  playerTypes.value.find(_playerType => _playerType.value === playerCode)?.label

const players = computed(() => {
  const _assets = props.configuration?.assets || []
  const _players = props.configuration?.players || []
  return [..._assets, ..._players]
})
</script>

<template>
  <div>
    <table
      class="mt-4 w-full border text-sm"
    >
      <thead>
        <tr>
          <td
            v-for="header in headers"
            :key="header.name"
            class="bg-gray-100 p-2 font-bold"
            :class="header?.align === 'right' ? 'text-right' : 'text-left'"
          >
            {{ header.name }}
          </td>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="(player, index) in players"
          :key="index"
        >
          <td class="p-2">
            {{ player?.name }}
          </td>
          <td class="p-2 w-2/12">
            {{ playerType(player?.type) }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
