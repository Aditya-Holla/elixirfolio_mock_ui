import type { UseResourceOptions } from '~/types/api'

export function useResource(uri: string, options: UseResourceOptions = {}) {
  const nuxtApp = useNuxtApp()
  const { immediate, key, ...fetchOptions } = options

  const { data: _response, refresh, pending, status, error } = useAsyncData(
    key ?? uri,
    () => nuxtApp.$api(uri, fetchOptions),
    immediate !== undefined ? { immediate } : undefined,
  )

  const data = computed(() => (_response.value as any)?.data ?? null)
  const meta = computed(() => (_response.value as any)?.meta ?? null)

  return { data, meta, refresh, pending, status, error }
}
