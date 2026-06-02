export default function () {
  const authStore = useAuthStore()

  const hasErrors = (response: Response) => {
    if (response.status === 401) {
      authStore.reset()
    }

    return response.status >= 400
  }

  return {
    hasErrors,
  }
}
