<template>
  <div
    class="min-h-screen flex flex-col bg-gradient-to-br from-slate-100 via-white to-slate-200 text-gray-800"
  >
    <!-- 🔷 Header -->
    <header
      class="bg-gradient-to-r from-indigo-600 to-blue-500 text-white px-6 py-4 shadow-lg flex items-center justify-between rounded-b-3xl"
    >
      <!-- Logo -->
      <div class="flex items-center gap-3 transform -rotate-1">
        <h1 class="text-3xl font-extrabold tracking-tight drop-shadow">
          Delemar
        </h1>
      </div>

      <!-- زر الذهاب إلى الـ Dashboard -->
      <button
        v-if="isLoggedIn && !isLoading"
        @click="router.push('/dashboard')"
        class="bg-white text-indigo-600 hover:bg-indigo-100 font-semibold px-5 py-2 rounded-full shadow transition duration-300"
      >
        {{ t("dashboard.title") || "Dashboard" }}
      </button>

      <!-- Right controls -->
      <div class="flex items-center gap-4">
        <!-- 🔔 إشعار مثل فيسبوك -->
        <div class="relative">
          <button
            @click="toggleNotificationDropdown"
            class="relative focus:outline-none"
          >
            <svg
              class="w-6 h-6 text-white"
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
              class="absolute top-0 right-0 h-2 w-2 rounded-full bg-red-500 animate-ping"
            ></span>
          </button>

          <!-- صندوق الإشعار -->
          <div
            v-if="showNotificationDropdown"
            class="absolute right-0 mt-2 w-72 bg-white text-gray-800 rounded shadow-lg z-50 p-4"
          >
            <p class="font-bold text-sm mb-2">{{ t("notification.title") }}</p>
            <p
              class="text-sm text-blue-600 hover:underline cursor-pointer"
              @click="goToNotification"
            >
              {{ notificationMessage || t("notification.none") }}
            </p>
          </div>
        </div>

        <!-- اسم المستخدم -->
        <span
          v-if="isLoggedIn && !isLoading"
          class="font-semibold text-white/80"
        >
          {{ user?.username }}
        </span>

        <!-- زر تسجيل الدخول -->
        <button
          v-if="!isLoggedIn && !isLoading"
          @click="router.push('/auth/login')"
          class="bg-white text-indigo-600 hover:bg-indigo-100 font-semibold px-5 py-2 rounded-full shadow transition duration-300"
        >
          {{ $t("auth.login") }}
        </button>

        <!-- زر تسجيل الخروج -->
        <button
          v-else-if="!isLoading"
          @click="logout"
          class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded-full shadow transition duration-300"
        >
          {{ $t("dashboard.logout") }}
        </button>

        <!-- لغة -->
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
        <p class="text-sm">
          &copy; 2025 Delemar ERP — {{ $t("footer.rights") }}
        </p>
        <p class="text-xs text-gray-400">{{ $t("footer.powered") }}</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { watch, computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";
import { useI18n } from "vue-i18n";
import { useHead } from "@unhead/vue";
import { useAuth } from "~/composables/useAuth";
import LanguageSwitcher from "~/components/LanguageSwitcher.vue";

// أدوات الترجمة والتنقل
const { locale, t } = useI18n();
const router = useRouter();
const { user, isLoggedIn, logout, checkSession } = useAuth();

const isLoading = ref(true); // ⏳ حتى يتم التحقق من الجلسة

// إشعارات
const showNotificationDropdown = ref(false);
const hasNewNotification = ref(false);
const notificationMessage = ref("");
const notificationId = ref(null);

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

  setInterval(fetchNotification, 60000); // كل 60 ثانية

  document.documentElement.setAttribute(
    "dir",
    locale.value === "ar" ? "rtl" : "ltr"
  );
  document.documentElement.setAttribute("lang", locale.value);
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
