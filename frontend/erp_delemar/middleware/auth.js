// middleware/auth.js
import { useAuth } from "~/composables/useAuth";

export default defineNuxtRouteMiddleware(async (to) => {
  const { isLoggedIn, checkPermission, checkSession } = useAuth();

  // ✅ تحقق من الجلسة فقط إذا لم يكن المستخدم مسجلاً الدخول
  if (!isLoggedIn.value) {
    const sessionValid = await checkSession();
    if (!sessionValid) {
      return navigateTo("/auth/login");
    }
  }

  // ✅ تحقق من صلاحية الوصول إلى القسم إن كان محددًا
  const requiredSection = to.meta?.section;
  if (requiredSection && !checkPermission(requiredSection)) {
    if (process.dev) {
      console.warn(
        `[🚫 Access Blocked] User not allowed in section: ${requiredSection}`
      );
    }
    return navigateTo("/unauthorized");
  }
});
