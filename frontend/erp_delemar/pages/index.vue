<template>
  <div class="p-8 text-center">
    <LanguageSwitcher />
    <h1 class="text-2xl mt-4">{{ $t("hello") }}</h1>
  </div>
</template>

<script setup>
import LanguageSwitcher from "~/components/LanguageSwitcher.vue";
</script>
