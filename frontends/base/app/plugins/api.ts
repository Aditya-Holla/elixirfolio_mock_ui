export default defineNuxtPlugin({
  setup(nuxtApp) {
    const protocol = import.meta.client ? window.location.protocol : `http`
    const hostname = import.meta.client ? window.location.hostname : 'nginx:8080'

    const config = {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'credentials': 'include',
      },
      async onRequest({ options }) {
        options.headers.set('X-XSRF-TOKEN', useCookie('XSRF-TOKEN').value || '')
        options.headers.set('Cookie', import.meta.server ? useRequestHeader('cookie') || '' : document.cookie)

        if (import.meta.server) {
          options.headers.set('X-Forwarded-Host', useRequestHeader('host'))
        }
      },
    }

    const api = $fetch.create({
      ...config,
      baseURL: `${protocol}//${hostname}/api`,
      async onResponseError({ response }) {
        const errorMessages: Record<number, string> = {
          500: 'Unexpected error occurred. Please contact the administrator.',
          429: 'Too many requests were sent in a short span. Try again after a short while.',
        }
        if (response.status in errorMessages) {
          nuxtApp.runWithContext(() => {
            useToast().add({ title: errorMessages[response.status], color: 'error', duration: 5000 })
          })
        }
        if (response.status === 401) {
          await nuxtApp.runWithContext(() => navigateTo('/'))
        }
      },
    })

    return {
      provide: {
        api,
      },
    }
  },
})
