export type SyncScope =
  | 'all'
  | 'dashboard'
  | 'tasks'
  | 'projects'
  | 'clients'
  | 'vault'
  | 'knowledge'
  | 'products'
  | 'team'
  | 'finance'

type SyncListener = (scope: SyncScope) => void

const listeners = new Set<SyncListener>()

/** Broadcast a lightweight reactive sync event so mounted views refresh in-place without remounting. */
export function emitSync(scopes: SyncScope | SyncScope[]) {
  const list = Array.isArray(scopes) ? scopes : [scopes]
  for (const scope of list) {
    for (const listener of listeners) {
      listener(scope)
    }
  }
}

/** Infer which UI scopes should refresh when an API mutation or notification occurs. */
export function scopesForEndpoint(endpoint: string): SyncScope[] {
  const path = endpoint.split('?')[0] ?? ''
  if (path.includes('/tasks')) return ['tasks', 'projects', 'dashboard']
  if (path.includes('/projects')) return ['projects', 'dashboard', 'finance']
  if (path.includes('/clients') || path.includes('/opportunities')) return ['clients', 'dashboard']
  if (path.includes('/company-accounts')) return ['vault']
  if (path.includes('/knowledge')) return ['knowledge']
  if (path.includes('/products')) return ['products']
  if (path.includes('/users')) return ['team']
  if (path.includes('/finance') || path.includes('/transactions')) return ['finance', 'projects', 'dashboard']
  return []
}

export function scopesForNotificationType(type: string): SyncScope[] {
  if (type.startsWith('task.') || type === 'comment.added') return ['tasks', 'projects', 'dashboard']
  if (type.startsWith('project.') || type.startsWith('sprint.')) return ['projects', 'dashboard']
  if (type.startsWith('deal.') || type.startsWith('client.')) return ['clients', 'dashboard']
  if (type.startsWith('vault.')) return ['vault']
  if (type.startsWith('finance.')) return ['finance', 'projects', 'dashboard']
  return ['dashboard']
}

interface LiveSyncOptions {
  /** Minimum gap between visibility-triggered refreshes (ms). Default: 15s. */
  focusCooldownMs?: number
  /** Optional silent background poll interval while tab is visible (ms). */
  pollMs?: number
}

/**
 * Subscribe a page/component to live in-place updates:
 * - Refreshes when matching `emitSync` events fire (e.g. Quick Create, incoming notification, drawer change).
 * - Refreshes silently when the user returns to the browser tab after `focusCooldownMs`.
 * - Optionally polls silently on `pollMs` while visible.
 */
export function useLiveSync(
  scopes: SyncScope | SyncScope[],
  refresh: () => void | Promise<void>,
  options: LiveSyncOptions = {},
) {
  const wanted = new Set<SyncScope>(Array.isArray(scopes) ? scopes : [scopes])
  const focusCooldownMs = options.focusCooldownMs ?? 15_000
  let lastRun = Date.now()
  let pendingTimer: ReturnType<typeof setTimeout> | undefined
  let pollTimer: ReturnType<typeof setInterval> | undefined

  function trigger(debounced = true) {
    if (debounced) {
      clearTimeout(pendingTimer)
      pendingTimer = setTimeout(() => {
        lastRun = Date.now()
        void refresh()
      }, 180)
      return
    }
    lastRun = Date.now()
    void refresh()
  }

  const listener: SyncListener = (scope) => {
    if (scope === 'all' || wanted.has(scope)) {
      trigger(true)
    }
  }

  function handleVisibility() {
    if (document.visibilityState !== 'visible') return
    if (Date.now() - lastRun >= focusCooldownMs) {
      trigger(false)
    }
  }

  onMounted(() => {
    listeners.add(listener)
    if (import.meta.client) {
      document.addEventListener('visibilitychange', handleVisibility)
      if (options.pollMs && options.pollMs >= 10_000) {
        pollTimer = setInterval(() => {
          if (document.visibilityState === 'visible') {
            trigger(false)
          }
        }, options.pollMs)
      }
    }
  })

  onUnmounted(() => {
    listeners.delete(listener)
    clearTimeout(pendingTimer)
    if (pollTimer) clearInterval(pollTimer)
    if (import.meta.client) {
      document.removeEventListener('visibilitychange', handleVisibility)
    }
  })
}
