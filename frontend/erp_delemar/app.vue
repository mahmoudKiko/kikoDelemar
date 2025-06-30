<template>

  <!-- المحتوى -->
  <div
    class="inset-0 z-0 min-h-screen flex flex-col bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A]"
    style="
      background: linear-gradient(135deg, #f9fafb 40%, #0f172a 95%);
      clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
    "
  >
    <!-- <div class="min-h-screen"
      style="background: linear-gradient(135deg,
        #0F172A 20%,   
        #1E3A8A 30%,  
        #223D6E 60%,  
        #3B82F6 100% 
     );"> -->
    <!-- 🔷 Header -->
    <header
      class="relative grid grid-cols-3 items-center px-2 sm:px-4 md:px-6 py-3 sm:py-2 md:py-1 bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white shadow-xl rounded-b-[3rem] sm:rounded-b-3xl select-none overflow-visible"
    >
      <!-- SVG Background -->
      <div class="absolute inset-0 z-0 opacity-10 pointer-events-none">
        <svg
          width="100%"
          height="100%"
          class="w-full h-full"
          xmlns="http://www.w3.org/2000/svg"
        >
          <defs>
            <pattern
              id="softDots"
              x="0"
              y="0"
              width="40"
              height="40"
              patternUnits="userSpaceOnUse"
            >
              <circle cx="10" cy="10" r="2" fill="#60A5FA" />
              <circle cx="30" cy="30" r="2" fill="#60A5FA" />
            </pattern>
          </defs>
          <rect width="100%" height="100%" fill="url(#softDots)" />
        </svg>
      </div>
      <!-- Left -->
      <div class="flex items-center gap-1 sm:gap-2 z-10">
        <NuxtLink
          v-if="isLoggedIn && !isLoading"
          to="/dashboard"
          class="text-white/90 hover:text-white font-medium px-2 sm:px-3 md:px-4 py-1 sm:py-2 rounded-md transition backdrop-blur-sm hover:bg-white/10 text-xs sm:text-sm"
        >
          {{ t("dashboard.title") }}
        </NuxtLink>
        <NuxtLink
          v-if="isLoggedIn && !isLoading"
          to="/auth/register"
          class="text-white/90 hover:text-white font-medium px-2 sm:px-3 md:px-4 py-1 sm:py-2 rounded-md transition backdrop-blur-sm hover:bg-white/10 text-xs sm:text-sm"
        >
          {{ user?.username }}
        </NuxtLink>
      </div>

      <!-- Center -->
      <div class="flex items-center justify-center gap-1 sm:gap-1 z-10">
        <img
          src="/assets/image/delemarLogo.png"
          alt="Delemar Logo"
          class="h-10 sm:h-12 md:h-14 w-auto object-contain"
        />
        <h1
          class="text-lg sm:text-2xl md:text-3xl font-black tracking-tight drop-shadow-lg italic"
        >
          Delemar
        </h1>
        <img
          src="/assets/image/delemarLogo.png"
          alt="Delemar Logo"
          class="h-10 sm:h-12 md:h-14 w-auto object-contain"
        />
      </div>

      <!-- Right -->
      <div
        class="flex items-center justify-end gap-1 sm:gap-2 md:gap-3 z-10 relative"
      >
        <div class="relative z-50" ref="dropdownRef">
          <button
            @click="toggleNotificationDropdown"
            class="relative focus:outline-none p-1 sm:p-2 rounded-full hover:bg-white/20 transition cursor-pointer"
            aria-label="Notifications"
          >
            <svg
              class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white"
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
              <p class="font-bold text-xs sm:text-sm mb-1 text-[#1E3A8A]">
                {{ t("notification.title") }}
              </p>
              <p
                class="text-xs sm:text-sm text-[#0EA5E9] hover:underline cursor-pointer"
                @click="goToNotification"
              >
                {{ notificationMessage || t("notification.none") }}
              </p>
            </div>
          </transition>
        </div>

        <!-- Auth -->
        <NuxtLink
          v-if="!isLoggedIn && !isLoading"
          to="/auth/login"
          class="cursor-pointer bg-white/10 border border-white/20 text-white font-semibold px-2 sm:px-3 md:px-4 py-1 sm:py-2 rounded-full shadow-md hover:bg-white/20 transition text-[10px] sm:text-sm"
        >
          {{ $t("auth.login") }}
        </NuxtLink>
        <button
          v-else-if="!isLoading"
          @click="logout"
          class="cursor-pointer bg-white/10 border border-white/20 text-white font-semibold px-2 sm:px-3 md:px-4 py-1 sm:py-2 rounded-full shadow-md hover:bg-white/20 transition text-[10px] sm:text-sm"
        >
          {{ $t("dashboard.logout") }}
        </button>

        <LanguageSwitcher />
      </div>
    </header>




    
    <!-- ✅ إشعار التحديث -->
<!-- <div
  v-if="showLiveUpdateBanner"
  class="fixed top-4 left-1/2 transform -translate-x-1/2 z-50 bg-green-600 text-white px-4 py-2 rounded shadow"
>
  🔄 {{ t("notification.new_data_available") }}
</div>
 -->




<!-- w-[90%] mx-auto -->



    <!-- 🔽 Main Page -->
    <main
      class="flex-1 px-2 sm:px-4 md:px-6 py-4 sm:py-6  mx-auto w-[95%] "
      
    >
      <NuxtPage />
    </main>

    <!-- 🔻 Footer -->
    <footer
      class="relative grid grid-cols-1 items-center px-2 sm:px-4 md:px-6 
      py-3 sm:py-2 md:py-1 bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white shadow-xl rounded-t-[3rem] sm:rounded-t-3xl select-none w-full overflow-hidden mt-6 sm:mt-10"
    >


    <!--      class="relative grid grid-cols-3 items-center px-2 sm:px-4 
          md:px-6 py-3 sm:py-2 md:py-1 bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white shadow-xl rounded-b-[3rem] sm:rounded-b-3xl select-none overflow-visible"
    > -->
      <!-- SVG Background -->
      <div class="absolute inset-0 z-0 opacity-10 pointer-events-none">
        <svg
          width="100%"
          height="100%"
          class="w-full h-full"
          xmlns="http://www.w3.org/2000/svg"
        >
          <defs>
            <pattern
              id="softDots"
              x="0"
              y="0"
              width="40"
              height="40"
              patternUnits="userSpaceOnUse"
            >
              <circle cx="10" cy="10" r="2" fill="#60A5FA" />
              <circle cx="30" cy="30" r="2" fill="#60A5FA" />
            </pattern>
          </defs>
          <rect width="100%" height="100%" fill="url(#softDots)" />
        </svg>
      </div>
      <div
        class="relative z-10 max-w-screen-xl mx-auto flex flex-col items-center gap-1"
      >
        <p class="text-xs sm:text-sm">
          &copy; 2025 Delemar ERP — {{ $t("footer.rights") }}
        </p>
        <p class="text-[10px] sm:text-xs opacity-70">
          {{ $t("footer.powered") }}
        </p>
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
 */  }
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
/* * {
  color: #FFD700 ;
} 


 .shiny-gold {
  background: linear-gradient(90deg, #FFD700, #FFEA00, #FFD700);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  font-weight: bold;
} */
</style>
