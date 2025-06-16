
<template>
  <div class="create-user-form">
    <h1>إنشاء مستخدم جديد</h1>

    <div v-if="error" class="error-message">{{ error }}</div>
    <div v-if="successMessage" class="success-message">{{ successMessage }}</div>

    <form @submit.prevent="createUser">
      <label>
        اسم المستخدم:
        <input v-model.trim="username" type="text" required />
      </label>

      <label>
        كلمة المرور:
        <input v-model.trim="password" type="password" required />
      </label>

      <label>
        الدور:
        <select v-model="role" required>
          <option value="" disabled>اختر الدور</option>
          <option v-for="r in filteredRoles" :key="r" :value="r">{{ r }}</option>
        </select>
      </label>

      <label v-if="section">
        القسم:
        <input type="text" :value="section" disabled />
      </label>

      <button type="submit" :disabled="loading">
        {{ loading ? "جاري الإرسال..." : "إنشاء المستخدم" }}
      </button>
    </form>
  </div>
</template>
<script setup>
import { ref, watch, computed } from "vue";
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
const loading = ref(false);

// ✅ قائمة الأدوار
const allRoles = [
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

const sections = ["production", "inventory", "purchases", "sales", "accounting", "hr"];

// ✅ السماح فقط لـ admin أو section_admin
watch(user, (newUser) => {
  if (!newUser) return;

  const allowedRoles = allRoles.filter(r => r.endsWith("_admin") || r === "admin");

  if (!allowedRoles.includes(newUser.role)) {
    router.push("/not-authorized");
  }
}, { immediate: true });

// ✅ الأدوار المتاحة حسب الصلاحية
const filteredRoles = computed(() => {
  if (!user.value) return [];

  if (user.value.role === "admin") return allRoles;

  const sectionOnly = user.value.role.replace("_admin", "");
  return [sectionOnly]; // فقط قسمه
});

// ✅ تعبئة القسم تلقائيًا
watch(role, (newRole) => {
  if (!newRole || newRole === "admin") {
    section.value = "";
    return;
  }

  section.value = newRole.endsWith("_admin")
    ? newRole.replace("_admin", "")
    : sections.includes(newRole) ? newRole : "";
});

// ✅ إرسال البيانات مع الحماية
async function createUser() {
  error.value = null;
  successMessage.value = null;

  const trimmedUsername = username.value.trim();
  const trimmedPassword = password.value.trim();

  if (!trimmedUsername || !trimmedPassword || !role.value) {
    error.value = "يرجى تعبئة جميع الحقول المطلوبة.";
    return;
  }

  if (!filteredRoles.value.includes(role.value)) {
    error.value = "دور غير مصرح به.";
    return;
  }

  loading.value = true;
  try {
    const res = await fetch("http://localhost/delemar2/backend/auth/register.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "include",
      body: JSON.stringify({
        username: trimmedUsername,
        password: trimmedPassword,
        role: role.value,
        section: section.value || null,
      }),
    });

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
  } finally {
    loading.value = false;
  }
}
</script>


<style scoped>
.create-user-form {
  max-width: 400px;
  margin: auto;
  padding: 1rem;
  background-color: #f9f9f9;
  border-radius: 10px;
}
h1 {
  font-size: 1.5rem;
  margin-bottom: 1rem;
  text-align: center;
}
label {
  display: block;
  margin-bottom: 1rem;
}
input,
select {
  width: 100%;
  padding: 0.5rem;
  margin-top: 0.25rem;
  border: 1px solid #ccc;
  border-radius: 6px;
}
button {
  width: 100%;
  padding: 0.6rem;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
button:hover {
  background-color: #0056b3;
}
button[disabled] {
  background-color: #999;
  cursor: not-allowed;
}
.error-message {
  color: red;
  margin-bottom: 10px;
  text-align: center;
}
.success-message {
  color: green;
  margin-bottom: 10px;
  text-align: center;
}
</style>
