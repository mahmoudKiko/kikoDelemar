<template>
  <div class="h-full flex items-center justify-center px-4">
    <div class="w-full">
      <div class="p-6" v-if="!loading && user">
        <h1 class="text-xl font-bold mb-4">
          {{ $t("dashboard.greeting", { username: user?.username }) }}
        </h1>
        <p class="mb-6">
          {{ $t("dashboard.role") }}: {{ user?.role }} |
          {{ $t("dashboard.section") }}:
          {{ user?.section || $t("dashboard.section_undefined") }}
        </p>

        <nav>
          <ul class="space-y-2">
            <li v-for="(link, i) in links" :key="i">
              <NuxtLink
                :to="link.url"
                class="btn rounded-full whitespace-nowrap transition border border-[#C3B1E1] hover:from-[#E0F2FE] hover:to-[#E0F2FE] bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] text-gray-900 cursor-pointer p-1.5 font-semibold flex justify-center items-center"
              >
                {{ $t(link.label) }}
              </NuxtLink>
            </li>
          </ul>
        </nav>
      </div>

      <div v-else-if="loading" class="p-6 text-center">
        <p>{{ $t("dashboard.loading") }}</p>
      </div>

      <div v-else class="p-6 text-red-500 text-center">
        <p>{{ $t("dashboard.error_loading") }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";
import { useI18n } from "vue-i18n";
import { useHead } from "#imports";
import { watchEffect } from "vue";

const { t } = useI18n();
const { user, isLoggedIn, setUser, logout } = useAuth();
const links = ref([]);
const loading = ref(true);
const router = useRouter();
const config = useRuntimeConfig();
const BASE_URL = `${config.public.baseURL}`;

watchEffect(() => {
  useHead({
    title: `${t("page.dashboard")} - ${t("app.name")}`,
  });
});

const fetchSidebar = async () => {
  try {
    const response = await fetch(`${BASE_URL}/pages/dashboard.php`, {
      credentials: "include",
      headers: { "Content-Type": "application/json" },
    });

    if (!response.ok) {
      throw new Error(t("errors.network_error"));
    }

    const data = await response.json();

    if (!data || !data.user || !data.links) {
      throw new Error(t("errors.incomplete_data"));
    }

    setUser(data.user);
    links.value = data.links;
  } catch (error) {
    console.warn(t("console.fetch_error"));
    router.push("/auth/login");
  } finally {
    loading.value = false;
  }
};

const handleLogout = async () => {
  try {
    await logout();
    router.push("/auth/login");
  } catch {
    alert(t("errors.logout_failed"));
  }
};

onMounted(fetchSidebar);
</script>
