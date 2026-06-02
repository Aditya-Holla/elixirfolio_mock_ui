<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-all duration-500 ease-out"
      enter-from-class="opacity-0 translate-y-4"
      leave-active-class="transition-all duration-300 ease-in"
      leave-to-class="opacity-0 translate-y-4"
    >
      <button
        v-if="isVisible"
        class="fixed bottom-4 left-1/2 -translate-x-1/2 z-50 group flex flex-col items-center gap-3 cursor-pointer"
        @click="navigate"
      >
        <UIcon
          name="i-lucide-chevron-down"
          class="size-24 text-neutral-400 group-hover:text-primary-500 transition-colors duration-300 animate-scroll-dot"
        />
      </button>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
const props = defineProps<{
  section: HTMLElement | null
}>()

const isVisible = ref(false)

const navigate = () => props.section?.scrollIntoView({ behavior: 'smooth' })

onMounted(() => {
  const el = getCurrentInstance()?.proxy?.$el as Node | undefined
  const parentSection = el?.parentElement?.closest('section')
  if (!parentSection) return

  const observer = new IntersectionObserver(
    (entries) => { isVisible.value = entries[0]?.isIntersecting ?? false },
    { threshold: 0.3 },
  )
  observer.observe(parentSection)
  onUnmounted(() => observer.disconnect())
})
</script>

<style scoped>
@keyframes scroll-dot {
  0%   { transform: translateY(0);    opacity: 1; }
  60%  { transform: translateY(14px); opacity: 0; }
  61%  { transform: translateY(0);    opacity: 0; }
  100% { transform: translateY(0);    opacity: 1; }
}

.animate-scroll-dot {
  animation: scroll-dot 1.8s ease-in-out infinite;
}
</style>
