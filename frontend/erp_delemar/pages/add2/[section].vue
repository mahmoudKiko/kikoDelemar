<template>
  <div class="p-6 max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-4">
      {{ t("add.title") }} - {{ section }}
    </h1>

    <form
      @submit.prevent="submitForm"
      enctype="multipart/form-data"
      class="space-y-4"
    >
      <div>
        <label class="block mb-1">{{ t("add.fields.title") }}</label>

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
        <label class="block mb-1">{{ t("add.fields.description") }}</label>
        <textarea
          v-model="form.description"
          class="input"
          required
          @invalid="(e) => e.target.setCustomValidity(t('add.fields.required'))"
          @input="(e) => e.target.setCustomValidity('')"
        ></textarea>
      </div>

      <div v-if="canSelectStatus">
        <label class="block mb-1">{{ t("add.fields.status") }}</label>
        <select v-model="form.status" class="input">
          <option value="pending">{{ t("Status.pending") }}</option>
          <option value="completed">{{ t("Status.completed") }}</option>
          <option value="rejected">{{ t("Status.rejected") }}</option>
        </select>
      </div>

      <div v-if="canSelectTargetSection">
        <label class="block mb-1">{{ t("add.fields.target_section") }}</label>
        <select v-model="form.target_section" class="input">
          <option value="">{{ t("add.select_section") }}</option>
          <option v-for="role in targetSections" :key="role" :value="role">
            {{ t(`sections.${role}`) }}
          </option>
        </select>
      </div>

      <div>
        <label class="block mb-1">{{ t("add.fields.image") }}</label>
        <input
          type="file"
          @change="handleFile($event, 'image')"
          accept="image/*"
        />
      </div>

      <div>
        <label class="block mb-1">{{ t("add.fields.excel") }}</label>
        <input
          type="file"
          @change="handleFile($event, 'excel_file')"
          accept=".xls,.xlsx"
        />
      </div>

      <div>
        <label class="block mb-1">{{ t("add.fields.pdf") }}</label>
        <input
          type="file"
          @change="handleFile($event, 'pdf_file')"
          accept=".pdf"
        />
      </div>

      <button type="submit" class="btn-primary" :disabled="loading">
        <span v-if="loading">{{ t("add.sending") }}</span>
        <span v-else>{{ t("add.submit") }}</span>
      </button>

      <p v-if="successMessage" class="text-green-600 mt-2">
        {{ successMessage }}
      </p>
      <p v-if="errorMessage" class="text-red-600 mt-2">{{ errorMessage }}</p>
    </form>
  </div>
</template>
<script setup>
import { ref, onMounted, computed } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";
import { useWebSocket } from "@/composables/useWebSocket"; // ✅ دعم WebSocket
import { useI18n } from "vue-i18n";

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const rawSection = route.params.section;
const section = rawSection.replace(/_admin$/, "");

const { user, checkSession } = useAuth();
const { send } = useWebSocket(); // ✅ إرسال إشعار WebSocket
const config = useRuntimeConfig();
const BASE_URL = `${config.public.baseURL}`;

const form = ref({
  title: "",
  description: "",
  status: "pending",
  target_section: "",
  image: null,
  excel_file: null,
  pdf_file: null,
});

const successMessage = ref("");
const errorMessage = ref("");
const loading = ref(false);
const targetSections = ref([]);

// ✅ السماح للمسؤولين باختيار الحالة أو القسم المستهدف
const canSelectStatus = computed(
  () => user.value?.role === "admin" || user.value?.role === `${section}_admin`
);
const canSelectTargetSection = computed(
  () => user.value?.role === "admin" || user.value?.role === `${section}_admin`
);

// ✅ التحقق من نوع الملف قبل رفعه
function handleFile(event, field) {
  const file = event.target.files[0];
  if (!file) return;

  const allowedTypes = {
    image: ["image/jpeg", "image/png", "image/gif"],
    excel_file: [
      "application/vnd.ms-excel",
      "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ],
    pdf_file: ["application/pdf"],
  };

  const validTypes = allowedTypes[field] || [];

  if (!validTypes.includes(file.type)) {
    alert(t("add.invalid_file_type"));
    event.target.value = "";
    return;
  }

  form.value[field] = file;
}

// ✅ تحميل الأقسام المسموحة بناءً على الدور
onMounted(async () => {
  const sessionValid = await checkSession();
  if (!sessionValid) {
    router.push("/auth/login");
    return;
  }

  try {
    const formData = new FormData();
    formData.append("role", user.value?.role || "");

    const res = await fetch(`${BASE_URL}/pages/gettarget.php`, {
      method: "POST",
      body: formData,
      credentials: "include",
    });

    const data = await res.json();
    targetSections.value = (data.roles || []).map((role) =>
      role.replace(/_admin$/, "")
    );
  } catch (err) {
    console.error(t("add.failed_to_fetch_sections"));
  }
});

// ✅ إرسال النموذج
async function submitForm() {
  loading.value = true;
  successMessage.value = "";
  errorMessage.value = "";

  const formData = new FormData();
  for (const key in form.value) {
    formData.append(key, form.value[key] ?? "");
  }

  try {
    const res = await fetch(`${BASE_URL}/pages/addtwo.php?section=${section}`, {
      method: "POST",
      body: formData,
      credentials: "include",
    });

    const data = await res.json();

    if (res.ok) {
      successMessage.value = t(data.message_key || "add.Success");

      // ✅ إشعار عبر WebSocket
      send({ type: "add", section });

      // ✅ إشعار محلي fallback
      window.dispatchEvent(new CustomEvent("ws-update", { detail: { section } }));

      // ✅ إعادة تعيين النموذج
      form.value = {
        title: "",
        description: "",
        status: "pending",
        target_section: "",
        image: null,
        excel_file: null,
        pdf_file: null,
      };
    } else {
      throw new Error(t(data.error_key || "add.unknown_error"));
    }
  } catch (err) {
    errorMessage.value = err.message;
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.input {
  width: 100%;
  padding: 0.5rem;
  border: 1px solid #ddd;
  border-radius: 6px;
}

.btn-primary {
  background-color: #1e40af;
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  cursor: pointer;
}
.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>
