<template>
  <div class="p-6 max-w-3xl mx-auto bg-white shadow rounded">
    <h1 class="text-2xl font-bold mb-4">{{ t("record.details") }}</h1>

    <div v-if="loading">{{ t("common.loading") }}</div>
    <div v-else-if="error" class="text-red-600">{{ error }}</div>
    <div v-else-if="record">
      <table class="w-full text-sm text-left">
        <tbody>
          <tr v-for="(value, key) in record" :key="key" class="border-b">
            <td class="py-2 font-bold text-gray-700">{{ t(`headers.${key}`, key) }}</td>
            <td class="py-2">
              <template v-if="key === 'image_url' && value">
                <a :href="getDownloadUrl('images', value)" target="_blank" class="text-blue-600 underline">
                  {{ t("file.image") }}
                </a>
              </template>
              <template v-else-if="key === 'excel_url' && value">
                <a :href="getDownloadUrl('excel', value)" target="_blank" class="text-green-600 underline">
                  {{ t("file.excel") }}
                </a>
              </template>
              <template v-else-if="key === 'pdf_url' && value">
                <a :href="getDownloadUrl('pdf', value)" target="_blank" class="text-red-600 underline">
                  {{ t("file.pdf") }}
                </a>
              </template>
              <template v-else-if="key === 'status'">
                {{ t(`statuses.${value}`, value) }}
              </template>
              <template v-else-if="key === 'section' || key === 'target_section'">
                {{ t(`sections.${value}`, value) }}
              </template>
              <template v-else>
                {{ sanitize(value) }}
              </template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRoute } from "vue-router";
import { useI18n } from "vue-i18n";

const route = useRoute();
const { t } = useI18n();

const section = route.params.section;
const id = route.params.id;

const record = ref(null);
const loading = ref(false);
const error = ref("");

const config = useRuntimeConfig(); 
const BASE_URL = `${config.public.baseURL}`;

const getFileName = (path) => path?.split("/").pop() || "";
const getDownloadUrl = (type, value) =>
  `${BASE_URL}/pages/download.php?type=${type}&file=${encodeURIComponent(getFileName(value))}`;

const sanitize = (value) => {
  if (typeof value !== "string") return value;
  return value.replace(/</g, "&lt;").replace(/>/g, "&gt;");
};

onMounted(async () => {
  loading.value = true;
  try {
    const res = await fetch(
      `${BASE_URL}/pages/get.php?section=${section}&id=${id}`,
      {
        credentials: "include",
        headers: { "Content-Type": "application/json" },
      }
    );
    const data = await res.json();
    if (!res.ok) {
      throw new Error(data.message || "Error fetching data");
    }
    record.value = data.record;
  } catch (err) {
    error.value = err.message || "Failed to load record";
  } finally {
    loading.value = false;
  }
});
</script>
