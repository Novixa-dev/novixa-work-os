<script setup lang="ts">
import { AlertTriangle, CalendarDays, Star } from 'lucide-vue-next'
import type { Project } from '~/types/project'

defineProps<{ project: Project }>()
const { t } = useI18n()
const { field, date } = useLocalized()
</script>

<template>
  <article class="p-3.5 space-y-2.5 bg-white dark:bg-[#0F1628] border border-slate-200/80 dark:border-white/[0.06] rounded-xl shadow-soft dark:shadow-none hover:border-slate-300 dark:hover:border-white/[0.14] transition-colors">
    <div class="flex items-center justify-between gap-2">
      <span class="text-xs text-slate-500 dark:text-slate-400 truncate"><bdi class="font-mono">{{ project.code }}</bdi> · {{ t(`projects.types.${project.type}`) }}</span>
      <Star v-if="project.is_focused" class="w-4 h-4 shrink-0 fill-amber-400 text-amber-500" role="img" :aria-label="t('work.portfolio.focus')" />
    </div>
    <NuxtLink :to="`/projects/${project.id}`" class="block text-sm font-bold leading-snug text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400" draggable="false">{{ field(project, 'name') }}</NuxtLink>
    <p v-if="field(project, 'description')" class="text-xs leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2">{{ field(project, 'description') }}</p>
    <div>
      <div class="flex items-center justify-between text-xs mb-1.5 tabular-nums">
        <span class="text-slate-500 dark:text-slate-400">{{ t('projects.done_of_total', { done: project.completed_tasks_count ?? 0, total: project.tasks_count ?? 0 }) }}</span>
        <span class="font-bold text-slate-900 dark:text-white" dir="ltr">{{ project.progress_percentage }}%</span>
      </div>
      <ProjectProgressBar :percent="project.progress_percentage" :label="t('projects.progress')" />
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
      <span class="inline-flex items-center gap-1.5 min-w-0"><UiAvatar v-if="project.lead" :name="project.lead.name" /><span class="truncate">{{ project.lead?.name || t('projects.no_assignee') }}</span></span>
      <UiBadge v-if="project.overdue_tasks_count" variant="danger"><AlertTriangle class="w-3 h-3 me-1" aria-hidden="true" />{{ t('projects.overview.overdue_count', { count: project.overdue_tasks_count }) }}</UiBadge>
      <span v-else-if="project.due_date" class="inline-flex items-center gap-1"><CalendarDays class="w-3.5 h-3.5" aria-hidden="true" />{{ date(project.due_date) }}</span>
    </div>
  </article>
</template>
