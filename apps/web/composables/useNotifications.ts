export interface NotificationItem {
  id: number
  user_id: number
  type: string
  title_ar: string
  title_en: string | null
  body_ar: string | null
  body_en: string | null
  link: string | null
  is_read: boolean
  read_at: string | null
  created_at: string
}

interface NotificationsResponse {
  unread_count: number
  data: NotificationItem[]
}

const items = ref<NotificationItem[]>([])
const unreadCount = ref(0)
const loading = ref(false)
const initialized = ref(false)

let latestKnownId = 0
let inFlight: Promise<void> | null = null
let pollTimer: ReturnType<typeof setInterval> | null = null
let nudgeTimer: ReturnType<typeof setTimeout> | null = null
let lastFetchedAt = 0
let pollingRefCount = 0

export function useNotifications() {
  const api = useApi()
  const toast = useToast()
  const { isRtl } = useI18n()

  async function fetchNotifications(options: { showLoader?: boolean; notifyNew?: boolean } = {}): Promise<void> {
    if (inFlight) return inFlight

    const showLoader = options.showLoader ?? (!initialized.value)
    const notifyNew = options.notifyNew ?? true

    if (showLoader) loading.value = true

    inFlight = (async () => {
      try {
        const res = await api.get<NotificationsResponse>('/notifications', { silent: true })
        const nextItems = res.data || []
        const nextUnread = res.unread_count || 0

        if (initialized.value && notifyNew && nextItems.length > 0) {
          const freshUnread = nextItems.filter((n) => !n.is_read && n.id > latestKnownId)
          if (freshUnread.length > 0) {
            const newest = freshUnread[0]
            if (newest) {
              const title = isRtl.value ? newest.title_ar : (newest.title_en || newest.title_ar)
              toast.info(title)
            }
            const scopes = new Set<SyncScope>()
            for (const item of freshUnread) {
              for (const scope of scopesForNotificationType(item.type)) {
                scopes.add(scope)
              }
            }
            if (scopes.size > 0) {
              emitSync([...scopes])
            }
          }
        }

        items.value = nextItems
        unreadCount.value = nextUnread

        const maxId = nextItems.reduce((max, item) => (item.id > max ? item.id : max), latestKnownId)
        if (maxId > latestKnownId) latestKnownId = maxId

        initialized.value = true
        lastFetchedAt = Date.now()
      } catch {
        // Silent background fetch: avoid spamming error toasts while offline/polling
      } finally {
        loading.value = false
        inFlight = null
      }
    })()

    return inFlight
  }

  function nudgeRefresh(delayMs = 450) {
    if (!import.meta.client) return
    if (nudgeTimer) clearTimeout(nudgeTimer)
    nudgeTimer = setTimeout(() => {
      void fetchNotifications({ showLoader: false, notifyNew: true })
    }, delayMs)
  }

  async function markAsRead(item: NotificationItem): Promise<void> {
    if (item.is_read) return

    // Optimistic update
    item.is_read = true
    const prevUnread = unreadCount.value
    unreadCount.value = Math.max(0, unreadCount.value - 1)

    try {
      const res = await api.patch<{ unread_count?: number }>(`/notifications/${item.id}/read`, undefined, { silent: true })
      if (typeof res?.unread_count === 'number') {
        unreadCount.value = res.unread_count
      }
    } catch {
      item.is_read = false
      unreadCount.value = prevUnread
    }
  }

  async function markAllRead(): Promise<void> {
    if (unreadCount.value === 0) return

    const prevReadIds = new Set(items.value.filter((i) => !i.is_read).map((i) => i.id))
    const prevUnread = unreadCount.value

    // Optimistic update
    items.value.forEach((i) => { i.is_read = true })
    unreadCount.value = 0

    try {
      await api.post('/notifications/mark-all-read', undefined, { silent: true })
    } catch {
      items.value.forEach((i) => {
        if (prevReadIds.has(i.id)) i.is_read = false
      })
      unreadCount.value = prevUnread
    }
  }

  function handleVisibilityOrFocus() {
    if (!import.meta.client || document.visibilityState !== 'visible') return
    if (Date.now() - lastFetchedAt >= 5_000) {
      void fetchNotifications({ showLoader: false, notifyNew: true })
    }
  }

  function startPolling(intervalMs = 15_000) {
    if (!import.meta.client) return
    pollingRefCount++
    if (pollingRefCount > 1) return

    void fetchNotifications({ showLoader: false, notifyNew: false })

    pollTimer = setInterval(() => {
      if (document.visibilityState === 'visible') {
        void fetchNotifications({ showLoader: false, notifyNew: true })
      }
    }, intervalMs)

    document.addEventListener('visibilitychange', handleVisibilityOrFocus)
    window.addEventListener('focus', handleVisibilityOrFocus)
  }

  function stopPolling() {
    if (!import.meta.client) return
    pollingRefCount = Math.max(0, pollingRefCount - 1)
    if (pollingRefCount > 0) return

    if (pollTimer) {
      clearInterval(pollTimer)
      pollTimer = null
    }
    if (nudgeTimer) {
      clearTimeout(nudgeTimer)
      nudgeTimer = null
    }
    document.removeEventListener('visibilitychange', handleVisibilityOrFocus)
    window.removeEventListener('focus', handleVisibilityOrFocus)
  }

  function reset() {
    items.value = []
    unreadCount.value = 0
    initialized.value = false
    latestKnownId = 0
    lastFetchedAt = 0
  }

  return {
    items,
    unreadCount,
    loading,
    initialized,
    fetchNotifications,
    nudgeRefresh,
    markAsRead,
    markAllRead,
    startPolling,
    stopPolling,
    reset,
  }
}
