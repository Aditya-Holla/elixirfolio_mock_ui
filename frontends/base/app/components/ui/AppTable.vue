<script setup lang="ts">
import { useResourceCollection } from '~/composables/useResourceCollection'

const props = withDefaults(defineProps<{
  uri: string
  options?: ResourceCollectionOptions
  views?: object[]
  showFilters?: boolean
  disablePagination?: boolean
  disableSearch?: boolean
}>(), {
  views: () => [],
  showFilters: false,
  disablePagination: false,
  disableSearch: false,
})

const perPageOptions = ref([10, 20, 30, 50, 100])

const views = computed(() => [
  { icon: 'i-lucide-list', slot: 'list-view' },
  ...props.views,
])

const { data, status, pending, filters, params, refresh, hasNextPage, hasPreviousPage, perPage, nextPage, previousPage } = useResourceCollection(props.uri, props.options)

defineExpose({
  data,
  refresh,
})
</script>

<template>
  <MultiViewContainer
    :views="views"
  >
    <template #header>
      <slot
        name="header"
        :status="status"
        :loading="pending"
        :filters="filters"
        :params="params"
        :refresh="refresh"
      />
    </template>

    <template #actions>
      <slot
        name="actions"
        :data="data?.data"
        :status="status"
        :loading="pending"
        :filters="filters"
        :params="params"
        :refresh="refresh"
      />
    </template>

    <UCollapsible class="w-full mt-2">
      <div class="flex justify-between items-center">
        <div v-if="!disableSearch">
          <UInput
            v-model="filters.term"
            placeholder="Search"
            size="sm"
          />
        </div>
        <div v-if="showFilters && $slots.filters">
          <UButton
            label="Filters"
            icon="i-lucide-filter"
            color="neutral"
            variant="outline"
            size="sm"
          />
        </div>
      </div>

      <template #content>
        <div
          v-if="showFilters"
          class="p-4 bg-elevated rounded-(--ui-radius) mt-4"
        >
          <slot
            name="filters"
            :filters="filters"
          />
        </div>
      </template>
    </UCollapsible>

    <div class="flex flex-col items-end justify-between mt-4 gap-4 lg:flex-row lg:items-center">
      <p class="text-xs text-dimmed">
        {{ data?.meta?.total }} items found. Page {{ data?.meta?.current_page }} of {{ data?.meta?.last_page }}
      </p>

      <div
        v-show="!disablePagination"
        class="flex gap-2 text-xs text-gray-600"
      >
        <span class="self-center">Per Page:</span>
        <USelect
          v-model="perPage"
          :items="perPageOptions"
          class="w-fit"
          size="sm"
        />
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

    <template
      v-for="(_, name) in $slots"
      #[name]="slotData"
    >
      <slot
        :name="name"
        v-bind="slotData"
        :data="data?.data"
        :status="status"
        :loading="pending"
        :filters="filters"
        :params="params"
        :refresh="refresh"
      />
    </template>
  </MultiViewContainer>
</template>

<style scoped>

</style>
