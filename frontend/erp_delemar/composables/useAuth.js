import { ref, computed } from "vue";
import { useRouter } from "vue-router";

const user = ref(null);
const error = ref(null);
const BASE_URL = "http://localhost/delemar2/backend";

export function useAuth() {
  const router = useRouter();
  const isLoggedIn = computed(() => !!user.value);

  // 🛡️ دالة تنظيف المدخلات لحماية من XSS
  function sanitizeInput(str) {
    return String(str).replace(/[<>"'`]/g, "");
  }

  // 🧠 إدارة الأخطاء بشكل مركزي
  function handleError(data, defaultMessage) {
    error.value = data?.error || defaultMessage;
    return { success: false, message: error.value };
  }

  // 🔐 تسجيل الدخول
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
        return handleError(data, "حدث خطأ في تسجيل الدخول");
      }

      user.value = data.user;
      router.push("/dashboard");
      return { success: true };
    } catch (err) {
      console.error("Login error:", err);
      error.value = "فشل الاتصال بالخادم.";
      return { success: false, message: error.value };
    }
  }

  // 🔐 تسجيل الخروج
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

  // 🔐 تسجيل مستخدم جديد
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
      if (!res.ok) return handleError(data, "حدث خطأ أثناء إنشاء المستخدم.");

      return { success: true, message: data.message || "تم إنشاء المستخدم بنجاح." };
    } catch (err) {
      console.error("Register error:", err);
      error.value = "فشل الاتصال بالخادم.";
      return { success: false, message: error.value };
    }
  }

  // ✅ التحقق من صلاحية الجلسة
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

  // ✍️ تعيين المستخدم يدويًا
  function setUser(userData) {
    user.value = userData;
  }

  // 🔐 التحقق من الصلاحيات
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
