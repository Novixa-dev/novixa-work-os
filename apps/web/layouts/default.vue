<template>
  <div class="min-h-screen bg-[#F6F8FB] dark:bg-[#070B14] flex">
    <!-- Sidebar -->
    <AppSidebar
      :mobile-open="mobileOpen"
      @close-mobile="mobileOpen = false"
    />

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 lg:ps-64">
      <AppHeader
        :unread-count="unreadNotificationsCount"
        @toggle-mobile="mobileOpen = !mobileOpen"
        @open-search="searchOpen = true"
        @open-quick-create="quickCreateOpen = true"
        @open-notifications="notificationsOpen = true"
      />

      <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8 max-w-[1440px] w-full mx-auto">
        <div :key="refreshKey" class="animate-fade-in">
          <slot />
        </div>
      </main>
    </div>

    <!-- Modals & Drawers -->
    <CommandPalette v-model="searchOpen" />
    <NotificationsDrawer v-model="notificationsOpen" @updated="fetchNotificationCount" />
    <QuickCreateModal v-model="quickCreateOpen" @created="handleQuickCreated" />
  </div>
</template>

<script setup lang="ts">
import AppHeader from '~/components/layout/AppHeader.vue'
import AppSidebar from '~/components/layout/AppSidebar.vue'
import CommandPalette from '~/components/layout/CommandPalette.vue'
import NotificationsDrawer from '~/components/layout/NotificationsDrawer.vue'
import QuickCreateModal from '~/components/layout/QuickCreateModal.vue'

const { initLocale } = useI18n()
const { initTheme } = useTheme()
const api = useApi()
const refreshKey = ref(0)
const route = useRoute()
const { t } = useI18n()

// Keep the browser tab / history titles meaningful per page (also read by screen readers).
const titleKeys: Record<string, string> = {
  '/dashboard': 'nav.dashboard',
  '/my-work': 'nav.my_work',
  '/tasks': 'nav.tasks',
  '/projects': 'nav.projects',
  '/team': 'nav.effort',
  '/finance': 'nav.finance',
  '/products': 'nav.products',
  '/crm': 'nav.crm',
  '/knowledge': 'nav.knowledge',
  '/vault': 'nav.vault',
  '/settings': 'nav.settings',
}
watchEffect(() => {
  const key = titleKeys[route.path.replace(/\/$/, '')]
  if (import.meta.client && key) document.title = `${t(key)} | Novixa WorkOS`
})

const mobileOpen = ref(false)
const searchOpen = ref(false)
const quickCreateOpen = ref(false)
const notificationsOpen = ref(false)
const unreadNotificationsCount = ref(0)

onMounted(async () => {
  initLocale()
  initTheme()

  fetchNotificationCount()

  // Global Keyboard Shortcuts (Cmd+K / Ctrl+K, C for create)
  window.addEventListener('keydown', handleGlobalKeydown)
})

onUnmounted(() => {
  if (import.meta.client) {
    window.removeEventListener('keydown', handleGlobalKeydown)
  }
})

function handleGlobalKeydown(e: KeyboardEvent) {
  // If typing in an input or textarea, don't trigger global hotkeys
  const target = e.target as HTMLElement
  if (target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
    return
  }

  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    searchOpen.value = !searchOpen.value
  } else if (e.key === 'c' || e.key === 'C') {
    e.preventDefault()
    quickCreateOpen.value = true
  }
}

async function fetchNotificationCount() {
  try {
    const res = await api.get<{ unread_count: number }>('/notifications', { silent: true })
    unreadNotificationsCount.value = res.unread_count || 0
  } catch (e) {}
}

function handleQuickCreated() {
  // Remount the current page so it refetches its data (no full browser reload).
  refreshKey.value++
  fetchNotificationCount()
}
</script>
