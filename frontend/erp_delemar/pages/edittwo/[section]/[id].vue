
<template>
  <div class="p-4 max-w-2xl mx-auto space-y-4">
    <h1 class="text-xl font-bold">تعديل سجل - {{ section }} #{{ id }}</h1>

    <div v-if="error" class="text-red-600">{{ error }}</div>
    <div v-if="success" class="text-green-600">{{ success }}</div>
    <div v-if="loading" class="text-gray-500">جاري التحميل...</div>

    <form @submit.prevent="submitForm" v-if="!loading && !error" class="space-y-4">
      <div>
        <label class="block mb-1">العنوان:</label>
        <input v-model="form.title" required class="w-full border p-2 rounded" />
      </div>

      <div>
        <label class="block mb-1">الوصف:</label>
        <textarea v-model="form.description" required class="w-full border p-2 rounded"></textarea>
      </div>

      <div v-if="canSelectStatus">
        <label class="block mb-1">الحالة:</label>
        <select v-model="form.status" class="w-full border p-2 rounded">
          <option value="تحت الدراسة">تحت الدراسة</option>
          <option value="مكتمل">مكتمل</option>
          <option value="مرفوض">مرفوض</option>
        </select>
      </div>

      <div>
        <label class="block mb-1">التعليق:</label>
        <textarea v-model="form.comment" class="w-full border p-2 rounded"></textarea>
      </div>

      <div v-if="canSelectTargetSection">
        <label class="block mb-1">القسم المستهدف:</label>
        <select v-model="form.target_section" class="w-full border p-2 rounded">
          <option value="">اختر القسم</option>
          <option v-for="role in targetSections" :key="role" :value="role">
            {{ role }}
          </option>
        </select>
      </div>

      <div>
        <label class="block mb-1">الصورة الحالية:</label>
        <div v-if="form.imageUrl">
          <img
            :src="getSecureUrl('images', form.imageUrl)"
            alt="صورة"
            class="max-w-[200px] mb-2"
          />
        </div>
        <input type="file" @change="(e) => handleFileChange(e, 'image')" accept="image/*" />
      </div>

      <div>
        <label class="block mb-1">ملف Excel:</label>
        <div v-if="form.excelUrl">
          <a :href="getSecureUrl('excel', form.excelUrl)" target="_blank" class="text-blue-600">عرض الملف</a>
        </div>
        <input type="file" @change="(e) => handleFileChange(e, 'excel_file')" accept=".xls,.xlsx" />
      </div>

      <div>
        <label class="block mb-1">ملف PDF:</label>
        <div v-if="form.pdfUrl">
          <a :href="getSecureUrl('pdf', form.pdfUrl)" target="_blank" class="text-blue-600">عرض الملف</a>
        </div>
        <input type="file" @change="(e) => handleFileChange(e, 'pdf_file')" accept="application/pdf" />
      </div>

      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">حفظ التغييرات</button>
    </form>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute } from "vue-router";
import { useAuth } from "~/composables/useAuth";

const route = useRoute();
const { user, checkPermission, checkSession } = useAuth();

const section = route.params.section;
const id = route.params.id;

const loading = ref(false);
const error = ref("");
const success = ref("");

const targetSections = ref([]);

const canSelectStatus = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);
const canSelectTargetSection = computed(() =>
  ["admin", `${section}_admin`].includes(user.value?.role)
);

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

function getFilename(path) {
  if (!path) return "";
  return path.split("/").pop();
}

function getSecureUrl(type, path) {
  const file = getFilename(path);
  return file ? `http://localhost/delemar2/backend/pages/download.php?type=${type}&file=${file}` : "";
}

onMounted(async () => {
  await checkSession();

  if (!checkPermission(section)) {
    error.value = "⚠️ لا تملك صلاحية الوصول إلى هذا القسم.";
    return;
  }

  loading.value = true;

  try {
    const roleForm = new FormData();
    roleForm.append("role", user.value?.role || "");

    const res = await fetch("http://localhost/delemar2/backend/pages/gettarget.php", {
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
    const res = await fetch(`http://localhost/delemar2/backend/pages/editt.php?section=${section}&id=${id}`, {
      method: "GET",
      credentials: "include",
    });

    const data = await res.json();
    if (!res.ok) {
      error.value = data.error || "❌ حدث خطأ أثناء جلب البيانات.";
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
    error.value = "❌ فشل الاتصال بالخادم.";
  } finally {
    loading.value = false;
  }
});

function handleFileChange(e, field) {
  const file = e.target.files[0];
  if (!file) return;
  form.value[field] = file;
}

async function submitForm() {
  error.value = "";
  success.value = "";
  loading.value = true;

  try {
    const formData = new FormData();
    formData.append("title", form.value.title.trim());
    formData.append("description", form.value.description.trim());

    if (canSelectStatus.value) {
      formData.append("status", form.value.status);
    }

    formData.append("comment", form.value.comment.trim());

    if (canSelectTargetSection.value) {
      formData.append("target_section", form.value.target_section);
    }

    if (form.value.image instanceof File)
      formData.append("image", form.value.image);

    if (form.value.excel_file instanceof File)
      formData.append("excel_file", form.value.excel_file);

    if (form.value.pdf_file instanceof File)
      formData.append("pdf_file", form.value.pdf_file);

    const res = await fetch(
      `http://localhost/delemar2/backend/pages/editt.php?section=${section}&id=${id}`,
      {
        method: "POST",
        credentials: "include",
        body: formData,
      }
    );

    const data = await res.json();
    if (!res.ok) {
      error.value = data.error || "❌ فشل في تحديث السجل.";
    } else {
      success.value = data.message || "✅ تم التحديث بنجاح.";
    }
  } catch (e) {
    error.value = "❌ فشل الاتصال بالخادم.";
  } finally {
    loading.value = false;
  }
}
</script>
