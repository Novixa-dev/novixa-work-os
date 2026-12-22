<script setup lang="ts">
import { Flag, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { MilestoneStatus, ProjectMilestone } from '~/types/project'
import { MILESTONE_STATUSES } from '~/utils/project-options'
import { localDate, summarizeTasks } from '~/utils/project-stats'

const { api, project, tasks, projectId, run, canUpdate } = useProjectHub()
const { t } = useI18n()
const { field, date, options } = useLocalized()
const { confirm } = useConfirm()

const today = localDate()
const badge = { pending: 'neutral', in_progress: 'info', completed: 'success' } as const

const open = ref(false)
const saving = ref(false)
const editing = ref<ProjectMilestone | null>(null)
const errors = ref<Record<string, string>>({})
const form = ref({ title_ar: '', title_en: '', due_date: '', status: 'pending' as MilestoneStatus })

const url = `/projects/${projectId}/milestones`

const rows = computed(() =>
  (project.value?.milestones ?? []).map((milestone) => ({
    milestone,
    summary: summarizeTasks(tasks.value.filter((task) => task.milestone_id === milestone.id)),
    late: milestone.status !== 'completed' && milestone.due_date !== null && milestone.due_date < today,
  })),
)

function openForm(m: ProjectMilestone | null) {
  editing.value = m
  errors.value = {}
  form.value = { title_ar: m?.title_ar ?? '', title_en: m?.title_en ?? '', due_date: m?.due_date ?? '', status: m?.status ?? 'pending' }
  open.value = true
}

async function save() {
  saving.value = true
  const body = { ...form.value, title_en: form.value.title_en || null, due_date: form.value.due_date || null }
  const ok = await run(() => (editing.value ? api.patch(`${url}/${editing.value.id}`, body) : api.post(url, body)), errors)
  saving.value = false
  if (ok) open.value = false
}

async function remove(m: ProjectMilestone) {
  const ok = await confirm({ title: t('projects.delete_milestone'), message: field(m, 'title'), confirmLabel: t('projects.delete'), danger: true })
  if (ok) await run(() => api.delete(`${url}/${m.id}`))
}
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('projects.tab_milestones')" :hint="t('projects.milestones_hint')">
      <UiButton v-if="canUpdate" size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.add_milestone') }}</UiButton>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="!rows.length" :icon="Flag" :title="t('projects.no_milestones')" :hint="t('projects.milestones_hint')" />

    <ul v-else class="space-y-3">
      <li v-for="{ milestone, summary, late } in rows" :key="milestone.id" class="surface p-4 flex items-center justify-between gap-3">
        <div class="min-w-0">
          <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ field(milestone, 'title') }}</h3>
          <p class="text-xs mt-1" :class="late ? 'text-rose-600 dark:text-rose-400 font-medium' : 'text-slate-500 dark:text-slate-400'">
            {{ date(milestone.due_date) }}<template v-if="late"> · {{ t('projects.health.late') }}</template><template v-if="summary.total"> · {{ t('projects.done_of_total', { done: summary.done, total: summary.total }) }}</template>
          </p>
        </div>
        <div class="flex items-center gap-1 shrink-0">
          <UiBadge :variant="badge[milestone.status]">{{ t(`projects.milestone_status.${milestone.status}`) }}</UiBadge>
          <template v-if="canUpdate">
            <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${field(milestone, 'title')}`" @click="openForm(milestone)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${field(milestone, 'title')}`" @click="remove(milestone)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </template>
        </div>
      </li>
    </ul>

    <UiModal v-model="open" :title="t(editing ? 'projects.edit_milestone' : 'projects.add_milestone')">
      <form id="project-milestone-form" class="space-y-4" @submit.prevent="save">
        <UiInput v-model="form.title_ar" :label="t('projects.title_ar')" :error="errors.title_ar" required />
        <UiInput v-model="form.title_en" :label="t('projects.title_en')" :error="errors.title_en" dir="ltr" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <UiInput v-model="form.due_date" type="date" :label="t('projects.due_date')" :error="errors.due_date" />
          <UiSelect v-model="form.status" :label="t('projects.status')" :options="options(MILESTONE_STATUSES, 'projects.milestone_status')" :error="errors.status" />
        </div>
      </form>
      <template #footer>
        <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="project-milestone-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
