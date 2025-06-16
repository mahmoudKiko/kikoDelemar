<template>
  <div class="p-4">
    <p>القسم الحالي: {{ section }}</p>

    <button @click="goToAddRecord" class="bg-blue-500 text-white p-2 rounded mb-4">
      إضافة سجل لهذا القسم
    </button>

    <h1 class="text-xl font-bold mb-4">السجلات - {{ section }}</h1>

    <div v-if="!isLoggedIn" class="text-red-600">
      يرجى <NuxtLink to="/auth/login" class="underline text-blue-600">تسجيل الدخول</NuxtLink> لعرض السجلات.
    </div>

    <div v-else>
      <!-- 🔍 الفلاتر -->
      <div class="flex gap-4 mb-4">
        <input v-model="search" placeholder="بحث..." class="border p-2 rounded" />
        <select v-model="timeFilter" class="border p-2 rounded">
          <option value="all">الكل</option>
          <option value="day">اليوم</option>
          <option value="week">الأسبوع</option>
          <option value="month">الشهر</option>
        </select>
        <select v-model="status" class="border p-2 rounded">
          <option value="">كل الحالات</option>
          <option value="تحت الدراسة">تحت الدراسة</option>
          <option value="مكتمل">مكتمل</option>
          <option value="مرفوض">مرفوض</option>
        </select>
      </div>

      <!-- 🧨 أدوات التحكم -->
      <div class="flex gap-4 my-4">
        <button
          @click="deleteSelected"
          class="bg-red-600 text-white px-4 py-2 rounded"
          :disabled="selectedIds.length === 0"
        >
          🗑️ حذف المحدد
        </button>
        <button
          @click="deleteAll"
          class="bg-gray-700 text-white px-4 py-2 rounded"
          :disabled="records.length === 0"
        >
          🧨 حذف الكل
        </button>
      </div>

      <!-- 🌀 تحميل أو خطأ -->
      <div v-if="loading">جاري التحميل...</div>
      <div v-if="error" class="text-red-600">{{ error }}</div>

      <!-- 📋 الجدول -->
      <table v-if="!loading && !error && records.length" class="w-full border">
        <thead>
          <tr class="bg-gray-200">
            <th>
              <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" />
            </th>
            <th v-for="key in headers" :key="key">{{ key }}</th>
            <th>تحكم</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(rec, index) in records" :key="rec.id" class="border-b">
            <td>
              <input type="checkbox" v-model="selectedIds" :value="rec.id" />
            </td>
            <td v-for="(value, key) in rec" :key="key">
              <template v-if="key === 'image_url' && value">
                <a
                  :href="`http://localhost/delemar2/backend/pages/download.php?type=images&file=${encodeURIComponent(getFileName(value))}`"
                  target="_blank"
                  rel="noopener noreferrer"
                >صورة</a>
              </template>
              <template v-else-if="key === 'excel_url' && value">
                <a
                  :href="`http://localhost/delemar2/backend/pages/download.php?type=excel&file=${encodeURIComponent(getFileName(value))}`"
                  target="_blank"
                  rel="noopener noreferrer"
                >Excel</a>
              </template>
              <template v-else-if="key === 'pdf_url' && value">
                <a
                  :href="`http://localhost/delemar2/backend/pages/download.php?type=pdf&file=${encodeURIComponent(getFileName(value))}`"
                  target="_blank"
                  rel="noopener noreferrer"
                >PDF</a>
              </template>
              <template v-else>
                {{ sanitize(value) }}
              </template>
            </td>
            <td>
              <button
                v-if="originalRecords[index]?.can_edit"
                class="text-blue-600 hover:underline"
                @click="editRecord(rec.id)"
              >
                تعديل
              </button>
              <button
                v-if="originalRecords[index]?.can_delete"
                class="text-red-600 hover:underline ml-2"
                @click="handleDelete(section, rec.id)"
              >
                🗑️ حذف
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="records.length === 0 && !loading" class="mt-4 text-gray-500">
        لا توجد سجلات
      </div>

      <!-- زر عرض الكل -->
      <div v-if="response?.records?.length > visibleCount" class="mt-4 text-center">
        <button
          @click="visibleCount = response?.records?.length"
          class="bg-blue-500 text-white px-4 py-2 rounded"
        >
          عرض الكل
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

const { deleteRecord } = useDeleteRecord();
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

const getFileName = (path) => path?.split("/").pop() || "";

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

    const res = await fetch(`http://localhost/delemar2/backend/pages/list.php?${query.toString()}`, {
      credentials: "include",
      headers: { "Content-Type": "application/json" },
    });

    const data = await res.json();
    if (!res.ok) {
      error.value = data.message || "فشل في جلب البيانات";
    } else {
      response.value = data;
      visibleCount.value = 10;
    }
  } catch (e) {
    error.value = "خطأ في الاتصال بالخادم";
  } finally {
    loading.value = false;
  }
}

const records = computed(() => {
  return response.value?.records
    ?.map(({ can_edit, can_delete, ...rest }) => rest)
    ?.slice(0, visibleCount.value) || [];
});

const headers = computed(() =>
  response.value?.records?.length ? Object.keys(response.value.records[0]).filter((k) => k !== "can_edit" && k !== "can_delete") : []
);

const originalRecords = computed(() => response.value?.records || []);

function goToAddRecord() {
  router.push(`/add2/${section.value}`);
}

function editRecord(id) {
  router.push(`/edittwo/${section.value}/${id}`);
}

async function handleDelete(section, id) {
  if (confirm("هل أنت متأكد من حذف هذا السجل؟")) {
    const result = await deleteRecord(section, id);
    if (result.success) {
      alert("تم الحذف بنجاح");
      fetchRecords();
    } else {
      alert(result.message);
    }
  }
}

async function deleteSelected() {
  if (!confirm("هل تريد حذف السجلات المحددة؟")) return;
  const res = await fetch("http://localhost/delemar2/backend/pages/delete.php", {
    method: "POST",
    credentials: "include",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      section: section.value,
      ids: selectedIds.value,
    }),
  });

  const result = await res.json();
  if (res.ok && result.success) {
    alert("تم حذف السجلات المحددة");
    selectedIds.value = [];
    selectAll.value = false;
    fetchRecords();
  } else {
    alert(result.message || "حدث خطأ أثناء الحذف");
  }
}

async function deleteAll() {
  if (!confirm("⚠️ هل أنت متأكد أنك تريد حذف جميع السجلات؟")) return;
  const res = await fetch("http://localhost/delemar2/backend/pages/delete.php", {
    method: "POST",
    credentials: "include",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      section: section.value,
      delete_all: true,
    }),
  });

  const result = await res.json();
  if (res.ok && result.success) {
    alert("تم حذف جميع السجلات");
    fetchRecords();
  } else {
    alert(result.message || "فشل في حذف الكل");
  }
}
</script>
