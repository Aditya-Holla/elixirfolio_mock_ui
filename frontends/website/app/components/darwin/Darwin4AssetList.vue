<template>
  <div class="overflow-auto py-2 px-1">
    <table
      class="mt-4 table w-full table-auto rounded-lg bg-white shadow-md ring-1 ring-gray-200"
    >
      <thead>
        <tr class="bg-gray-50 text-xs text-gray-700">
          <th class="p-2 text-left">
            Diversification Control Assets
          </th>
          <th class="p-2 text-right">
            Min %
          </th>
          <th class="p-2 text-right">
            Max %
          </th>
        </tr>
      </thead>
      <tbody class="text-sm text-gray-700">
        <tr
          v-for="(asset, index) in assets"
          :key="asset.uuid"
        >
          <Darwin4PlayerListItem
            :player="asset"
            disable-type-selector
            @update:player="onPlayerUpdate(index, $event)"
            @clear="removePlayer"
          />
        </tr>
      </tbody>
    </table>
    <UButton
      class="mt-8"
      icon="i-lucide-plus"
      variant="soft"
      color="neutral"
      label="Add Asset"
      @click="addPlayer()"
    />
  </div>
</template>

<script setup lang="ts">
import { v4 as uuidv4 } from 'uuid'

const props = withDefaults(defineProps<{
  defaultAssets: string[]
  loadShareLink?: boolean
}>(), {
  loadShareLink: false,
})

const assets = defineModel<Player[]>('assets', { required: true, type: Array })

const route = useRoute()

const query = route.query

const newAsset = (id: string | null, min: number, max: number): Player => ({
  uuid: uuidv4(),
  id,
  name: id?.toUpperCase() || null,
  type: 'ticker',
  min,
  max,
})

const addPlayer = () => assets.value.push(newAsset(null, 0, 0))

const removePlayer = (asset: Player) => {
  assets.value.splice(
    assets.value.findIndex(_asset => _asset.uuid === asset.uuid),
    1,
  )
}

const onPlayerUpdate = (index: number, asset: Player) => {
  asset.min = Number(asset.min)
  asset.max = Number(asset.max)
  assets.value[index] = asset
}

const buildAssetsFromQueryString = (): Player[] => {
  const queryAssets = query?.assets?.toString().split('|') || []

  return queryAssets.map((asset) => {
    const id = String(asset.split(',')[0])

    return newAsset(id, Number(asset.split(',')[1]), Number(asset.split(',')[2]))
  })
}

onMounted(() => {
  if (props.loadShareLink && query?.assets) {
    assets.value = buildAssetsFromQueryString()
    return
  }

  assets.value = props.defaultAssets.map((_asset: string) => newAsset(_asset, 0, 30))
})
</script>
