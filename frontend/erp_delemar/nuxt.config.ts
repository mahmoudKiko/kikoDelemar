export default defineNuxtConfig({
  compatibilityDate: '2025-05-15',
  devtools: { enabled: true },

  css: ['@/assets/css/tailwind.css'],

  modules: [
    '@nuxtjs/i18n',
    '@nuxtjs/tailwindcss'
  ],

  runtimeConfig: {
    public: {
      baseURL: process.env.NUXT_PUBLIC_BASE_URL || 'http://192.168.100.101/delemar2/backend'
    }
  }
})
