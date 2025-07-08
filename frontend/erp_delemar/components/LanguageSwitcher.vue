<template>
  <button
    @click="toggleLanguage"
    class="cursor-pointer bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full 
    transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
  >
    <div class="flex items-center gap-1">
      <span> {{ currentLocale === "en" ? "AR" : "EN" }} </span>
            <GlobeAltIcon class="w-3 h-3 sm:w-4 sm:h-4 text-black" />

    </div>
  </button>
</template>

<script setup>
import { GlobeAltIcon } from "@heroicons/vue/24/outline";

import { computed } from "vue";
import { useI18n } from "vue-i18n";

const { locale } = useI18n();
const currentLocale = computed(() => locale.value);

const toggleLanguage = () => {
  locale.value = locale.value === "en" ? "ar" : "en";
};
</script>
