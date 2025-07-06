<template>
  <button
    @click="toggleLanguage"
    class="cursor-pointer bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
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
