<script setup lang="ts">
import { CalendarDays, FolderKanban, ListChecks, MessageSquare, Paperclip } from 'lucide-vue-next'
import type { ProjectTask } from '~/types/project'

/** One task on a board. The whole card opens it; the title is the keyboard target. */
const props = defineProps<{ task: ProjectTask; showProject?: boolean; showStatus?: boolean }>()
const emit = defineEmits<{ open: [task: ProjectTask] }>()

const { t } = useI18n()
const { field, date } = useLocalized()

const counts = computed(() => [
  { key: 'subtasks', icon: ListChecks, value: props.task.subtasks_count },
  { key: 'comments', icon: MessageSquare, value: props.task.comments_count },
  { key: 'attachments', icon: Paperclip, value: props.task.attachments_count },
].filter((c) => c.value))
</script>

<template>
  <article
    class="p-3 space-y-2 bg-white dark:bg-[#0F1628] border border-slate-200/80 dark:border-white/[0.06] rounded-xl shadow-soft dark:shadow-none hover:border-slate-300 dark:hover:border-white/[0.14] transition-colors"
    @click="emit('open', task)"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs text-slate-500 dark:text-slate-400 truncate"><bdi class="font-mono">{{ task.code }}</bdi><template v-if="task.type"> · {{ t(`work.types.${task.type}`) }}</template></span>
      <UiBadge v-if="task.priority !== 'medium'" :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge>
    </div>

    <button type="button" class="block w-full text-start text-sm font-semibold leading-snug text-slate-900 dark:text-slate-100 hover:text-primary-600 dark:hover:text-primary-400" @click.stop="emit('open', task)">{{ field(task, 'title') }}</button>

    <p v-if="showProject && task.project" class="flex items-center gap-1 text-xs text-primary-700 dark:text-primary-300">
      <FolderKanban class="w-3.5 h-3.5 shrink-0" aria-hidden="true" /><span class="truncate">{{ field(task.project, 'name') }}</span>
    </p>

    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
      <UiBadge v-if="showStatus" :status="task.status" dot>{{ t(`status.${task.status}`) }}</UiBadge>
      <TaskPoints :points="task.points" :auto="task.estimate_source === 'auto'" />
      <span v-for="c in counts" :key="c.key" class="inline-flex items-center gap-1 tabular-nums" :title="t(`tasks.${c.key}`)">
        <component :is="c.icon" class="w-3.5 h-3.5" aria-hidden="true" /><span class="sr-only">{{ t(`tasks.${c.key}`) }}: </span>{{ c.value }}
      </span>
    </div>

    <div class="pt-2 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
      <span class="inline-flex items-center gap-1.5 min-w-0">
        <UiAvatar v-if="task.assignee" :name="task.assignee.name" />
        <span class="truncate">{{ task.assignee?.name || t('projects.no_assignee') }}</span>
      </span>
      <span v-if="task.due_date" class="inline-flex items-center gap-1 shrink-0" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-semibold' : ''">
        <CalendarDays class="w-3.5 h-3.5" aria-hidden="true" />{{ date(task.due_date) }}<span v-if="task.is_overdue" class="sr-only">, {{ t('projects.filters.overdue') }}</span>
      </span>
    </div>
  </article>
</template>
