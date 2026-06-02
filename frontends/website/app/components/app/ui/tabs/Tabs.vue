<template>
  <div>
    <USelect
      v-if="isLessThenMedium && tabs.length > 2"
      v-model="selectedTab"
      :items="tabs"
      class="mt-4 min-w-50"
      variant="subtle"
    />
    <div v-if="!(isLessThenMedium && tabs.length > 2)">
      <ul
        class="flex"
        :class="classes"
      >
        <li
          v-for="title in tabs"
          :key="title"
          class="cursor-pointer border-b-2 py-4 px-8 font-bold capitalize transition-all duration-300"
          :class="
            selectedTab === title
              ? 'border-primary text-primary'
              : 'border-transparent text-dimmed hover:text-toned'
          "
          @click="onSelect(title)"
        >
          {{ title }}
        </li>
      </ul>

      <hr class="-mt-[2px] border-t-2 border-primary-50">
    </div>
    <slot name="actions" />
    <slot />
  </div>
</template>

<script setup lang="ts">
import { useSlots } from '#imports'

const props = defineProps({
  align: {
    type: String,
    default: 'justify-start',
  },
  dynamic: {
    type: Boolean,
    default: false,
  },
})

const route = useRoute()
const router = useRouter()
const { isLessThenMedium } = useScreenBreakPoints()

const classes = computed(() => [props.align])

const defaultSlot = useSlots().default()

const children = props.dynamic ? defaultSlot[0].children : defaultSlot

const tabs = ref(
  children
    .filter(tab => tab?.props != undefined)
    .map(tab => tab.props?.title),
)

const selectedTab = ref(
  children.find(i => `#${i.props?.hash}` === route.hash)?.props.title
  || tabs.value[0],
)

provide('selectedTab', selectedTab)

const onSelect = (title) => {
  selectedTab.value = title
  const hash = children.find(i => i.props.title === title)?.props?.hash

  if (hash) {
    router.push({ hash: `#${hash}` })
  }
}
</script>
