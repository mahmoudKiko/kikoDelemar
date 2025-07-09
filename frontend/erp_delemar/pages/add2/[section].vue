<template>
  <div class="flex flex-wrap gap-4">
    <div
      class="print-container flex-1 items-center justify-center px-4 mx-auto rounded space-y-6 p-6"
    >
      <div
        class="w-full bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]"
      >
        <h1 class="text-2xl font-bold mb-4">
<!--           {{ t("add.title") }} - {{ section }}
 -->
                   {{ t("add.title") }} : {{ t(`sections.${section}`) }}

        </h1>

        <form
          @submit.prevent="submitForm"
          enctype="multipart/form-data"
          class="space-y-4"
        >
          <!-- Title -->
          <div>
            <input
              v-model="form.title"
              type="text"
              :placeholder="t('add.fields.title')"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border
               border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
              required
              @invalid="
                (e) => e.target.setCustomValidity(t('add.fields.required'))
              "
              @input="(e) => e.target.setCustomValidity('')"
            />
          </div>

          <!-- Description -->
          <div>
            <textarea
              v-model="form.description"
              :placeholder="t('add.fields.description')"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
              required
              @invalid="
                (e) => e.target.setCustomValidity(t('add.fields.required'))
              "
              @input="(e) => e.target.setCustomValidity('')"
            ></textarea>
          </div>

          <!-- Status -->
          <div v-if="canSelectStatus">
            <label class="block mb-1">{{ t("add.fields.status") }}</label>
            <select
              v-model="form.status"
              class="w-full px-4 py-2 bg-white/10 text-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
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

          <!-- Target Section -->
          <div v-if="canSelectTargetSection">
            <label class="block mb-1">{{
              t("add.fields.target_section")
            }}</label>
            <select
              v-model="form.target_section"
              class="w-full px-4 py-2 bg-white/10 text-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            >
              <option value="" class="!text-black bg-[#E0F2FE]">
                {{ t("add.select_section") }}
              </option>
              <option
                v-for="role in targetSections"
                :key="role"
                :value="role"
                class="!text-black bg-[#E0F2FE]"
              >
                {{ t(`sections.${role}`) }}
              </option>
            </select>
          </div>

          <!-- Image Input -->
          <div>
            <label class="block mb-1 font-medium text-sm text-gray-700">{{
              t("add.fields.image")
            }}</label>
            <input
              ref="imageInput"
              type="file"
              @change="handleFile($event, 'image')"
              accept="image/*"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 transition"
            />
            <div v-if="imagePreview" class="mt-4">
              <img
                :src="imagePreview"
                alt="Preview"
                class="max-w-xs rounded-lg shadow-md border"
              />
            </div>
          </div>
          
<label class="block mb-2 font-medium text-sm text-gray-700 dark:text-gray-200 border-b border-gray-300 dark:border-gray-600 pb-1">
</label>




          <!-- Excel Input -->
          <div>
            <label class="block mb-1">{{ t("add.fields.excel") }}</label>
            <input
              ref="excelInput"
              type="file"
              @change="handleFile($event, 'excel_file')"
              accept=".xls,.xlsx"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-green-100 file:text-green-700 hover:file:bg-green-200 transition"
            />
          </div>

          
<label class="block mb-2 font-medium text-sm text-gray-700 dark:text-gray-200 border-b border-gray-300 dark:border-gray-600 pb-1">
</label>




          <!-- PDF Input -->
          <div>
            <label class="block mb-1">{{ t("add.fields.pdf") }}</label>
            <input
              ref="pdfInput"
              type="file"
              @change="handleFile($event, 'pdf_file')"
              accept=".pdf"
              class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-red-100 file:text-red-700 hover:file:bg-red-200 transition"
            />
          </div>

          

          <!-- Submit -->
    <!--       <button type="submit" class="btn-primary" :disabled="loading">
            <span v-if="loading">{{ t("add.sending") }}</span>
            <span v-else>{{ t("add.submit") }}</span>
          </button> -->

          <!-- Submit Centered -->
<div class="flex justify-center ">
  <button type="submit" class="w-[50%] cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black" :disabled="loading">
    <span v-if="loading">{{ t("add.sending") }}</span>
    <span v-else>{{ t("add.submit") }}</span>
  </button>
</div>


   <!--        <button
            @click="visibleCount = response?.records?.length"
            class="
            flex items-center justify-center
            cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black"
          >
            {{ t("common.show_all") }}
          </button> -->

          <!--     <p v-if="successMessage" class="text-green-600 mt-2">{{ successMessage }}</p>
          <p v-if="errorMessage" class="text-red-600 mt-2">{{ errorMessage }}</p>
 -->

          <!-- ✅ Success Toast - في منتصف الشاشة -->
          <transition name="fade">
            <div
              v-if="successMessage"
              class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 flex items-center gap-4 bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-xl shadow-xl text-lg"
            >
              <svg
                class="w-7 h-7 text-green-700"
                fill="currentColor"
                viewBox="0 0 20 20"
              >
                <path
                  fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.707a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414L9 13.414l4.707-4.707z"
                  clip-rule="evenodd"
                />
              </svg>
              <span class="font-medium">{{ successMessage }}</span>
              <button
                @click="successMessage = ''"
                class="ml-auto text-2xl font-bold leading-none"
              >
                &times;
              </button>
            </div>
          </transition>

          <!-- ✅ Error Toast - في منتصف الشاشة -->
          <transition name="fade">
            <div
              v-if="errorMessage"
              class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-50 flex items-center gap-4 bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-xl shadow-xl text-lg"
            >
              <svg
                class="w-7 h-7 text-red-700"
                fill="currentColor"
                viewBox="0 0 20 20"
              >
                <path
                  fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-11a1 1 0 112 0v4a1 1 0 11-2 0V7zm1 8a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"
                  clip-rule="evenodd"
                />
              </svg>
              <span class="font-medium">{{ errorMessage }}</span>
              <button
                @click="errorMessage = ''"
                class="ml-auto text-2xl font-bold leading-none"
              >
                &times;
              </button>
            </div>
          </transition>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";
import { useWebSocket } from "@/composables/useWebSocket";
import { useI18n } from "vue-i18n";

const { t } = useI18n();
const router = useRouter();
const route = useRoute();
const section = route.params.section.replace(/_admin$/, "");
const { user, checkSession } = useAuth();
const { send } = useWebSocket();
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

const imagePreview = ref(null);
const imageInput = ref(null);
const excelInput = ref(null);
const pdfInput = ref(null);
const successMessage = ref("");
const errorMessage = ref("");
const loading = ref(false);
const targetSections = ref([]);

const canSelectStatus = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);
const canSelectTargetSection = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);

// إخفاء الرسائل تلقائيًا بعد 3 ثواني
watch(successMessage, (val) => {
  if (val) {
    setTimeout(() => {
      successMessage.value = "";
    }, 3000);
  }
});

watch(errorMessage, (val) => {
  if (val) {
    setTimeout(() => {
      errorMessage.value = "";
    }, 3000);
  }
});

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

  if (!allowedTypes[field]?.includes(file.type)) {
    alert(t("add.invalid_file_type"));
    event.target.value = "";
    return;
  }

  form.value[field] = file;

  if (field === "image") {
    const reader = new FileReader();
    reader.onload = () => {
      imagePreview.value = reader.result;
    };
    reader.readAsDataURL(file);
  }
}

onMounted(async () => {
  const sessionValid = await checkSession();
  if (!sessionValid) return router.push("/auth/login");

  try {
    const body = new FormData();
    body.append("role", user.value?.role || "");

    const res = await fetch(`${BASE_URL}/pages/gettarget.php`, {
      method: "POST",
      body,
      credentials: "include",
    });

    const data = await res.json();
    targetSections.value = (data.roles || []).map((r) =>
      r.replace(/_admin$/, "")
    );
  } catch {
    console.error(t("add.failed_to_fetch_sections"));
  }
});

async function submitForm() {
  loading.value = true;
  successMessage.value = "";
  errorMessage.value = "";

  const body = new FormData();
  for (const key in form.value) {
    body.append(key, form.value[key] ?? "");
  }

  try {
    const res = await fetch(`${BASE_URL}/pages/addtwo.php?section=${section}`, {
      method: "POST",
      body,
      credentials: "include",
    });

    const data = await res.json();

    if (res.ok) {
      successMessage.value = t(data.message_key || "add.Success");
      send({ type: "add", section });
      window.dispatchEvent(
        new CustomEvent("ws-update", { detail: { section } })
      );

      // ✅ Reset form & previews & file inputs
      form.value = {
        title: "",
        description: "",
        status: "pending",
        target_section: "",
        image: null,
        excel_file: null,
        pdf_file: null,
      };
      imagePreview.value = null;
      imageInput.value.value = "";
      excelInput.value.value = "";
      pdfInput.value.value = "";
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
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.5s;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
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
