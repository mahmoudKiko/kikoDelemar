<template>
  <div class="create-user-form">
    <h1>{{ $t("create_user.title") }}</h1>

    <div v-if="error" class="error-message">{{ error }}</div>
    <div v-if="successMessage" class="success-message">
      {{ successMessage }}
    </div>

    <form @submit.prevent="createUser">
      <label>
        {{ $t("create_user.username") }}:
        <input v-model.trim="username" type="text" />
      </label>

      <label>
        {{ $t("create_user.password") }}:
        <input v-model.trim="password" type="password" />
      </label>

      <label>
        {{ $t("create_user.role") }}:
        <select v-model="role">
          <option value="" disabled>{{ $t("create_user.select_role") }}</option>
          <!--  <option v-for="r in filteredRoles" :key="r" :value="r">{{ r }}</option>
-->

          <option v-for="r in filteredRoles" :key="r" :value="r">
            {{ $t(`roles.${r}`) }}
          </option>
        </select>
      </label>

      <label v-if="section">
        {{ $t("create_user.section") }}:
        <input type="text" :value="section" disabled />
      </label>

      <button type="submit" :disabled="loading">
        {{ loading ? $t("create_user.submitting") : $t("create_user.submit") }}
      </button>
    </form>
  </div>
</template>

<script setup>
import { ref, watch, computed } from "vue";
import { useRouter } from "vue-router";
import { useI18n } from "vue-i18n";
import { useAuth } from "@/composables/useAuth";

const { t } = useI18n(); // ✅ الترجمة
const router = useRouter();
const { user } = useAuth();

const username = ref("");
const password = ref("");
const role = ref("");
const section = ref("");
const error = ref(null);
const successMessage = ref(null);
const loading = ref(false);

const config = useRuntimeConfig(); 
const BASE_URL = `${config.public.baseURL}`;

// ✅ جميع الأدوار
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

const sections = [
  "production",
  "inventory",
  "purchases",
  "sales",
  "accounting",
  "hr",
];

watch(
  user,
  (newUser) => {
    if (!newUser) return;

    const allowedRoles = allRoles.filter(
      (r) => r.endsWith("_admin") || r === "admin"
    );
    if (!allowedRoles.includes(newUser.role)) {
      router.push("/not-authorized");
    }
  },
  { immediate: true }
);

// ✅ الأدوار حسب صلاحية المستخدم
const filteredRoles = computed(() => {
  if (!user.value) return [];

  if (user.value.role === "admin") return allRoles;

  const sectionOnly = user.value.role.replace("_admin", "");
  return [sectionOnly];
});

// ✅ تعبئة القسم تلقائياً حسب الدور
watch(role, (newRole) => {
  if (!newRole || newRole === "admin") {
    section.value = "";
    return;
  }

  section.value = newRole.endsWith("_admin")
    ? newRole.replace("_admin", "")
    : sections.includes(newRole)
    ? newRole
    : "";
});

// ✅ دالة إنشاء المستخدم
async function createUser() {
  error.value = null;
  successMessage.value = null;

  const trimmedUsername = username.value.trim();
  const trimmedPassword = password.value.trim();

  if (!trimmedUsername || !trimmedPassword || !role.value) {
    error.value = t("errors.missing_fields");
    return;
  }

  if (!filteredRoles.value.includes(role.value)) {
    error.value = t("errors.unauthorized_role");
    return;
  }

  loading.value = true;
  try {
    const res = await fetch(
      
      `${BASE_URL}/auth/register.php`,
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          username: trimmedUsername,
          password: trimmedPassword,
          role: role.value,
          section: section.value || null,
        }),
      }
    );

    const data = await res.json();

    if (!res.ok) {
      if (data.error_key) {
        error.value = t(`errors.${data.error_key}`);
      } else {
        error.value = t("errors.generic_error");
      }
    } else {
      if (data.message_key) {
        successMessage.value = t(`messages.${data.message_key}`);
      } else {
        successMessage.value = t("messages.success");
      }
      username.value = "";
      password.value = "";
      role.value = "";
      section.value = "";
    }
  } catch (e) {
    error.value = t("errors.network_error");
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
/* نفس التنسيق */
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
