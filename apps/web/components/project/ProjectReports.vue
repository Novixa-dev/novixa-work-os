<script setup lang="ts">
import { FileCheck, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { ProjectReport, ReportType } from '~/types/project'
import { REPORT_STATUSES, REPORT_TYPES } from '~/utils/project-options'

const { api, project, projectId, run, canContribute, canManageEntry } = useProjectHub()
const auth = useAuth()
const { t } = useI18n()
const { date, options } = useLocalized()
const { confirm } = useConfirm()

const typeVariant = { progress_report: 'success', suggestion: 'info', risk: 'danger', review: 'purple' } as const
const statusVariant = { open: 'warning', reviewed: 'info', approved: 'success', resolved: 'success' } as const

const open = ref(false)
const saving = ref(false)
const editing = ref<ProjectReport | null>(null)
const errors = ref<Record<string, string>>({})
const form = ref({ title: '', type: 'progress_report' as ReportType, content: '' })
const url = `/projects/${projectId}/reports`

function openForm(report: ProjectReport | null) {
  editing.value = report
  errors.value = {}
  form.value = { title: report?.title ?? '', type: report?.type ?? 'progress_report', content: report?.content ?? '' }
  open.value = true
}

async function save() {
  saving.value = true
  const ok = await run(() => (editing.value ? api.patch(`${url}/${editing.value.id}`, form.value) : api.post(url, form.value)), errors)
  saving.value = false
  if (ok) open.value = false
}

async function setStatus(report: ProjectReport, event: Event) {
  const select = event.target as HTMLSelectElement
  const ok = await run(() => api.patch(`${url}/${report.id}/status`, { status: select.value }))
  if (!ok) select.value = report.status
}

async function remove(report: ProjectReport) {
  const ok = await confirm({ title: t('projects.delete_report'), message: report.title, confirmLabel: t('projects.delete'), danger: true })
  if (ok) await run(() => api.delete(`${url}/${report.id}`))
}
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('projects.tab_reports')" :hint="t('projects.reports_hint')">
      <UiButton v-if="canContribute" size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.add_report') }}</UiButton>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="!project?.reports?.length" :icon="FileCheck" :title="t('projects.no_reports')" :hint="t('projects.reports_hint')" />

    <ul v-else class="space-y-3">
      <li v-for="report in project.reports" :key="report.id" class="surface p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <UiBadge :variant="typeVariant[report.type]">{{ t(`projects.report_types.${report.type}`) }}</UiBadge>
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ report.title }}</h3>
          </div>
          <div class="flex items-center gap-1 shrink-0">
            <select v-if="auth.isManager.value" class="field h-8 px-2.5 text-xs w-auto cursor-pointer dark:bg-[#0F1628]" :value="report.status" :aria-label="`${t('projects.status')}: ${report.title}`" @change="setStatus(report, $event)">
              <option v-for="status in REPORT_STATUSES" :key="status" :value="status">{{ t(`projects.report_status.${status}`) }}</option>
            </select>
            <UiBadge v-else :variant="statusVariant[report.status]">{{ t(`projects.report_status.${report.status}`) }}</UiBadge>
            <template v-if="canManageEntry(report)">
              <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${report.title}`" @click="openForm(report)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
              <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${report.title}`" @click="remove(report)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
            </template>
          </div>
        </div>
        <p class="text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line leading-relaxed mt-3">{{ report.content }}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">{{ report.author?.name }} · {{ date(report.created_at) }}</p>
      </li>
    </ul>

    <UiModal v-model="open" :title="t(editing ? 'projects.edit_report' : 'projects.add_report')" max-width="xl">
      <form id="project-report-form" class="space-y-4" @submit.prevent="save">
        <UiInput v-model="form.title" :label="t('projects.card_title')" :error="errors.title" required />
        <UiSelect v-model="form.type" :label="t('projects.type_label')" :options="options(REPORT_TYPES, 'projects.report_types')" :error="errors.type" />
        <UiTextarea v-model="form.content" :label="t('projects.content')" :rows="7" :error="errors.content" required />
      </form>
      <template #footer>
        <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="project-report-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
