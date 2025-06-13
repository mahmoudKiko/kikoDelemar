// middleware/auth.js
import { useAuth } from '~/composables/useAuth'

export default defineNuxtRouteMiddleware(async (to) => {
  const { isLoggedIn, checkPermission, checkSession } = useAuth()

  // استدعاء checkSession للتأكد من حالة الجلسة بعد الريفريش
  await checkSession()

  // إذا لم يكن المستخدم مسجلاً الدخول
  if (!isLoggedIn.value) {
    return navigateTo('/auth/login') // توجيه إلى صفحة تسجيل الدخول
  }

  // التحقق من صلاحية القسم إن وجد
  const requiredSection = to.meta.section
  if (requiredSection && !checkPermission(requiredSection)) {
    return navigateTo('/unauthorized') // توجيه إلى صفحة عدم الصلاحية
  }
})
