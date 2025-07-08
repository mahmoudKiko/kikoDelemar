<template>
  <div class="h-full flex items-center justify-center px-4">
    <div
      class="w-full max-w-2xl bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]"
    >
      <div class="text-center">
        <h2 class="text-3xl font-bold text-black mb-1 drop-shadow-md">
          {{ $t("login.title") }}
        </h2>
      </div>

<!--       <h2 class="text-center text-xl font-semibold mb-6"></h2>
 -->
      <form @submit.prevent="submitLogin" class="space-y-5">
        <div class="mb-5">
          <!--           <label for="username" class="text-black text-sm mb-1 block">
            {{ $t("login.username") }}
          </label> -->
          <input
            id="username"
            v-model.trim="username"
            type="text"
            required
            autocomplete="username"
            @invalid="
              (e) => e.target.setCustomValidity($t('login.error.required'))
            "
            @input="(e) => e.target.setCustomValidity('')"
            :placeholder="$t('login.username')"
            class="w-full px-4 py-2 bg-white/10 text-black placeholder-black rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"
          />
        </div>

        <div class="mb-5">
          <!--           <label for="password" class="text-black text-sm mb-1 block">
            {{ $t("login.password") }}
          </label> -->
          <div class="relative">
            <input
              id="password"
              :type="showPassword ? 'text' : 'password'"
              v-model.trim="password"
              required
              autocomplete="current-password"
              @invalid="
                (e) => e.target.setCustomValidity($t('login.error.required'))
              "
              @input="(e) => e.target.setCustomValidity('')"
              :placeholder="$t('login.password')"
class="w-full px-4 py-2 bg-white/10 text-black placeholder-black 
       rounded-lg border border-white/20 
       focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"

            />
            <!--             <button
              type="button"
              class="absolute top-2 right-3 text-blue-600 text-xs font-medium hover:underline"
              @click="togglePassword"
            >
              {{ showPassword ? $t("login.hide") : $t("login.show") }}
            </button> -->

            <button
              type="button"
              class="absolute top-2 text-black hover:text-blue-400 transition-all"
              :class="$i18n.locale === 'ar' ? 'left-3' : 'right-3'"
              @click="togglePassword"
            >
              <svg
                v-if="!showPassword"
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a10.05 10.05 0 012.493-3.947M9.88 9.88A3 3 0 0012 15a3 3 0 002.12-5.12M15 12a3 3 0 01-3 3m0 0a3 3 0 01-3-3m0 0a3 3 0 013-3m0 0a3 3 0 013 3m-9.293-4.707a10.014 10.014 0 0113.414 0M3 3l18 18"
                />
              </svg>
            </button>
          </div>
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r from-[#2563EB] via-[#3B82F6] to-[#60A5FA] hover:from-[#1D4ED8] hover:via-[#2563EB] hover:to-[#3B82F6] disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed"
        >
          {{ loading ? $t("login.loading") : $t("login.submit") }}
        </button>

        <p v-if="error" class="text-red-600 text-sm text-center mt-4">
          {{ $t(error) }}
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { useAuth } from "~/composables/useAuth";

import { useI18n } from "vue-i18n";
const { t } = useI18n();

const username = ref("");
const password = ref("");
const showPassword = ref(false);
const loading = ref(false);

const router = useRouter();
const { login, error, isLoggedIn, checkSession } = useAuth();

// إعادة التوجيه إذا كان المستخدم مسجل دخول مسبقًا
onMounted(async () => {
  const valid = await checkSession();
  if (valid) router.push("/");
});

// تبديل عرض كلمة المرور
const togglePassword = () => {
  showPassword.value = !showPassword.value;
};

// تنفيذ تسجيل الدخول
const submitLogin = async () => {
  loading.value = true;
  const result = await login(username.value, password.value);
  loading.value = false;
};
</script>

<style scoped>
/* التنسيقات تبقى كما هي */

input {
  width: 100%;
  padding: 0.6rem;
  border: 1px solid #e0f2fe;
  border-radius: 6px;
  margin-top: 0.3rem;
  box-sizing: border-box;
}

button[type="submit"] {
  width: 100%;
  padding: 0.7rem;
  background-color: #0077cc;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
}

button[type="submit"] {
  width: 100%;
  padding: 0.7rem;
  background-color: #0077cc;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: bold;
}

button[disabled] {
  background-color: #999;
  cursor: not-allowed;
}

.error-message {
  margin-top: 1rem;
  color: red;
  text-align: center;
}
</style>
