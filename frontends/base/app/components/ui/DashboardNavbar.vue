<script setup lang="ts">
import { Motion, AnimatePresence } from 'motion-v'

const route = useRoute()
const breadcrumbs = useBreadcrumbStore()

const widths = ['w-32', 'w-24', 'w-20']
const noOfSegments = ref(route.path.split('/').length)
</script>

<template>
  <UContainer class="flex items-center justify-between py-2 h-(--ui-nav-height)">
    <AnimatePresence>
      <Motion
        v-if="breadcrumbs.loading"
        as="div"
        :initial="{ opacity: 0, translateX: -100 }"
        :animate="{ opacity: 1, translateX: 0 }"
        class="flex"
      >
        <div
          v-for="i in noOfSegments"
          :key="i"
        >
          <USkeleton
            class="h-5 rounded-lg inline-block"
            :class="widths[noOfSegments/(i == 0 ? 1: i)]"
          />
          <UIcon
            v-if="i < noOfSegments"
            name="i-lucide-chevron-right"
          />
        </div>
      </Motion>
      <Motion
        v-else
        as-child
        :initial="{ opacity: 0, translateX: -100 }"
        :animate="{ opacity: 1, translateX: 0 }"
      >
        <UBreadcrumb :items="breadcrumbs.segments" />
      </Motion>
    </AnimatePresence>

    <div>
      <UPopover :content="{ align: 'end' }">
        <UButton
          icon="i-lucide-bell"
          variant="ghost"
          color="neutral"
        />

        <template #content>
          <div>
            <div>
              Notifications
            </div>

            <div>
              <strong>All caught up!</strong>
              <p>Check back later for new notifications.</p>
            </div>
          </div>
        </template>
      </UPopover>

      <ThemeToggle />
    </div>
  </UContainer>
</template>

<style scoped>

</style>
