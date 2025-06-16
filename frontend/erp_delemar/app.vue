<template>
  <div>
    <header>هيدر الموقع</header>

    <LanguageSwitcher />

    <!-- هنا صفحات Nuxt تظهر -->
    <NuxtPage />

    <footer>فوتر الموقع</footer>
  </div>
</template>

<script setup>
import LanguageSwitcher from "~/components/LanguageSwitcher.vue";
</script>
