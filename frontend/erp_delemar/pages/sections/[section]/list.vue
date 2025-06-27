<template>
  <div class="p-4">
    <div class="flex flex-wrap gap-4 ">
      <p
        class=" w-[50%] flex-1 bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 mb-4"
      >
        {{ t("record.current_section") }}: {{ t(`sections.${section}`) }}
      </p>

      <p
        @click="goToAddRecord"
        class=" w-[50%] cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold 
        px-4 py-2 rounded-lg shadow hover:opacity-90 mb-4"
      >
        <span>➕</span>

        {{ t("record.add_record") }}

    </p>
    </div>
    <!--     <h1 class="text-xl font-bold mb-4">
      {{ t("record.records") }} - {{ section }}
    </h1> -->

    <div v-if="!isLoggedIn" class="text-red-600">
      {{ t("auth.please_login") }}
      <NuxtLink to="/auth/login" class="underline text-blue-600">
        {{ t("auth.login") }}
      </NuxtLink>
    </div>

    <div v-else>
      <!-- Filters -->
      <div class="flex flex-wrap gap-4 mb-4">



<div class="relative w-full sm:w-auto">

  <input
    v-model="search"
    :placeholder="t('record.search_placeholder')"
    class="!placeholder-white bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A]
           !text-white font-medium px-10 py-2 rounded-lg
           shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300
           transition duration-200 w-full sm:w-auto hover:opacity-90"
  />

    <span
    class="absolute inset-y-0 ltr:left-3 rtl:right-3 flex items-center text-white text-lg pointer-events-none"
  >
    🔍
  </span>
</div>




        
      <!--     <input
            v-model="search"
            :placeholder="t('record.search_placeholder')"
            class="!placeholder-white bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-medium px-4 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-full sm:w-auto hover:opacity-90"
          /> -->
     
          

        <select
          v-model="timeFilter"
          class="flex-1 cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-medium px-4 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-[50%] sm:w-auto hover:opacity-90"
        >
          <option class="!text-white bg-[#0F172A]" value="all">
            {{ t("filters.all") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="day">
            {{ t("filters.today") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="week">
            {{ t("filters.week") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="month">
            {{ t("filters.month") }}
          </option>
        </select>
        <select
          v-model="status"
          class="cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-medium px-4 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-[50%] sm:w-auto hover:opacity-90"
        >
          <option class="!text-white bg-[#0F172A]" value="">
            {{ t("filters.all_statuses") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="pending">
            {{ t("statuses.pending") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="completed">
            {{ t("statuses.completed") }}
          </option>
          <option class="!text-white bg-[#0F172A]" value="rejected">
            {{ t("statuses.rejected") }}
          </option>
        </select>
      </div>

      <p
        class="bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90"
      >
        {{ t("record.total") }}: {{ response?.count || 0 }}
      </p>

      <div class="flex gap-4 my-4 flex-wrap">
        
        <button
          @click="deleteSelected"
          class="flex-1 cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 flex justify-start items-center gap-2"
          :disabled="selectedIds.length === 0"
        >
          🗑️ {{ t("record.delete_selected") }}
        </button>
        <button
          @click="deleteAll"
          class="flex-1  cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 flex justify-start items-center gap-2"
          :disabled="records.length === 0"
        >
          🤨 {{ t("record.delete_all") }}
        </button>
      </div>

      <div v-if="loading">{{ t("common.loading") }}</div>
      <div v-if="error" class="text-red-600">{{ error }}</div>

      <!-- Table -->
      <div
        class="overflow-x-auto rounded-lg shadow-md border border-gray-200 dark:border-gray-700"
      >
        <table
          v-if="!loading && !error && records.length"
          class="min-w-full text-sm text-left rtl:text-right text-gray-700 dark:text-gray-200"
        >
          <thead
            class="bg-gray-100 dark:bg-gray-800 text-xs uppercase text-gray-600 dark:text-gray-400"
          >
            <tr>
         <!--      <th class="px-4 py-3">
                <input
                  type="checkbox"
                  v-model="selectAll"
                  @change="toggleSelectAll"
                  class="accent-blue-500"
                />
              </th> -->


              <th class="px-4 py-3"></th>

              <th
                v-for="key in headers"
                :key="key"
                class="px-4 py-3 whitespace-nowrap"
              >
                {{ t(`headers.${key}`) }}
              </th>
              <th class="px-4 py-3">{{ t("common.actions") }}</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(rec, index) in records"
              :key="rec.id"
              class="cursor-pointer border-b border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
              @click="viewRecord(rec.id)"
            >
              <td class="px-4 py-2">
                <input
                  type="checkbox"
                  v-model="selectedIds"
                  :value="rec.id"
                  class="accent-blue-500"
                  @click.stop
                />
              </td>
              <td
                v-for="(value, key) in rec"
                :key="key"
                class="px-4 py-2 whitespace-nowrap"
              >
                <template v-if="key === 'image_url' && value">
                  <a
                    :href="getDownloadUrl('images', value)"
                    target="_blank"
                    class="text-blue-600 underline"
                    @click.stop
                  >
                    {{ t("file.image") }}
                  </a>
                </template>
                <template v-else-if="key === 'excel_url' && value">
                  <a
                    :href="getDownloadUrl('excel', value)"
                    target="_blank"
                    class="text-green-600 underline"
                    @click.stop
                  >
                    {{ t("file.excel") }}
                  </a>
                </template>
                <template v-else-if="key === 'pdf_url' && value">
                  <a
                    :href="getDownloadUrl('pdf', value)"
                    target="_blank"
                    class="text-red-600 underline"
                    @click.stop
                  >
                    {{ t("file.pdf") }}
                  </a>
                </template>
                <template
                  v-else-if="
                    (key === 'section' || key === 'target_section') && value
                  "
                >
                  {{ t(`sections.${value}`, value) }}
                </template>
                <template
                  v-else-if="
                    (key === 'created_at' || key === 'updated_at') && value
                  "
                >
                  {{ formatDate(value) }}
                </template>
                <template v-else-if="key === 'status'">
                  <span
                    class="inline-block px-2 py-1 rounded-lg text-xs font-semibold"
                    :class="{
                      'bg-yellow-100 text-yellow-800': value === 'pending',
                      'bg-green-100 text-green-800': value === 'completed',
                      'bg-red-100 text-red-800': value === 'rejected',
                    }"
                  >
                    {{ t(`statuses.${value}`, value) }}
                  </span>
                </template>
                <template v-else>
                  {{ sanitize(value) }}
                </template>
              </td>
              <td class="px-4 py-2 whitespace-nowrap">
                <button
                  v-if="originalRecords[index]?.can_edit"
                  class="text-blue-500 hover:underline font-medium me-2"
                  @click.stop="editRecord(rec.id)"
                >
                  ✏️ {{ t("common.edit") }}
                </button>
                <button
                  v-if="originalRecords[index]?.can_delete"
                  class="text-red-500 hover:underline font-medium"
                  @click.stop="handleDelete(section, rec.id)"
                >
                  🗑️ {{ t("common.delete") }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="records.length === 0 && !loading" class="mt-4 text-gray-500">
        {{ t("record.no_records") }}
      </div>

      <div
        v-if="response?.records?.length > visibleCount"
        class="mt-4 text-center"
      >
        <button
          @click="visibleCount = response?.records?.length"
          class="cursor-pointer bg-gradient-to-r from-[#0F172A] via-[#1E3A8A] to-[#0F172A] !text-white font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90"
        >
          {{ t("common.show_all") }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRoute, useRouter } from "vue-router";
import { ref, computed, onMounted, watch } from "vue";
import { useAuth } from "@/composables/useAuth";
import { useDeleteRecord } from "~/composables/useDeleteRecord";
import { useI18n } from "vue-i18n";

const { t, locale } = useI18n(); // 📘 الترجمة

const { deleteRecord, deleteRecords, deleteAllRecords } = useDeleteRecord();
const { user, isLoggedIn, checkSession } = useAuth();

const route = useRoute();
const router = useRouter();

const section = computed(() => route.params.section || "");
const search = ref("");
const timeFilter = ref("all");
const status = ref("");
const response = ref(null);
const loading = ref(false);
const error = ref(null);
const selectedIds = ref([]);
const selectAll = ref(false);
const visibleCount = ref(10);
const config = useRuntimeConfig();
const BASE_URL = `${config.public.baseURL}`;

const getFileName = (path) => path?.split("/").pop() || "";

const getDownloadUrl = (type, value) =>
  `${
    config.public.baseURL
  }/pages/download.php?type=${type}&file=${encodeURIComponent(
    getFileName(value)
  )}`;

const sanitize = (value) => {
  if (typeof value !== "string") return value;
  return value.replace(/</g, "&lt;").replace(/>/g, "&gt;");
};

onMounted(async () => {
  await checkSession();
  if (isLoggedIn.value) fetchRecords();
});

watch([search, timeFilter, status], () => {
  if (isLoggedIn.value) fetchRecords();
});

watch(selectAll, (val) => {
  selectedIds.value = val ? records.value.map((r) => r.id) : [];
});

function toggleSelectAll() {
  selectAll.value = !selectAll.value;
}

function formatDate(value) {
  if (!value) return "";
  return new Date(value).toLocaleString(
    locale.value === "ar" ? "ar-EG" : "en-US"
  );
}

async function fetchRecords() {
  loading.value = true;
  error.value = null;

  try {
    const query = new URLSearchParams({
      section: section.value,
      search: search.value,
      time_filter: timeFilter.value,
      status: status.value,
    });

    const res = await fetch(
      `${config.public.baseURL}/pages/list.php?${query.toString()}`,

      {
        credentials: "include",
        headers: { "Content-Type": "application/json" },
      }
    );

    const data = await res.json();
    if (!res.ok) {
      error.value = data.message || t("errors.fetch_failed");
    } else {
      response.value = data;
      visibleCount.value = 10;
    }
  } catch (e) {
    error.value = t("errors.connection_failed");
  } finally {
    loading.value = false;
  }
}

const records = computed(() => {
  return (
    response.value?.records
      ?.map(({ can_edit, can_delete, ...rest }) => rest)
      ?.slice(0, visibleCount.value) || []
  );
});

const headers = computed(() =>
  response.value?.records?.length
    ? Object.keys(response.value.records[0]).filter(
        (k) => !["can_edit", "can_delete"].includes(k)
      )
    : []
);

const originalRecords = computed(() => response.value?.records || []);

function goToAddRecord() {
  router.push(`/add2/${section.value}`);
}

function editRecord(id) {
  router.push(`/edittwo/${section.value}/${id}`);
}

async function handleDelete(sectionParam, id) {
  if (confirm(t("record.confirm_delete_one"))) {
    const result = await deleteRecord(sectionParam, id);
    if (result.success) {
      alert(t("record.deleted_success"));
      fetchRecords();
    } else {
      alert(result.message);
    }
  }
}

async function deleteSelected() {
  if (!confirm(t("record.confirm_delete_selected"))) return;
  const result = await deleteRecords(section.value, selectedIds.value);
  if (result.success) {
    alert(t("record.deleted_selected_success"));
    selectedIds.value = [];
    selectAll.value = false;
    fetchRecords();
  } else {
    alert(result.message);
  }
}

async function deleteAll() {
  if (!confirm(t("record.confirm_delete_all"))) return;
  const result = await deleteAllRecords(section.value, {
    search: search.value,
    time_filter: timeFilter.value,
    status: status.value,
  });
  if (result.success) {
    alert(t("record.deleted_all_success"));
    fetchRecords();
  } else {
    alert(result.message || t("errors.delete_all_failed"));
  }
}

function viewRecord(id) {
  router.push(`/view/${section.value}/${id}`);
}
</script>

<style scoped>
* {
  color: #0c0c0c;
}
</style>
