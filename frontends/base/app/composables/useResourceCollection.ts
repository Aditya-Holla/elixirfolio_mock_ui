import qs from 'qs'
import { watchDebounced } from '@vueuse/core'

export function useResourceCollection(uri: string, options: ResourceCollectionOptions = {}): ResourceCollection {
  const nuxtApp = useNuxtApp()

  const cacheKey = options.keys?.cache || uri
  const cacheDuration = options.cache?.duration || 1000 * 60
  const includeKey = options.keys?.include || 'value'
  const sortKey = options.keys?.sort || 'value'
  const fetchOptions = options.fetchOptions

  const params = ref({
    ...options.params,
    page: options.params?.page || 1,
    per_page: options.params?.per_page || 30,
  })

  const filters = ref<ResourceCollectionFilters>(options.filters || {})

  const buildQuery = () => {
    const _params = { ...params.value }

    if (Array.isArray(_params.include))
      _params.include = _params.include.map(i => i[includeKey]).join(',')

    if (Array.isArray(_params.sort)) {
      _params.sort = _params.sort
        .filter(i => i.direction !== null)
        .map(i => i.direction === 'asc' ? i[sortKey] : `-${i[sortKey]}`)
        .join(',')
    }

    return { filter: qs.stringify({ filter: filters.value }), params: _params }
  }

  const handler = async () => {
    const { filter, params: _params } = buildQuery()
    return nuxtApp.$api(`${uri}?${filter}`, { ...fetchOptions, params: _params })
  }

  const { data, refresh: _refresh, status, error, pending } = useAsyncData(
    cacheKey,
    handler,
    {
      transform(data) {
        return { ...data, params: params.value, filters: filters.value, fetched_at: Date.now() }
      },
      getCachedData(key) {
        const cached = nuxtApp.payload.data[key] || nuxtApp.static.data[key]

        if (!cached) return undefined

        // Restore reactive state from cached data for SSR hydration
        params.value = { ...params.value, ...cached.params }
        filters.value = cached.filters

        const isExpired = (cached.fetched_at + cacheDuration) < Date.now()
        return isExpired ? undefined : cached
      },
      ...options.asyncOptions,
    },
  )

  // In Nuxt 4, refresh() respects getCachedData. Clear the cache entry first
  // so getCachedData returns undefined and a real fetch is triggered.
  const clearCache = () => {
    delete nuxtApp.payload.data[cacheKey]
    delete nuxtApp.static.data[cacheKey]
  }

  const refresh = () => {
    clearCache()
    return _refresh()
  }

  const hasNextPage = computed(() => data.value ? params.value.page < data.value.meta.last_page : false)
  const hasPreviousPage = computed(() => params.value.page > 1)

  const nextPage = () => {
    if (status.value === 'pending' || !hasNextPage.value) return
    params.value.page++
  }

  const previousPage = () => {
    if (status.value === 'pending' || !hasPreviousPage.value) return
    params.value.page--
  }

  const currentPage = computed({
    get() {
      return data.value?.meta?.current_page
    },
    set(page: number) {
      if (status.value === 'pending' || page == null || page > data.value?.meta?.total) return
      params.value.page = page
    },
  })

  const perPage = computed({
    get() {
      return data.value?.meta?.per_page
    },
    set(newValue) {
      params.value.per_page = newValue
      params.value.page = 1
    },
  })

  watchDebounced([params, filters], () => refresh(), { deep: true, debounce: 500 })

  return {
    data,
    status,
    error,
    pending,
    refresh,
    params,
    filters,
    nextPage,
    previousPage,
    currentPage,
    perPage,
    hasNextPage,
    hasPreviousPage,
  }
}
