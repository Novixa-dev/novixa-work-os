<script setup lang="ts">
import { Clock, Trash2 } from 'lucide-vue-next'
import type { TaskDetail } from '~/types/project'
import { localDate } from '~/utils/project-stats'

const props = defineProps<{ task: TaskDetail; act: (change: () => Promise<unknown>) => Promise<boolean> }>()

const api = useApi()
const auth = useAuth()
const { t } = useI18n()
const { date } = useLocalized()

const saving = ref(false)
const form = ref({ hours: '', spent_on: localDate(), note: '' })
const summary = computed(() => t('work.time_summary', { logged: props.task.actual_hours ?? 0, estimated: props.task.estimated_hours ?? 0 }))

async function add() {
  saving.value = true
  const ok = await props.act(() => api.post(`/tasks/${props.task.id}/time`, { ...form.value, hours: Number(form.value.hours), note: form.value.note || null }))
  saving.value = false
  if (ok) form.value = { hours: '', spent_on: localDate(), note: '' }
}
</script>

<template>
  <TaskSection :title="t('work.time')" :icon="Clock" :note="summary">
    <ul v-if="task.time_entries.length" class="mb-3 divide-y divide-slate-100 dark:divide-white/[0.05] text-sm">
      <li v-for="entry in task.time_entries" :key="entry.id" class="flex items-center gap-3 py-2">
        <span class="font-semibold tabular-nums text-slate-900 dark:text-white whitespace-nowrap">{{ t('work.hours_count', { hours: entry.hours }) }}</span>
        <span class="flex-1 min-w-0 truncate text-slate-600 dark:text-slate-300">{{ entry.user.name }}<template v-if="entry.note"> · {{ entry.note }}</template></span>
        <span class="text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ date(entry.spent_on) }}</span>
        <button v-if="entry.user.id === auth.user.value?.id || auth.isAdmin.value" type="button" class="icon-btn-sm hover:!text-rose-600" :aria-label="t('work.delete_time')" @click="act(() => api.delete(`/tasks/${task.id}/time/${entry.id}`))"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
      </li>
    </ul>
    <form class="flex flex-wrap items-center gap-2" @submit.prevent="add">
      <input v-model="form.hours" type="number" min="0.25" max="24" step="0.25" required class="field h-9 px-3 !w-24" :placeholder="t('work.hours')" :aria-label="t('work.hours')" />
      <input v-model="form.spent_on" type="date" :max="localDate()" required class="field h-9 px-3 !w-40" :aria-label="t('work.day')" />
      <input v-model="form.note" type="text" maxlength="255" class="field h-9 px-3 flex-1 min-w-[10rem]" :placeholder="t('work.time_note')" :aria-label="t('work.time_note')" />
      <UiButton type="submit" size="sm" variant="outline" class="!h-9" :loading="saving">{{ t('work.log_time') }}</UiButton>
    </form>
  </TaskSection>
</template>
