import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig()

  // Make Pusher available globally for Laravel Echo
  window.Pusher = Pusher

  // Use window.location to detect protocol and use appropriate ports
  const wsHost = import.meta.client ? config.public.REVERB_HOST : window.location.hostname
  const wsPort = import.meta.client ? config.public.REVERB_PORT : (window.location.protocol === 'https:' ? 443 : 80)
  const wssPort = import.meta.client ? config.public.REVERB_PORT : (window.location.protocol === 'https:' ? 443 : 80)
  const useTLS = import.meta.client ? window.location.protocol === 'https:' : false

  const echo = new Echo({
    broadcaster: 'reverb',
    key: config.public.REVERB_APP_KEY,
    wsHost: wsHost,
    wsPort: wsPort,
    wssPort: wssPort,
    forceTLS: useTLS,
    enabledTransports: ['ws', 'wss'],
    disableStats: true,
    // Custom authorizer so the XSRF-TOKEN is read fresh on every private
    // channel subscription (required by Laravel's web+sanctum middleware).
    authorizer: (channel: { name: string }) => ({
      authorize: (socketId: string, callback: (error: Error | null, data) => void) => {
        const xsrfToken = useCookie('XSRF-TOKEN')
        $fetch('/broadcasting/auth', {
          method: 'POST',
          body: { socket_id: socketId, channel_name: channel.name },
          headers: {
            'X-XSRF-TOKEN': xsrfToken.value || '',
            'X-Requested-With': 'XMLHttpRequest',
          },
        })
          .then(data => callback(null, data))
          .catch(err => callback(new Error(String(err)), null))
      },
    }),
  })

  return {
    provide: {
      echo,
    },
  }
})
