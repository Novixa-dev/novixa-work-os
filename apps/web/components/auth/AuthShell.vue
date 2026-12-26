<script setup lang="ts">
import { Globe, Layers, Languages, Moon, ShieldCheck, Sun, Zap } from 'lucide-vue-next'

defineProps<{
  showBrandPanel?: boolean
}>()

const { isRtl, locale, setLocale, initLocale } = useI18n()
const { isDark, toggleTheme, initTheme } = useTheme()

onMounted(() => {
  initLocale()
  initTheme()
})

function toggleLocale() {
  setLocale(locale.value === 'ar' ? 'en' : 'ar')
}

const highlights = computed(() => [
  {
    icon: ShieldCheck,
    title: isRtl.value ? 'أمان مؤسسي متكامل' : 'Enterprise-Grade Security',
    desc: isRtl.value
      ? 'تفعيل مشفّر للحسابات، صلاحيات دقيقة، وسجل تدقيق شامل.'
      : 'Encrypted account activation, granular RBAC, and full audit trails.',
  },
  {
    icon: Zap,
    title: isRtl.value ? 'تحديثات وإشعارات فورية' : 'Real-Time Sync & Alerts',
    desc: isRtl.value
      ? 'تتبع المهام والمشاريع والعملاء بلحظتها دون الحاجة لتحديث الصفحة.'
      : 'Live notifications and seamless in-place updates across your workspace.',
  },
  {
    icon: Layers,
    title: isRtl.value ? 'منظومة عمل موحدة' : 'Unified Operations Hub',
    desc: isRtl.value
      ? 'المشاريع، المهام، CRM، المالية، وخزنة الشركة في مكان واحد.'
      : 'Projects, tasks, CRM, finance, and company vault in one calm interface.',
  },
])
</script>

<template>
  <div class="min-h-screen bg-[#F6F8FB] dark:bg-[#050914] text-slate-900 dark:text-slate-100 flex flex-col relative overflow-hidden">
    <!-- Ambient background accents -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
      <div class="absolute -top-32 -start-32 h-96 w-96 rounded-full bg-blue-600/15 dark:bg-blue-600/20 blur-3xl" />
      <div class="absolute -bottom-32 -end-32 h-96 w-96 rounded-full bg-teal-500/15 dark:bg-teal-500/15 blur-3xl" />
    </div>

    <!-- Top Utility Bar -->
    <header class="relative z-10 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
      <NuxtLink to="/auth/login" class="inline-flex items-center gap-2.5 group focus:outline-none">
        <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-blue-600 to-teal-500 flex items-center justify-center text-white font-extrabold text-base shadow-lg shadow-blue-600/25 group-hover:scale-105 transition-transform">
          N
        </div>
        <div class="leading-tight">
          <span class="block text-sm font-bold tracking-tight text-slate-900 dark:text-white">Novixa WorkOS</span>
          <span class="block text-[10px] font-medium text-slate-500 dark:text-slate-400">Engineered for Growth</span>
        </div>
      </NuxtLink>

      <div class="flex items-center gap-2">
        <button
          type="button"
          class="h-9 px-3 inline-flex items-center gap-1.5 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white/80 dark:bg-white/[0.05] hover:bg-white dark:hover:bg-white/[0.1] border border-slate-200/80 dark:border-white/[0.08] shadow-sm transition-colors"
          :aria-label="locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية'"
          @click="toggleLocale"
        >
          <Languages class="w-4 h-4 text-blue-600 dark:text-blue-400" aria-hidden="true" />
          <span>{{ locale === 'ar' ? 'English' : 'عربي' }}</span>
        </button>

        <button
          type="button"
          class="h-9 w-9 inline-flex items-center justify-center rounded-xl text-slate-700 dark:text-slate-200 bg-white/80 dark:bg-white/[0.05] hover:bg-white dark:hover:bg-white/[0.1] border border-slate-200/80 dark:border-white/[0.08] shadow-sm transition-colors"
          :title="isRtl ? 'تبديل المظهر' : 'Toggle theme'"
          :aria-label="isRtl ? 'تبديل المظهر' : 'Toggle theme'"
          @click="toggleTheme"
        >
          <Sun v-if="isDark" class="w-4 h-4 text-amber-400" aria-hidden="true" />
          <Moon v-else class="w-4 h-4 text-slate-600" aria-hidden="true" />
        </button>
      </div>
    </header>

    <!-- Main Content -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
      <div
        v-if="showBrandPanel"
        class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center"
      >
        <!-- Brand / Value Panel (Desktop) -->
        <section class="hidden lg:flex lg:col-span-6 flex-col justify-between p-8 rounded-3xl bg-slate-900 dark:bg-slate-900/80 border border-slate-800 text-white shadow-2xl relative overflow-hidden">
          <div class="pointer-events-none absolute -top-24 -end-24 h-64 w-64 rounded-full bg-blue-600/25 blur-3xl" aria-hidden="true" />
          <div class="pointer-events-none absolute -bottom-24 -start-24 h-64 w-64 rounded-full bg-teal-500/20 blur-3xl" aria-hidden="true" />

          <div class="relative z-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-blue-500/15 text-blue-300 border border-blue-500/30 mb-6">
              <Globe class="w-3.5 h-3.5" aria-hidden="true" />
              {{ isRtl ? 'مساحة العمل الداخلية — نوڤيكسا' : 'Novixa Internal Operations OS' }}
            </span>

            <h1 class="text-3xl font-bold tracking-tight leading-snug text-white">
              {{ isRtl ? 'أدِر مشاريعك وفريقك وعملاءك بوضوح وهدوء.' : 'Run your projects, team, and clients with clarity.' }}
            </h1>
            <p class="mt-3 text-sm text-slate-300 leading-relaxed">
              {{ isRtl
                ? 'منظومة عمل رقمية مصممة لسرعة الإنجاز، بدعم كامل للغتين العربية والإنجليزية.'
                : 'A calm, high-density B2B productivity workspace built for speed in Arabic and English.' }}
            </p>

            <div class="mt-8 space-y-4">
              <div
                v-for="item in highlights"
                :key="item.title"
                class="flex items-start gap-3.5 p-3.5 rounded-2xl bg-white/[0.04] border border-white/[0.06]"
              >
                <div class="h-9 w-9 rounded-xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center shrink-0 text-teal-400">
                  <component :is="item.icon" class="w-4 h-4" aria-hidden="true" />
                </div>
                <div>
                  <h2 class="text-sm font-semibold text-white">{{ item.title }}</h2>
                  <p class="text-xs text-slate-400 mt-0.5 leading-relaxed">{{ item.desc }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="relative z-10 mt-8 pt-5 border-t border-white/[0.08] flex items-center justify-between text-[11px] text-slate-400">
            <span>Novixa WorkOS</span>
            <span>{{ isRtl ? 'اتصال مشفّر وآمن' : 'Encrypted Session' }}</span>
          </div>
        </section>

        <!-- Auth Card Column -->
        <section class="lg:col-span-6 w-full max-w-md mx-auto">
          <slot />
        </section>
      </div>

      <div v-else class="w-full max-w-md mx-auto">
        <slot />
      </div>
    </main>

    <!-- Subtle Footer -->
    <footer class="relative z-10 py-4 text-center text-[11px] text-slate-400 dark:text-slate-500">
      © {{ new Date().getFullYear() }} Novixa — WorkOS
    </footer>
  </div>
</template>
