<template>
  <div class="p-4 max-w-2xl mx-auto space-y-4">
    <h1 class="text-xl font-bold">
      {{ t("edit_record") }} {{ section }} #{{ id }}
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
          class="input"
          required
          @invalid="(e) => e.target.setCustomValidity(t('add.fields.required'))"
          @input="(e) => e.target.setCustomValidity('')"
        />
      </div>

      <div>
        <label class="block mb-1">{{ t("description") }}:</label>
        <textarea
          v-model="form.description"
          required
          class="w-full border p-2 rounded"
          @invalid="(e) => e.target.setCustomValidity(t('add.fields.required'))"
          @input="(e) => e.target.setCustomValidity('')"
        ></textarea>
      </div>

      <div v-if="canSelectStatus">
        <label class="block mb-1">{{ t("status") }}:</label>
        <select v-model="form.status" class="w-full border p-2 rounded">
          <option value="pending">{{ t("Status.pending") }}</option>
          <option value="completed">{{ t("Status.completed") }}</option>
          <option value="rejected">{{ t("Status.rejected") }}</option>
        </select>
      </div>

      <div>
        <label class="block mb-1">{{ t("comment") }}:</label>
        <textarea
          v-model="form.comment"
          class="w-full border p-2 rounded"
        ></textarea>
      </div>

      <div v-if="canSelectTargetSection">
        <label class="block mb-1">{{ t("target_section") }}:</label>
        <select v-model="form.target_section" class="w-full border p-2 rounded">
          <option value="">{{ t("choose_section") }}</option>
          <option v-for="role in targetSections" :key="role" :value="role">
            {{ t(`sections.${role}`) }}
          </option>
        </select>
      </div>

      <!-- صورة -->
      <div>
        <label class="block mb-1">{{ t("current_image") }}:</label>
        <div v-if="form.imageUrl" class="mb-2">
          <img
            :src="getSecureUrl('images', form.imageUrl)"
            alt="صورة"
            class="max-w-[200px]"
          />
          <button
            type="button"
            @click="removeFile('image')"
            class="text-red-600 underline"
          >
            {{ t("remove_image") }}
          </button>
        </div>
        <input
          type="file"
          @change="(e) => handleFileChange(e, 'image')"
          accept="image/*"
        />
      </div>

      <!-- ملف Excel -->
      <div>
        <label class="block mb-1">{{ t("excel_file") }}:</label>
        <div v-if="form.excelUrl" class="mb-2">
          <a
            :href="getSecureUrl('excel', form.excelUrl)"
            target="_blank"
            class="text-blue-600"
            >{{ t("view_file") }}</a
          >
          <button
            type="button"
            @click="removeFile('excel')"
            class="text-red-600 underline ml-4"
          >
            {{ t("remove_file") }}
          </button>
        </div>
        <input
          type="file"
          @change="(e) => handleFileChange(e, 'excel_file')"
          accept=".xls,.xlsx"
        />
      </div>

      <!-- ملف PDF -->
      <div>
        <label class="block mb-1">{{ t("pdf_file") }}:</label>
        <div v-if="form.pdfUrl" class="mb-2">
          <a
            :href="getSecureUrl('pdf', form.pdfUrl)"
            target="_blank"
            class="text-blue-600"
            >{{ t("view_file") }}</a
          >
          <button
            type="button"
            @click="removeFile('pdf')"
            class="text-red-600 underline ml-4"
          >
            {{ t("remove_file") }}
          </button>
        </div>
        <input
          type="file"
          @change="(e) => handleFileChange(e, 'pdf_file')"
          accept="application/pdf"
        />
      </div>

      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">
        {{ t("save_changes") }}
      </button>
    </form>
  </div>
</template><script setup>
import { ref, computed, onMounted, onBeforeUnmount } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "~/composables/useAuth";
import { useI18n } from "vue-i18n";
import { useWebSocket } from "@/composables/useWebSocket"; // ✅ مضاف

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const { user, checkPermission, checkSession } = useAuth();
const { send } = useWebSocket(); // ✅ مضاف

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
  image: null,
  excel_file: null,
  pdf_file: null,
  imageUrl: "",
  excelUrl: "",
  pdfUrl: "",
});

const removedFiles = ref({
  image: false,
  excel: false,
  pdf: false,
});

const canSelectStatus = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);
const canSelectTargetSection = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);

function getFilename(path) {
  if (!path) return "";
  return path.split("/").pop();
}

function getSecureUrl(type, path) {
  const file = getFilename(path);
  return file
    ? `${BASE_URL}/pages/download.php?type=${type}&file=${file}`
    : "";
}

function removeFile(type) {
  if (type === "image") {
    form.value.imageUrl = "";
    form.value.image = null;
    removedFiles.value.image = true;
  } else if (type === "excel") {
    form.value.excelUrl = "";
    form.value.excel_file = null;
    removedFiles.value.excel = true;
  } else if (type === "pdf") {
    form.value.pdfUrl = "";
    form.value.pdf_file = null;
    removedFiles.value.pdf = true;
  }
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

  // 🔄 تحميل الأقسام المستهدفة
  try {
    const roleForm = new FormData();
    roleForm.append("role", user.value?.role || "");

    const res = await fetch(`${BASE_URL}/pages/gettarget.php`, {
      method: "POST",
      credentials: "include",
      body: roleForm,
    });

    const data = await res.json();
    targetSections.value = (data.roles || []).map((r) =>
      r.replace("_admin", "")
    );
  } catch (e) {
    console.error("⚠️ خطأ في تحميل الأقسام المستهدفة", e);
  }

  // 📦 تحميل بيانات السجل
  try {
    const res = await fetch(
      `${BASE_URL}/pages/editt.php?section=${section}&id=${id}`,
      {
        method: "GET",
        credentials: "include",
      }
    );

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
      imageUrl: data.image || "",
      excelUrl: data.excel_file || "",
      pdfUrl: data.pdf_file || "",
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

    if (canSelectStatus.value) {
      formData.append("status", form.value.status);
    }

    if (canSelectTargetSection.value) {
      formData.append("target_section", form.value.target_section);
    }

    if (form.value.image instanceof File)
      formData.append("image", form.value.image);
    if (form.value.excel_file instanceof File)
      formData.append("excel_file", form.value.excel_file);
    if (form.value.pdf_file instanceof File)
      formData.append("pdf_file", form.value.pdf_file);

    if (removedFiles.value.image) formData.append("remove_image", "1");
    if (removedFiles.value.excel) formData.append("remove_excel", "1");
    if (removedFiles.value.pdf) formData.append("remove_pdf", "1");

    const res = await fetch(
      `${BASE_URL}/pages/editt.php?section=${section}&id=${id}`,
      {
        method: "POST",
        credentials: "include",
        body: formData,
      }
    );

    const data = await res.json();

    if (!res.ok) {
      error.value = t(data.error || "errors.update_failed");
    } else {
      success.value = t(data.message || "success.record_updated");

      // ✅ إرسال إشعار WebSocket لتحديث الصفحات الأخرى
      send({ type: "update", section });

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
