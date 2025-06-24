<template>
  <button
    @click="toggleLanguage"
 class="bg-white/10 border border-white/20 text-white font-semibold px-3 sm:px-4 md:px-6 py-1 sm:py-2 rounded-full shadow-md hover:bg-white/20 transition duration-300 backdrop-blur-md text-xs sm:text-sm"
      >
    {{ currentLocale === "en" ? "العربية" : "English" }}
  </button>

  
</template>

<script setup>
import { computed } from "vue";
import { useI18n } from "vue-i18n";

const { locale } = useI18n();
const currentLocale = computed(() => locale.value);

const toggleLanguage = () => {
  locale.value = locale.value === "en" ? "ar" : "en";
};
</script>
