<template>
  <div class="p-6 max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold mb-4">إضافة سجل جديد - {{ section }}</h1>

    <form
      @submit.prevent="submitForm"
      enctype="multipart/form-data"
      class="space-y-4"
    >
      <div>
        <label class="block mb-1">العنوان</label>
        <input v-model="form.title" type="text" class="input" required />
      </div>

      <div>
        <label class="block mb-1">الوصف</label>
        <textarea v-model="form.description" class="input" rows="4"></textarea>
      </div>

      <!-- فقط يظهر للإدارة -->
      <div v-if="canSelectStatus">
        <label class="block mb-1">الحالة</label>
        <select v-model="form.status" class="input">
          <option value="تحت الدراسة">تحت الدراسة</option>
          <option value="مكتمل">مكتمل</option>
          <option value="مرفوض">مرفوض</option>
        </select>
      </div>

      <!-- الأقسام المستهدفة -->
      <div v-if="canSelectTargetSection">
        <label class="block mb-1">القسم المستهدف</label>
        <select v-model="form.target_section" class="input">
          <option value="">اختر القسم</option>
          <option v-for="role in targetSections" :key="role" :value="role">
            {{ role }}
          </option>
        </select>
      </div>

      <div class="mb-4">
        <label class="block mb-1">الصورة:</label>
        <input
          type="file"
          @change="handleFile($event, 'image')"
          accept="image/*"
        />
      </div>

      <div class="mb-4">
        <label class="block mb-1">ملف Excel:</label>
        <input
          type="file"
          @change="handleFile($event, 'excel_file')"
          accept=".xls,.xlsx"
        />
      </div>

      <div class="mb-4">
        <label class="block mb-1">ملف PDF:</label>
        <input
          type="file"
          @change="handleFile($event, 'pdf_file')"
          accept=".pdf"
        />
      </div>

      <button type="submit" class="btn-primary">إرسال</button>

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

const route = useRoute();
const router = useRouter();
const rawSection = route.params.section;
const section = rawSection.replace(/_admin$/, "");

const { user, checkSession } = useAuth();

const form = ref({
  title: "",
  description: "",
  status: "تحت الدراسة",
  target_section: "",
  image: null,
  excel_file: null,
  pdf_file: null,
});

const successMessage = ref("");
const errorMessage = ref("");
const targetSections = ref([]);

const canSelectStatus = computed(
  () => user.value?.role === "admin" || user.value?.role === `${section}_admin`
);

const canSelectTargetSection = computed(
  () => user.value?.role === "admin" || user.value?.role === `${section}_admin`
);

// رفع الملفات
function handleFile(event, field) {
  const file = event.target.files[0];
  if (file) form.value[field] = file;
}

// التحقق من الجلسة وجلب الأقسام
onMounted(async () => {
  const sessionValid = await checkSession();
  if (!sessionValid) {
    router.push("/auth/login");
    return;
  }

  try {
    const formData = new FormData();
    formData.append("role", user.value?.role || "");

    const res = await fetch(
      "http://localhost/delemar2/backend/pages/gettarget.php",
      {
        method: "POST",
        body: formData,
        credentials: "include",
      }
    );
    const data = await res.json();

    targetSections.value = (data.roles || []).map((role) =>
      role.replace(/_admin$/, "")
    );
  } catch (err) {
    console.error("فشل جلب الأقسام المستهدفة");
  }
});

// إرسال النموذج
async function submitForm() {
  const formData = new FormData();
  for (const key in form.value) {
    formData.append(key, form.value[key] ?? "");
  }

  try {
    const res = await fetch(
      `http://localhost/delemar2/backend/pages/addtwo.php?section=${section}`,
      {
        method: "POST",
        body: formData,
        credentials: "include",
      }
    );

    const data = await res.json();
    if (res.ok) {
      successMessage.value = data.message;
      errorMessage.value = "";

      // إعادة تعيين الحقول بعد النجاح
      form.value.title = "";
      form.value.description = "";
      form.value.status = "تحت الدراسة";
      form.value.target_section = "";
      form.value.image = null;
      form.value.excel_file = null;
      form.value.pdf_file = null;
    } else {
      throw new Error(data.error || "خطأ غير معروف");
    }
  } catch (err) {
    errorMessage.value = err.message;
    successMessage.value = "";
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
}
</style>
