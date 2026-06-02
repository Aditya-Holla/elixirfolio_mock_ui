<script setup lang="ts">
interface Custodian {
  id: number
  name: string
  slug: string
}

const { data, pending } = useResource('/custodians')
const custodians = computed<Custodian[]>(() => (data.value as Custodian[] | null) ?? [])

const modelValue = defineModel<string>({ default: '' })

const selectItems = computed(() =>
  custodians.value.map(c => ({
    value: c.slug,
    label: c.name,
  })),
)

// Auto-select the first custodian once data loads
watch(custodians, (list) => {
  if (!modelValue.value && list.length > 0) {
    modelValue.value = list[0].slug
  }
}, { immediate: true })

const iconMap: Record<string, string> = {
  interactive_brokers: 'i-lucide-building-2',
  snaptrade: 'i-lucide-network',
  alpaca: 'i-lucide-trending-up',
}

const selected = computed(() => custodians.value.find(c => c.slug === modelValue.value) ?? null)

const selectedIcon = computed(() =>
  selected.value ? (iconMap[selected.value.slug] ?? 'i-lucide-building-2') : 'i-lucide-building-2',
)
</script>

<template>
  <div class="flex items-center gap-3 p-4 rounded-xl bg-elevated border border-default">
    <div class="w-9 h-9 rounded-lg bg-primary/10 border border-primary/20 flex items-center justify-center shrink-0">
      <UIcon
        :name="selectedIcon"
        class="size-4 text-primary"
      />
    </div>

    <div class="flex-1 min-w-0">
      <p class="text-xs font-medium text-muted mb-0.5">
        Custodian
      </p>
      <USelect
        v-if="!pending"
        v-model="modelValue"
        :items="selectItems"
        size="sm"
        class="w-full max-w-xs"
      />
      <div
        v-else
        class="h-8 w-48 rounded-md bg-border animate-pulse"
      />
    </div>
  </div>
</template>
