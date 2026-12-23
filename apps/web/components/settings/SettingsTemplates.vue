<script setup lang="ts">
import { LayoutTemplate, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { ProjectTemplate, TemplateTask } from '~/types/project'
import { fieldErrors } from '~/utils/api-errors'
import { PRIORITIES, TASK_POINTS, TASK_TYPES } from '~/utils/project-options'

const api = useApi()
const { t, isRtl } = useI18n()
const { field, options } = useLocalized()
const { confirm } = useConfirm()

const templates = ref<ProjectTemplate[] | null>(null)
const editing = ref<ProjectTemplate | null>(null)
const open = ref(false)
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function newTask(): TemplateTask {
  return { title_ar: '', type: null, priority: 'medium', points: null }
}

function newPhase(): ProjectTemplate['phases'][number] {
  return { title_ar: '', tasks: [newTask()] }
}

function blank() {
  const from = editing.value
  return {
    name_ar: from?.name_ar ?? '',
    name_en: from?.name_en ?? '',
    description_ar: from?.description_ar ?? '',
    phases: from ? from.phases.map((phase) => ({ ...phase, tasks: phase.tasks.map((task) => ({ ...task })) })) : [newPhase()],
  }
}

async function load() {
  try {
    templates.value = (await api.get<{ data: ProjectTemplate[] }>('/project-templates')).data
  } catch {
    templates.value ??= [] // toasted by useApi
  }
}

function openForm(template: ProjectTemplate | null) {
  editing.value = template
  form.value = blank()
  errors.value = {}
  open.value = true
}

async function save() {
  saving.value = true
  errors.value = {}
  const body = { ...form.value, name_en: form.value.name_en || null, description_ar: form.value.description_ar || null }
  try {
    if (editing.value) await api.put(`/project-templates/${editing.value.id}`, body)
    else await api.post('/project-templates', body)
    open.value = false
    await load()
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}

async function remove(template: ProjectTemplate) {
  const ok = await confirm({ title: t('work.templates.delete'), message: field(template, 'name'), confirmLabel: t('projects.delete'), danger: true })
  if (!ok) return
  try {
    await api.delete(`/project-templates/${template.id}`)
    await load()
  } catch {
    // toasted by useApi
  }
}

onMounted(load)
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('work.templates.title')" :hint="t('work.templates.hint')">
      <UiButton size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.templates.new') }}</UiButton>
    </ProjectSectionHeader>

    <div v-if="!templates" class="skeleton h-40 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
    <ProjectEmpty v-else-if="!templates.length" :icon="LayoutTemplate" :title="t('work.templates.empty')" />
    <ul v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <li v-for="template in templates" :key="template.id" class="surface p-4">
        <div class="flex items-start justify-between gap-2">
          <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ field(template, 'name') }}</h3>
          <div class="flex shrink-0">
            <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${field(template, 'name')}`" @click="openForm(template)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${field(template, 'name')}`" @click="remove(template)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </div>
        </div>
        <p v-if="template.description_ar" class="text-xs leading-relaxed text-slate-500 dark:text-slate-400 mt-1">{{ template.description_ar }}</p>
        <p class="text-xs text-slate-600 dark:text-slate-300 mt-2">{{ template.phases.map((phase) => field(phase, 'title')).join(' · ') }}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">{{ t('work.templates.count', { count: template.tasks_count }) }}</p>
      </li>
    </ul>

    <UiModal v-model="open" :title="t(editing ? 'work.templates.edit' : 'work.templates.new')" max-width="2xl">
      <form id="template-form" class="space-y-4" @submit.prevent="save">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <UiInput v-model="form.name_ar" :label="t('projects.name_ar')" :error="errors.name_ar" required />
          <UiInput v-model="form.name_en" :label="t('projects.name_en')" :error="errors.name_en" dir="ltr" />
        </div>
        <UiTextarea v-model="form.description_ar" :label="t('projects.description')" :rows="2" :error="errors.description_ar" />

        <fieldset v-for="(phase, p) in form.phases" :key="p" class="rounded-xl ring-1 ring-inset ring-slate-200 dark:ring-white/[0.08] p-3 space-y-2 min-w-0">
          <legend class="sr-only">{{ t('work.templates.phase', { number: p + 1 }) }}</legend>
          <div class="flex items-center gap-2">
            <input v-model="phase.title_ar" type="text" maxlength="255" class="field h-10 px-3 font-semibold" :placeholder="t('work.templates.phase', { number: p + 1 })" :aria-label="t('work.templates.phase', { number: p + 1 })" required />
            <button v-if="form.phases.length > 1" type="button" class="icon-btn-sm hover:!text-rose-600" :aria-label="t('work.templates.remove_phase')" :title="t('work.templates.remove_phase')" @click="form.phases.splice(p, 1)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </div>
          <div v-for="(task, i) in phase.tasks" :key="i" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            <input v-model="task.title_ar" type="text" maxlength="255" class="field h-9 px-3 basis-full sm:basis-auto sm:flex-1" :placeholder="t('tasks.task_title')" :aria-label="t('tasks.task_title')" required />
            <select v-model="task.type" class="field h-9 px-2 text-xs flex-1 sm:!w-28 sm:flex-none dark:bg-[#0F1628]" :aria-label="t('work.type')">
              <option :value="null">{{ t('work.type') }}</option>
              <option v-for="o in options(TASK_TYPES, 'work.types')" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <select v-model="task.priority" class="field h-9 px-2 text-xs flex-1 sm:!w-24 sm:flex-none dark:bg-[#0F1628]" :aria-label="t('tasks.priority')">
              <option v-for="o in options(PRIORITIES, 'priority')" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <select v-model="task.points" class="field h-9 px-2 text-xs flex-1 sm:!w-24 sm:flex-none dark:bg-[#0F1628]" :aria-label="t('work.points')">
              <option :value="null">{{ t('work.automatic') }}</option>
              <option v-for="n in TASK_POINTS" :key="n" :value="n">{{ n }}</option>
            </select>
            <button type="button" class="icon-btn-sm hover:!text-rose-600" :disabled="phase.tasks.length === 1" :aria-label="t('work.templates.remove_task')" :title="t('work.templates.remove_task')" @click="phase.tasks.splice(i, 1)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </div>
          <UiButton variant="ghost" size="sm" @click="phase.tasks.push(newTask())"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
        </fieldset>
        <UiButton variant="outline" size="sm" @click="form.phases.push(newPhase())"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.templates.add_phase') }}</UiButton>
        <p v-if="Object.keys(errors).some((key) => key.startsWith('phases'))" role="alert" class="text-xs text-rose-600 dark:text-rose-400">{{ Object.entries(errors).find(([key]) => key.startsWith('phases'))?.[1] }}</p>
      </form>
      <template #footer>
        <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="template-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
