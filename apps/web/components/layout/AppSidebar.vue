<template>
  <!-- Mobile backdrop -->
  <Transition
    enter-active-class="transition-opacity duration-200"
    enter-from-class="opacity-0"
    leave-active-class="transition-opacity duration-150"
    leave-to-class="opacity-0"
  >
    <div
      v-if="mobileOpen"
      class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-sm lg:hidden"
      aria-hidden="true"
      @click="$emit('close-mobile')"
    />
  </Transition>

  <aside
    :class="[
      'fixed inset-y-0 start-0 z-40 w-64 bg-[#080D19] border-e border-white/[0.06] text-slate-300 flex flex-col transition-transform duration-200 lg:translate-x-0',
      mobileOpen ? 'translate-x-0' : (isRtl ? 'translate-x-full' : '-translate-x-full'),
    ]"
  >
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-5 border-b border-white/[0.06]">
      <NuxtLink to="/dashboard" class="flex items-center gap-3 group">
        <div class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-primary-500 via-primary-600 to-brand-teal flex items-center justify-center text-white font-bold text-lg shadow-glow">
          N
          <span class="absolute inset-0 rounded-xl ring-1 ring-inset ring-white/20" aria-hidden="true" />
        </div>
        <div class="leading-none">
          <span class="font-bold text-white tracking-wide text-[15px] block">Novixa</span>
          <span class="text-[11px] text-slate-500 font-medium block mt-1 tracking-wider">WorkOS</span>
        </div>
      </NuxtLink>

      <button
        type="button"
        class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/[0.06]"
        @click="$emit('close-mobile')"
      >
        <span class="sr-only">{{ isRtl ? 'إغلاق القائمة' : 'Close sidebar' }}</span>
        <X class="w-5 h-5" />
      </button>
    </div>

    <!-- Navigation Groups -->
    <div class="flex-1 overflow-y-auto px-3 py-5 space-y-7">
      <div v-for="group in visibleGroups" :key="group.key">
        <div class="px-3 mb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
          {{ isRtl ? group.label_ar : group.label_en }}
        </div>
        <nav class="space-y-0.5" :aria-label="isRtl ? group.label_ar : group.label_en">
          <NuxtLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            :aria-current="isActive(item.to) ? 'page' : undefined"
            :class="[
              'relative flex items-center gap-3 px-3 h-10 text-sm font-medium rounded-xl transition-colors duration-150',
              isActive(item.to)
                ? 'ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-primary-500/20 to-primary-500/[0.06] text-white'
                : 'text-slate-400 hover:bg-white/[0.04] hover:text-slate-100',
            ]"
            @click="$emit('close-mobile')"
          >
            <span
              v-if="isActive(item.to)"
              class="absolute inset-y-2 start-0 w-[3px] rounded-full bg-primary-400 shadow-[0_0_12px_rgb(96_165_250/0.8)]"
              aria-hidden="true"
            />
            <component
              :is="item.icon"
              :class="['w-[18px] h-[18px] shrink-0', isActive(item.to) ? 'text-primary-300' : 'text-slate-500']"
              aria-hidden="true"
            />
            <span class="truncate">{{ t(item.label) }}</span>
          </NuxtLink>
        </nav>
      </div>
    </div>

    <!-- User Footnote -->
    <div class="p-3 border-t border-white/[0.06]">
      <div class="flex items-center gap-3 px-2.5 py-2 rounded-xl bg-white/[0.03] ring-1 ring-inset ring-white/[0.05]">
        <div class="relative h-9 w-9 rounded-full bg-gradient-to-br from-primary-500/30 to-brand-teal/30 ring-1 ring-inset ring-white/10 flex items-center justify-center text-xs font-bold text-white shrink-0 uppercase">
          {{ userInitials }}
          <span class="absolute -bottom-0.5 -end-0.5 h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-[#080D19]" aria-hidden="true" />
        </div>
        <div class="min-w-0 flex-1">
          <p class="text-[13px] font-semibold text-white truncate">{{ user?.name || 'User' }}</p>
          <p class="text-[11px] text-slate-500 truncate">{{ t(`roles.${user?.role || 'member'}`) }}</p>
        </div>
      </div>
    </div>
  </aside>
</template>

<script setup lang="ts">
import type { Component } from 'vue'
import {
  BookOpen,
  Boxes,
  ClipboardCheck,
  ChartNoAxesColumn,
  FolderKanban,
  KeyRound,
  LayoutDashboard,
  ListTodo,
  Settings,
  Users,
  Wallet,
  X,
} from 'lucide-vue-next'

defineProps<{
  mobileOpen: boolean
}>()

defineEmits<{
  (e: 'close-mobile'): void
}>()

const route = useRoute()
const { t, isRtl } = useI18n()
const { user, isAdmin, isGuest, isManager } = useAuth()

interface NavItem {
  to: string
  label: string
  icon: Component
  /** Hides the link from people the API would refuse. */
  show?: () => boolean
}

interface NavGroup {
  key: string
  label_ar: string
  label_en: string
  items: NavItem[]
}

const groups: NavGroup[] = [
  {
    key: 'operations',
    label_ar: 'العمليات والتنفيذ',
    label_en: 'Operations',
    items: [
      { to: '/dashboard', label: 'nav.dashboard', icon: LayoutDashboard },
      { to: '/my-work', label: 'nav.my_work', icon: ClipboardCheck },
      { to: '/tasks', label: 'nav.tasks', icon: ListTodo },
      { to: '/projects', label: 'nav.projects', icon: FolderKanban },
      { to: '/team', label: 'nav.effort', icon: ChartNoAxesColumn, show: () => isManager.value },
    ],
  },
  {
    key: 'company',
    label_ar: 'كيانات نوڤيكسا',
    label_en: 'Company Context',
    items: [
      { to: '/products', label: 'nav.products', icon: Boxes },
      { to: '/crm', label: 'nav.crm', icon: Users, show: () => !isGuest.value },
      { to: '/finance', label: 'nav.finance', icon: Wallet, show: () => isAdmin.value },
      { to: '/vault', label: 'nav.vault', icon: KeyRound, show: () => !isGuest.value },
      { to: '/knowledge', label: 'nav.knowledge', icon: BookOpen },
    ],
  },
  {
    key: 'workspace',
    label_ar: 'المنظومة',
    label_en: 'Workspace',
    items: [
      { to: '/settings', label: 'nav.settings', icon: Settings },
    ],
  },
]

const visibleGroups = computed(() =>
  groups.map(g => ({ ...g, items: g.items.filter(i => i.show?.() ?? true) })),
)

function isActive(path: string): boolean {
  if (path === '/dashboard') {
    return route.path === '/dashboard' || route.path === '/'
  }
  return route.path.startsWith(path)
}

const userInitials = computed(() => {
  if (!user.value?.name) return 'N'
  const parts = user.value.name.split(' ')
  return parts.length > 1 ? (parts[0][0] + parts[1][0]) : parts[0].slice(0, 2)
})
</script>
