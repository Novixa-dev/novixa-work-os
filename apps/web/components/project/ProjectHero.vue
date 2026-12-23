<script setup lang="ts">
import { Archive, Boxes, Building2, Calendar, Pencil, RotateCcw, Star } from 'lucide-vue-next'
import { localDate, projectHealth, summarizeTasks } from '~/utils/project-stats'

const emit = defineEmits<{ edit: [] }>()

const { project, tasks, canUpdate, run, api, projectId } = useProjectHub()
const { t, isRtl } = useI18n()
const { field, date } = useLocalized()
const { confirm } = useConfirm()

const summary = computed(() => summarizeTasks(tasks.value))
const health = computed(() => (project.value ? projectHealth(project.value, tasks.value, localDate()) : null))
const healthVariant = { on_track: 'success', at_risk: 'warning', late: 'danger' } as const
const archived = computed(() => project.value?.status === 'archived')

async function toggleArchive() {
  const key = archived.value ? 'restore' : 'archive'
  const ok = await confirm({
    title: t(`projects.${key}_confirm`),
    message: field(project.value, 'name'),
    confirmLabel: t(`projects.${key}`),
    danger: !archived.value,
  })
  if (ok) await run(() => api.patch(`/projects/${projectId}/archive`))
}
</script>

<template>
  <section v-if="project" class="surface p-5 sm:p-6">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
      <div class="space-y-3 flex-1 min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center h-6 px-2 rounded-md text-xs font-mono font-semibold bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" dir="ltr">{{ project.code }}</span>
          <UiBadge :status="project.status" dot>{{ t(`status.${project.status}`) }}</UiBadge>
          <UiBadge v-if="project.is_focused" variant="warning"><Star class="w-3 h-3 me-1 fill-current" aria-hidden="true" />{{ t('work.portfolio.focus') }}</UiBadge>
          <UiBadge :priority="project.priority">{{ t(`priority.${project.priority}`) }}</UiBadge>
          <UiBadge variant="neutral">{{ t(`projects.types.${project.type}`) }}</UiBadge>
          <UiBadge v-if="health" :variant="healthVariant[health]">{{ t(`projects.health.${health}`) }}</UiBadge>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ field(project, 'name') }}</h1>
        <p v-if="field(project, 'description')" class="text-sm text-slate-600 dark:text-slate-300 max-w-3xl leading-relaxed whitespace-pre-line">{{ field(project, 'description') }}</p>

        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
          <span v-if="project.client" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20">
            <Building2 class="w-3.5 h-3.5" aria-hidden="true" />{{ field(project.client, 'name') }}
          </span>
          <span v-if="project.product" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md font-medium bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20">
            <Boxes class="w-3.5 h-3.5" aria-hidden="true" />{{ field(project.product, 'name') }}
          </span>
          <span class="inline-flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
            <Calendar class="w-3.5 h-3.5" aria-hidden="true" />
            {{ t('projects.start_date') }}: {{ date(project.start_date) }} · {{ t('projects.due_date') }}: {{ date(project.due_date) }}
          </span>
        </div>

        <div v-if="canUpdate || project.can?.archive" class="flex flex-wrap gap-2 pt-2">
          <UiButton v-if="canUpdate" variant="outline" size="sm" @click="emit('edit')">
            <Pencil class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.edit_project') }}
          </UiButton>
          <ProjectTemplateMenu v-if="canUpdate" />
          <UiButton v-if="project.can?.archive" variant="ghost" size="sm" @click="toggleArchive">
            <component :is="archived ? RotateCcw : Archive" class="w-3.5 h-3.5" aria-hidden="true" />{{ t(archived ? 'projects.restore' : 'projects.archive') }}
          </UiButton>
        </div>
      </div>

      <div class="w-full lg:w-72 shrink-0 rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] p-4 space-y-4">
        <div>
          <div class="flex items-center justify-between text-xs mb-2.5">
            <span class="font-medium text-slate-600 dark:text-slate-300">{{ t('projects.progress') }}</span>
            <span class="text-sm font-bold text-slate-900 dark:text-white tabular-nums" dir="ltr">{{ project.progress_percentage }}%</span>
          </div>
          <ProjectProgressBar :percent="project.progress_percentage" :label="t('projects.progress')" />
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">{{ t('projects.done_of_total', { done: summary.done, total: summary.total }) }}</p>
        </div>
        <dl class="pt-3 border-t border-slate-200/80 dark:border-white/[0.06] space-y-2 text-xs">
          <div class="flex items-center justify-between gap-3">
            <dt class="text-slate-500 dark:text-slate-400">{{ t('projects.lead') }}</dt>
            <dd class="font-medium text-slate-800 dark:text-slate-200 truncate">{{ project.lead?.name || '—' }}</dd>
          </div>
          <div v-if="project.members?.length" class="flex items-center justify-between gap-3">
            <dt class="text-slate-500 dark:text-slate-400">{{ t('projects.members') }}</dt>
            <dd class="flex items-center -space-x-1.5" :class="isRtl ? 'space-x-reverse' : ''">
              <span
                v-for="m in project.members.slice(0, 5)"
                :key="m.id"
                class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-950 text-primary-700 dark:text-primary-300 font-bold flex items-center justify-center text-xs ring-2 ring-white dark:ring-slate-900"
                :title="m.name"
              ><span aria-hidden="true">{{ m.name.charAt(0) }}</span><span class="sr-only">{{ m.name }}</span></span>
              <span v-if="project.members.length > 5" class="ps-3 text-slate-500" dir="ltr">+{{ project.members.length - 5 }}</span>
            </dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</template>
