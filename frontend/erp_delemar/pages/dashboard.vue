<template >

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
            class=" p-1.5  rounded-[30px] cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white shadow hover:opacity-90 font-semibold  flex justify-center items-center"
          >
            {{ $t(link.label) }}
          </NuxtLink>
        </li>
      </ul>
    </nav>



    <!-- flex-1    rounded-lg shadow hover:opacity-90 flex justify-center items-center gap-2 -->
<!--     <button
      @click="handleLogout"
      class="mt-4 px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600"
    >
      {{ $t("dashboard.logout") }}
    </button> -->
  </div>

  <div v-else-if="loading" class="p-6 text-center">
    <p>{{ $t("dashboard.loading") }}</p>
  </div>

  <div v-else class="p-6 text-red-500 text-center">
    <p>{{ $t("dashboard.error_loading") }}</p>
  </div>
  
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";
import { useI18n } from "vue-i18n";

const { t } = useI18n();
const { user, isLoggedIn, setUser, logout } = useAuth();
const links = ref([]);
const loading = ref(true);
const router = useRouter();
const config = useRuntimeConfig(); 
const BASE_URL = `${config.public.baseURL}`;

const fetchSidebar = async () => {
  try {
    const response = await fetch(
      `${BASE_URL}/pages/dashboard.php`,
      {
        credentials: "include",
        headers: { "Content-Type": "application/json" },
      }
    );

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
