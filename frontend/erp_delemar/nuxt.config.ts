export default defineNuxtConfig({
  compatibilityDate: '2025-05-15',
  devtools: { enabled: true },
  css: ['@/assets/css/tailwind.css'], // ✅ أضف هذا
  modules: [
    '@nuxtjs/i18n',
    '@nuxtjs/tailwindcss'
  ]
})
