<template>
  <UFormField
    :label="label ?? undefined"
    :name="fieldKey ?? undefined"
    :size="size"
  >
    <USelectMenu
      v-bind="selectMenuProps"
      :items="(resolvedItems as any)"
      :search-term="searchTerm"
      :ui="{ base: props.mode === 'tags'? 'py-1':'' }"
      description-key=""
      :size="size"
      @update:model-value="onModelValueUpdate"
      @update:search-term="onSearchTermUpdate"
      @create="onCreateItem"
      @clear="onClear"
    >
      <template
        v-if="props.mode === 'tags'"
        #default="{ modelValue: selected }"
      >
        <div
          v-if="selected && selected.length > 0"
          class="flex flex-wrap gap-1"
        >
          <UBadge
            v-for="val in selected"
            :key="val"
            :label="getLabelForValue(val)"
            variant="subtle"
          >
            <template #trailing>
              <UButton
                icon="i-lucide-x"
                size="xs"
                variant="link"
                color="neutral"
                :ui="{ base: 'p-0' }"
                @click.stop="removeValue(selected, val)"
              />
            </template>
          </UBadge>
        </div>
        <span
          v-else
          class="text-dimmed"
        >{{ attrs.placeholder ?? '\xA0' }}</span>
      </template>
    </USelectMenu>
  </UFormField>
</template>

<script setup lang="ts">
defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<{
  label?: string | null
  optionLabel?: string
  fieldKey?: string | null
  // Captured so they are NOT leaked to USelectMenu via $attrs
  options?: unknown[] | ((...args: unknown[]) => unknown) | null
  valueProp?: string
  mode?: string
  object?: boolean
  canClear?: boolean
  canDeselect?: boolean
  filterResults?: boolean | string
  delay?: number
  searchable?: boolean
  createOption?: boolean
  onCreate?: (...args: unknown[]) => unknown
  // Some callers use :value instead of v-model — map to modelValue below
  value?: unknown
  // Vueform-only attrs some callers pass — captured to prevent USelectMenu warnings
  fieldType?: string
  size?: 'md' | 'xs' | 'sm' | 'lg' | 'xl'
}>(), {
  label: null,
  optionLabel: 'label',
  fieldKey: null,
  options: null,
  valueProp: 'value',
  object: false,
  canClear: true,
  canDeselect: true,
  filterResults: true,
  searchable: false,
  createOption: false,
})

// Declaring these emits removes them from $attrs so they don't leak to USelectMenu.
// We re-emit them with the correct payload.
const emit = defineEmits(['change', 'clear', 'update:modelValue'])

const attrs = useAttrs()

// Async options state
const asyncItems = ref<Record<string, unknown>[]>([])
const searchTerm = ref('')
let debounceTimer: ReturnType<typeof setTimeout> | null = null

const isAsyncOptions = computed(() => typeof props.options === 'function')

const resolvedItems = computed((): Record<string, unknown>[] =>
  isAsyncOptions.value ? asyncItems.value : ((props.options as unknown[] | null) ?? []) as Record<string, unknown>[],
)

const onSearchTermUpdate = (term: string) => {
  searchTerm.value = term
  if (!isAsyncOptions.value) return
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(async () => {
    try {
      asyncItems.value = (await (props.options as (...args: unknown[]) => Promise<Record<string, unknown>[]>)(term)) ?? []
    }
    catch { asyncItems.value = [] }
  }, props.delay ?? 0)
}

const onCreateItem = (item: string) => {
  if (!props.onCreate) return
  const created = props.onCreate({ label: item, value: item, id: item })
  if (created) asyncItems.value = [...asyncItems.value, created as Record<string, unknown>]
}

// USelectMenu's @change emits a DOM Event — re-emit with the value instead
const onModelValueUpdate = (value: unknown) => {
  emit('update:modelValue', value)
  emit('change', value)
}

const onClear = () => emit('clear')

const removeValue = (selected: unknown[], val: unknown) => {
  const newValue = selected.filter(v => v !== val)
  emit('update:modelValue', newValue)
  emit('change', newValue)
}

const getLabelForValue = (val: unknown): string => {
  const item = resolvedItems.value.find(
    item => item[props.valueProp] === val,
  )
  return item ? String(item[props.optionLabel]) : String(val)
}

const selectMenuProps = computed(() => {
  // $attrs here is clean: onChange/onClear/onUpdate:modelValue are excluded
  // because they're declared in defineEmits above.
  const result: Record<string, unknown> = { ...attrs }

  // Map :value (callers not using v-model) → modelValue
  if (props.value !== undefined) {
    result.modelValue = props.value
  }

  // Map vueform's value-prop → USelectMenu's valueKey.
  // Skip when object=true (caller wants the full option object returned).
  if (!props.object) {
    result.valueKey = props.valueProp
  }

  // Map vueform's option-label / optionLabel → USelectMenu's labelKey
  if (props.optionLabel && props.optionLabel !== 'label') {
    result.labelKey = props.optionLabel
  }

  // mode="tags" → multiple
  if (props.mode === 'tags') result.multiple = true

  // can-clear → clear button visibility
  if (props.canClear) result.clear = true

  // Disable client-side filtering for async or explicit filter-results="false"
  if (props.filterResults === false || props.filterResults === 'false' || isAsyncOptions.value) {
    result.ignoreFilter = true
  }

  // create-option → createItem
  if (props.createOption) result.createItem = true

  // searchable → show the search input inside the dropdown
  if (props.searchable) result.searchInput = true

  return result
})
</script>
