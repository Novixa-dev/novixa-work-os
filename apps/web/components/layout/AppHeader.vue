<template>
  <header class="h-16 sticky top-0 z-30 flex items-center justify-between gap-4 px-4 sm:px-6 lg:px-8 bg-white/80 dark:bg-[#070B14]/75 backdrop-blur-xl border-b border-slate-200/80 dark:border-white/[0.06]">
    <!-- Start: Mobile Toggle & Search Button -->
    <div class="flex items-center gap-2 flex-1 max-w-xl">
      <button
        type="button"
        class="icon-btn lg:hidden"
        @click="$emit('toggle-mobile')"
      >
        <span class="sr-only">{{ isRtl ? 'فتح القائمة' : 'Toggle Sidebar' }}</span>
        <Menu class="w-5 h-5" aria-hidden="true" />
      </button>

      <!-- Global Search Command Trigger -->
      <button
        type="button"
        class="group w-full h-10 flex items-center justify-between gap-3 text-[13px] text-slate-500 dark:text-slate-400 bg-slate-100/70 dark:bg-white/[0.04] hover:bg-slate-100 dark:hover:bg-white/[0.06] px-3.5 rounded-xl ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06] hover:ring-slate-300 dark:hover:ring-white/[0.1] transition-all"
        @click="$emit('open-search')"
      >
        <span class="flex items-center gap-2.5 min-w-0">
          <Search class="w-4 h-4 shrink-0 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition-colors" aria-hidden="true" />
          <span class="hidden sm:inline truncate">{{ t('app.search_placeholder') }}</span>
          <span class="sm:hidden">{{ isRtl ? 'بحث...' : 'Search...' }}</span>
        </span>
        <kbd class="hidden sm:inline-flex items-center h-6 px-2 text-[10px] font-mono font-medium text-slate-500 dark:text-slate-400 bg-white dark:bg-white/[0.06] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.08] rounded-md shrink-0" dir="ltr">
          Ctrl K
        </kbd>
      </button>
    </div>

    <!-- End: Quick Actions & Profile -->
    <div class="flex items-center gap-1 sm:gap-1.5">
      <!-- Quick Create Button -->
      <UiButton
        v-if="!isGuest"
        size="sm"
        variant="primary"
        class="hidden sm:inline-flex h-9 me-1.5"
        @click="$emit('open-quick-create')"
      >
        <template #prefix>
          <Plus class="w-4 h-4" aria-hidden="true" />
        </template>
        {{ t('nav.quick_create') }}
      </UiButton>

      <!-- Language Toggle -->
      <button
        type="button"
        class="h-9 px-3 inline-flex items-center gap-1.5 rounded-lg text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-white/[0.06] transition-colors"
        :aria-label="locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية'"
        @click="toggleLocale"
      >
        <Languages class="w-4 h-4 text-slate-400" aria-hidden="true" />
        <span>{{ locale === 'ar' ? 'English' : 'عربي' }}</span>
      </button>

      <!-- Theme Toggle -->
      <button
        type="button"
        class="icon-btn"
        :title="isRtl ? 'تبديل المظهر' : 'Toggle theme'"
        @click="toggleTheme"
      >
        <span class="sr-only">{{ isRtl ? 'تبديل المظهر' : 'Toggle Theme' }}</span>
        <Sun v-if="isDark" class="w-[18px] h-[18px]" aria-hidden="true" />
        <Moon v-else class="w-[18px] h-[18px]" aria-hidden="true" />
      </button>

      <!-- Notifications Bell -->
      <button
        type="button"
        class="icon-btn relative"
        :title="isRtl ? 'الإشعارات' : 'Notifications'"
        @click="$emit('open-notifications')"
      >
        <span class="sr-only">
          {{ isRtl ? 'الإشعارات' : 'Notifications' }}<template v-if="(unreadCount ?? 0) > 0"> ({{ unreadCount }})</template>
        </span>
        <Bell class="w-[18px] h-[18px]" aria-hidden="true" />
        <span
          v-if="(unreadCount ?? 0) > 0"
          class="absolute -top-0.5 -end-0.5 min-w-[18px] h-[18px] px-1 inline-flex items-center justify-center rounded-full bg-rose-500 text-white text-[10px] font-bold leading-none tabular-nums ring-2 ring-white dark:ring-[#070B14]"
          aria-hidden="true"
        >
          {{ (unreadCount ?? 0) > 9 ? '9+' : unreadCount }}
        </span>
      </button>

      <span class="hidden sm:block h-6 w-px bg-slate-200 dark:bg-white/[0.08] mx-1" aria-hidden="true" />

      <!-- Logout Button -->
      <button
        type="button"
        class="icon-btn hover:!text-rose-600 dark:hover:!text-rose-400 hover:!bg-rose-50 dark:hover:!bg-rose-500/10"
        :title="t('nav.logout')"
        @click="logout"
      >
        <span class="sr-only">{{ t('nav.logout') }}</span>
        <LogOut class="w-[18px] h-[18px] rtl:-scale-x-100" aria-hidden="true" />
      </button>
    </div>
  </header>
</template>

<script setup lang="ts">
import { Bell, Languages, LogOut, Menu, Moon, Plus, Search, Sun } from 'lucide-vue-next'
import UiButton from '~/components/ui/UiButton.vue'

defineProps<{
  unreadCount?: number
}>()

defineEmits<{
  (e: 'toggle-mobile'): void
  (e: 'open-search'): void
  (e: 'open-quick-create'): void
  (e: 'open-notifications'): void
}>()

const { locale, setLocale, t, isRtl } = useI18n()
const { isDark, toggleTheme } = useTheme()
const { isGuest, logout } = useAuth()

function toggleLocale() {
  setLocale(locale.value === 'ar' ? 'en' : 'ar')
}
</script>
