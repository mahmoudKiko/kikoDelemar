<template>
  <header
    class="relative grid grid-cols-3 items-center px-2 sm:px-4 md:px-6 py-2 sm:py-3 md:py-5
           bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white
           shadow-xl rounded-b-3xl select-none text-sm sm:text-base md:text-lg"
  >
    <!-- 🔽 Left Section -->
    <div class="flex items-center gap-1 sm:gap-2 md:gap-3 z-10">
      <NuxtLink
        v-if="isLoggedIn && !isLoading"
        to="/dashboard"
        class="text-white/90 hover:text-white font-medium px-2 sm:px-3 md:px-4 py-1 sm:py-1.5 md:py-2 rounded-lg transition backdrop-blur-sm hover:bg-white/10"
      >
        {{ t("dashboard.title") || "Dashboard" }}
      </NuxtLink>

      <NuxtLink
        v-if="isLoggedIn && !isLoading"
        to="/auth/register"
        class="text-white/90 hover:text-white font-medium px-2 sm:px-3 md:px-4 py-1 sm:py-1.5 md:py-2 rounded-lg transition backdrop-blur-sm hover:bg-white/10"
      >
        {{ user?.username }}
      </NuxtLink>
    </div>

    <!-- 🔽 Center Section -->
    <div class="flex justify-center z-10">
      <h1 class="text-lg sm:text-2xl md:text-3xl font-black tracking-tight drop-shadow-lg italic">
        Delemar
      </h1>
    </div>

    <!-- 🔽 Right Section -->
    <div class="flex items-center justify-end gap-1 sm:gap-2 md:gap-3 z-10 relative">
      <!-- Notification -->
      <div class="relative z-50" ref="dropdownRef">
        <button
          @click="toggleNotificationDropdown"
          class="relative focus:outline-none p-1 sm:p-2 rounded-full hover:bg-white/20 transition cursor-pointer"
          aria-label="Notifications"
        >
          <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 00-4 0v.341C8.67 6.165 8 7.388 8 8.75v5.408c0 .538-.214 1.055-.595 1.437L6 17h5m4 0v1a3 3 0 11-6 0v-1m6 0H9" />
          </svg>
          <span
            v-if="hasNewNotification"
            class="absolute top-1 right-1 h-2 w-2 sm:h-3 sm:w-3 rounded-full bg-red-500 animate-ping"
          ></span>
        </button>

        <!-- Dropdown -->
        <transition name="fade">
          <div
            v-if="showNotificationDropdown"
            :class="[
              'absolute mt-1 sm:mt-2 w-56 sm:w-72 bg-white text-gray-800 rounded shadow-xl z-50 p-3 sm:p-4 max-w-xs cursor-default text-xs sm:text-sm',
              locale === 'ar' ? 'left-0' : 'right-0'
            ]"
          >
            <p class="font-bold mb-1 text-[#1E3A8A]">{{ t("notification.title") }}</p>
            <p class="text-[#0EA5E9] hover:underline cursor-pointer" @click="goToNotification">
              {{ notificationMessage || t("notification.none") }}
            </p>
          </div>
        </transition>
      </div>

      <!-- Login / Logout -->
      <NuxtLink
        v-if="!isLoggedIn && !isLoading"
        to="/auth/login"
        class="bg-white/10 border border-white/20 text-white font-semibold px-3 sm:px-4 md:px-6 py-1 sm:py-2 rounded-full shadow-md hover:bg-white/20 transition duration-300 backdrop-blur-md text-xs sm:text-sm"
      >
        {{ $t("auth.login") }}
      </NuxtLink>

      <button
        v-else-if="!isLoading"
        @click="logout"
        class="bg-white/10 border border-white/20 text-white font-semibold px-3 sm:px-4 md:px-6 py-1 sm:py-2 rounded-full shadow-md hover:bg-white/20 transition duration-300 backdrop-blur-md text-xs sm:text-sm"
      
        >
        {{ $t("dashboard.logout") }}
      </button>

      <!-- Language -->
      <LanguageSwitcher />
    </div>

    <!-- SVG Background -->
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
  </header>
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

    const openedNotifications = JSON.parse(localStorage.getItem("openedNotifications") || "[]");
    if (!openedNotifications.includes(notificationId.value)) {
      openedNotifications.push(notificationId.value);
      localStorage.setItem("openedNotifications", JSON.stringify(openedNotifications));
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
    const res = await fetch("http://192.168.2.101/delemar2/backend/pages/latest_notification.php", {
      credentials: "include"
    });
    const data = await res.json();

    if (data.success && data.notification) {
      const id = data.notification.id;
      const openedNotifications = JSON.parse(localStorage.getItem("openedNotifications") || "[]");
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
    lang: locale.value
  }))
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
