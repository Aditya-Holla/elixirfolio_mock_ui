// https://nuxt.com/docs/api/configuration/nuxt-config
import { fileURLToPath } from 'node:url'

export default defineNuxtConfig({
  modules: ['@nuxt/eslint', '@nuxt/ui', '@pinia/nuxt', 'motion-v/nuxt', '@vueuse/nuxt'],

  components: {
    dirs: [
      {
        path: '~/components',
        pathPrefix: false,
      },
    ],
  },

  imports: {
    dirs: ['types', 'stores'],
  },

  devtools: { enabled: true },

  css: [fileURLToPath(new URL('./app/assets/styles/main.css', import.meta.url))],

  colorMode: {
    preference: 'light',
  },

  compatibilityDate: '2024-11-01',

  vite: {
    optimizeDeps: {
      include: ['qs'],
    },
    server: {
      allowedHosts: (import.meta.env.NUXT_ALLOWED_HOSTS ?? '')
        .split(',')
        .map((item: string) => item.trim())
        .filter(Boolean),
    },
  },

  eslint: {
    config: {
      stylistic: true,
    },
  },

  icon: {
    collections: ['lucide', 'eos-icons', 'heroicons'],
  },
})
