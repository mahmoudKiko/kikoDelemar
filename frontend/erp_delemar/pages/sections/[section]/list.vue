<template>
  <div class="p-4">
    <div class="flex flex-wrap gap-4">
      <p
        class="w-[50%] flex-1 bg-gradient-to-r ! font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 mb-4 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
      >
        {{ t("record.current_section") }}: {{ t(`sections.${section}`) }}
      </p>
      <div
        @click="goToAddRecord"
        class="w-[50%] cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 mb-4 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
      >
        <div class="flex items-center gap-2">
          <PlusIcon class="w-5 h-5" />
          {{ t("record.add_record") }}
        </div>
      </div>
    </div>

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
            class="!placeholder-black bg-gradient-to-r font-medium px-10 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-full sm:w-auto hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
          />

          <span
            class="absolute inset-y-0 ltr:left-3 rtl:right-3 flex items-center text-black text-lg pointer-events-none"
          >
            <div class="flex items-center gap-2">
              <MagnifyingGlassIcon class="w-5 h-5" />
            </div>
          </span>
        </div>

        <select
          v-model="timeFilter"
          class="flex-1 cursor-pointer bg-gradient-to-r font-medium px-4 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-[50%] sm:w-auto hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
        >
          <option class="!text-black bg-[#E0F2FE]" value="all">
            {{ t("filters.all") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="day">
            {{ t("filters.today") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="week">
            {{ t("filters.week") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="month">
            {{ t("filters.month") }}
          </option>
        </select>
        <select
          v-model="status"
          class="cursor-pointer bg-gradient-to-r font-medium px-4 py-2 rounded-lg shadow-inner focus:outline-none focus:ring-2 focus:ring-blue-300 transition duration-200 w-[50%] sm:w-auto hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
        >
          <option class="!text-black bg-[#E0F2FE]" value="">
            {{ t("filters.all_statuses") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="pending">
            {{ t("statuses.pending") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="completed">
            {{ t("statuses.completed") }}
          </option>
          <option class="!text-black bg-[#E0F2FE]" value="rejected">
            {{ t("statuses.rejected") }}
          </option>
        </select>
      </div>

      <p
        class="bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
      >
        {{ t("record.total") }}: {{ response?.count || 0 }}
      </p>

      <div class="flex gap-4 my-4 flex-wrap">
        <button
          @click="askDelete('selected')"
          class="flex-1 cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 flex justify-start items-center gap-2 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
          :disabled="selectedIds.length === 0"
        >
          <div class="flex items-center gap-2">
            <TrashIcon class="w-5 h-5" />
            <span> {{ t("record.delete_selected") }} </span>
          </div>
        </button>
        <button
          @click="askDelete('all')"
          class="flex-1 cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 flex justify-start items-center gap-2 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
          :disabled="records.length === 0"
        >
          <div class="flex items-center gap-2">
            <ExclamationTriangleIcon class="w-5 h-5" />
            <span>{{ t("record.delete_all") }}</span>
          </div>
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
            class="bg-gray-100 dark:bg-gray-800 text-xs uppercase dark:text-gray-400 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
          >
            <tr>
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
              class="cursor-pointer border-b border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-800 transition bg-gradient-to-r hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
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

                <template v-if="key === 'image_url' && value">
                  <img
                    :src="getDownloadUrl('images', value)"
                    alt="Image"
                    class="w-10 h-10 object-cover rounded shadow"
                  />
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
                  <div class="flex items-center gap-2">
                    <PencilSquareIcon class="w-5 h-5" />
                    <span>{{ t("common.edit") }}</span>
                  </div>
                </button>

                <button
                  v-if="originalRecords[index]?.can_delete"
                  class="text-red-500 hover:underline font-medium"
                  @click.stop="askDelete('one', rec.id)"
                >
                  <div class="flex items-center gap-2">
                    <TrashIcon class="w-5 h-5" />
                    <span>{{ t("common.delete") }}</span>
                  </div>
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
          class="cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
        >
          {{ t("common.show_all") }}
        </button>
      </div>
    </div>
  </div>

  <!-- ✅ Modal تأكيد الحذف -->
  <transition name="fade">
    <div
      v-if="showConfirm"
      class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
    >
      <div
        class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md text-center"
      >
        <h2 class="text-lg font-bold mb-4 text-red-600">
          {{ confirmTitle }}
        </h2>
        <p class="mb-6 text-gray-700">
          {{ confirmMessage }}
        </p>
        <div class="flex justify-center gap-4">
          <button
            @click="showConfirm = false"
            class="px-4 py-2 rounded bg-gray-200 hover:bg-gray-300"
          >
            {{ t("common.cancel") }}
          </button>
          <button
            @click="confirmDelete"
            class="px-4 py-2 rounded bg-red-500 text-white hover:bg-red-600"
          >
            {{ t("common.confirm") }}
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>
<script setup>
import { useRoute, useRouter } from "vue-router";
import { ref, computed, onMounted, onUnmounted, watch, watchEffect } from "vue";
import { useAuth } from "@/composables/useAuth";
import { useDeleteRecord } from "~/composables/useDeleteRecord";
import { useI18n } from "vue-i18n";
import { useWebSocket } from "@/composables/useWebSocket";
import { useHead } from "#imports";

import {
  PencilSquareIcon,
  TrashIcon,
  ExclamationTriangleIcon,
  MagnifyingGlassIcon,
  PlusIcon,
} from "@heroicons/vue/24/outline";

// ✅ WebSocket
const { send, connect } = useWebSocket();

const { user } = useAuth(); // لو composable عنده بيانات المستخدم
const userRole = computed(() => user.value?.role || "");
const userId = computed(() => user.value?.id || null);

const { t, locale } = useI18n();
const { deleteRecord, deleteRecords, deleteAllRecords } = useDeleteRecord();
const { isLoggedIn, checkSession } = useAuth();

const route = useRoute();
const router = useRouter();
const section = computed(() => route.params.section || "");

// الفلاتر
const search = ref("");
const timeFilter = ref("all");
const status = ref("");

// البيانات
const response = ref(null);
const loading = ref(false);
const error = ref(null);
const selectedIds = ref([]);
const selectAll = ref(false);
const visibleCount = ref(10);

const config = useRuntimeConfig();
const BASE_URL = config.public.baseURL;

// روابط تحميل الملفات
const getFileName = (path) => path?.split("/").pop() || "";
const getDownloadUrl = (type, value) =>
  `${BASE_URL}/pages/download.php?type=${type}&file=${encodeURIComponent(
    getFileName(value)
  )}`;

// تعقيم النصوص
const sanitize = (value) =>
  typeof value === "string"
    ? value.replace(/</g, "&lt;").replace(/>/g, "&gt;")
    : value;

// ✅ Modal الحذف
const showConfirm = ref(false);
const confirmTitle = ref("");
const confirmMessage = ref("");
const confirmAction = ref(() => {});

function askDelete(type, id = null) {
  if (type === "selected") {
    confirmTitle.value = t("record.confirm_title");
    confirmMessage.value = t("record.confirm_delete_selected");
    confirmAction.value = deleteSelectedNow;
  } else if (type === "all") {
    confirmTitle.value = t("record.confirm_title");
    confirmMessage.value = t("record.confirm_delete_all");
    confirmAction.value = deleteAllNow;
  } else if (type === "one" && id) {
    confirmTitle.value = t("record.confirm_title");
    confirmMessage.value = t("record.confirm_delete_one");
    confirmAction.value = () => deleteOneNow(section.value, id);
  }
  showConfirm.value = true;
}
watchEffect(() => {
  useHead({
    title: `${t("page.home")} - ${t("app.name")}`,
  });
});

function confirmDelete() {
  showConfirm.value = false;
  confirmAction.value();
}

// تنسيق التاريخ حسب اللغة
function formatDate(value) {
  if (!value) return "";
  return new Date(value).toLocaleString(
    locale.value === "ar" ? "ar-EG" : "en-US"
  );
}

// تحديد الكل / إلغاء الكل
function toggleSelectAll() {
  selectAll.value = !selectAll.value;
}
watch(selectAll, (val) => {
  selectedIds.value = val ? records.value.map((r) => r.id) : [];
});

// إرسال إشعار بالتحديث لكل العملاء
function sendUpdate() {
  send({ type: "update", section: section.value });
}

// التنقل
function goToAddRecord() {
  router.push(`/add/${section.value}`);
}
function editRecord(id) {
  router.push(`/edit/${section.value}/${id}`);
}
function viewRecord(id) {
  router.push(`/view/${section.value}/${id}`);
}

// ✅ تحميل السجلات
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

    const res = await fetch(`${BASE_URL}/pages/list.php?${query.toString()}`, {
      credentials: "include",
      headers: { "Content-Type": "application/json" },
    });

    const data = await res.json();
    if (!res.ok) {
      error.value = data.message || t("errors.fetch_failed");
    } else {
      response.value = data;
      visibleCount.value = 10;
    }
  } catch {
    error.value = t("errors.connection_failed");
  } finally {
    loading.value = false;
  }
}

/* function sendDelete(record) {
  send({
    type: "delete",
    record,
    origin_section: section.value,
  });
}
  */

// استبدل الدالة الحالية بالدالة دي
function sendDelete(payload) {
  const records = Array.isArray(payload) ? payload : [payload];

  // Optional: لو بتحب تشوف البايلوود في الكونسول للديباگ
  // console.log("WS send delete payload:", { records });

  send({
    type: "delete",
    records, // نبعت المصفوفة عشان نقدر نحذف متعدد
    origin_section: records[0]?.origin_section || section.value,
    target_section: records[0]?.target_section || null,
  });
}

/* function sendDelete(records) {
  send({
    type: "delete",
    records: Array.isArray(records) ? records : [records],
    origin_section: section.value,
  });
} */

// ✅ حذف سجل واحد
async function deleteOneNow(sectionParam, id) {
  const result = await deleteRecord(sectionParam, id);

  if (result.success) {
    let deleted = response.value.records.find((r) => r.id === id);

    // نضيف معلومات الأقسام
    deleted = {
      ...deleted,
      origin_section: section.value,
      target_section: deleted?.target || null,
    };

    response.value.records = response.value.records.filter((r) => r.id !== id);
    response.value.count = response.value.records.length; // تحديث العدد
    selectedIds.value = selectedIds.value.filter((x) => x !== id);

    sendDelete(deleted); // الآن فيه origin_section و target_section
  } else {
    alert(result.message);
  }
}

// ✅ حذف المحدد
async function deleteSelectedNow() {
  const result = await deleteRecords(section.value, selectedIds.value);
  /*  if (result.success) {
    response.value.records = response.value.records.filter(
      (r) => !selectedIds.value.includes(r.id)
    );
    selectedIds.value = [];
    selectAll.value = false;
    sendUpdate();
  } */

  if (result.success) {
    let deleted = response.value.records.filter((r) =>
      selectedIds.value.includes(r.id)
    );

    // نضيف معلومات الأقسام لكل سجل
    deleted = deleted.map((r) => ({
      ...r,
      origin_section: section.value,
      target_section: r?.target || null,
    }));

    response.value.records = response.value.records.filter(
      (r) => !selectedIds.value.includes(r.id)
    );
    response.value.count = response.value.records.length; // تحديث العدد

    selectedIds.value = [];
    selectAll.value = false;

    sendDelete(deleted);
  } else {
    alert(result.message);
  }
}

// ✅ حذف الكل
async function deleteAllNow() {
  const result = await deleteAllRecords(section.value, {
    search: search.value,
    time_filter: timeFilter.value,
    status: status.value,
  });

  if (result.success) {
    let deleted = [...response.value.records];

    // نضيف معلومات الأقسام لكل سجل
    deleted = deleted.map((r) => ({
      ...r,
      origin_section: section.value,
      target_section: r?.target || null,
    }));

    response.value.records = [];
    selectedIds.value = [];
    response.value.count = 0; // تحديث العدد

    selectAll.value = false;

    sendDelete(deleted);
  } else {
    alert(result.message || t("errors.delete_all_failed"));
  }
}
/* 
function canEditRecordFrontend(record, role, section, userId) {
  const cleanSection = section.replace('_admin', '');

  // admin أو أي مشرف قسم
  if (role === 'admin' || role.endsWith('_admin')) return true;

  // موظف عادي
  if (role === cleanSection) {
    return record.section === cleanSection && record.created_by_id === userId;
  }

  return false;
} */









function canEditRecordFrontend(record, role, section, userId) {
  const cleanSec = section.replace("_admin", "");

  if (role === "admin" || role.endsWith("_admin")) return true;
  if (role === cleanSec) {
    return record.section === cleanSec && record.created_by_id === userId;
  }
  return false;
}








function cleanSection(name) {
  return name ? name.replace("_admin", "") : "";
}

function handleWsUpdate(e) {
  try {
    const detail = e?.detail || {};
    console.log("ws-update received:", detail);

    const { type, record, records, origin_section, target_section } = detail;

    // حماية من عدم وجود response أو records
    if (!response.value || !Array.isArray(response.value.records)) {
      console.warn("No local records to update yet.");
      return;
    }

    const current = cleanSection(section.value);
    const origin = origin_section ? cleanSection(origin_section) : null;
    const target = target_section ? cleanSection(target_section) : null;


    

    // DEBUG: رؤية الأقسام والصفحة الحالية
    console.log({ current, origin, target });





/* if (type === "add" && record) {
  // حساب الصلاحيات أولًا
  record.can_edit = canEditRecordFrontend(record, userRole.value, section.value, userId.value);
  record.can_delete = record.can_edit;

  // إضافة السجل فقط لو ينتمي للقسم الحالي أو للـ target
  if (current === origin || current === target) {
    response.value.records.unshift(record);
    response.value.count = response.value.records.length;
  } else {
    console.log("السجل الجديد لا ينتمي للقسم الحالي — لن يظهر.");
  }

  return;
} */




    // === ADD ==================================================


if (type === "add" && record) {
  record.can_edit = canEditRecordFrontend(record, userRole.value, section.value, userId.value);
  record.can_delete = record.can_edit;

  const current = cleanSection(section.value);
  const origin = origin_section ? cleanSection(origin_section) : null;
  const target = target_section ? cleanSection(target_section) : null;

  // ✅ إضافة السجل دائمًا إذا ينتمي للقسم الحالي أو إذا هو موجه إلينا
  if (current === origin || current === target || !origin && !target) {
    response.value.records.unshift(record);
    response.value.count = response.value.records.length;
  } else {
    console.log("السجل الجديد لا ينتمي للقسم الحالي — لن يظهر.");
  }

  return;
}





    // === EDIT =================================================
    if (type === "edit" && record) {
      const index = response.value.records.findIndex((r) => r.id == record.id);

  // 🔹 دمج الصلاحيات من السجل القديم إذا كانت موجودة
/*   if (index !== -1) {
    const oldRecord = response.value.records[index];
    if (oldRecord) {
      record.can_edit = oldRecord.can_edit ?? record.can_edit;
      record.can_delete = oldRecord.can_delete ?? record.can_delete;
    }
  } */

const current = cleanSection(section.value);
  const origin = origin_section ? cleanSection(origin_section) : null;
  const target = target_section ? cleanSection(target_section) : null;

  // 🔹 إعادة حساب الصلاحيات حسب الدور والقسم الحالي
  record.can_edit = canEditRecordFrontend(record, userRole.value, section.value, userId.value);
  record.can_delete = record.can_edit;


      // إذا كنت في قسم مستهدف سابق: احذف فقط
      if (current !== origin && current !== target && index !== -1) {
        response.value.records.splice(index, 1);

        return;
      }

      if (current === origin || current === target) {
        if (index !== -1) response.value.records[index] = record;
        else response.value.records.unshift(record);
      }
      response.value.count = response.value.records.length; // ← تحديث العدد

      return;
    }













    // === ADD ==================================================
  /*   if (
      type === "add" &&
      record &&
      (current === origin || current === target)
    ) {
      response.value.records.unshift(record);
      response.value.count = response.value.records.length; // ← تحديث العدد

      return;
    } */

    // === DELETE ===============================================
    if (type === "delete") {
      // حالة: مصفوفة سجلات (حذف متعدد)
      if (Array.isArray(records) && records.length) {
        const deletedIds = records.map((r) => r.id);
        console.log("Deleting IDs:", deletedIds);
        response.value.records = response.value.records.filter(
          (r) => !deletedIds.includes(r.id)
        );
        response.value.count = response.value.records.length; // ← تحديث العدد

        return;
      }

      // حالة: سجل واحد
      if (record) {
        console.log("Deleting single record id:", record.id);
        if (current === origin || current === target) {
          response.value.records = response.value.records.filter(
            (r) => r.id != record.id
          );
          response.value.count = response.value.records.length; // تحديث العدد
        } else {
          console.log(
            "Current page is neither origin nor target — ignoring delete."
          );
        }
        return;
      }

      // لو ما فيش record ولا records
      console.warn("Received delete message without record(s).", detail);
      return;
    }

    // أي أنواع أخرى
    console.log("Unhandled ws-update type:", type);
  } catch (err) {
    console.error("handleWsUpdate error:", err);
  }
}

onMounted(async () => {
  connect();
  window.addEventListener("ws-update", handleWsUpdate);

  await checkSession();
  if (isLoggedIn.value) fetchRecords();
});

onUnmounted(() => {
  window.removeEventListener("ws-update", handleWsUpdate);
});

// ✅ تحديث عند تغيير البحث أو الفلاتر
watch([search, timeFilter, status], () => {
  if (isLoggedIn.value) fetchRecords();
});

// ✅ السجلات المعروضة
const records = computed(
  () =>
    response.value?.records
      ?.map(({ can_edit, can_delete, ...rest }) => rest)
      ?.slice(0, visibleCount.value) || []
);

// ✅ رؤوس الجدول
const headers = computed(() =>
  response.value?.records?.length
    ? Object.keys(response.value.records[0]).filter(
        (k) => !["can_edit", "can_delete"].includes(k)
      )
    : []
);

// النسخة الأصلية (للتعديل / الحذف حسب الصلاحية)
const originalRecords = computed(() => response.value?.records || []);
</script>

<style scoped>
* {
  color: #0c0c0c;
}
</style>
