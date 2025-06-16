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

  // حذف سجل واحد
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
      console.error("❌ Delete error:", error);
      return { success: false, message: error.message || "حدث خطأ غير متوقع." };
    }
  }

  // حذف مجموعة سجلات
  async function deleteRecords(section, ids = []) {
    const cleanSection = sanitizeInput(
      typeof section === "object" && section.value ? section.value : section
    );

    if (
      !allowedSections.includes(cleanSection) ||
      !Array.isArray(ids) ||
      ids.length === 0 ||
      !ids.every(id => Number.isInteger(Number(id)))
    ) {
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
          ids: ids.map(id => Number(id)),
        }),
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        throw new Error(data.message || "فشل في حذف السجلات.");
      }

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return { success: false, message: error.message || "حدث خطأ غير متوقع." };
    }
  }

  // حذف كل السجلات مع فلترة
  async function deleteAllRecords(section, filters = {}) {
    const cleanSection = sanitizeInput(
      typeof section === "object" && section.value ? section.value : section
    );

    if (!allowedSections.includes(cleanSection)) {
      return { success: false, message: "بيانات غير صالحة." };
    }

    if (!checkPermission(cleanSection)) {
      return { success: false, message: "ليس لديك صلاحية الحذف." };
    }

    // تأكد من أن الفلاتر تحتوي فقط على المفاتيح المسموح بها
    const allowedFilters = ["status", "time_filter", "search"];
    const cleanFilters = {};
    for (const key of allowedFilters) {
      if (filters[key]) {
        cleanFilters[key] = sanitizeInput(filters[key]);
      }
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
          delete_all: true,
          filters: cleanFilters,
        }),
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        throw new Error(data.message || "فشل في حذف السجلات.");
      }

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return { success: false, message: error.message || "حدث خطأ غير متوقع." };
    }
  }

  return {
    deleteRecord,
    deleteRecords,
    deleteAllRecords,
  };
}
