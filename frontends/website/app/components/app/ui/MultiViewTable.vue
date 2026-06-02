<script setup lang="ts">
import _colors from 'tailwindcss/colors'
import { getPaginationRowModel } from '@tanstack/vue-table'
import type { UButton } from '#components'

const props = withDefaults(defineProps<{
  data: object[]
  columns: object[]
  columnPinning: object
  loading?: boolean
  searchBy?: string
  searchPlaceholder?: string
  comparator?: TableSelectorComparator
  disableSearch?: boolean
  disablePagination?: boolean
  disableViewSwitching?: boolean
  disableSelection?: boolean
  title?: string
  pageSize?: number
}>(), {
  loading: false,
  searchBy: 'name',
  searchPlaceholder: 'Search by name',
  disableSearch: false,
  disablePagination: false,
  disableViewSwitching: false,
  disableSelection: false,
  pageSize: 30,
})

const viewType = defineModel('viewType', { type: String })
const _selectedItems = defineModel('selectedItems', { type: Array, default: [] })
const sorting = defineModel('sorting', { type: Array, default: [] })
const emit = defineEmits(['select'])

const multiViewTable = useTemplateRef('multiViewTable')

const columnVisibility = ref({
  select: !props.disableSelection,
})

const colors = [
  _colors.amber[500],
  _colors.rose[500],
  _colors.fuchsia[500],
  _colors.cyan[500],
  _colors.yellow[800],
  _colors.indigo[500],
  _colors.purple[500],
  _colors.lime[500],
  _colors.orange[500],
  _colors.yellow[500],
  _colors.red[500],
  _colors.pink[500],
  _colors.lime[500],
  _colors.violet[500],
  _colors.green[500],
  _colors.slate[500],
  _colors.blue[500],
]

const pickRandomColor = (): string => {
  const randomIndex = Math.floor(Math.random() * (colors.length - 1))
  return colors[randomIndex]
}

const getRandomColors = computed(() => {
  return Array.from({ length: props.data.length }, () => pickRandomColor()) || []
})

const views = ref<TabsItem[]>([
  {
    icon: 'i-lucide-grid',
    slot: 'grid-view',
    isPermanent: true,
  },
  {
    icon: 'i-lucide-list',
    slot: 'list-view',
    isPermanent: true,
  },
])
const perPageOptions = ref([10, 20, 30, 50, 100])
const pagination = ref({
  pageIndex: 0,
  pageSize: props.pageSize,
})

const defaultComparator = (row: object, selectedItem: object) => {
  return row?.original?.id == selectedItem?.id
}

const _comparator = (row: object, selectedItem: object): boolean => {
  if (props.comparator) {
    return props.comparator(row, selectedItem)
  }
  return defaultComparator(row, selectedItem)
}

const tableSelectorCallback = (items: object[]) => {
  _selectedItems.value = [...items]
}

const { rowSelection, selectedItems, deSelectAll, selectAll } = useTableSelector(multiViewTable, _comparator, tableSelectorCallback)
const { perPage, currentPage, totalItems, hasNextPage, hasPreviousPage, nextPage, pageCount, previousPage } = useTablePagination(multiViewTable)

const tableRows = computed(() => multiViewTable.value?.tableApi?.getRowModel()?.rows)

const onClickItem = (row: object) => {
  if (selectedItems.value.length > 0) {
    row?.toggleSelected(!row?.getIsSelected())
    return
  }

  emit('select', row?.original)
}

const onClickListItem = (e: Event, row: object) => {
  const isItemSelector = e?.target?.children?.item('div')?.classList?.contains('item-selector')
  if (isItemSelector) {
    return
  }
  onClickItem(row)
}

const onClickCard = (row: object) => {
  onClickItem(row)
}

onMounted(() => {
  selectedItems.value = [..._selectedItems.value]
})

defineExpose({ tableRows })
</script>

<template>
  <div>
    <slot name="primary-actions" />

    <MultiViewContainer
      v-model="viewType"
      :views="views"
      class="mt-4"
      :disable-view-switching="disableViewSwitching"
    >
      <template #header>
        <div class="flex gap-2 lg:items-center justify-between lg:gap-8 flex-col lg:flex-row">
          <div class="flex gap-2 lg:items-center lg:gap-8 flex-col lg:flex-row">
            <slot name="title">
              <h2
                v-if="title"
                class="text-xl font-bold lg:self-center"
              >
                {{ title }}
              </h2>
            </slot>

            <UInput
              v-if="!disableSearch"
              :model-value="multiViewTable?.tableApi?.getColumn(searchBy)?.getFilterValue() as string"
              :placeholder="searchPlaceholder"
              class="max-w-sm"
              @update:model-value="multiViewTable?.tableApi?.getColumn(searchBy)?.setFilterValue($event)"
            />
          </div>

          <div class="flex items-end gap-2 lg:gap-4 flex-col lg:flex-row">
            <div
              v-if="selectedItems.length > 0"
              class="flex text-xs items-center"
            >
              <UButton
                variant="link"
                icon="i-lucide-list-checks"
                trailing
                size="sm"
                color="info"
                @click="selectAll"
              >
                select all
              </UButton>
              <UButton
                variant="link"
                icon="i-lucide-x"
                trailing
                size="sm"
                color="error"
                @click="deSelectAll"
              >
                clear
              </UButton>
              <span class="text-dimmed"> {{ selectedItems.length }} items selected </span>
            </div>

            <div
              v-show="!disablePagination"
              class="items-center flex gap-2 text-xs text-gray-600"
            >
              <span class="self-center">Per Page:</span>
              <USelect
                v-model="perPage"
                :items="perPageOptions"
                class="w-fit"
                size="sm"
              />
              <p class="text-xs text-dimmed">
                Total: {{ totalItems }} Page {{ currentPage }} of {{ pageCount }}
              </p>
              <UButton
                icon="i-lucide-chevron-left"
                size="sm"
                variant="outline"
                :disabled="!hasPreviousPage"
                @click.stop="previousPage"
              />
              <UButton
                icon="i-lucide-chevron-right"
                size="sm"
                variant="outline"
                :disabled="!hasNextPage"
                @click.stop="nextPage"
              />
            </div>
          </div>
        </div>
      </template>

      <template #actions>
        <div class="grow justify-between flex-none lg:flex">
          <slot
            v-if="$slots.secondaryActions"
            name="secondary-actions"
          />
        </div>
      </template>

      <slot name="description" />

      <template #list-view>
        <UTable
          ref="multiViewTable"
          v-model:column-visibility="columnVisibility"
          v-model:row-selection="rowSelection"
          v-model:sorting="sorting"
          v-model:pagination="pagination"
          :column-pinning="columnPinning"
          :loading="loading"
          sticky
          :class="{ 'opacity-30': loading }"
          :data="data"
          :columns="columns"
          :pagination-options="{
            getPaginationRowModel: getPaginationRowModel(),
          }"
          @select="onClickListItem"
        />
      </template>

      <template #grid-view>
        <div
          v-if="loading"
          class="grid lg:grid-cols-3 gap-4 lg:gap-8"
        >
          <UCard
            v-for="(item, index) in new Array(6)"
            :key="index"
            :ui="{ root: 'shadow-lg' }"
          >
            <template #header>
              <USkeleton class="h-4 w-3/4" />
            </template>

            <div class="space-y-2">
              <USkeleton class="h-4 w-2/3" />
              <USkeleton class="h-4 w-1/3" />
              <USkeleton class="h-4 w-4/5" />
            </div>
          </UCard>
        </div>

        <div
          v-else-if="data.length === 0 || tableRows?.length === 0"
          class="flex justify-center p-4 sm:p-6 lg:p-16 min-w-0"
        >
          Data not available
        </div>

        <div
          v-else
          class="grid lg:grid-cols-3 gap-4 lg:gap-8"
        >
          <UCard
            v-for="(row, index) in tableRows"
            :key="index"
            :ui="{ header: 'p-0 sm:px-0', root: 'cursor-pointer text-sm shadow-lg transition-all duration-300 ease-in-out hover:scale-[105%] hover:bg-secondary-500/5' }"
            @click="onClickCard(row)"
          >
            <template #header>
              <div
                class="border-b-2 p-4"
                :style="{ borderColor: getRandomColors[index] }"
              >
                <div
                  class="flex justify-between"
                  @click.stop=""
                >
                  <slot
                    name="card-header"
                    :row="row"
                  />
                  <UCheckbox
                    v-show="columnVisibility.select"
                    :model-value="row?.getIsSelected()"
                    @click.stop=""
                    @update:model-value="row?.toggleSelected(!row?.getIsSelected())"
                  />
                </div>

                <slot
                  name="card-description"
                  :row="row"
                />
              </div>
            </template>

            <slot
              name="card-body"
              :row="row"
            />
          </UCard>
        </div>
      </template>
    </MultiViewContainer>
  </div>
</template>
