<script setup lang="ts">
import { Check, Copy, ExternalLink, Eye, EyeOff, Pencil, Pin, Trash2 } from 'lucide-vue-next'
import type { ProjectNote } from '~/types/project'

const props = defineProps<{ note: ProjectNote }>()
const emit = defineEmits<{ edit: [note: ProjectNote] }>()

const { api, projectId, run, canManageEntry } = useProjectHub()
const { t } = useI18n()
const { date } = useLocalized()
const { confirm } = useConfirm()
const toast = useToast()

const url = computed(() => `/projects/${projectId}/notes/${props.note.id}`)
const manageable = computed(() => canManageEntry(props.note))

// The password is fetched on request only, and each fetch is written to the audit log.
const password = ref<string | null>(null)
const copied = ref<'username' | 'password' | null>(null)
const typeVariant = { credential: 'success', plan: 'info', dashboard: 'purple', note: 'neutral', custom: 'neutral' } as const

watch(() => props.note, () => (password.value = null))

async function reveal(): Promise<string | null> {
  try {
    return (await api.post<{ password: string | null }>(`${url.value}/reveal`)).password
  } catch {
    return null
  }
}

async function togglePassword() {
  password.value = password.value === null ? await reveal() : null
}

async function copy(which: 'username' | 'password') {
  const text = which === 'username' ? props.note.username : (password.value ?? (await reveal()))
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    copied.value = which
    setTimeout(() => (copied.value = null), 2000)
  } catch {
    toast.error(t('projects.copy_failed'))
  }
}

async function remove() {
  const ok = await confirm({ title: t('projects.delete_card'), message: props.note.title, confirmLabel: t('projects.delete'), danger: true })
  if (ok) await run(() => api.delete(url.value))
}
</script>

<template>
  <article class="surface p-4 flex flex-col">
    <div class="flex items-start justify-between gap-2 mb-2">
      <div class="flex flex-wrap items-center gap-1.5 pt-1">
        <UiBadge :variant="typeVariant[note.type]">{{ t(`projects.note_types.${note.type}`) }}</UiBadge>
        <UiBadge v-if="note.environment" variant="neutral">{{ t(`projects.environments.${note.environment}`) }}</UiBadge>
        <Pin v-if="note.is_pinned && !manageable" class="w-3.5 h-3.5 text-amber-500" :aria-label="t('projects.pinned')" />
      </div>
      <div v-if="manageable" class="flex items-center">
        <button type="button" class="icon-btn-sm" :title="t(note.is_pinned ? 'projects.unpin' : 'projects.pin')" :aria-label="`${t(note.is_pinned ? 'projects.unpin' : 'projects.pin')}: ${note.title}`" :aria-pressed="note.is_pinned" @click="run(() => api.patch(`${url}/pin`))">
          <Pin class="w-4 h-4" :class="note.is_pinned ? 'fill-amber-500 text-amber-500' : ''" aria-hidden="true" />
        </button>
        <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${note.title}`" @click="emit('edit', note)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
        <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${note.title}`" @click="remove"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
      </div>
    </div>

    <h3 class="text-sm font-semibold text-slate-900 dark:text-white mb-2">{{ note.title }}</h3>

    <dl v-if="note.username || note.has_password" class="rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] px-3 py-1.5 mb-3 text-xs">
      <div v-if="note.username" class="flex items-center justify-between gap-2">
        <dt class="text-slate-500 dark:text-slate-400">{{ t('projects.username') }}</dt>
        <dd class="flex items-center gap-1 min-w-0">
          <span class="font-mono truncate text-slate-800 dark:text-slate-200" dir="ltr">{{ note.username }}</span>
          <button type="button" class="icon-btn-sm" :title="t('projects.copy')" :aria-label="`${t('projects.copy')}: ${t('projects.username')}`" @click="copy('username')"><component :is="copied === 'username' ? Check : Copy" class="w-3.5 h-3.5" aria-hidden="true" /></button>
        </dd>
      </div>
      <div v-if="note.has_password" class="flex items-center justify-between gap-2">
        <dt class="text-slate-500 dark:text-slate-400">{{ t('projects.password') }}</dt>
        <dd class="flex items-center min-w-0">
          <span class="font-mono text-slate-800 dark:text-slate-200 break-all" dir="ltr">{{ password ?? '••••••••' }}</span>
          <button type="button" class="icon-btn-sm shrink-0" :title="t(password === null ? 'projects.show' : 'projects.hide')" :aria-label="`${t(password === null ? 'projects.show' : 'projects.hide')}: ${t('projects.password')}`" @click="togglePassword"><component :is="password === null ? Eye : EyeOff" class="w-3.5 h-3.5" aria-hidden="true" /></button>
          <button type="button" class="icon-btn-sm shrink-0" :title="t('projects.copy')" :aria-label="`${t('projects.copy')}: ${t('projects.password')}`" @click="copy('password')"><component :is="copied === 'password' ? Check : Copy" class="w-3.5 h-3.5" aria-hidden="true" /></button>
        </dd>
      </div>
    </dl>
    <span class="sr-only" role="status">{{ copied ? t('projects.copied') : '' }}</span>

    <p v-if="note.content" class="text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line break-words leading-relaxed mb-3 max-h-64 overflow-y-auto">{{ note.content }}</p>
    <a v-if="note.url" :href="note.url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline mb-3">
      <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.open_link') }}
    </a>

    <p class="mt-auto pt-3 border-t border-slate-100 dark:border-white/[0.06] flex justify-between text-xs text-slate-500 dark:text-slate-400">
      <span>{{ note.author?.name }}</span><span>{{ date(note.created_at) }}</span>
    </p>
  </article>
</template>
