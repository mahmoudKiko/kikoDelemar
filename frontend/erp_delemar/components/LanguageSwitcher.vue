<template>
  <button @click="toggleLanguage" class="px-4 py-2 bg-gray-200 rounded">
    {{ currentLocale === 'ar' ? 'English' : 'العربية' }}
  </button>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
const { locale } = useI18n()
const currentLocale = computed(() => locale.value)
const toggleLanguage = () => {
  locale.value = locale.value === 'ar' ? 'en' : 'ar'
}
</script>
