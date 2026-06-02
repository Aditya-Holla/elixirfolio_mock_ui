<template>
  <div>
    <PortfoliosList
      v-if="!disableIndices && indicesPosition==='TOP'"
      v-model:view-type="viewType"
      :name-transformer="indexNameTransformer"
      :disable-view-switching="disableViewSwitching"
      :disable-pagination="disablePagination"
      :disable-search="disableSearch"
      ticker-list
      title="Indices"
      @select="onIndexSelect"
    />

    <slot :view-type="viewType">
      <PortfoliosList
        v-model:view-type="viewType"
        v-model:selected-items="selectedItems"
        :partner-type="partnerType"
        class="mt-4"
        :disable-search="disableSearch"
        :disable-pagination="disablePagination"
        :name-transformer="nameTransformer"
        :listing-code="listingCode"
        :disable-view-switching="disableViewSwitching"
        enable-selection
        @select="$emit('select', $event)"
      >
        <template #primary-actions>
          <div class="flex justify-end gap-2 lg:gap-4">
            <UButton
              :disabled="selectedItems.length <= 0"
              label="Compare"
              variant="outline"
              icon="i-lucide-git-compare-arrows"
              @click="onCompare"
            />
          </div>
        </template>
      </PortfoliosList>
    </slot>

    <PortfoliosList
      v-if="!disableIndices && indicesPosition==='BOTTOM'"
      v-model:view-type="viewType"
      :name-transformer="indexNameTransformer"
      :disable-view-switching="disableViewSwitching"
      :disable-pagination="disablePagination"
      :disable-search="disableSearch"
      class="mt-8"
      ticker-list
      title="Indices"
      @select="onIndexSelect"
    />
  </div>
</template>

<script setup lang="ts">
import { BundleCompareModal } from '#components'

const props = withDefaults(defineProps<{
  partnerType?: string
  listingCode?: string
  indicesPosition?: string
  disableViewSwitching?: boolean
  disableIndices?: boolean
  disableSearch?: boolean
  disablePagination?: boolean
  indexNameTransformer?: (portfolio: object) => string
  nameTransformer?: (portfolio: object) => string
}>(), {
  indicesPosition: 'TOP',
  disableIndices: false,
  disableViewSwitching: false,
  disableSearch: false,
  disablePagination: false,
})

const route = useRoute()
const overlay = useOverlay()
defineEmits(['select'])

const bundleCompareModal = overlay.create(BundleCompareModal)
const selectedItems = ref([])
const viewTypes = { grid: '0', list: '1' }

const [viewType, modifiers] = defineModel('viewType', { type: String,
  set(value) {
    if (modifiers.name) {
      return viewTypes[props.viewType]
    }
    return value
  },
})

const onCompare = () => {
  const indicators = selectedItems.value.map((entity: object) => ({
    id: entity?.entity?.id,
    type: entity?.entity_type,
    name: entity?.entity?.name,
  }))
  bundleCompareModal.open({
    indicators,
  })
}

const onIndexSelect = (index: object) => {
  const symbol = String(index?.symbol || '').toUpperCase()
  if (!symbol) {
    return
  }

  navigateTo(`/indices/${symbol}`)
}

onMounted(() => {
  if (route?.hash === '#list') {
    viewType.value = viewTypes['list']
  }
})
</script>
