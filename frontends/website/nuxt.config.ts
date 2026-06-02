// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  extends: [
    '../base',
  ],
  modules: [
    '@vueuse/nuxt',
    '@nuxtjs/google-fonts',
    'nuxt-gtag',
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
      title: 'MyStockDNA',
      meta: [
        {
          name: 'description',
          content: 'AI strategies that evolve to manage funds.',
        },
      ],
    },
  },

  runtimeConfig: {
    public: {
      OPTIMISER_URL: '',
      MTE_BASE_URL: '',
      MTE_TOKEN: '',
      DARWIN_4_URL: '',
      APP_DOMAIN: '',
      GOOGLE_CLIENT_ID: '',
      S3_BUCKET_BASE_URL: '',
      RELEVANCE_AI_AGENT_URL: '',
      ELEVEN_LABS_AGENT_ID: '',
      L0_LISTING_CODE: '',
      L1_LISTING_CODE: '',
      L0_DROPDOWN_LISTING_CODE: '',
      L1_DROPDOWN_LISTING_CODE: '',
      REPORT_SERVER_SUBDOMAIN: '',
      REVERB_APP_KEY: '',
      REVERB_HOST: '',
      REVERB_PORT: '',
      REVERB_SCHEME: '',
    },
  },
  compatibilityDate: '2024-11-01',
  nitro: {
    externals: {
      external: ['@resvg/resvg-js'],
    },
  },
  vite: {
    optimizeDeps: {
      include: [
        'laravel-echo',
        'pusher-js', // CJS
        'gsap',
        'plotly.js-dist-min', // CJS
        'vue-chartjs',
        'chart.js',
        'qs', // CJS
        'uuid',
        'write-excel-file',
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
      Poppins: [400, 600],
      Cousine: [400],
      Anton: [400],
    },
  },
  gtag: {
    id: import.meta.env.NUXT_PUBLIC_GTAG_ID,
  },

  icon: {
    collections: ['simple-icons', 'emojione-monotone'],
  },
})
