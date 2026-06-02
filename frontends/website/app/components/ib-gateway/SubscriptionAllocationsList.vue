<script setup lang="ts">
interface SymbolAllocationItem {
  entity_type: string
  entity_id: number
  entity_name: string
  name: string
  symbol: string
  allocation: number
}

interface StrategyAllocation {
  id: number
  player_id: number
  player_type: string
  name: string
  targetAllocation: number
  allocations: SymbolAllocationItem[]
}

interface SymbolAllocation {
  symbol: string
  suggestedAllocation: number
  scaledAllocation: number
}

defineProps<{
  allocations: StrategyAllocation[]
  loading?: boolean
}>()

const emit = defineEmits<{
  edit: [allocation: StrategyAllocation]
  delete: [allocation: StrategyAllocation]
}>()

// Track expanded rows
const expandedRows = ref<Set<number>>(new Set())

const toggleRow = (id: number) => {
  if (expandedRows.value.has(id)) {
    expandedRows.value.delete(id)
  }
  else {
    expandedRows.value.add(id)
  }
  // Trigger reactivity
  expandedRows.value = new Set(expandedRows.value)
}

const isRowExpanded = (id: number) => expandedRows.value.has(id)

const getSymbolAllocations = (allocation: StrategyAllocation): SymbolAllocation[] => {
  if (!allocation.allocations || allocation.allocations.length === 0) {
    return []
  }

  return allocation.allocations.map((item) => {
    const suggestedAllocation = Number((Number(item.allocation) * 100).toFixed(2))
    return {
      symbol: item.symbol,
      suggestedAllocation,
      scaledAllocation: Number(((allocation.targetAllocation / 100) * suggestedAllocation).toFixed(2)),
    }
  })
}

const getDropdownItems = (allocation: StrategyAllocation) => [
  [
    {
      label: 'Edit',
      icon: 'i-lucide-pencil',
      onClick: () => emit('edit', allocation),
    },
    {
      label: 'Delete',
      icon: 'i-lucide-trash-2',
      color: 'error' as const,
      onClick: () => emit('delete', allocation),
    },
  ],
]
</script>

<template>
  <div class="subscription-allocations-list">
    <div
      v-if="loading"
      class="flex justify-center py-20"
    >
      <UIcon
        name="i-lucide-loader-circle"
        class="size-12 text-primary animate-spin"
      />
    </div>

    <div
      v-else-if="!allocations || allocations.length === 0"
      class="bg-default border border-default rounded-lg p-8 text-center"
    >
      <UIcon
        name="i-lucide-pie-chart"
        class="size-12 text-dimmed mx-auto mb-3"
      />
      <p class="text-default font-medium">
        No strategy allocations available
      </p>
      <p class="text-sm text-muted mt-1">
        Strategy allocations will appear here
      </p>
    </div>

    <div
      v-else
      class="overflow-x-auto"
    >
      <table class="w-full">
        <thead>
          <tr class="border-b border-default">
            <th class="text-left py-3 px-4 text-sm font-semibold text-highlighted">
              Name
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Target Allocations
            </th>
            <th class="text-right py-3 px-4 text-sm font-semibold text-highlighted">
              Actions
            </th>
          </tr>
        </thead>
        <tbody>
          <template
            v-for="allocation in allocations"
            :key="allocation.id"
          >
            <!-- Main Row -->
            <tr class="border-b border-default hover:bg-accented/50 transition-colors">
              <td class="py-3 px-4">
                <span class="font-medium text-highlighted">
                  {{ allocation.name }}
                </span>
              </td>
              <td class="py-3 px-4 text-right">
                <span class="font-semibold text-primary">
                  {{ allocation.targetAllocation }}%
                </span>
              </td>
              <td class="py-3 px-4">
                <div class="flex items-center justify-end gap-1">
                  <!-- Expand/Collapse Button -->
                  <UButton
                    color="neutral"
                    variant="ghost"
                    size="sm"
                    :icon="isRowExpanded(allocation.id) ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
                    @click="toggleRow(allocation.id)"
                  />
                  <!-- Actions Dropdown -->
                  <UDropdownMenu :items="getDropdownItems(allocation)">
                    <UButton
                      color="neutral"
                      variant="ghost"
                      size="sm"
                      icon="i-lucide-ellipsis-vertical"
                    />
                  </UDropdownMenu>
                </div>
              </td>
            </tr>

            <!-- Expanded Row -->
            <tr v-if="isRowExpanded(allocation.id)">
              <td
                colspan="3"
                class="p-0"
              >
                <div class="bg-accented/30 px-6 py-4 border-b border-default">
                  <div
                    v-if="getSymbolAllocations(allocation).length === 0"
                    class="py-4 text-center"
                  >
                    <p class="text-sm text-muted">
                      No allocation data available for this player
                    </p>
                  </div>
                  <table
                    v-else
                    class="w-full"
                  >
                    <thead>
                      <tr class="border-b border-default">
                        <th class="text-left py-2 px-3 text-xs font-semibold text-muted uppercase tracking-wide">
                          Symbol
                        </th>
                        <th class="text-right py-2 px-3 text-xs font-semibold text-muted uppercase tracking-wide">
                          Suggested Allocation
                        </th>
                        <th class="text-right py-2 px-3 text-xs font-semibold text-muted uppercase tracking-wide">
                          Scaled Allocation
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="symbol in getSymbolAllocations(allocation)"
                        :key="symbol.symbol"
                        class="border-b border-default/50 last:border-b-0"
                      >
                        <td class="py-2 px-3">
                          <span class="font-mono font-semibold text-sm text-highlighted">
                            {{ symbol.symbol }}
                          </span>
                        </td>
                        <td class="py-2 px-3 text-right">
                          <span class="text-sm text-default">
                            {{ symbol.suggestedAllocation }}%
                          </span>
                        </td>
                        <td class="py-2 px-3 text-right">
                          <span class="text-sm font-medium text-green-600">
                            {{ symbol.scaledAllocation }}%
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</template>
