import type { NitroFetchOptions } from 'nitropack'
import type { AsyncDataOptions } from '#app'

export interface UseResourceOptions extends NitroFetchOptions<string> {
  immediate?: boolean
  key?: string
}

export interface UseApiOptions<T = unknown> {
  key?: string
  fetchOptions?: NitroFetchOptions<string>
  asyncOptions?: AsyncDataOptions<T>
}
