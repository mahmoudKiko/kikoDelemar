<template>
  <div class="h-full flex items-center justify-center px-4">
    <div
      class="w-full max-w-2xl bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]"
    >
      <div class="text-center">
        <h2 class="text-3xl font-bold text-black mb-1 drop-shadow-md">
          <h1>{{ $t("create_user.title") }}</h1>
        </h2>
      </div>

      <div class="create-user-form">
        <!--     <h1>{{ $t("create_user.title") }}</h1>
 -->
        <div v-if="error" class="error-message">{{ error }}</div>
        <div v-if="successMessage" class="success-message">
          {{ successMessage }}
        </div>

        <form @submit.prevent="createUser">
          <label>
            <!--         {{ $t("create_user.username") }}:
 -->
            <input
              v-model.trim="username"
              type="text"
              :placeholder="$t('create_user.username')"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            />
          </label>

          <label>
            <!--         {{ $t("create_user.password") }}:
 -->
            <input
              v-model.trim="password"
              type="password"
              :placeholder="$t('create_user.password')"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            />
          </label>

          <label>
<!--             {{ $t("create_user.role") }}:
 -->            <select
              v-model="role"
              class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
            >
              <option value="" disabled   class="!text-black bg-[#E0F2FE]">
                {{ $t("create_user.select_role") }}
              </option>
              <!--  <option v-for="r in filteredRoles" :key="r" :value="r">{{ r }}</option>
-->

              <option v-for="r in filteredRoles" :key="r" :value="r" class="!text-black bg-[#E0F2FE]">
<!--                 {{ $t("create_user.role") }}:
                {{ $t(`roles.${r}`) }} -->


                 {{ role === r ? $t("create_user.role") + ': ' : '' }}
      {{ $t(`roles.${r}`) !== `roles.${r}` ? $t(`roles.${r}`) : r }}
              </option>
            </select>
          </label>

          <label
            v-if="section"
            class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
          >
            {{ $t("create_user.section") }}:

            {{ $t(`roles.${role}`) }}
            <!-- 
            {{
              loading
                ? $t("create_user.submitting")
                : role
                ? $t(`roles.${role}`) !== `roles.${role}`
                  ? $t(`roles.${role}`)
                  : role
                : $t("create_user.submit")
            }} -->
            <!--             <input
              type="text"
              :value="section"
              disabled
              class="w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r from-[#2563EB] via-[#3B82F6] to-[#60A5FA] hover:from-[#1D4ED8] hover:via-[#2563EB] hover:to-[#3B82F6] disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed"
            /> -->
          </label>

          <button
            type="submit"
            :disabled="loading"
            class="cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 shadow-md bg-gradient-to-r from-[#2563EB] via-[#3B82F6] to-[#60A5FA] hover:from-[#1D4ED8] hover:via-[#2563EB] hover:to-[#3B82F6] !text-black  disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed"
          >
            {{
              loading ? $t("create_user.submitting") : $t("create_user.submit")
            }}
          </button>
        </form>
      </div>
    </div>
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
    const res = await fetch(`${BASE_URL}/auth/register.php`, {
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
  border: 1px solid #e0f2fe;
  border-radius: 6px;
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
