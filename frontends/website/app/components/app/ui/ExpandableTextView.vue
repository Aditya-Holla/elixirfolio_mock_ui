<template>
  <div>
    <div
      class="relative transition-all duration-500 ease-in-out"
      :class="_class"
    >
      <slot />
      <div
        v-if="!_isAlwaysExpanded"
        class="absolute bottom-0 z-10 h-14 w-full bg-linear-to-b from-transparent to-white transition-opacity duration-500"
        :class="isExpanded ? 'opacity-0 pointer-events-none' : 'opacity-100'"
      />
    </div>
    <div
      v-if="!_isAlwaysExpanded"
      class="flex justify-center py-2"
    >
      <button
        class="flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-4 py-1.5 text-xs font-medium text-gray-500 shadow-sm transition-all duration-200 hover:border-gray-300 hover:text-gray-700 hover:shadow-md"
        @click="isExpanded = !isExpanded"
      >
        <span>{{ isExpanded ? 'Show less' : 'Show more' }}</span>
        <UIcon
          name="i-lucide-chevron-down"
          class="size-3.5 transition-transform duration-300"
          :class="isExpanded ? 'rotate-180' : 'rotate-0'"
        />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  isAlwaysExpanded: {
    type: Boolean,
    default: false,
  },
  isCollapseOnlyMobileView: {
    type: Boolean,
    default: false,
  },
})

const { isSmall } = useScreenBreakPoints()

const isExpanded = ref(props.isAlwaysExpanded)

const _isAlwaysExpanded = computed(() => {
  if (props.isAlwaysExpanded) {
    return true
  }
  if (props.isCollapseOnlyMobileView && !isSmall.value) {
    return true
  }
  return false
})

const _class = computed(() => {
  if (_isAlwaysExpanded.value) {
    return 'max-h-full'
  }
  if (isExpanded.value) {
    return 'max-h-[2000px] overflow-hidden'
  }
  return 'max-h-24 overflow-hidden'
})
</script>
