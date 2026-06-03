// ElixirFolio consumer app. Extends the shared `base` Nuxt layer, the same way
// `website` and `admin` do. It reuses base auth, the $api client, and Pinia, but
// ships its own editorial theme (see app/assets/styles/main.css) so it looks
// nothing like the MyStockDNA website.
export default defineNuxtConfig({
  extends: [
    '../base',
  ],
  modules: [
    '@vueuse/nuxt',
    '@nuxtjs/google-fonts',
    '@nuxt/eslint',
  ],
  ssr: false,
  components: {
    dirs: [
      {
        path: '../../base/app/components',
        pathPrefix: false,
      },
      {
        path: '~/components',
        pathPrefix: false,
      },
    ],
  },
  imports: {
    dirs: ['interfaces/**', 'composables/**'],
  },
  devtools: { enabled: true },
  app: {
    head: {
      title: 'ElixirFolio',
      meta: [
        {
          name: 'description',
          content: 'Stop picking stocks. Start building a team.',
        },
      ],
    },
  },
  // Own Tailwind entry. base's stylesheet only @sources base/app, so this app
  // needs its own entry to generate utilities for elixirfolio/app and to carry
  // the ElixirFolio theme tokens.
  css: ['~/assets/styles/main.css'],
  runtimeConfig: {
    public: {
      GOOGLE_CLIENT_ID: '',
      APP_DOMAIN: '',
    },
  },
  compatibilityDate: '2024-11-01',
  vite: {
    optimizeDeps: {
      include: [
        'plotly.js-dist-min', // CJS
        'uuid',
      ],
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
  googleFonts: {
    families: {
      'Inter': [400, 500, 600, 700, 800],
      'IBM Plex Mono': [400, 500, 600],
    },
  },
  icon: {
    collections: ['lucide'],
  },
})
