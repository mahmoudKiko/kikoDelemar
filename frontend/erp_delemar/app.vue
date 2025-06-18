<template>
  <div>
    <header>هيدر الموقع</header>

    <LanguageSwitcher />

    <NuxtPage />

    <footer>فوتر الموقع</footer>
  </div>
</template>

<script setup>
import LanguageSwitcher from '~/components/LanguageSwitcher.vue'
import { useI18n } from 'vue-i18n'
import { useHead } from '@unhead/vue' // Nuxt composable
import { computed } from 'vue'

const { locale } = useI18n()

// تعيين dir في <html> مباشرة
useHead({
  htmlAttrs: computed(() => ({
    dir: locale.value === 'ar' ? 'rtl' : 'ltr',
    lang: locale.value
  }))
})
</script>
