import type { NitroFetchOptions } from 'nitropack'
import type { AsyncData, AsyncDataOptions } from '#app'

export interface ResourceCollectionParams {
  page: number
  per_page: number
  include: string
  sort: string
}

export interface ResourceCollectionFilters {
  filter: object
}

export interface ResourceCollectionCache {
  duration?: number
  key?: string
}

export interface ResourceCollectionKeys {
  key?: string
  include?: string
  sort?: string
}

export interface ResourceCollectionOptions {
  keys?: ResourceCollectionKeys
  cache?: ResourceCollectionCache
  params?: Record<string, unknown>
  filters?: object
  fetchOptions?: NitroFetchOptions<string>
  asyncOptions?: AsyncDataOptions<unknown>
}

export interface ResourceCollection extends AsyncData<Data, Error> {
  params: Ref<ResourceCollectionParams>
  filters: Ref<ResourceCollectionFilters>
  nextPage: () => void
  previousPage: () => void
  currentPage: WritableComputedRef<number>
  perPage: WritableComputedRef<number>
  hasPreviousPage: ComputedRef<boolean>
  hasNextPage: ComputedRef<boolean>
}
