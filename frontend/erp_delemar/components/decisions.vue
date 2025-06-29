<template>
  <div class="p-6 max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-4">{{ t("board.title") }}</h1>

    <!-- إشعار القرار الجديد -->
<!--     <div
      v-if="showPersistentNotification"
      class="mb-4 px-4 py-2 bg-green-600 text-white rounded shadow text-center"
    >
      {{ t("board.new_decision_added") }}
    </div>
 -->
    <!-- عرض القرارات -->
    <div v-if="decisions.length">
      <div
        v-for="decision in decisions"
        :key="decision.id"
        class="border p-4 mb-4 rounded bg-white"
      >
        <h3 class="font-bold text-lg">{{ decision.title }}</h3>
        <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ decision.content }}</p>
        <p class="text-xs text-gray-400 mt-2">
          {{ t("headers.created_at") }}: {{ formatDate(decision.created_at) }}
        </p>

        <div v-if="decision.can_edit" class="mt-2 flex gap-2">
          <button @click="startEdit(decision)" class="text-blue-600 underline">
            {{ t("edit") }}
          </button>
          <button @click="deleteDecision(decision.id)" class="text-red-600 underline">
            {{ t("delete") }}
          </button>
        </div>

        <div v-if="editingId === decision.id" class="mt-2">
          <input v-model="editDecision.title" class="border p-2 w-full mb-2" />
          <textarea v-model="editDecision.content" class="border p-2 w-full mb-2"></textarea>
          <div class="flex gap-2">
            <button @click="updateDecision(decision.id)" class="bg-blue-500 text-white px-3 py-1 rounded">
              {{ t("save") }}
            </button>
            <button @click="cancelEdit" class="bg-gray-300 px-3 py-1 rounded">
              {{ t("cancel") }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <p v-else class="text-gray-600">{{ t("board.no_decisions") }}</p>

    <!-- إضافة قرار جديد -->
    <div v-if="canAdd" class="mt-6">
      <button @click="showAddForm = true" class="mb-4 bg-green-600 text-white px-4 py-2 rounded">
        {{ t("board.add_decision") }}
      </button>

      <div v-if="showAddForm" class="p-4 border rounded bg-gray-50">
        <input
          v-model="newDecision.title"
          class="border p-2 w-full mb-2"
          :placeholder="t('board.title_placeholder')"
        />
        <textarea
          v-model="newDecision.content"
          class="border p-2 w-full mb-2"
          :placeholder="t('board.content_placeholder')"
        ></textarea>
        <div class="flex gap-2">
          <button @click="addDecision" class="bg-blue-600 text-white px-4 py-2 rounded">
            {{ t("save") }}
          </button>
          <button @click="showAddForm = false" class="bg-gray-400 px-4 py-2 rounded">
            {{ t("cancel") }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import { useI18n } from "vue-i18n";
import { useAuth } from "~/composables/useAuth";
import { useWebSocket } from "@/composables/useWebSocket";

const { t, locale } = useI18n();
const { checkSession } = useAuth();
const { send } = useWebSocket();

const config = useRuntimeConfig();
const BASE_URL = `${config.public.baseURL}/pages/board_decisions.php`;

const decisions = ref([]);
const canAdd = ref(false);
const showAddForm = ref(false);
const newDecision = ref({ title: "", content: "" });
const editingId = ref(null);
const editDecision = ref({ title: "", content: "" });
const showPersistentNotification = useState('showGlobalNotification', () => false);

function formatDate(dateStr) {
  return new Intl.DateTimeFormat(locale.value, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  }).format(new Date(dateStr));
}

onMounted(async () => {
  await checkSession();
  loadDecisions();

  window.addEventListener("ws-update", handleWsUpdate);

  if (showPersistentNotification.value) {
    setTimeout(() => {
      showPersistentNotification.value = false;
    }, 8000);
  }
});

onBeforeUnmount(() => {
  window.removeEventListener("ws-update", handleWsUpdate);
});

function handleWsUpdate(e) {
  const { section } = e.detail || {};
  if (section === "board") {
    console.log("📡 تحديث قرارات وارد عبر WebSocket");
    loadDecisions();
    showPersistentNotification.value = true;

    setTimeout(() => {
      showPersistentNotification.value = false;
    }, 8000);
  }
}

async function loadDecisions() {
  try {
    const res = await fetch(BASE_URL, { credentials: "include" });
    const data = await res.json();
    if (data.success) {
      decisions.value = data.data;
      canAdd.value = data.can_add;
    }
  } catch (err) {
    console.error("Load error:", err);
  }
}

async function addDecision() {
  if (!newDecision.value.title || !newDecision.value.content) {
    alert(t("missing_fields"));
    return;
  }

  try {
    const res = await fetch(BASE_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "include",
      body: JSON.stringify(newDecision.value),
    });
    const data = await res.json();
    if (data.success) {
      newDecision.value = { title: "", content: "" };
      showAddForm.value = false;
      showPersistentNotification.value = true;
      loadDecisions();
      send({ type: "update", section: "board" }); // إشعار WebSocket
    } else {
      alert(t(data.error_key || "unknown_error"));
    }
  } catch (err) {
    console.error("Add error:", err);
  }
}

async function deleteDecision(id) {
  if (!confirm(t("delete_confirm"))) return;

  try {
    const res = await fetch(BASE_URL, {
      method: "DELETE",
      headers: { "Content-Type": "application/json" },
      credentials: "include",
      body: JSON.stringify({ id }),
    });
    const data = await res.json();
    if (data.success) {
      loadDecisions();
      send({ type: "update", section: "board" }); // إشعار WebSocket
    } else {
      alert(t(data.error_key || "unknown_error"));
    }
  } catch (err) {
    console.error("Delete error:", err);
  }
}

function startEdit(decision) {
  editingId.value = decision.id;
  editDecision.value = { title: decision.title, content: decision.content };
}

function cancelEdit() {
  editingId.value = null;
}

async function updateDecision(id) {
  if (!editDecision.value.title || !editDecision.value.content) {
    alert(t("missing_fields"));
    return;
  }

  try {
    const res = await fetch(BASE_URL, {
      method: "PUT",
      headers: { "Content-Type": "application/json" },
      credentials: "include",
      body: JSON.stringify({
        id,
        title: editDecision.value.title,
        content: editDecision.value.content,
      }),
    });
    const data = await res.json();
    if (data.success) {
      editingId.value = null;
      loadDecisions();
      send({ type: "update", section: "board" }); // إشعار WebSocket
    } else {
      alert(t(data.error_key || "unknown_error"));
    }
  } catch (err) {
    console.error("Update error:", err);
  }
}
</script>

<style scoped>
textarea {
  min-height: 100px;
}
</style>
