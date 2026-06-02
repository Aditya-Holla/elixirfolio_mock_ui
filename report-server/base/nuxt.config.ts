// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({

  modules: [
    '@nuxt/eslint',
  ],

  components: {
    dirs: [
      {
        path: '~/components',
        pathPrefix: false,
      },
    ],
  },

  imports: {
    dirs: ['types'],
  },

  devtools: { enabled: true },

  runtimeConfig: {
    APP_ENV: process.env.APP_ENV || 'production',
    APP_DOMAIN: '',
    public: {
      APP_SUBDOMAIN: '',
    },
  },
  compatibilityDate: '2026-01-22',
  eslint: {
    config: {
      stylistic: true,
    },
  },
})
