<template>
<!--   <div class="p-6 max-w-4xl mx-auto">
 -->



  <div class="flex flex-wrap gap-4">




    <div class=" print-container  flex-1  items-center justify-center px-4 mx-auto rounded space-y-6 p-6  whitespace-pre-wrap break-words overflow-hidden"
>
      <div
        class="w-full  bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl
         dark:border-white/10  p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r
          from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] "
      >









    
    <h1 class="  text-3xl font-bold mb-6 text-center text-gray-800 dark:text-white
">{{ t("board.title") }}</h1>
    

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
        class="  mb-4
        
        
      
        w-full  bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]
        "
      >
<!--         <h3 class="font-bold text-lg">{{ decision.title }}</h3>
        <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ decision.content }}</p>
        <p class="text-xs text-gray-400 mt-2">
          {{ t("headers.created_at") }}: {{ formatDate(decision.created_at) }}
        </p> -->

<!-- العنوان -->
<h3 class="text-xl font-extrabold text-black dark:text-black tracking-wide">
  {{ decision.title }}
</h3>

<!-- المحتوى -->
<p class="text-base leading-relaxed text-black dark:text-black whitespace-pre-wrap">
  {{ decision.content }}
</p>

<!-- التاريخ -->
<p class="text-sm mt-3 italic text-black dark:text-black">
  {{ t("headers.created_at") }}: {{ formatDate(decision.created_at) }}
</p>



        
        <div v-if="decision.can_edit" class="mt-2 flex gap-2">
          <button @click="startEdit(decision)" class="
          
          w-[50%] cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black
          ">
            {{ t("edit") }}
          </button>
<!--           <button @click="deleteDecision(decision.id)"
 -->          
          <button @click="askDelete(decision.id)"

          
          
          class="w-[50%] cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black">
            {{ t("delete") }}
          </button>
        </div>

        <div v-if="editingId === decision.id" class="mt-2
        
        
        
            
      w-full  bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5  
        ">
          <input v-model="editDecision.title" class="
          
          
          
              mb-2 
          
          
          p-2 
          w-full px-4 py-2 bg-[#93C5FD] text-black placeholder-black rounded-lg border
           border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]
          
          "
          
          
          
          />
          <textarea v-model="editDecision.content" class=" mb-2
          
          
          
          p-2 
          w-full px-4 py-2 bg-[#93C5FD] text-black placeholder-black rounded-lg border
           border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]
          
          "></textarea>
          <div class="flex gap-2">
            <button @click="updateDecision(decision.id)" class="
            
            
                 w-[50%] 
             
             
             
             
          cursor-pointer

bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black
            ">
              {{ t("save") }}
            </button>
            <button @click="cancelEdit" class="     
       
                 w-[50%] 
             
             
             
             
          cursor-pointer

bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black
             
             ">
              {{ t("cancel") }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <p v-else class="text-gray-600">{{ t("board.no_decisions") }}</p>

    <!-- إضافة قرار جديد -->
    <div v-if="canAdd" class="mt-6 ">
      <button @click="showAddForm = true" class="mb-4







          w-full cursor-pointer bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90
                bg-[#3B82F6]  !text-black
      ">
        {{ t("board.add_decision") }}
      </button>

      <div v-if="showAddForm" class="  
      
      
      w-full  bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5  
      
      ">
        <input
          v-model="newDecision.title"
          class=" 
              mb-2 
          
          
          p-2 
          w-full px-4 py-2 bg-[#93C5FD] text-black placeholder-black rounded-lg border
           border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]
          "
          :placeholder="t('board.title_placeholder')"
        />
        <textarea
          v-model="newDecision.content"
          class="
              mb-2 
          
          
          p-2 
          w-full px-4 py-2 bg-[#93C5FD] text-black placeholder-black rounded-lg border
           border-white/20 focus:outline-none focus:ring-2 focus:ring-[#3B82F6] focus:border-[#60a5fa]"

          :placeholder="t('board.content_placeholder')"
        ></textarea>
        <div class="flex gap-2">
          <button @click="addDecision" class="
          
          
          
                         w-[50%] 
             
             
             
             
          cursor-pointer

bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black
          ">
            {{ t("save") }}
          </button>
          <button @click="showAddForm = false" class=" w-[50%] 
             
             
             
             
          cursor-pointer

bg-gradient-to-r font-semibold px-4 py-2 rounded-lg shadow hover:opacity-90 hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD] !text-black">
            {{ t("cancel") }}
          </button>
        </div>
      </div>
    </div>
    </div>
    </div>
  </div>












  <!-- 🔴 Modal تأكيد الحذف -->
<transition name="fade">
  <div
    v-if="showDeleteModal"
    class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center"
  >
    <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-xl max-w-sm w-full">
      <h2 class="text-lg font-bold mb-4 text-center text-gray-800 dark:text-white">
        {{ t("delete_confirm") }}
      </h2>
      <div class="flex justify-center  gap-4">
        <button
          @click="showDeleteModal = false"
          class="px-4 py-2 bg-gray-300 dark:bg-gray-700 text-black dark:text-white rounded hover:bg-gray-400 dark:hover:bg-gray-600"
        >
          {{ t("cancel") }}
        </button>
        <button
          @click="confirmDelete"
          class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
        >
          {{ t("delete") }}
        </button>
      </div>
    </div>
  </div>
</transition>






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


const showDeleteModal = ref(false);
const idToDelete = ref(null);

function askDelete(id) {
  idToDelete.value = id;
  showDeleteModal.value = true;
}


async function confirmDelete() {
  try {
    const res = await fetch(BASE_URL, {
      method: "DELETE",
      headers: { "Content-Type": "application/json" },
      credentials: "include",
      body: JSON.stringify({ id: idToDelete.value }),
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
  } finally {
    showDeleteModal.value = false;
    idToDelete.value = null;
  }
}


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

/* async function deleteDecision(id) {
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
} */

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
