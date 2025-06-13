import { useAuth } from "./useAuth";

export function useDeleteRecord() {
  const { checkPermission } = useAuth();

  async function deleteRecord(section, id) {
    // تحقق من الصلاحيات
    if (!checkPermission(section)) {
      return { success: false, message: "ليس لديك صلاحية الحذف." };
    }

    try {
      // تأكد من أن البيانات صحيحة
      const payload = {
        section: typeof section === "object" && section.value ? section.value : section,
        id: Number(id),
      };

      console.log("📤 Sending delete request:", payload);

      const res = await fetch("http://localhost/delemar2/backend/pages/delete.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        throw new Error(data.message || "فشل في حذف السجل.");
      }

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return { success: false, message: error.message || "حدث خطأ غير متوقع." };
    }
  }

  return { deleteRecord };
}
