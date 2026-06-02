export const useBreadcrumbStore = defineStore('breadcrumb', () => {
  const segments: Ref<BreadcrumbSegment[]> = ref([])
  const loading: Ref<boolean> = ref(true)

  const set = (items: BreadcrumbSegment[]) => {
    items = [{ label: 'Dashboard', to: '/dashboard' }, ...items]

    if (items.length > 0) {
      delete items[items.length - 1].to
    }

    segments.value = items
    loading.value = false
  }

  const reset = () => {
    segments.value = []
    loading.value = true
  }

  return { segments, set, loading, reset }
})
