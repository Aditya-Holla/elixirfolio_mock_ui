export default function useCsrfToken() {
  const { $api } = useNuxtApp()

  const refresh = () => {
    if (import.meta.server)
      return

    $api('/sanctum/csrf-cookie', { baseURL: '' })
  }

  refresh()

  return {
    refresh,
  }
}
