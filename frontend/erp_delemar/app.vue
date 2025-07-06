<template>
  <div
    class="flex flex-col h-screen overflow-hidden bg-gradient-to-r via-[#E0F2FE] text-gray-900"
    style="
      background: linear-gradient(135deg);
      clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
    "
  >
    <!-- ✅ الهيدر -->

    <header
      class="h-[50px] grid grid-cols-3 sm:grid-cols-[auto_1fr_auto] items-center px-4 sm:px-6 md:px-8 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-900 shadow-xl rounded-b-[3rem] sm:rounded-b-3xl select-none overflow-visible z-10 relative"
    >
      <svg
        class="absolute top-0 left-0 w-full h-full rounded-b-[3rem] z-10 pointer-events-none"
        viewBox="0 0 200 60"
        preserveAspectRatio="none"
      >
        <path
          d="M0,30 C40,60 60,0 100,30 C140,60 160,0 200,30 L200,60 L0,60 Z"
          fill="#3B82F6"
        />
      </svg>

      <!-- ✅ اليسار: روابط المستخدم -->
      <div class="flex items-center justify-start gap-2 sm:gap-3 md:gap-4 z-10">
        <NuxtLink
          v-if="isLoggedIn && !isLoading"
          to="/dashboard"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
        >
          {{ t("dashboard.title") }}
        </NuxtLink>

        <NuxtLink
          v-if="isLoggedIn && !isLoading"
          to="/auth/register"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
        >
          {{ user?.username }}
        </NuxtLink>
      </div>

      <!-- ✅ المنتصف: الشعار -->
      <div
        class="flex items-center justify-center gap-2 sm:gap-4 text-white z-10"
      >
        <img
          src="/assets/image/delemarLogo.png"
          alt="Logo"
          class="h-10 sm:h-12 w-auto object-contain"
        />
        <h1
          class="text-lg sm:text-xl md:text-2xl font-extrabold tracking-tight italic whitespace-nowrap bg-gradient-to-r from-[#0F172A] via-[#283c72] to-[#0F172A] bg-clip-text text-transparent"
        >
          Delemar
        </h1>
        <img
          src="/assets/image/delemarLogo.png"
          alt="Logo"
          class="h-10 sm:h-12 w-auto object-contain"
        />
      </div>

      <!-- ✅ اليمين: الإشعارات + الدخول/الخروج + اللغة -->
      <div
        class="flex items-center justify-end gap-2 sm:gap-3 md:gap-4 rtl:space-x-reverse z-10"
      >
        <!-- 🔔 إشعارات -->
        <div class="relative z-50" ref="dropdownRef">
          <button
            @click="toggleNotificationDropdown"
            class="relative p-1 sm:p-2 rounded-full hover:bg-white/20 transition cursor-pointer"
            aria-label="Notifications"
          >
            <svg
              class="w-5 h-5 sm:w-6 sm:h-6 text-white"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 00-4 0v.341C8.67 6.165 8 7.388 8 8.75v5.408c0 .538-.214 1.055-.595 1.437L6 17h5m4 0v1a3 3 0 11-6 0v-1m6 0H9"
              />
            </svg>
            <span
              v-if="hasNewNotification"
              class="absolute top-0.5 right-0.5 h-2 w-2 rounded-full bg-red-500 animate-ping"
            ></span>
          </button>
          <transition name="fade">
            <div
              v-if="showNotificationDropdown"
              :class="[
                'absolute top-full mt-1 min-w-[14rem] max-w-[90vw] sm:min-w-[16rem] md:min-w-[18rem]',
                'bg-white text-gray-800 rounded-xl shadow-lg p-3 sm:p-4 z-50',
                locale === 'ar' ? 'left-0' : 'right-0',
              ]"
            >
              <p class="font-bold text-sm mb-1 text-[#1E3A8A]">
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

        <!-- 🔐 الدخول / الخروج -->
        <NuxtLink
          v-if="!isLoggedIn && !isLoading"
          to="/auth/login"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
        >
          {{ $t("auth.login") }}
        </NuxtLink>

        <button
          v-else-if="!isLoading"
          @click="logout"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
        >
          {{ $t("dashboard.logout") }}
        </button>

        <!-- 🌐 اللغة -->
        <LanguageSwitcher />
      </div>
    </header>

    <!-- ✅ المحتوى -->

    <main class="flex-1 overflow-y-auto px-4 sm:px-6 md:px-8 py-6">
      <NuxtPage />
    </main>

    =

    <footer
      class="h-[50px] relative flex items-center justify-center overflow-hidden w-full bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-800 shadow-xl rounded-t-[3rem] px-4"
    >
      <!-- موجة SVG أعلى الفوتر -->
      <div class="absolute top-0 left-0 w-full h-[60px] z-0">
        <svg
          class="w-full h-full"
          viewBox="0 0 200 60"
          preserveAspectRatio="none"
        >
          <path
            d="M0,30 C40,60 60,0 100,30 C140,60 160,0 200,30 L200,60 L0,60 Z"
            fill="#3B82F6"
          />
        </svg>
      </div>

      <!-- محتوى الفوتر -->
      <div class="relative z-10 text-center">
        <p class="text-xs sm:text-sm text-[#0F172A]">
          &copy; 2025 Delemar ERP — {{ $t("footer.rights") }}
        </p>
        <!--         <p class="text-[10px] sm:text-xs opacity-70 ">
          {{ $t("footer.powered") }}
        </p>  -->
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
import { useWebSocket } from "@/composables/useWebSocket";

const config = useRuntimeConfig();
const { locale, t } = useI18n();
const router = useRouter();
const { user, isLoggedIn, logout, checkSession } = useAuth();

const { send } = useWebSocket();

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
      `${config.public.baseURL}/pages/latest_notification.php`,
      { credentials: "include" }
    );
    const data = await res.json();

    if (data.success && data.notification) {
      const id = data.notification.id;
      const openedNotifications = JSON.parse(
        localStorage.getItem("openedNotifications") || "[]"
      );

      if (!openedNotifications.includes(id)) {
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
    console.error("🔴 Failed to fetch notification:", error);
  }
}

function handleWsUpdate(event) {
  const { section, type } = event.detail || {};
  if (type === "update") {
    fetchNotification();
    /*     showNotificationDropdown.value = true; // 👈 فتح القائمة تلقائيًا عند وجود إشعار
     */
  }
}

function handleNotificationUpdate() {
  fetchNotification();
  showNotificationDropdown.value = true;
}

/* 
function handleNotificationUpdate() {
  fetchNotification();
}
 */
onMounted(async () => {
  window.addEventListener("ws-update", handleWsUpdate);
  window.addEventListener("notification-update", handleNotificationUpdate);
  document.addEventListener("click", handleClickOutside);

  await checkSession();
  await fetchNotification();
  isLoading.value = false;

  document.documentElement.setAttribute(
    "dir",
    locale.value === "ar" ? "rtl" : "ltr"
  );
  document.documentElement.setAttribute("lang", locale.value);
});

onBeforeUnmount(() => {
  window.removeEventListener("ws-update", handleWsUpdate);
  window.removeEventListener("notification-update", handleNotificationUpdate);
  document.removeEventListener("click", handleClickOutside);
});

watch(locale, (newLocale) => {
  document.documentElement.setAttribute(
    "dir",
    newLocale === "ar" ? "rtl" : "ltr"
  );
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
/** {
  color: #000000 ;
} 


 .shiny-gold {
  background: linear-gradient(90deg, #FFD700, #FFEA00, #FFD700);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  font-weight: bold;
} */
</style>
