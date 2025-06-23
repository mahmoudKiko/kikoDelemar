<template>
  <div class="min-h-screen flex flex-col bg-gradient-to-br from-[#F9FAFB] via-[#EEF2FF] to-[#F9FAFB] text-gray-900">
    <!-- 🔷 Header -->
    <header
      class="relative bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white px-4 md:px-6 py-4 md:py-5 shadow-xl flex items-center justify-between rounded-b-3xl select-none flex-wrap gap-4 overflow-visible"
    >
      <!-- زخرفة SVG خلفية -->
      <div class="absolute inset-0 z-0 opacity-10 pointer-events-none">
        <svg width="100%" height="100%" class="w-full h-full" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <pattern id="softDots" x="0" y="0" width="40" height="40" patternUnits="userSpaceOnUse">
              <circle cx="10" cy="10" r="2" fill="#60A5FA" />
              <circle cx="30" cy="30" r="2" fill="#60A5FA" />
            </pattern>
          </defs>
          <rect width="100%" height="100%" fill="url(#softDots)" />
        </svg>
      </div>

      <!-- Logo -->
      <div class="absolute left-1/2 -translate-x-1/2 z-10">
        <h1 class="text-3xl md:text-4xl font-black tracking-tight drop-shadow-lg italic">Delemar</h1>
      </div>

      <!-- Dashboard -->
      <button
        v-if="isLoggedIn && !isLoading"
        @click="router.push('/dashboard')"
        class="cursor-pointer text-white/90 hover:text-white font-medium px-4 py-2 rounded-lg transition backdrop-blur-sm hover:bg-white/10"
      >
        {{ t("dashboard.title") || "Dashboard" }}
      </button>

      <!-- Username -->
      <button
        v-if="isLoggedIn && !isLoading"
        @click="router.push('/auth/register')"
        class="cursor-pointer text-white/90 hover:text-white font-medium px-4 py-2 rounded-lg transition backdrop-blur-sm hover:bg-white/10"
      >
        {{ user?.username }}
      </button>

      <!-- Controls -->
      <div class="flex items-center gap-4 flex-wrap flex-grow justify-end min-w-[220px] z-10 relative">
        <!-- Notification -->
        <div class="relative z-50" ref="dropdownRef">
          <button
            @click="toggleNotificationDropdown"
            class="relative focus:outline-none p-2 rounded-full hover:bg-white/20 transition cursor-pointer"
            aria-label="Notifications"
          >
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 00-4 0v.341C8.67 6.165 8 7.388 8 8.75v5.408c0 .538-.214 1.055-.595 1.437L6 17h5m4 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <span
              v-if="hasNewNotification"
              class="absolute top-1 right-1 h-3 w-3 rounded-full bg-red-500 animate-ping"
            ></span>
          </button>

          <!-- ✅ Dropdown with fade -->
          <transition name="fade">
            <div
              v-if="showNotificationDropdown"
              :class="[
                'absolute mt-2 w-72 bg-white text-gray-800 rounded shadow-xl z-50 p-4 max-w-xs cursor-default',
                locale === 'ar' ? 'left-0' : 'right-0'
              ]"
            >
              <p class="font-bold text-sm mb-2 text-[#1E3A8A]">
                {{ t("notification.title") }}
              </p>
              <p
                class="text-sm text-[#0EA5E9] hover:underline cursor-pointer"
                @click="goToNotification"
              >
                {{ notificationMessage || t("notification.none") }}
              </p>
            </div>
          </transition>
        </div>

        <!-- Login / Logout -->
        <button
          v-if="!isLoggedIn && !isLoading"
          @click="router.push('/auth/login')"
          class="cursor-pointer bg-white/10 border border-white/20 text-white font-semibold px-6 py-2 rounded-full shadow-md hover:bg-white/20 transition duration-300 backdrop-blur-md"
        >
          {{ $t("auth.login") }}
        </button>

        <button
          v-else-if="!isLoading"
          @click="logout"
          class="cursor-pointer bg-white/10 border border-white/20 text-white font-semibold px-6 py-2 rounded-full shadow-md hover:bg-white/20 hover:text-white transition duration-300 backdrop-blur-md z-10"
        >
          {{ $t("dashboard.logout") }}
        </button>

        <!-- Language -->
        <LanguageSwitcher />
      </div>
    </header>

    <!-- 🧭 Page content -->
    <main class="flex-1 px-4 md:px-8 py-6 max-w-screen-xl mx-auto w-full">
      <NuxtPage />
    </main>

    <!-- 🔻 Footer -->
    <footer
      class="bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white text-center py-6 rounded-t-3xl shadow-inner mt-10 select-none w-full"
    >
      <div class="max-w-screen-xl mx-auto px-4 flex flex-col items-center gap-1">
        <p class="text-sm">&copy; 2025 Delemar ERP — {{ $t("footer.rights") }}</p>
        <p class="text-xs opacity-70">{{ $t("footer.powered") }}</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount } from "vue";
import { useRouter } from "vue-router";
import { useI18n } from "vue-i18n";
import { useHead } from "@unhead/vue";
import { useAuth } from "~/composables/useAuth";
import LanguageSwitcher from "~/components/LanguageSwitcher.vue";

const { locale, t } = useI18n();
const router = useRouter();
const { user, isLoggedIn, logout, checkSession } = useAuth();

const isLoading = ref(true);
const showNotificationDropdown = ref(false);
const hasNewNotification = ref(false);
const notificationMessage = ref("");
const notificationId = ref(null);
const dropdownRef = ref(null);

function toggleNotificationDropdown() {
  showNotificationDropdown.value = !showNotificationDropdown.value;
}

function goToNotification() {
  if (notificationId.value) {
    hasNewNotification.value = false;
    showNotificationDropdown.value = false;

    const openedNotifications = JSON.parse(
      localStorage.getItem("openedNotifications") || "[]"
    );
    if (!openedNotifications.includes(notificationId.value)) {
      openedNotifications.push(notificationId.value);
      localStorage.setItem(
        "openedNotifications",
        JSON.stringify(openedNotifications)
      );
    }

    router.push(`/`);
  }
}

function handleClickOutside(event) {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    showNotificationDropdown.value = false;
  }
}

async function fetchNotification() {
  try {
    const res = await fetch(
      "http://192.168.2.101/delemar2/backend/pages/latest_notification.php",
      { credentials: "include" }
    );
    const data = await res.json();

    if (data.success && data.notification) {
      const id = data.notification.id;
      const openedNotifications = JSON.parse(
        localStorage.getItem("openedNotifications") || "[]"
      );
      const alreadyOpened = openedNotifications.includes(id);

      if (!alreadyOpened) {
        notificationMessage.value = data.notification.message;
        notificationId.value = id;
        hasNewNotification.value = true;
      } else {
        hasNewNotification.value = false;
      }
    } else {
      hasNewNotification.value = false;
    }
  } catch (error) {
    console.error("Failed to fetch notification:", error);
  }
}

onMounted(async () => {
  await checkSession();
  await fetchNotification();
  isLoading.value = false;

  setInterval(fetchNotification, 60000);
  document.addEventListener("click", handleClickOutside);

  document.documentElement.setAttribute("dir", locale.value === "ar" ? "rtl" : "ltr");
  document.documentElement.setAttribute("lang", locale.value);
});

onBeforeUnmount(() => {
  document.removeEventListener("click", handleClickOutside);
});

watch(locale, (newLocale) => {
  document.documentElement.setAttribute("dir", newLocale === "ar" ? "rtl" : "ltr");
  document.documentElement.setAttribute("lang", newLocale);
});

useHead({
  htmlAttrs: computed(() => ({
    dir: locale.value === "ar" ? "rtl" : "ltr",
    lang: locale.value,
  })),
});
</script>

<style>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
