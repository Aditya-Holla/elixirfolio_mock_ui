<template>
  <div class="mt-8">
    <MultiViewTable
      :data="portfolioGroups"
      :columns="columns"
      :column-pinning="{}"
      :loading="pending"
      disable-selection
      disable-view-switching
      view-type="1"
      :title="title"
      :disable-search="disableSearch"

      @select="onSelect"
    >
      <template #description>
        <slot name="description" />
      </template>
    </MultiViewTable>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{
  title?: string
  disableSearch?: boolean
  params?: Record<string, unknown>
  routePrefix?: string
}>(), {
  disableSearch: false,
  params: () => ({}),
})

const runtimeConfig = useRuntimeConfig()

const MTE_BASE_URL = runtimeConfig.public.MTE_BASE_URL
const MTE_TOKEN = runtimeConfig.public.MTE_TOKEN

const columns = ref([
  { accessorKey: 'name', header: 'Name' },
])

const {
  data: _data,
  pending,
} = useResourceCollection(`${MTE_BASE_URL}/darwin-portfolio-groups`, {
  params: {
    per_page: 999,
    include_portfolio_configuration: 'yes',
    ...props.params,
  },
  filters: {
    player_type: 'ux-wealth-strategy',
    engine: 4,
  },
  fetchOptions: { headers: { Authorization: `Bearer ${MTE_TOKEN}` } },
})

const portfolioGroups = computed(() => _data.value?.data ?? [])

const onSelect = (portfolioGroup: object) => {
  const portfolio = portfolioGroup?.latest_portfolio
  const players: Player[] = []
  const assets: Player[] = []

  portfolio.players.forEach((player: object) => {
    const _player = Object({
      ...player,
      id: player.type !== 'ticker' ? player.player_id : player.symbol,
      uuid: player.id,
      label: player.name,
      type: player.type,
    })

    if (player.is_diversified_asset) {
      assets.push(_player)
      return
    }
    players.push(_player)
  })

  const state = {
    configuration: useDarwin4Configuration(portfolio),
    players,
    assets,
  }

  window.open(useDarwin4ShareLink(state))
}
</script>
