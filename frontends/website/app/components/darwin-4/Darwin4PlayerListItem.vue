<script setup lang="ts">
const props = withDefaults(defineProps<{
  disableTypeSelector?: boolean
  isShowOnlyAllocation?: boolean
  defaultMaxValue?: number
}>(), {
  disableTypeSelector: false,
  isShowOnlyAllocation: false,
  defaultMaxValue: 30,
})

const player = defineModel<Player>('player', { required: true, type: Object })
const emit = defineEmits(['clear'])

const playersType = ref([
  { label: 'Ticker', value: 'ticker' },
  {
    label: 'myStockDNA Strategy',
    value: 'mte-strategy',
  },
  { label: 'UX Wealth Strategy', value: 'ux-wealth-strategy' },
  { label: 'myStockDNA Portfolio', value: 'mte-portfolio' },
  { label: 'Custom Player', value: 'custom-strategy', disabled: true },
])

const onClear = () => emit('clear', player.value)

const onChangeMax = (value: number) => {
  if (props.isShowOnlyAllocation) {
    player.value.min = value
  }
}

const onChangeType = () => {
  player.value.id = null
  player.value.name = null
}

const onUpdatePlayer = () => {
  if (props.isShowOnlyAllocation) {
    player.value.min = props.defaultMaxValue
    player.value.max = props.defaultMaxValue
  }
  else {
    player.value.min = 0
    player.value.max = props.defaultMaxValue
  }
}
</script>

<template>
  <td class="flex items-center gap-2 p-1">
    <USelect
      v-if="!disableTypeSelector"
      v-model="player.type"
      :can-clear="false"
      :items="playersType"
      size="lg"
      class="mr-2 w-32 lg:mr-4 lg:w-48"
      @update:model-value="onChangeType"
    />

    <Darwin4PlayerSelector
      :key="player.type"
      v-model:player="player"
      class="w-[13.5rem] md:w-96"
      size="lg"
      @change="onUpdatePlayer"
    >
      <template #trailing>
        <UButton
          icon="i-lucide-x"
          size="sm"
          variant="ghost"
          @click.stop="onClear"
        />
      </template>
    </Darwin4PlayerSelector>

    <UButton
      v-if="player.id != null"
      size="xs"
      variant="soft"
      :color="player.isExcluded ? 'warning' : 'neutral'"
      :icon="player.isExcluded ? 'i-lucide-ban' : 'i-lucide-check-circle-2'"
      class="rounded-full"
      :title="player.isExcluded ? 'Restore to optimization' : 'Exclude from optimization'"
      @click.stop="player.isExcluded = !player.isExcluded"
    />
  </td>
  <td
    class="p-1"
    :class="{ hidden: isShowOnlyAllocation }"
  >
    <div class="flex justify-end">
      <UInputNumber
        v-model="player.min"
        class="w-28 text-right lg:w-32"
        size="lg"
        :step="0.1"
        :min="0"
        :max="100"
      />
    </div>
  </td>
  <td class="p-1">
    <div class="flex justify-end">
      <UInputNumber
        v-model="player.max"
        class="w-28 text-right lg:w-32"
        size="lg"
        :step="0.1"
        :min="0"
        :max="100"
        @update:model-value="onChangeMax"
      />
    </div>
  </td>
</template>
