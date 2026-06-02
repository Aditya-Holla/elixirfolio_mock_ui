<script setup lang="ts">
const props = withDefaults(defineProps<{
  views: object[]
  defaultValue?: string
  disableViewSwitching?: boolean
}>(), {
  defaultValue: '0',
  disableViewSwitching: false,
})

const selectedView = defineModel({ type: String, default: '0' })
</script>

<template>
  <div>
    <slot name="header" />

    <div
      class="flex items-center mt-2"
      :class="$slots.actions ? 'justify-between' : 'justify-end'"
    >
      <slot name="actions" />
      <UTabs
        v-if="!disableViewSwitching && views.length > 1"
        v-model="selectedView"
        :items="views"
        :default-value="defaultValue"
        :content="false"
        size="xs"
        color="neutral"
      />
    </div>

    <slot />

    <div
      v-for="(item, index) of views"
      :key="index"
      class="slot-container"
    >
      <div
        v-show="selectedView === String(index)"
        class="mt-4"
      >
        <slot
          :name="item.slot"
          :item="item"
          :index="index"
        >
          {{ item.content }}
        </slot>
      </div>
    </div>
  </div>
</template>

<style scoped>

</style>
