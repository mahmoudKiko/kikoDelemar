<template>
  <div class="flex flex-wrap gap-4">
    <div
      class="print-container flex-1 items-center justify-center px-4 mx-auto rounded space-y-6 p-6"
    >
      <div
        class="w-full bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]"
      >
        <h1 class="text-xl font-bold">
          {{ t("edit_record") }} : {{ t(`sections.${section}`) }}
        </h1>

        <div v-if="error" class="text-red-600">{{ error }}</div>
        <div v-if="success" class="text-green-600">{{ success }}</div>
        <div v-if="loading" class="text-gray-500">{{ t("loading") }}</div>

        <form
          @submit.prevent="submitForm"
          v-if="!loading && !error"
          class="space-y-4"
        >
          <div>
            <label class="block mb-1">{{ t("title") }}:</label>
            <input
              v-model="form.title"
              type="text"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
              required
              @invalid="
                (e) => e.target.setCustomValidity(t('add.fields.required'))
              "
              @input="(e) => e.target.setCustomValidity('')"
            />
          </div>

          <div>
            <label class="block mb-1">{{ t("description") }}:</label>
            <textarea
              v-model="form.description"
              required
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
              @invalid="
                (e) => e.target.setCustomValidity(t('add.fields.required'))
              "
              @input="(e) => e.target.setCustomValidity('')"
            ></textarea>
          </div>

          <div v-if="canSelectStatus">
            <label class="block mb-1">{{ t("status") }}:</label>
            <select
              v-model="form.status"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            >
              <option value="pending" class="!text-black bg-[#E0F2FE]">
                {{ t("Status.pending") }}
              </option>
              <option value="completed" class="!text-black bg-[#E0F2FE]">
                {{ t("Status.completed") }}
              </option>
              <option value="rejected" class="!text-black bg-[#E0F2FE]">
                {{ t("Status.rejected") }}
              </option>
            </select>
          </div>

          <div>
            <label class="block mb-1">{{ t("comment") }}:</label>
            <textarea
              v-model="form.comment"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            ></textarea>
          </div>

          <div v-if="canSelectTargetSection">
            <label class="block mb-1">{{ t("target_section") }}:</label>
            <select
              v-model="form.target_section"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            >
              <option value="" class="!text-black bg-[#E0F2FE]">
                {{ t("choose_section") }}
              </option>
              <option
                class="!text-black bg-[#E0F2FE]"
                v-for="role in targetSections"
                :key="role"
                :value="role"
              >
                {{ t(`sections.${role}`) }}
              </option>
            </select>
          </div>

          <div class="mb-4">
            <label
              class="block mb-2 font-medium text-sm text-gray-700 dark:text-gray-200"
            >
              {{ t("current_image") }}:
            </label>

            <div v-if="form.imageUrl" class="mb-3 flex items-center gap-x-6">
              <img
                :src="getSecureUrl('images', form.imageUrl)"
                alt="صورة"
                class="max-w-xs rounded-lg shadow-md border"
              />
              <button
                type="button"
                @click="removeFile('image')"
                class="text-red-600 hover:text-red-800 text-sm underline cursor-pointer"
              >
                {{ t("remove_image") }}
              </button>
            </div>

            <input
              type="file"
              @change="(e) => handleFileChange(e, 'image')"
              accept="image/*"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 transition file:cursor-pointer"
            />
          </div>

          <label
            class="block mb-2 font-medium text-sm text-gray-700 dark:text-gray-200 border-b border-gray-300 dark:border-gray-600 pb-1"
          >
          </label>

          <!-- ملف Excel -->
          <div>
            <label class="block mb-1">{{ t("excel_file") }}:</label>
            <div v-if="form.excelUrl" class="mb-3 flex items-center gap-x-6">
              <a
                :href="getSecureUrl('excel', form.excelUrl)"
                target="_blank"
                class="text-blue-600"
                >{{ t("view_file") }}</a
              >
              <button
                type="button"
                @click="removeFile('excel')"
                class="text-red-600 underline ml-4 cursor-pointer"
              >
                {{ t("remove_file") }}
              </button>
            </div>
            <input
              type="file"
              @change="(e) => handleFileChange(e, 'excel_file')"
              accept=".xls,.xlsx"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-100 file:text-green-700 hover:file:bg-green-200 transition file:cursor-pointer"
            />
          </div>

          <label
            class="block mb-2 font-medium text-sm text-gray-700 dark:text-gray-200 border-b border-gray-300 dark:border-gray-600 pb-1"
          >
          </label>

          <!-- ملف PDF -->
          <div>
            <label class="block mb-1">{{ t("pdf_file") }}:</label>
            <div v-if="form.pdfUrl" class="mb-3 flex items-center gap-x-6">
              <a
                :href="getSecureUrl('pdf', form.pdfUrl)"
                target="_blank"
                class="text-blue-600"
                >{{ t("view_file") }}</a
              >
              <button
                type="button"
                @click="removeFile('pdf')"
                class="text-red-600 underline ml-4 cursor-pointer"
              >
                {{ t("remove_file") }}
              </button>
            </div>
            <input
              type="file"
              @change="(e) => handleFileChange(e, 'pdf_file')"
              accept="application/pdf"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-red-100 file:text-red-700 hover:file:bg-red-200 transition file:cursor-pointer"
            />
          </div>

          <div class="flex justify-center">
            <button
              type="submit"
              class="w-[50%] cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
            >
              {{ t("save_changes") }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template><script setup>
import { ref, computed, onMounted, onBeforeUnmount } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "~/composables/useAuth";
import { useI18n } from "vue-i18n";
import { useWebSocket } from "@/composables/useWebSocket";
import { useHead } from "#imports";
import { watchEffect } from "vue";

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const { user, checkPermission, checkSession } = useAuth();
const { send } = useWebSocket();

const config = useRuntimeConfig();
const BASE_URL = `${config.public.baseURL}`;

const section = route.params.section;
const id = route.params.id;

const loading = ref(false);
const error = ref("");
const success = ref("");

const targetSections = ref([]);

const form = ref({
  title: "",
  description: "",
  status: "",
  comment: "",
  target_section: "",
  origin_section: "", // ✅ القسم الأصلي
  image: null,
  excel_file: null,
  pdf_file: null,
  imageUrl: "",
  excelUrl: "",
  pdfUrl: "",
    created_at: "", 

});

const removedFiles = ref({ image: false, excel: false, pdf: false });

const canSelectStatus = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);
const canSelectTargetSection = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);

watchEffect(() => {
  useHead({
    title: `${t("page.edit")} - ${t("app.name")}`,
  });
});

function getFilename(path) {
  if (!path) return "";
  return path.split("/").pop();
}

function getSecureUrl(type, path) {
  const file = getFilename(path);
  return file ? `${BASE_URL}/pages/download.php?type=${type}&file=${file}` : "";
}

function removeFile(type) {
  form.value[`${type}Url`] = "";
  form.value[type === "excel" ? "excel_file" : type] = null;
  removedFiles.value[type] = true;
}

function handleFileChange(e, field) {
  const file = e.target.files[0];
  if (!file) return;
  form.value[field] = file;
}

onMounted(async () => {
  await checkSession();

  if (!checkPermission(section)) {
    error.value = t("errors.no_section_permission");
    return;
  }

  loading.value = true;

  try {
    const roleForm = new FormData();
    roleForm.append("role", user.value?.role || "");

    const res = await fetch(`${BASE_URL}/pages/gettarget.php`, {
      method: "POST",
      credentials: "include",
      body: roleForm,
    });

    const data = await res.json();
    targetSections.value = (data.roles || []).map((r) => r.replace("_admin", ""));
  } catch (e) {
    console.error("⚠️ خطأ في تحميل الأقسام المستهدفة", e);
  }

  try {
    const res = await fetch(`${BASE_URL}/pages/editt.php?section=${section}&id=${id}`, {
      method: "GET",
      credentials: "include",
    });

    const data = await res.json();

    if (!res.ok) {
      error.value = t(data.error || "errors.fetch_error");
      return;
    }

    Object.assign(form.value, {
      title: data.title || "",
      description: data.description || "",
      status: data.status || "",
      comment: data.comment || "",
      target_section: (data.target_section || "").replace("_admin", ""),
      origin_section: (data.origin_section || section).replace("_admin", ""), // ✅ إضافة الأصل
      imageUrl: data.image || "",
      excelUrl: data.excel_file || "",
      pdfUrl: data.pdf_file || "",
      created_at: data.created_at || "", // ✅ أضف هذا السطر بعد باقي البيانات
        created_by: data.created_by || "", // ✅ حفظ اسم المنشئ الأصلي


    });
  } catch (e) {
    error.value = t("errors.connection_failed");
  } finally {
    loading.value = false;
  }
});

async function submitForm() {
  error.value = "";
  success.value = "";
  loading.value = true;

  try {
    const formData = new FormData();
    formData.append("title", form.value.title.trim());
    formData.append("description", form.value.description.trim());
    formData.append("comment", form.value.comment.trim());
    formData.append("comment", form.value.comment.trim());

    if (canSelectStatus.value) formData.append("status", form.value.status);
    if (canSelectTargetSection.value) formData.append("target_section", form.value.target_section);

    if (form.value.image instanceof File) formData.append("image", form.value.image);
    if (form.value.excel_file instanceof File) formData.append("excel_file", form.value.excel_file);
    if (form.value.pdf_file instanceof File) formData.append("pdf_file", form.value.pdf_file);

    if (removedFiles.value.image) formData.append("remove_image", "1");
    if (removedFiles.value.excel) formData.append("remove_excel", "1");
    if (removedFiles.value.pdf) formData.append("remove_pdf", "1");

    const res = await fetch(`${BASE_URL}/pages/editt.php?section=${section}&id=${id}`, {
      method: "POST",
      credentials: "include",
      body: formData,
    });

    const data = await res.json();

    if (!res.ok) {
      error.value = t(data.error || "errors.update_failed");
    } else {
      success.value = t(data.message || "success.record_updated");



// ✅ تحديث روابط الملفات فوراً بعد حفظ التعديل
if (data.record?.image_url) form.value.imageUrl = data.record.image_url;
if (data.record?.excel_url) form.value.excelUrl = data.record.excel_url;
if (data.record?.pdf_url) form.value.pdfUrl = data.record.pdf_url;



if (data.record) {
  form.value.created_by = data.record.created_by || form.value.created_by; // ✅ تحديث اسم المنشئ
}




const timestamp = Date.now();

/*       const payload = {
  type: "edit",
  origin_section: form.value.origin_section || section,
  target_section: form.value.target_section || null,
  record: {
    id,
    title: form.value.title,
    description: form.value.description,
        comment: form.value.comment,
    status: form.value.status,
    section: form.value.origin_section || section,
    target_section: form.value.target_section,
created_by: form.value.created_by, // ✅ اسم المنشئ الأصلي
    created_by: user.value?.username || "", // اختياري لو عندك
    updated_by: user.value?.username || "", // اختياري لو عندك
      created_at: form.value.created_at, // ✅ أضف هذا السطر هنا
    updated_at: new Date().toISOString(),
       image_url: form.value.imageUrl ? `${form.value.imageUrl}?t=${timestamp}` : "",
    excel_url: form.value.excelUrl ? `${form.value.excelUrl}?t=${timestamp}` : "",
    pdf_url: form.value.pdfUrl ? `${form.value.pdfUrl}?t=${timestamp}` : "",

    can_edit: true,
    can_delete: true,
  },
}; */


const payload = {
  type: "edit",
  origin_section: form.value.origin_section || section,
  target_section: form.value.target_section || null,
  record: {
    id,
    title: form.value.title,
    description: form.value.description,
    comment: form.value.comment,
    status: form.value.status,
    section: form.value.origin_section || section,
    target_section: form.value.target_section,
    created_by: form.value.created_by, // ✅ الآن سيبقى اسم المنشئ
    updated_by: user.value?.username || "",
    created_at: form.value.created_at,
    updated_at: new Date().toISOString(),
    image_url: form.value.imageUrl ? `${form.value.imageUrl}?t=${Date.now()}` : "",
    excel_url: form.value.excelUrl ? `${form.value.excelUrl}?t=${Date.now()}` : "",
    pdf_url: form.value.pdfUrl ? `${form.value.pdfUrl}?t=${Date.now()}` : "",
    can_edit: true,
    can_delete: true,
  },
};




      console.log("✅ تم إرسال التحديث عبر WebSocket:", payload);
      send(payload);

// إذا تم تغيير القسم المستهدف، نرسل حذف للقسم السابق
if (form.value.origin_section && form.value.origin_section !== form.value.target_section) {
  const deletePayload = {
    type: "delete",
    section: form.value.origin_section,
    record: {
      id,
    },
  };
  send(deletePayload);
}



      if (data.redirect) {
        setTimeout(() => {
          router.replace(data.redirect);
        }, 1500);
      }
    }
  } catch (e) {
    error.value = t("errors.connection_failed");
  } finally {
    loading.value = false;
  }
}

// ✅ تنظيف
onBeforeUnmount(() => {
  window.removeEventListener("ws-update", () => {});
});
</script>
