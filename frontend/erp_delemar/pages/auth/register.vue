<script setup>
import { ref, watch } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "@/composables/useAuth";

const router = useRouter();
const { user } = useAuth();

const username = ref("");
const password = ref("");
const role = ref("");
const section = ref("");
const error = ref(null);
const successMessage = ref(null);

const roles = [
  "admin",
  "production_admin",
  "inventory_admin",
  "purchases_admin",
  "sales_admin",
  "accounting_admin",
  "hr_admin",
  "production",
  "inventory",
  "purchases",
  "sales",
  "accounting",
  "hr",
  "employee",
];

const sections = [
  "production",
  "inventory",
  "purchases",
  "sales",
  "accounting",
  "hr",
];

// السماح فقط للمسؤول العام (admin)
watch(
  user,
  (newUser) => {
    if (!newUser) return;
    if (newUser.role !== "admin") {
      router.push("/not-authorized");
    }
  },
  { immediate: true }
);

// عند تغير الدور، إذا لم يكن admin,
// يتم تعبئة القسم تلقائيًا بقيمة القسم المطابقة للدور
// وذلك من خلال استخراج الجزء الخاص بالقسم من الدور (مثل: production من production_admin)
watch(role, (newRole) => {
  if (!newRole || newRole === "admin") {
    section.value = "";
    return;
  }

  // استخراج القسم من الدور إذا كان الدور من نوع *_admin
  if (newRole.endsWith("_admin")) {
    section.value = newRole.replace("_admin", "");
  } else if (sections.includes(newRole)) {
    // إذا الدور هو قسم عادي (production, sales,...)
    section.value = newRole;
  } else {
    // إذا الدور لا ينتمي لأقسام معروفة، اترك القسم فارغًا
    section.value = "";
  }
});

async function createUser() {
  error.value = null;
  successMessage.value = null;

  if (!username.value || !password.value || !role.value) {
    error.value = "يرجى تعبئة جميع الحقول المطلوبة.";
    return;
  }

  try {
    const res = await fetch(
      "http://localhost/delemar2/backend/auth/register.php",
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          username: username.value,
          password: password.value,
          role: role.value,
          section: section.value || null,
        }),
      }
    );

    const data = await res.json();

    if (!res.ok) {
      error.value = data.error || "حدث خطأ أثناء إنشاء المستخدم.";
    } else {
      successMessage.value = data.message || "تم إنشاء المستخدم بنجاح.";
      username.value = "";
      password.value = "";
      role.value = "";
      section.value = "";
    }
  } catch (e) {
    error.value = "فشل الاتصال بالخادم.";
  }
}
</script>

<template>
  <div class="create-user-form">
    <h1>إنشاء مستخدم جديد</h1>

    <div v-if="error" class="error-message">{{ error }}</div>
    <div v-if="successMessage" class="success-message">
      {{ successMessage }}
    </div>

    <form @submit.prevent="createUser">
      <label>
        اسم المستخدم:
        <input v-model="username" type="text" required />
      </label>

      <label>
        كلمة المرور:
        <input v-model="password" type="password" required />
      </label>

      <label>
        الدور:
        <select v-model="role" required>
          <option value="" disabled>اختر الدور</option>
          <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
        </select>
      </label>

      <label>
        القسم:
        <select v-model="section" :disabled="role === 'admin'" required>
          <option value="" disabled>اختر القسم</option>
          <option v-for="s in sections" :key="s" :value="s">{{ s }}</option>
        </select>
      </label>

      <button type="submit">إنشاء المستخدم</button>
    </form>
  </div>
</template>

<style scoped>
.error-message {
  color: red;
  margin-bottom: 10px;
}
.success-message {
  color: green;
  margin-bottom: 10px;
}
label {
  display: block;
  margin-bottom: 10px;
}
</style>
