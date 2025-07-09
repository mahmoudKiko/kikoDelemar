<template>
  <!--   <div
    class="print-container w-[70%] mx-auto bg-white shadow rounded space-y-6 p-6"
  >-->

  <div class="flex flex-wrap gap-4">


<!--     <div
      class="print-container flex items-center justify-center px-4 mx-auto rounded space-y-6 p-6"
    > -->


    <div

            class=" print-container  flex-1  items-center justify-center px-4 mx-auto rounded space-y-6 p-6"
>
      <div
        class="w-full  bg-[#3B82F6] backdrop-blur-lg border border-white/20 rounded-3xl dark:border-white/10 shadow-xl p-8 space-y-6 dark:bg-white/5 bg-gradient-to-r from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]"
      >
        <div v-if="loading">{{ t("common.loading") }}</div>
        <div v-else-if="error" class="text-red-600">{{ error }}</div>

        <div v-else-if="record" class="space-y-4">
          <!-- ✅ صورة الغلاف -->

          <div
            v-if="record.image_url"
            class="no-print overflow-hidden rounded-lg shadow"
          >
            <a
              :href="getDownloadUrl('images', record.image_url)"
              target="_blank"
              rel="noopener noreferrer"
            >
              <img
                :src="getDownloadUrl('images', record.image_url)"
                alt="Image"
                class="w-full h-64 object-cover cursor-pointer transition-transform hover:scale-105"
              />
            </a>
          </div>

          <!-- ✅ روابط الملفات -->
          <!-- ✅ روابط الملفات -->
          <div
            class="no-print grid grid-cols-2 sm:grid-cols-2 gap-4"
            v-if="record.excel_url || record.pdf_url"
          >
            <!-- Excel -->
            <a
              v-if="record.excel_url"
              :href="getDownloadUrl('excel', record.excel_url)"
              target="_blank"
              class="flex items-center justify-center gap-2 cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300
              
              
              !text-black shadow-md bg-gradient-to-r  disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed
              
              
              
              
        hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]

        
              
              "
            >
              <!--             📊 
 -->
              <DocumentArrowDownIcon class="w-5 h-5" />

              {{ t("file.excel") }}
            </a>

            <!-- PDF -->
            <a
              v-if="record.pdf_url"
              :href="getDownloadUrl('pdf', record.pdf_url)"
              target="_blank"
              class="flex items-center justify-center gap-2 cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r
               disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed
              


                      hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]

              
              "
           
           
           
           
              >
              <!--             📄
 -->
              <DocumentTextIcon class="w-5 h-5" />

              {{ t("file.pdf") }}
            </a>
          </div>

          <!-- ✅ التفاصيل بدون الحقول المستثناة -->
          <div
            v-for="[key, value] in filteredEntries"
            :key="key"
            class="border border-gray-200 rounded-lg p-4 shadow-sm"
          >
            <p class="font-semibold text-gray-600 mb-2">
              {{ t(`headers.${key}`, key) }}
            </p>

            <!-- الحالة -->
            <template v-if="key === 'status'">
              {{ t(`statuses.${value}`, value) }}
            </template>

            <!-- الأقسام -->
            <template v-else-if="key === 'section' || key === 'target_section'">
              {{ t(`sections.${value}`, value) }}
            </template>

            <!-- المستخدمون -->
            <template v-else-if="key === 'created_by'">
              👤 {{ value }}
            </template>
            <template v-else-if="key === 'updated_by'">
              🛠️ {{ value }}
            </template>

            <!-- باقي النصوص -->
            <template v-else>
              {{ sanitize(value) }}
            </template>
          </div>
        </div>

        <!-- ✅ الأزرار -->
        <div class="no-print flex justify-between mt-6 pt-6 border-t gap-4">
          <button
            @click="goBack"
            class="gap-2 flex-1 flex items-center justify-center cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r  disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed
            
            
                                  hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]

            "
          >
            <!-- أيقونة SVG -->
            <!--          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="w-5 h-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M15 19l-7-7 7-7"
            />
          </svg> -->

            <!-- 🔙 -->

            <ArrowLeftIcon class="w-5 h-5" />

            {{ t("common.back") }}
          </button>
          <button
            @click="printPage"
            class="flex-1 flex justify-center items-center gap-2 cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r  disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed
            
            
                                  hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]

            "
          >
            <!--           🖨️ 
 -->
            <PrinterIcon class="w-5 h-5" />

            {{ t("common.print") }}
          </button>
        </div>
        <NuxtLink
          :to="`/edittwo/${section}/${id}`"
          class="gap-2 flex items-center justify-center cursor-pointer w-full py-2 px-4 rounded-xl font-semibold transition-all duration-300 !text-black shadow-md bg-gradient-to-r
         disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed
          
                                hover:from-[#E0F2FE] hover:to-[#E0F2FE] from-[#93C5FD] via-[#E0F2FE] to-[#93C5FD]

          "
        >
          <!--         ✏️
 -->
          <PencilSquareIcon class="w-5 h-5" />

          {{ t("common.edit") }}
        </NuxtLink>
      </div>
    </div>
  </div>
  <!--   </div>
 -->
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute } from "vue-router";
import { useI18n } from "vue-i18n";

import {
  ArrowLeftIcon,
  PencilSquareIcon,
  PrinterIcon,
  DocumentArrowDownIcon,
  DocumentTextIcon,
} from "@heroicons/vue/24/outline";

const route = useRoute();
const { t } = useI18n();

const section = route.params.section;
const id = route.params.id;

const record = ref(null);
const loading = ref(false);
const error = ref("");

const config = useRuntimeConfig();
const BASE_URL = config.public.baseURL;

const getFileName = (path) => path?.split("/").pop() || "";
const getDownloadUrl = (type, value) =>
  `${BASE_URL}/pages/download.php?type=${type}&file=${encodeURIComponent(
    getFileName(value)
  )}`;

const sanitize = (value) => {
  if (typeof value !== "string") return value;
  return value.replace(/</g, "&lt;").replace(/>/g, "&gt;");
};

const goBack = () => history.back();
const printPage = () => window.print();

const excludedKeys = [
  "id",
  "image",
  "image_url",
  "excel_file",
  "excel_url",
  "pdf_file",
  "pdf_url",
];

const filteredEntries = computed(() =>
  Object.entries(record.value || {}).filter(
    ([key]) => !excludedKeys.includes(key)
  )
);

onMounted(async () => {
  loading.value = true;
  try {
    const res = await fetch(
      `${BASE_URL}/pages/get.php?section=${section}&id=${id}`,
      {
        credentials: "include",
        headers: { "Content-Type": "application/json" },
      }
    );
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || "Error fetching data");
    record.value = data.record;
  } catch (err) {
    error.value = err.message || "Failed to load record";
  } finally {
    loading.value = false;
  }
});
</script>

<style>
@media print {
  body {
    background: white !important;
  }

  /* تضييق الصفحة للطباعة */
  .print-container {
    width: 100% !important;
    max-width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    box-shadow: none !important;
  }

  /* إخفاء الأزرار والعناصر غير المرغوبة */
  .no-print {
    display: none !important;
  }

  /* تقليل حجم الصورة للطباعة */
  .print-image img {
    max-height: 200px !important;
    object-fit: contain !important;
  }

  /* تصغير حجم الخط للطباعة */
  body,
  p,
  h1,
  h2,
  h3,
  td,
  th {
    font-size: 12px !important;
  }

  /* تقليل الهوامش بين الأقسام */
  .print-container > * {
    margin-bottom: 8px !important;
  }

  /* إزالة الخلفية المتدرجة إذا كانت موجودة */
  .bg-gradient-to-r {
    background: none !important;
  }
}
</style>
