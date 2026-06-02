import type { FetchError } from 'ofetch'
import qs from 'qs'

interface RequestOptions {
  params?: MaybeRef<object>
  filters?: MaybeRef<object>
  [key: string]: unknown
}

// All HTTP methods use $fetch directly — no useAsyncData.
// useAsyncData belongs in the composables that own reactive data (ResourceCollection, Resource).
async function useMutation(url: string, { params, filters, ...fetchOptions }: RequestOptions = {}) {
  const nuxtApp = useNuxtApp()
  const queryString = filters ? `?${qs.stringify({ filter: unref(filters) })}` : ''

  try {
    const data = await nuxtApp.$api<Record<string, unknown>>(`${url}${queryString}`, {
      params: unref(params),
      ...fetchOptions,
    })
    return { data, error: null }
  }
  catch (err) {
    return { data: null, error: err as FetchError }
  }
}

export const useGet = (url: string, options?: RequestOptions) =>
  useMutation(url, { ...options, method: 'GET' })

export const usePost = (url: string, body?: object, options?: RequestOptions) =>
  useMutation(url, { ...options, method: 'POST', body })

export const usePatch = (url: string, body?: object, options?: RequestOptions) =>
  useMutation(url, { ...options, method: 'PATCH', body })

export const useDelete = (url: string, body?: object, options?: RequestOptions) =>
  useMutation(url, { ...options, method: 'DELETE', body })

export const useCsrfCookie = (options?: RequestOptions) =>
  useMutation('/sanctum/csrf-cookie', { ...options, method: 'GET', baseURL: '' })

export default useMutation
