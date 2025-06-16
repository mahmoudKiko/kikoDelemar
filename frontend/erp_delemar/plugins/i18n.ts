/* import { createI18n } from 'vue-i18n'

export default defineNuxtPlugin(({ vueApp }) => {
    const i18n = createI18n({
        legacy: false,            // نستخدم API الحديثة
        globalInjection: true,    // تمكننا من استخدام الترجمة في أي مكان بدون استيراد
        locale: 'it',             // اللغة الافتراضية (مثلاً الإيطالية)
        messages: {
            en: {
                test: 'Hello, {name}!'     // رسالة باللغة الإنجليزية مع متغير {name}
            },
            it: {
                test: 'Ciao, {name}!'      // نفس الرسالة بالإيطالية
            }
        }
    })

    vueApp.use(i18n)   // تسجيل الإضافة في تطبيق Vue
})
 */



import { createI18n } from 'vue-i18n'
import en from '~/locales/en.json'
import it from '~/locales/ar.json'

export default defineNuxtPlugin(({ vueApp }) => {
    const i18n = createI18n({
        legacy: false,
        globalInjection: true,
        locale: 'it',
        messages: {
            en,
            it
        }
    })

    vueApp.use(i18n)
})
