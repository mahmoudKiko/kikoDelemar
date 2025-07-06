<template>
  <div
    class="h-full flex items-center justify-center bg-gradient-to-br from-[#1e293b] via-[#0f172a] to-[#1e293b] dark:from-[#0f172a] dark:via-[#1e1e1e] dark:to-[#0f172a] px-4"
  >
    <div
      class="w-full max-w-md bg-white/10 dark:bg-white/5 backdrop-blur-lg border border-white/20 dark:border-white/10 rounded-3xl shadow-xl p-8 space-y-6"
    >
      <div class="text-center">
        <h2 class="text-3xl font-bold text-white mb-1">مرحباً بعودتك</h2>
        <p class="text-sm text-gray-300">الرجاء تسجيل الدخول للمتابعة</p>
      </div>

      <form @submit.prevent="submitLogin" class="space-y-5">
        <div>
          <label class="text-white text-sm mb-1 block" for="email">البريد الإلكتروني</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            placeholder="you@example.com"
            class="w-full px-4 py-2 bg-white/10 text-white placeholder-gray-300 rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-blue-400"
            required
          />
        </div>

        <div>
          <label class="text-white text-sm mb-1 block" for="password">كلمة المرور</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            placeholder="••••••••"
            class="w-full px-4 py-2 bg-white/10 text-white placeholder-gray-300 rounded-lg border border-white/20 focus:outline-none focus:ring-2 focus:ring-blue-400"
            required
          />
        </div>

        <button
          type="submit"
          class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition duration-200"
        >
          تسجيل الدخول
        </button>

        <div class="text-center text-sm text-gray-300">
          نسيت كلمة المرور؟
          <a href="/forgot-password" class="text-blue-400 hover:underline">استرجاع</a>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
const form = reactive({
  email: '',
  password: '',
})

function submitLogin() {
  console.log('تسجيل الدخول', form)
}
</script>
