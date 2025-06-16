import { useAuth } from "./useAuth";

export function useDeleteRecord() {
  const { checkPermission } = useAuth();

  const allowedSections = [
    "production", "inventory", "purchases",
    "sales", "accounting", "hr"
  ];

  function sanitizeInput(value) {
    return String(value).replace(/[<>'"`]/g, "");
  }

  async function deleteRecord(section, id) {
    const cleanSection = sanitizeInput(
      typeof section === "object" && section.value ? section.value : section
    );

    const recordId = Number(id);
    if (!allowedSections.includes(cleanSection) || !Number.isInteger(recordId)) {
      return { success: false, message: "بيانات غير صالحة." };
    }

    if (!checkPermission(cleanSection)) {
      return { success: false, message: "ليس لديك صلاحية الحذف." };
    }

    try {
      const res = await fetch("http://localhost/delemar2/backend/pages/delete.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          section: cleanSection,
          id: recordId,
        }),
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        throw new Error(data.message || "فشل في حذف السجل.");
      }

      return { success: true };
    } catch (error) {
      // يمكن إخفاء هذه الرسالة في الإنتاج
      console.error("❌ Delete error:", error);
      return { success: false, message: error.message || "حدث خطأ غير متوقع." };
    }
  }

  return { deleteRecord };
}
