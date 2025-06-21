<template>
  <div class="p-4">
    <p>{{ t("record.current_section") }}: {{ section }}</p>

    <button
      @click="goToAddRecord"
      class="bg-blue-500 text-white p-2 rounded mb-4"
    >
      {{ t("record.add_record") }}
    </button>

    <h1 class="text-xl font-bold mb-4">
      {{ t("record.records") }} - {{ section }}
    </h1>

    <div v-if="!isLoggedIn" class="text-red-600">
      {{ t("auth.please_login") }}
      <NuxtLink to="/auth/login" class="underline text-blue-600">
        {{ t("auth.login") }}
      </NuxtLink>
    </div>

    <div v-else>
      <!-- Filters -->
      <div class="flex gap-4 mb-4 flex-wrap">
        <input
          v-model="search"
          :placeholder="t('record.search_placeholder')"
          class="border p-2 rounded"
        />
        <select v-model="timeFilter" class="border p-2 rounded">
          <option value="all">{{ t("filters.all") }}</option>
          <option value="day">{{ t("filters.today") }}</option>
          <option value="week">{{ t("filters.week") }}</option>
          <option value="month">{{ t("filters.month") }}</option>
        </select>
        <select v-model="status" class="border p-2 rounded">
          <option value="">{{ t("filters.all_statuses") }}</option>
          <option value="pending">{{ t("statuses.pending") }}</option>
          <option value="completed">{{ t("statuses.completed") }}</option>
          <option value="rejected">{{ t("statuses.rejected") }}</option>
        </select>
      </div>

      <p class="text-sm text-gray-500 mb-2">
        {{ t("record.total") }}: {{ response?.count || 0 }}
      </p>

      <div class="flex gap-4 my-4 flex-wrap">
        <button
          @click="deleteSelected"
          class="bg-red-600 text-white px-4 py-2 rounded"
          :disabled="selectedIds.length === 0"
        >
          🗑️ {{ t("record.delete_selected") }}
        </button>
        <button
          @click="deleteAll"
          class="bg-gray-700 text-white px-4 py-2 rounded"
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
              <th class="px-4 py-3">
                <input
                  type="checkbox"
                  v-model="selectAll"
                  @change="toggleSelectAll"
                  class="accent-blue-500"
                />
              </th>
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
                    class="inline-block px-2 py-1 rounded text-xs font-semibold"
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
          class="bg-blue-500 text-white px-4 py-2 rounded"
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
