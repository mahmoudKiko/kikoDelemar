import { useAuth } from "./useAuth";
import { useI18n } from "vue-i18n";
import { useRuntimeConfig } from "#imports";
import { useWebSocket } from "~/composables/useWebSocket";

export function useDeleteRecord() {
  const { checkPermission } = useAuth();
  const { t } = useI18n();
  const config = useRuntimeConfig();
  const BASE_URL = `${config.public.baseURL}/pages/delete.php`;
  const { send } = useWebSocket();

  const allowedSections = [
    "production",
    "inventory",
    "purchases",
    "sales",
    "accounting",
    "hr",
  ];

  function sanitizeInput(value) {
    return String(value).replace(/[<>'"`]/g, "");
  }

  async function deleteRecord(section, id) {
    const cleanSection =
      typeof section === "object" && section.value
        ? sanitizeInput(section.value)
        : sanitizeInput(section);

    const recordId = Number(id);
    if (
      !allowedSections.includes(cleanSection) ||
      !Number.isInteger(recordId)
    ) {
      return { success: false, message: t("error.invalid_data") };
    }

    if (!checkPermission(cleanSection)) {
      return { success: false, message: t("error.no_delete_permission") };
    }

    try {
      const res = await fetch(BASE_URL, {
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
        throw new Error(t(data.message) || t("error.record_delete_failed"));
      }

      // ✅ إرسال WebSocket للتحديث الفوري
      send({
        type: "delete",
        origin_section: cleanSection,
        target_section: data.target_section || null,
        record: { id: recordId },
      });

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return {
        success: false,
        message: error.message || t("error.unexpected"),
      };
    }
  }

  async function deleteRecords(section, ids = []) {
    const cleanSection =
      typeof section === "object" && section.value
        ? sanitizeInput(section.value)
        : sanitizeInput(section);

    if (
      !allowedSections.includes(cleanSection) ||
      !Array.isArray(ids) ||
      ids.length === 0 ||
      !ids.every((id) => Number.isInteger(Number(id)))
    ) {
      return { success: false, message: t("error.invalid_data") };
    }

    if (!checkPermission(cleanSection)) {
      return { success: false, message: t("error.no_delete_permission") };
    }

    try {
      const res = await fetch(BASE_URL, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          section: cleanSection,
          ids: ids.map((id) => Number(id)),
        }),
      });

      const data = await res.json();

      if (!res.ok || !data.success) {
        throw new Error(t(data.message) || t("error.records_delete_failed"));
      }

      // ✅ إرسال WebSocket لكل سجل
      if (Array.isArray(data.deleted)) {
        for (const r of data.deleted) {
          send({
            type: "delete",
            origin_section: cleanSection,
            target_section: r.target_section || null,
            record: { id: r.id },
          });
        }
      }

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return {
        success: false,
        message: error.message || t("error.unexpected"),
      };
    }
  }

  async function deleteAllRecords(section, filters = {}) {
    const cleanSection =
      typeof section === "object" && section.value
        ? sanitizeInput(section.value)
        : sanitizeInput(section);

    if (!allowedSections.includes(cleanSection)) {
      return { success: false, message: t("error.invalid_data") };
    }

    if (!checkPermission(cleanSection)) {
      return { success: false, message: t("error.no_delete_permission") };
    }

    const allowedFilters = ["status", "time_filter", "search"];
    const cleanFilters = {};
    for (const key of allowedFilters) {
      if (filters[key]) {
        cleanFilters[key] = sanitizeInput(filters[key]);
      }
    }

    try {
      const res = await fetch(BASE_URL, {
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
        throw new Error(t(data.message) || t("error.records_delete_failed"));
      }

      // ✅ إرسال WebSocket لكل سجل
      if (Array.isArray(data.deleted)) {
        for (const r of data.deleted) {
          send({
            type: "delete",
            origin_section: cleanSection,
            target_section: r.target_section || null,
            record: { id: r.id },
          });
        }
      }

      return { success: true };
    } catch (error) {
      console.error("❌ Delete error:", error);
      return {
        success: false,
        message: error.message || t("error.unexpected"),
      };
    }
  }

  return {
    deleteRecord,
    deleteRecords,
    deleteAllRecords,
  };
}
