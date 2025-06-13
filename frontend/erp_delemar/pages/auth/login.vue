<template>
  <form @submit.prevent="submitLogin" style="max-width: 400px; margin: auto; padding: 1rem;">
    <h2>تسجيل الدخول</h2>
    <div>
      <label>اسم المستخدم</label>
      <input v-model="username" required />
    </div>
    <div>
      <label>كلمة المرور</label>
      <input type="password" v-model="password" required />
    </div>
    <button type="submit">تسجيل الدخول</button>
    <p v-if="error" style="color:red;">{{ error }}</p>
  </form>
</template>

<script setup>
import { ref } from 'vue'
import { useAuth } from '~/composables/useAuth'

const username = ref('')
const password = ref('')
const { login, error } = useAuth()

const submitLogin = () => {
  login(username.value, password.value)
}
</script>
