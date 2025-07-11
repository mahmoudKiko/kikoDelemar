<template>
  <div
    class="flex flex-col h-screen overflow-hidden bg-gradient-to-r via-[#93C5FD] text-gray-900"
    style="
      background: linear-gradient(135deg);
      clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
    "
  >
    <!-- ✅ الهيدر -->

    <header
      class="relative overflow-visible h-[50px] px-4 sm:px-6 md:px-8 grid grid-cols-3 sm:grid-cols-[auto_1fr_auto] items-center bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-900 shadow-xl rounded-b-[3rem] sm:rounded-b-3xl select-none z-10"
    >
      <!-- محتوى الهيدر -->

      <!-- 
old
      <svg
        class="absolute top-0 left-0 w-full h-full rounded-b-[3rem] z-10 pointer-events-none"
        viewBox="0 0 200 50"
        preserveAspectRatio="none"
      >
        <path
          d="M0,40 C40,60 60,10 75,30 C140,61 160,0 200,50 L200,60 L0,60 Z"
          fill="#3B82F6"
        />
      </svg>
 -->

   <div class="absolute top-0 left-0 w-full h-full overflow-hidden rounded-b-[3rem] pointer-events-none z-0">
      <svg
        class="absolute top-0 left-0 h-full rounded-b-[3rem] z-10 pointer-events-none bottom-0 w-[150%] 
        animate-wave waveFast animate-wave-fast"
        viewBox="0 0 200 60"
        preserveAspectRatio="none"
      >
        <!-- ✅ تعريف التدرج اللوني -->
        <defs>
          <linearGradient id="waveGradient" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#3B82F6" />
            <stop offset="50%" stop-color="#60A5FA" />
            <stop offset="100%" stop-color="#3B82F6" />
          </linearGradient>
        </defs>

        <!-- ✅ شكل الموجة باستخدام التدرج -->
        <path
          d="M0,30 C40,60 60,0 100,30 C140,60 160,0 200,30 L200,60 L0,60 Z"

          fill="url(#waveGradient)"
        />
      </svg>
</div>
      <!-- ✅ اليسار: روابط المستخدم -->
      <div class="flex items-center justify-start gap-2 sm:gap-3 md:gap-4 z-10">
        <!-- ☰ زر فتح المنيو -->
        <button
          @click="showMenu = true"
          class="z-20 p-1 hover:bg-white/30 transition cursor-pointer bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full"
          aria-label="Open Menu"
        >
          <svg
            class="w-6 h-6"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M4 6h16M4 12h16M4 18h16"
            />
          </svg>
        </button>

        <!-- ✅ منيو جانبية بطول الشاشة -->
        <transition name="fade">
          <div
            v-if="showMenu"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm flex"
            @click.self="showMenu = false"
          >
            <!--     <div
      class="w-[40%] z-500 sm:w-[300px] h-full bg-white dark:bg-[#1e293b] text-black dark:text-white p-6 flex flex-col gap-4 shadow-xl"
      :class="locale === 'ar' ? 'ml-auto rounded-l-2xl' : 'mr-auto rounded-r-2xl'"
    > -->

            <div
              class="z-auto w-[40%] h-full p-6 flex flex-col gap-2 shadow-xl bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-900"
              :class="
                locale === 'ar'
                  ? 'ml-auto rounded-l-2xl'
                  : 'mr-auto rounded-r-2xl'
              "
            >
              <!-- ✅ زر إغلاق القائمة -->
              <div class="z-auto 40 relative">
                <button
                  @click="showMenu = false"
                  class="absolute top-4"
                  :class="locale === 'ar' ? 'left-4' : 'right-4'"
                >
                  <span
                    class="cursor-pointer text-black-600 hover:text-[#3f3f3f] text-3xl font-bold"
                    >&times;</span
                  >
                </button>
              </div>

              <!-- روابط -->

              <div class="flex items-center justify-center">
                <NuxtLink
                  v-if="isLoggedIn && !isLoading"
                  class="w-60 h-60 bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 flex items-center justify-center text-center"
                  @click="showMenu = false"
                >
                  <div class="flex flex-col items-center gap-2 text-center">
                    <UserIcon class="w-6 h-6" />
                    <span
                      >{{ $t("dashboard.greeting") }}<br />{{
                        user?.username
                      }}</span
                    >
                  </div>
                </NuxtLink>
              </div>

              <NuxtLink
                v-if="isLoggedIn && !isLoading"
                to="/dashboard"
                class="mt-[20px] bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
                @click="showMenu = false"
              >
                <div class="flex items-center gap-2">
                  <HomeIcon class="w-5 h-5" />
                  <span>{{ $t("dashboard.title") }}</span>
                </div>
              </NuxtLink>

              <NuxtLink
                v-if="isLoggedIn && !isLoading"
                to="/"
                class="mt-[20px] bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110"
                @click="showMenu = false"
              >
                <div class="flex items-center gap-2">
                  <DocumentTextIcon class="w-5 h-5" />

                  <span>{{ $t("board.title") }} </span>
                </div>
              </NuxtLink>

              <!-- 🔐 الدخول / الخروج -->
              <NuxtLink
                v-if="!isLoggedIn && !isLoading"
                to="/auth/login"
                class="mt-[50px] bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
                @click="showMenu = false"
              >
                <div class="flex items-center gap-2">
                  <LockClosedIcon class="w-5 h-5" />
                  <span>{{ $t("auth.login") }}</span>
                </div>
              </NuxtLink>

              <NuxtLink
                v-else-if="!isLoading"
                class="mt-[20px] bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
                @click="
                  () => {
                    logout();
                    showMenu = false;
                  }
                "
              >
                <div class="flex items-center gap-2">
                  <ArrowLeftOnRectangleIcon class="w-5 h-5" />
                  <span>{{ $t("dashboard.logout") }}</span>
                </div>
              </NuxtLink>
            </div>
          </div>
        </transition>

        <!-- 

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
        </NuxtLink> -->
      </div>

      <!-- ✅ المنتصف: الشعار -->
      <div class="flex items-center justify-center text-white z-10">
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
        <!--         <img
          src="/assets/image/delemarLogo.png"
          alt="Logo"
          class="h-10 sm:h-12 w-auto object-contain"
        /> -->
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
            <BellIcon class="w-5 h-5 sm:w-7 sm:h-7 text-black" />

            <!--             <svg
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
            </svg> -->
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
        <!--         <NuxtLink
          v-if="!isLoggedIn && !isLoading"
          to="/auth/login"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
        >
          {{ $t("auth.login") }}
        </NuxtLink>

        <NuxtLink
          v-else-if="!isLoading"
          @click="logout"
          class="bg-white/10 text-black border border-white/30 backdrop-blur-md rounded-full transition font-semibold px-3 py-1 shadow-md text-xs sm:text-sm md:text-base hover:brightness-110 cursor-pointer"
        >
          {{ $t("dashboard.logout") }}
        </NuxtLink> -->

        <!-- 🌐 اللغة -->
        <LanguageSwitcher />
      </div>
    </header>

    <!-- ✅ المحتوى -->

    <main class="flex-1 overflow-y-auto px-4 sm:px-6 md:px-8 py-6">
      <NuxtPage />
    </main>

    <footer
      class="h-[50px] relative flex items-center justify-center overflow-hidden w-full bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-800 shadow-xl rounded-t-[3rem] px-4"
    >
      <!-- موجة SVG أعلى الفوتر -->
       <div class="absolute top-0 left-0 w-full h-[60px] z-0">
        <svg
          class="w-full h-full"
          viewBox="0 0 200 45"
          preserveAspectRatio="none"
        >
          <path
            d="M0,30 C40,60 60,0 100,30 C140,60 160,0 200,30 L200,60 L0,60 Z"
            fill="#3B82F6"
          />
        </svg>
      </div> 

<!--             <svg
        class="absolute top-0 left-0 h-full rounded-b-[3rem] z-10 pointer-events-none bottom-0 w-[150%] 
        animate-wave waveFast animate-wave-fast"
        viewBox="0 0 200 60"
        preserveAspectRatio="none"
      >
=        <defs>
          <linearGradient id="waveGradient" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#3B82F6" />
            <stop offset="50%" stop-color="#60A5FA" />
            <stop offset="100%" stop-color="#3B82F6" />
          </linearGradient>
        </defs>

        <path
          d="M0,30 C40,60 60,0 100,30 C140,60 160,0 200,30 L200,60 L0,60 Z"

          fill="url(#waveGradient)"
        />
      </svg>
 -->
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

import {
  HomeIcon,
  UserIcon,
  DocumentTextIcon,
  LockClosedIcon,
  BellIcon,
  ArrowLeftOnRectangleIcon,
} from "@heroicons/vue/24/outline";

const showMenu = ref(false);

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

function closeMenu() {
  showMenu.value = false;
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
/* داخل <style> */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* تغيير شكل الـ Scroll */
::-webkit-scrollbar {
  width: 10px;
  height: 10px;
}

::-webkit-scrollbar-track {
  background: #e0f2fe; /* لون الخلفية */
  border-radius: 10px;
}

::-webkit-scrollbar-thumb {
  background: linear-gradient(
    180deg,
    #3b82f6,
    #60a5fa
  ); /* لون الـ scroll نفسه */
  border-radius: 10px;
  border: 2px solid #e0f2fe; /* حواف ناعمة */
}

::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #2563eb, #3b82f6);
}

@keyframes gradientMove {
  0% {
    background-position: 0% 50%;
  }
  50% {
    background-position: 100% 50%;
  }
  100% {
    background-position: 0% 50%;
  }
}

.animate-gradient {
  animation: gradientMove 8s ease infinite;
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

/* 
 @keyframes waveMove {
  0% {
    transform: translateX(0);
  }
  100% {
    transform: translateX(-25%);
  }
}
.animate-wave {
  animation: waveMove 10s linear infinite;
} */



@keyframes waveFast {
  0% {
    transform: translateX(0);
  }
  100% {
    transform: translateX(-30%);
  }
}



.animate-wave-fast {
  animation: waveFast 6s linear infinite;
}
</style>
