<script setup lang="ts">
import { CheckCircle2, Pencil, Play, Plus, Repeat, Trash2 } from 'lucide-vue-next'
import type { ProjectSprint, SprintStatus } from '~/types/project'
import { activeSprint, summarizeTasks } from '~/utils/project-stats'

const { api, project, tasks, projectId, run, canUpdate } = useProjectHub()
const { t } = useI18n()
const { field, date } = useLocalized()
const { confirm } = useConfirm()

const formOpen = ref(false)
const closeOpen = ref(false)
const selected = ref<ProjectSprint | null>(null)
const busy = ref(false)

const ORDER: Record<SprintStatus, number> = { active: 0, planned: 1, completed: 2 }
const badge = { active: 'info', planned: 'neutral', completed: 'success' } as const

const rows = computed(() =>
  [...(project.value?.sprints ?? [])]
    .sort((a, b) => ORDER[a.status] - ORDER[b.status] || a.number - b.number)
    .map((sprint) => ({ sprint, summary: summarizeTasks(tasks.value.filter((task) => task.sprint_id === sprint.id)) })),
)
const running = computed(() => activeSprint(project.value?.sprints))

function openForm(sprint: ProjectSprint | null) {
  selected.value = sprint
  formOpen.value = true
}

function openClose(sprint: ProjectSprint) {
  selected.value = sprint
  closeOpen.value = true
}

async function start(sprint: ProjectSprint) {
  busy.value = true
  await run(() => api.patch(`/projects/${projectId}/sprints/${sprint.id}`, { status: 'active' }))
  busy.value = false
}

async function remove(sprint: ProjectSprint) {
  const ok = await confirm({ title: t('projects.delete_sprint'), message: t('projects.delete_sprint_hint'), confirmLabel: t('projects.delete'), danger: true })
  if (ok) await run(() => api.delete(`/projects/${projectId}/sprints/${sprint.id}`))
}
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('projects.tab_sprints')" :hint="t('projects.sprints_hint')">
      <UiButton v-if="canUpdate" size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.add_sprint') }}</UiButton>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="!rows.length" :icon="Repeat" :title="t('projects.no_sprints')" :hint="t('projects.sprints_hint')" />

    <ul v-else class="space-y-3">
      <li v-for="{ sprint, summary } in rows" :key="sprint.id" class="surface p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ field(sprint, 'name') }}</h3>
              <UiBadge :variant="badge[sprint.status]">{{ t(`projects.sprint_status.${sprint.status}`) }}</UiBadge>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ date(sprint.start_date) }} – {{ date(sprint.end_date) }}</p>
            <p v-if="field(sprint, 'goal')" class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed mt-2 max-w-3xl">{{ field(sprint, 'goal') }}</p>
          </div>
          <div v-if="canUpdate" class="flex items-center gap-1 shrink-0">
            <UiButton v-if="sprint.status === 'planned' && !running" variant="outline" size="sm" :disabled="busy" @click="start(sprint)"><Play class="w-3.5 h-3.5 rtl:-scale-x-100" aria-hidden="true" />{{ t('projects.start_sprint') }}</UiButton>
            <UiButton v-if="sprint.status === 'active'" variant="outline" size="sm" @click="openClose(sprint)"><CheckCircle2 class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.complete_sprint') }}</UiButton>
            <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${field(sprint, 'name')}`" @click="openForm(sprint)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${field(sprint, 'name')}`" @click="remove(sprint)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </div>
        </div>
        <div class="mt-4 flex items-center gap-3">
          <ProjectProgressBar :percent="summary.percent" :label="`${t('projects.progress')}: ${field(sprint, 'name')}`" />
          <span class="text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ t('projects.done_of_total', { done: summary.done, total: summary.total }) }}</span>
        </div>
      </li>
    </ul>

    <ProjectSprintForm v-model="formOpen" :sprint="selected" />
    <ProjectSprintClose v-model="closeOpen" :sprint="selected" />
  </div>
</template>
