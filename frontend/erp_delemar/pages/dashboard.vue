<template>
  <div class="p-6" v-if="!loading && user">
    <h1 class="text-xl font-bold mb-4">مرحباً {{ user?.username }}</h1>
    <p class="mb-6">
      الدور: {{ user?.role }} | القسم: {{ user?.section || "غير محدد" }}
    </p>

    <nav>
      <ul class="space-y-2">
        <li v-for="(link, i) in links" :key="i">
          <NuxtLink
            :to="link.url"
            class="block p-3 bg-blue-100 hover:bg-blue-200 rounded"
          >
            {{ link.label }}
          </NuxtLink>
        </li>
      </ul>
    </nav>

    <button
      @click="logout"
      class="mt-4 px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600"
    >
      تسجيل خروج
    </button>
  </div>

  <div v-else-if="loading" class="p-6 text-center">
    <p>جاري التحميل...</p>
  </div>

  <div v-else class="p-6 text-red-500 text-center">
    <p>حدث خطأ أثناء تحميل الصفحة.</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";

const { user, isLoggedIn, setUser, logout } = useAuth();
const links = ref([]);
const loading = ref(true);

const router = useRouter();

async function fetchSidebar() {
  try {
    const res = await fetch(
      "http://localhost/delemar2/backend/pages/dashboard.php",
      {
        credentials: "include",
      }
    );

    const data = await res.json();

    if (!res.ok) {
      console.error("رسالة الخطأ من السيرفر:", data.error);
      throw new Error(data.error || "فشل في جلب البيانات");
    }

    setUser(data.user);
    links.value = data.links;
  } catch (error) {
    console.error("خطأ في جلب البيانات:", error.message || error);
    router.push("/auth/login");
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  fetchSidebar();
});
</script>
