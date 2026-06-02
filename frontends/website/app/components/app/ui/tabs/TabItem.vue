<template>
  <div
    v-show="selectedTab === title"
    class="py-4"
  >
    <slot v-if="isLoadComponent" />
  </div>
</template>

<script setup lang="ts">
const props = defineProps({
  title: {
    type: String,
    required: true,
  },
  hash: {
    type: String,
    default: null,
  },
  isLoadImmediate: {
    type: Boolean,
    default: true,
  },
})

const selectedTab = inject('selectedTab')
const isSelectedFirstTime = ref(false)

const isLoadComponent = ref(false)

watch(
  selectedTab,
  (newSelectedTab) => {
    if (isLoadComponent.value) {
      return
    }

    if (props.isLoadImmediate) {
      isLoadComponent.value = true
      return
    }

    if (newSelectedTab === props.title && !isSelectedFirstTime.value) {
      isSelectedFirstTime.value = true
      isLoadComponent.value = true
      return
    }

    isLoadComponent.value = false
  },
  { immediate: true },
)
</script>
