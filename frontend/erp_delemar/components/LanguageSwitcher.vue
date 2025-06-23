<template>
  <button
    @click="toggleLanguage"
    class="cursor-pointer bg-white/10 border border-white/20 text-white font-semibold px-6 py-2 rounded-full shadow-md hover:bg-white/20 hover:text-white transition-all duration-300 backdrop-blur-md z-10"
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
