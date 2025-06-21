<template>
  <div class="min-h-screen flex flex-col bg-gradient-to-br from-slate-100 via-white to-slate-200 text-gray-800">
    <!-- 🔷 Header -->
    <header
      class="bg-gradient-to-r from-indigo-600 to-blue-500 text-white px-6 py-4 shadow-lg flex items-center justify-between rounded-b-3xl"
    >
      <!-- Logo -->
      <div class="flex items-center gap-3 transform -rotate-1">
<!--         <img src="/logo.svg" alt="Logo" class="w-10 h-10" />
 -->        <h1 class="text-3xl font-extrabold tracking-tight drop-shadow">
          Delemar
        </h1>
      </div>

      <!-- Right controls -->
      <div class="flex items-center gap-4">
        <span v-if="isLoggedIn" class="font-semibold text-white/80">
          {{ user?.username }}
        </span>

        <button
          v-if="!isLoggedIn"
          @click="router.push('/auth/login')"
          class="bg-white text-indigo-600 hover:bg-indigo-100 font-semibold px-5 py-2 rounded-full shadow transition duration-300"
        >
          {{ $t("auth.login") }}
        </button>

        <button
          v-else
          @click="logout"
          class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded-full shadow transition duration-300"
        >
          {{ $t("dashboard.logout") }}
        </button>

        <!-- Language Switcher -->
        <LanguageSwitcher />
      </div>
    </header>

    <!-- 🧭 Page content -->
    <main class="flex-1 px-4 md:px-8 py-6">
      <NuxtPage />
    </main>

    <!-- 🔻 Footer -->
    <footer
      class="bg-gradient-to-r from-gray-900 to-gray-800 text-gray-100 text-center py-6 rounded-t-3xl shadow-inner mt-10"
    >
      <div class="flex flex-col items-center gap-1">
        <p class="text-sm">&copy; 2025 Delemar ERP — {{ $t("footer.rights") }}</p>
        <p class="text-xs text-gray-400">{{ $t("footer.powered") }}</p>
      </div>
    </footer>
  </div>
</template>
<script setup>
import { watch, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useHead } from '@unhead/vue'
import { useAuth } from '~/composables/useAuth'
import LanguageSwitcher from '~/components/LanguageSwitcher.vue'

const { locale, t } = useI18n()
const router = useRouter()
const { user, isLoggedIn, logout } = useAuth()

// تعيين الاتجاه عند تحميل الصفحة
onMounted(() => {
  document.documentElement.setAttribute('dir', locale.value === 'ar' ? 'rtl' : 'ltr')
  document.documentElement.setAttribute('lang', locale.value)
})

// تحديث الاتجاه عند تغيير اللغة
watch(locale, (newLocale) => {
  document.documentElement.setAttribute('dir', newLocale === 'ar' ? 'rtl' : 'ltr')
  document.documentElement.setAttribute('lang', newLocale)
})

// يمكن الاحتفاظ بهذا لملفات meta (SEO)
useHead({
  htmlAttrs: computed(() => ({
    dir: locale.value === 'ar' ? 'rtl' : 'ltr',
    lang: locale.value
  }))
})
</script>
