import { ref, computed } from "vue";
import { useRouter } from "vue-router";
import { useI18n } from "vue-i18n";

const user = ref(null);
const error = ref(null);
const BASE_URL = "http://localhost/delemar2/backend";

export function useAuth() {
  const router = useRouter();
  const { t } = useI18n(); // استدعاء الترجمة
  const isLoggedIn = computed(() => !!user.value);

  function sanitizeInput(str) {
    return String(str).replace(/[<>"'`]/g, "");
  }

  // دالة إدارة الأخطاء مع الترجمة
  function handleError(data, defaultKey) {
    // data.error يفترض أنها مفتاح مثل 'login_failed' أو 'server_error'
    // defaultKey هو مفتاح الترجمة الافتراضي لو data.error غير موجود
    const errorKey = data?.error || defaultKey;
    error.value = t(errorKey);
    return { success: false, message: error.value };
  }

  async function login(username, password) {
    error.value = null;

    const sanitizedUsername = sanitizeInput(username);
    const sanitizedPassword = sanitizeInput(password);

    try {
      const res = await fetch(`${BASE_URL}/auth/login.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          username: sanitizedUsername,
          password: sanitizedPassword,
        }),
      });

      const data = await res.json();
      if (!res.ok) {
        user.value = null;
        // هنا نمرر مفتاح الترجمة الافتراضي بدل النص الثابت
        return handleError({ error: data.error_key }, "login.error.default");

      }

      user.value = data.user;
      router.push("/dashboard");
      return { success: true };
    } catch (err) {
      console.error("Login error:", err);
      error.value = t("server_connection_failed");
      return { success: false, message: error.value };
    }
  }

  async function logout() {
    if (!user.value) return;

    try {
      await fetch(`${BASE_URL}/auth/logout.php`, {
        method: "POST",
        credentials: "include",
      });

      user.value = null;
      router.push("/auth/login");
    } catch (err) {
      console.error("فشل تسجيل الخروج:", err);
    }
  }

  async function register({ username, password, role, section }) {
    error.value = null;

    const sanitizedUsername = sanitizeInput(username);
    const sanitizedPassword = sanitizeInput(password);

    try {
      const res = await fetch(`${BASE_URL}/auth/register.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          username: sanitizedUsername,
          password: sanitizedPassword,
          role,
          section,
        }),
      });

      const data = await res.json();
      if (!res.ok) return handleError(data, "register_failed");

      return { success: true, message: data.message || t("register_success") };
    } catch (err) {
      console.error("Register error:", err);
      error.value = t("server_connection_failed");
      return { success: false, message: error.value };
    }
  }

  async function checkSession() {
    try {
      const res = await fetch(`${BASE_URL}/auth/check_session.php`, {
        credentials: "include",
      });

      const data = await res.json();
      if (res.ok && data.loggedIn) {
        user.value = data.user;
        return true;
      }

      user.value = null;
      return false;
    } catch (err) {
      console.error("فشل التحقق من الجلسة:", err);
      user.value = null;
      return false;
    }
  }

  function setUser(userData) {
    user.value = userData;
  }

  function checkPermission(section) {
    if (!user.value) return false;
    const { role, section: userSection } = user.value;

    return (
      role === "admin" ||
      role === `${section}_admin` ||
      (role === "employee" && userSection === section) ||
      role === section
    );
  }

  return {
    user,
    error,
    isLoggedIn,
    login,
    logout,
    register,
    checkSession,
    setUser,
    checkPermission,
  };
}
