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
      <div class="flex gap-4 mb-4">
        <input v-model="search" placeholder="بحث..." class="border p-2 rounded" />
        <select v-model="timeFilter" class="border p-2 rounded">
          <option value="all">الكل</option>
          <option value="day">اليوم</option>
          <option value="week">الأسبوع</option>
          <option value="month">الشهر</option>
        </select>
      </div>

      <div v-if="loading">جاري التحميل...</div>
      <div v-if="error" class="text-red-600">{{ error }}</div>

      <table v-if="!loading && !error && records.length" class="w-full border">
        <thead>
          <tr class="bg-gray-200">
            <th v-for="key in Object.keys(records[0])" :key="key">{{ key }}</th>
            <th>تحكم</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(rec, index) in records" :key="rec.id" class="border-b">
            <td v-for="(value, key) in rec" :key="key">
              <template v-if="key === 'image_url' && value">
                <a :href="`http://localhost/delemar2/backend/pages/${value}`" target="_blank">صورة</a>
              </template>
              <template v-else-if="key === 'excel_url' && value">
                <a :href="`http://localhost/delemar2/backend/pages/${value}`" target="_blank">Excel</a>
              </template>
              <template v-else-if="key === 'pdf_url' && value">
                <a :href="`http://localhost/delemar2/backend/pages/${value}`" target="_blank">PDF</a>
              </template>
              <template v-else>
                {{ value }}
              </template>
            </td>
            <td>
              <button
                v-if="originalRecords[index].can_edit"
                class="text-blue-600 hover:underline"
                @click="editRecord(rec.id)"
              >
                تعديل
              </button>
              <button
                v-if="originalRecords[index].can_delete"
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
const response = ref(null);
const loading = ref(false);
const error = ref(null);

onMounted(async () => {
  await checkSession();

  // إذا لم يكن المستخدم مسجلاً الدخول، لا يتم جلب السجلات
  if (!isLoggedIn.value) return;

  fetchRecords();
});

watch([search, timeFilter], () => {
  if (isLoggedIn.value) {
    fetchRecords();
  }
});

async function fetchRecords() {
  loading.value = true;
  error.value = null;

  try {
    const res = await fetch(
      `http://localhost/delemar2/backend/pages/list.php?section=${section.value}&search=${search.value}&time_filter=${timeFilter.value}`,
      {
        credentials: "include",
        headers: { "Content-Type": "application/json" },
      }
    );

    const data = await res.json();

    if (!res.ok) {
      error.value = data.message || "فشل في جلب البيانات";
    } else {
      response.value = data;
    }
  } catch (e) {
    error.value = "خطأ في الاتصال بالخادم";
  } finally {
    loading.value = false;
  }
}

const records = computed(() => {
  if (!response.value?.records) return [];
  return response.value.records.map(({ can_edit, can_delete, ...rest }) => rest);
});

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
      fetchRecords(); // إعادة تحميل البيانات فقط بدلًا من reload الصفحة
    } else {
      alert(result.message);
    }
  }
}
</script>
