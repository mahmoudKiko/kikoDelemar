import { ref, computed } from "vue";
import { useRouter } from "vue-router";

const user = ref(null);
const error = ref(null);

export function useAuth() {
  const router = useRouter();

  // حالة تسجيل الدخول
  const isLoggedIn = computed(() => !!user.value);

  // تسجيل الدخول
  async function login(username, password) {
    error.value = null;
    try {
      const res = await fetch("http://localhost/delemar2/backend/auth/login.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username, password }),
        credentials: "include",
      });

      const data = await res.json();

      if (!res.ok) {
        error.value = data.error || "حدث خطأ في تسجيل الدخول";
        user.value = null;
        return false;
      } else {
        user.value = data.user;
        router.push("/dashboard");
        return true;
      }
    } catch (e) {
      error.value = "فشل الاتصال بالخادم.";
      user.value = null;
      return false;
    }
  }

  // تسجيل الخروج
  async function logout() {
    try {
      const res = await fetch("http://localhost/delemar2/backend/auth/logout.php", {
        method: "POST",
        credentials: "include",
      });

      const data = await res.json();
      console.log(data.message);

      user.value = null;
      router.push("/auth/login");
    } catch (e) {
      console.error("فشل تسجيل الخروج:", e);
    }
  }

  // تسجيل مستخدم جديد
  async function register({ username, password, role, section }) {
    error.value = null;

    try {
      const res = await fetch("http://localhost/delemar2/backend/auth/register.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ username, password, role, section }),
      });

      const data = await res.json();

      if (!res.ok) {
        error.value = data.error || "حدث خطأ أثناء إنشاء المستخدم.";
        return { success: false, message: error.value };
      } else {
        return { success: true, message: data.message || "تم إنشاء المستخدم بنجاح." };
      }
    } catch (e) {
      error.value = "فشل الاتصال بالخادم.";
      return { success: false, message: error.value };
    }
  }

  // استعادة الجلسة بعد التحديث (الريفريش)
  async function checkSession() {
    try {
      const res = await fetch("http://localhost/delemar2/backend/auth/check_session.php", {
        credentials: "include",
      });

      const data = await res.json();

      if (res.ok && data.loggedIn) {
        user.value = data.user;
        return true;   // ✅ تم تسجيل الدخول
      } else {
        user.value = null;
        return false;  // ❌ لم يتم تسجيل الدخول
      }
    } catch (e) {
      console.error("فشل التحقق من الجلسة", e);
      user.value = null;
      return false;    // ❌ خطأ في التحقق
    }
  }

  // تعيين المستخدم يدوياً (اختياري)
  function setUser(userData) {
    user.value = userData;
  }

  // التحقق من صلاحية القسم
  function checkPermission(section) {
    if (!user.value) return false;
    const role = user.value.role;

    if (role === "admin") return true;
    if (role === `${section}_admin`) return true;
    if (role === "employee" && user.value.section === section) return true;
    if (role === section) return true;

    return false;
  }

  return {
    user,
    error,
    isLoggedIn,
    login,
    logout,
    register,
    setUser,
    checkPermission,
    checkSession,
  };
}
