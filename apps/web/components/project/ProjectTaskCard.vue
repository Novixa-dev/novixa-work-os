<script setup lang="ts">
import type { ProjectTask } from '~/types/project'

defineProps<{ task: ProjectTask }>()
const emit = defineEmits<{ edit: [task: ProjectTask] }>()

const { t } = useI18n()
const { field, date } = useLocalized()
</script>

<template>
  <div class="surface p-3 space-y-2.5">
    <div class="flex items-center justify-between gap-2">
      <bdi class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ task.code }}</bdi>
      <UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge>
    </div>
    <NuxtLink :to="{ path: '/tasks', query: { code: task.code } }" class="block text-sm font-medium leading-snug text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ field(task, 'title') }}</NuxtLink>
    <p class="flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
      <span class="truncate">{{ task.assignee?.name || t('projects.no_assignee') }}</span>
      <span v-if="task.due_date" class="shrink-0" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-medium' : ''">{{ date(task.due_date) }}<span v-if="task.is_overdue" class="sr-only">, {{ t('projects.filters.overdue') }}</span></span>
    </p>
    <ProjectTaskActions :task="task" @edit="emit('edit', $event)" />
  </div>
</template>
