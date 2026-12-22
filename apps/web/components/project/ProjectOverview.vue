<script setup lang="ts">
import { AlertTriangle, CheckSquare, Flag, Repeat, UserPlus } from 'lucide-vue-next'
import { activeSprint, daysUntil, isOpenTask, localDate, nextMilestone, summarizeTasks, workloadByAssignee } from '~/utils/project-stats'
import { TASK_STATUSES } from '~/utils/project-options'

const emit = defineEmits<{ open: [tab: string, filter?: string] }>()

const { project, tasks } = useProjectHub()
const { t } = useI18n()
const { field, date } = useLocalized()

const today = localDate()
const summary = computed(() => summarizeTasks(tasks.value))
const workload = computed(() => workloadByAssignee(tasks.value))
const sprint = computed(() => activeSprint(project.value?.sprints))
const sprintSummary = computed(() => summarizeTasks(tasks.value.filter((task) => task.sprint_id === sprint.value?.id)))
const milestone = computed(() => nextMilestone(project.value?.milestones))
const attention = computed(() =>
  tasks.value
    .filter((task) => isOpenTask(task) && task.due_date !== null && daysUntil(task.due_date, today) <= 7)
    .sort((a, b) => (a.due_date ?? '').localeCompare(b.due_date ?? ''))
    .slice(0, 6),
)

const tiles = computed(() => [
  { key: 'open', filter: 'open', icon: CheckSquare, value: summary.value.open, tone: 'text-primary-600 dark:text-primary-400' },
  { key: 'overdue', filter: 'overdue', icon: AlertTriangle, value: summary.value.overdue, tone: summary.value.overdue ? 'text-rose-600 dark:text-rose-400' : 'text-slate-400' },
  { key: 'unassigned', filter: 'unassigned', icon: UserPlus, value: summary.value.unassigned, tone: summary.value.unassigned ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400' },
])

const statusBar: Record<string, string> = {
  backlog: 'bg-slate-300 dark:bg-slate-600',
  todo: 'bg-teal-500',
  in_progress: 'bg-blue-500',
  in_review: 'bg-amber-500',
  done: 'bg-emerald-500',
  cancelled: 'bg-rose-400',
}

/** "in 5 days", "today" or "3 days late". */
function relative(value: string | null): string {
  if (!value) return t('projects.no_date')
  const days = daysUntil(value, today)
  if (days === 0) return t('projects.due_today')
  return days > 0 ? t('projects.days_left', { days }) : t('projects.days_late', { days: -days })
}
</script>

<template>
  <div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <button
        v-for="tile in tiles"
        :key="tile.key"
        type="button"
        class="surface p-4 text-start hover:border-slate-300 dark:hover:border-white/[0.14] focus-visible:ring-4 focus-visible:ring-primary-500/30 focus:outline-none transition-colors"
        @click="emit('open', 'tasks', tile.filter)"
      >
        <span class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
          <component :is="tile.icon" class="w-4 h-4" :class="tile.tone" aria-hidden="true" />{{ t(`projects.overview.${tile.key}`) }}
        </span>
        <span class="block mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ tile.value }}</span>
      </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <UiCard :title="t('projects.overview.active_sprint')">
        <template #action>
          <UiButton variant="ghost" size="sm" @click="emit('open', 'sprints')">{{ t('projects.view_all') }}</UiButton>
        </template>
        <div v-if="sprint" class="space-y-3">
          <div class="flex items-start justify-between gap-3">
            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ field(sprint, 'name') }}</p>
            <UiBadge :variant="sprint.end_date && sprint.end_date < today ? 'danger' : 'info'">{{ relative(sprint.end_date) }}</UiBadge>
          </div>
          <p v-if="field(sprint, 'goal')" class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{{ field(sprint, 'goal') }}</p>
          <ProjectProgressBar :percent="sprintSummary.percent" :label="t('projects.progress')" />
          <p class="text-xs text-slate-500 dark:text-slate-400">{{ t('projects.done_of_total', { done: sprintSummary.done, total: sprintSummary.total }) }}</p>
        </div>
        <p v-else class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><Repeat class="w-4 h-4" aria-hidden="true" />{{ t('projects.overview.no_active_sprint') }}</p>
      </UiCard>

      <UiCard :title="t('projects.overview.next_milestone')">
        <template #action>
          <UiButton variant="ghost" size="sm" @click="emit('open', 'milestones')">{{ t('projects.view_all') }}</UiButton>
        </template>
        <div v-if="milestone" class="flex items-start justify-between gap-3">
          <div>
            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ field(milestone, 'title') }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ date(milestone.due_date) }}</p>
          </div>
          <UiBadge :variant="milestone.due_date && milestone.due_date < today ? 'danger' : 'info'">{{ relative(milestone.due_date) }}</UiBadge>
        </div>
        <p v-else class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><Flag class="w-4 h-4" aria-hidden="true" />{{ t('projects.overview.no_next_milestone') }}</p>
      </UiCard>

      <UiCard :title="t('projects.overview.by_status')">
        <ul v-if="summary.total" class="space-y-3">
          <li v-for="status in TASK_STATUSES" :key="status" class="grid grid-cols-[7rem_1fr_2rem] items-center gap-3 text-xs">
            <span class="text-slate-600 dark:text-slate-300">{{ t(`status.${status}`) }}</span>
            <span class="h-1.5 rounded-full bg-slate-100 dark:bg-white/[0.05] overflow-hidden" aria-hidden="true">
              <span class="block h-full rounded-full" :class="statusBar[status]" :style="{ width: `${(summary.byStatus[status] / summary.total) * 100}%` }" />
            </span>
            <span class="text-end font-semibold tabular-nums text-slate-900 dark:text-white">{{ summary.byStatus[status] }}</span>
          </li>
        </ul>
        <p v-else class="text-sm text-slate-500 dark:text-slate-400">{{ t('projects.no_tasks') }}</p>
        <p v-if="summary.remainingHours" class="mt-4 text-xs text-slate-500 dark:text-slate-400">{{ t('projects.overview.remaining_hours', { hours: summary.remainingHours }) }}</p>
      </UiCard>

      <UiCard :title="t('projects.overview.workload')">
        <ul v-if="workload.length" class="space-y-3">
          <li v-for="person in workload" :key="person.id" class="flex items-center justify-between gap-3 text-sm">
            <span class="truncate text-slate-700 dark:text-slate-200">{{ person.name }}</span>
            <span class="flex items-center gap-1.5 shrink-0">
              <UiBadge v-if="person.overdue" variant="danger">{{ t('projects.overview.overdue_count', { count: person.overdue }) }}</UiBadge>
              <UiBadge variant="neutral">{{ t('projects.overview.open_count', { count: person.open }) }}</UiBadge>
            </span>
          </li>
        </ul>
        <p v-else class="text-sm text-slate-500 dark:text-slate-400">{{ t('projects.overview.no_workload') }}</p>
      </UiCard>
    </div>

    <UiCard :title="t('projects.overview.attention')" :subtitle="t('projects.overview.attention_hint')">
      <ul v-if="attention.length" class="divide-y divide-slate-100 dark:divide-white/[0.05]">
        <li v-for="task in attention" :key="task.id" class="py-2.5 flex items-center justify-between gap-3 text-sm">
          <span class="min-w-0">
            <NuxtLink :to="{ path: '/tasks', query: { code: task.code } }" class="font-medium text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ field(task, 'title') }}</NuxtLink>
            <span class="block text-xs text-slate-500 dark:text-slate-400"><bdi class="font-mono">{{ task.code }}</bdi> · {{ task.assignee?.name || t('projects.no_assignee') }}</span>
          </span>
          <UiBadge :variant="task.is_overdue ? 'danger' : 'warning'">{{ relative(task.due_date) }}</UiBadge>
        </li>
      </ul>
      <p v-else class="text-sm text-slate-500 dark:text-slate-400">{{ t('projects.overview.no_attention') }}</p>
    </UiCard>
  </div>
</template>
