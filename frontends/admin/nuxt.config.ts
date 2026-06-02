// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  extends: [
    '../base',

  ],

  modules: [
    '@vueuse/nuxt',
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
  devtools: { enabled: true },

  runtimeConfig: {
    public: {
      APP_SUBDOMAIN: '',
      L0_LISTING_ID: '',
      L1_LISTING_ID: '',
    },
  },

  compatibilityDate: '2024-11-01',

  vite: {
    optimizeDeps: {
      include: [
        'qs',
        '@editorjs/editorjs',
        '@editorjs/simple-image',
        '@editorjs/header',
        '@editorjs/checklist',
        '@editorjs/warning',
        '@editorjs/nested-list',
        '@editorjs/delimiter',
        '@editorjs/quote',
      ],
    },
  },

  eslint: {
    config: {
      stylistic: true,
    },
  },

})
