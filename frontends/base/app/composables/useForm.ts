import type { NitroFetchOptions, $Fetch } from 'nitropack'
import type { FetchError } from 'ofetch'
import type { Form } from '@nuxt/ui'

type HttpMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
type ValidationErrors = { errors?: Record<string, string[]> }

export default function useForm<T extends object>(formId: string, data: T) {
  const { $api }: { $api: $Fetch } = useNuxtApp()
  const state = ref<T>(data)
  const processing = ref(false)
  const form = useTemplateRef<Form<T>>(formId)

  const submit = async (method: HttpMethod, url: string, options: NitroFetchOptions<string> = {}) => {
    if (processing.value)
      return

    processing.value = true

    try {
      return await $api(url, { ...options, method, body: state.value })
    }
    catch (error) {
      const err = error as FetchError<ValidationErrors>
      if (err.statusCode === 422) {
        const errors = err.data?.errors ?? {}
        form.value?.setErrors(Object.keys(errors).map(key => ({ name: key, message: errors[key]?.[0] ?? '' })))
      }

      throw error
    }
    finally {
      processing.value = false
    }
  }

  return { state, processing, form, submit }
}
