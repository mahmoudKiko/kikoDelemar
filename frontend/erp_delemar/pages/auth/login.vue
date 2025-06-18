<template>
  <form @submit.prevent="submitLogin" class="login-form">
    <h2>{{ $t("login.title") }}</h2>
    <div class="form-group">
      <label for="username">{{ $t("login.username") }}</label>
      <input
        id="username"
        v-model.trim="username"
        type="text"
        required
        autocomplete="username"
        @invalid="(e) => e.target.setCustomValidity($t('login.error.required'))"
        @input="(e) => e.target.setCustomValidity('')"
      />
    </div>

    <div class="form-group">
      <label for="password">{{ $t("login.password") }}</label>
      <div class="password-wrapper">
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
        />
        <button type="button" class="toggle-btn" @click="togglePassword">
          {{ showPassword ? $t("login.hide") : $t("login.show") }}
        </button>
      </div>
    </div>

    <button type="submit" :disabled="loading">
      {{ loading ? $t("login.loading") : $t("login.submit") }}
    </button>

    <p v-if="error" class="error-message">{{ $t(error) }}</p>
  </form>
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
  if (valid) router.push("/dashboard");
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
.login-form {
  max-width: 400px;
  margin: auto;
  padding: 1.5rem;
  border: 1px solid #ddd;
  border-radius: 10px;
  background: #f9f9f9;
}

h2 {
  text-align: center;
  margin-bottom: 1rem;
}

.form-group {
  margin-bottom: 1.2rem;
}

input {
  width: 100%;
  padding: 0.6rem;
  border: 1px solid #ccc;
  border-radius: 6px;
  margin-top: 0.3rem;
  box-sizing: border-box;
}

.password-wrapper {
  position: relative;
}

.toggle-btn {
  position: absolute;
  top: 5px;
  right: 5px;
  background: transparent;
  border: none;
  color: #0077cc;
  cursor: pointer;
  font-size: 0.9rem;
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
