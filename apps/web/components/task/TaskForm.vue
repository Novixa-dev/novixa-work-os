<script setup lang="ts">
import type { PersonRef, Project, ProjectTask } from '~/types/project'
import { fieldErrors } from '~/utils/api-errors'
import { PRIORITIES, TASK_POINTS, TASK_TYPES } from '~/utils/project-options'

/** Creates a task. Inside a project `project` is fixed; elsewhere the form offers the list. */
const props = defineProps<{ project?: Project | null; sprintId?: number | null; people: PersonRef[] }>()
const emit = defineEmits<{ created: [task: ProjectTask] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const { t, isRtl } = useI18n()
const { field, options } = useLocalized()
const { suggestion, suggest, clear } = useTaskSuggestion()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const projects = ref<Project[]>([])
const picked = ref<Project | null>(null)
const form = ref(blank())

function blank() {
  return {
    title_ar: '', title_en: '', description_ar: '', project_id: String(props.project?.id ?? ''),
    type: '', points: '', priority: 'medium', assignee_id: '', sprint_id: String(props.sprintId ?? ''),
    milestone_id: '', due_date: '', estimated_hours: '',
  }
}

const context = computed(() => props.project ?? picked.value)

watch(open, async (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
  picked.value = null
  clear()
  if (props.project || projects.value.length) return
  try {
    projects.value = (await api.get<{ data: Project[] }>('/projects', { params: { per_page: 100 } })).data
  } catch {
    // toasted by useApi; the task can still be created without a project
  }
})

watch(() => form.value.project_id, async (id) => {
  if (props.project) return
  form.value.sprint_id = ''
  form.value.milestone_id = ''
  picked.value = null
  if (!id) return
  try {
    const project = (await api.get<{ project: Project }>(`/projects/${id}`)).project
    if (form.value.project_id === id) picked.value = project
  } catch {
    // toasted by useApi
  }
})

let timer: ReturnType<typeof setTimeout> | undefined
watch(() => [form.value.title_ar, form.value.description_ar, form.value.project_id, form.value.sprint_id, form.value.assignee_id], () => {
  clearTimeout(timer)
  if (!open.value || form.value.title_ar.trim().length < 4) return clear()
  timer = setTimeout(() => suggest({
    title: form.value.title_ar,
    description: form.value.description_ar || null,
    project_id: Number(form.value.project_id) || null,
    sprint_id: Number(form.value.sprint_id) || null,
    assignee_id: Number(form.value.assignee_id) || null,
  }), 500)
})
onBeforeUnmount(() => clearTimeout(timer))

function applySuggestion() {
  const s = suggestion.value
  if (!s) return
  form.value.type = s.type
  form.value.points = String(s.points)
  form.value.estimated_hours = String(s.hours)
  form.value.due_date ||= s.due_date ?? ''
  form.value.sprint_id ||= String(s.sprint_id ?? '')
  form.value.assignee_id ||= String(s.assignee?.id ?? '')
}

const none = computed(() => ({ value: '', label: t('projects.none') }))
const automatic = computed(() => ({ value: '', label: t('work.automatic') }))

async function save() {
  saving.value = true
  errors.value = {}
  const f = form.value
  try {
    const res = await api.post<{ task: ProjectTask }>('/tasks', {
      title_ar: f.title_ar,
      title_en: f.title_en || null,
      description_ar: f.description_ar || null,
      project_id: Number(f.project_id) || null,
      type: f.type || null,
      points: Number(f.points) || null,
      priority: f.priority,
      assignee_id: Number(f.assignee_id) || null,
      sprint_id: Number(f.sprint_id) || null,
      milestone_id: Number(f.milestone_id) || null,
      due_date: f.due_date || null,
      estimated_hours: f.estimated_hours === '' ? null : Number(f.estimated_hours),
    })
    open.value = false
    emit('created', res.task)
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UiModal v-model="open" :title="t('tasks.create_task')" :subtitle="project ? field(project, 'name') : undefined" max-width="2xl">
    <form id="task-form" class="space-y-4" @submit.prevent="save">
      <UiInput v-model="form.title_ar" :label="t('tasks.task_title')" :error="errors.title_ar" required />
      <UiTextarea v-model="form.description_ar" :label="t('tasks.description')" :error="errors.description_ar" />

      <TaskSuggestion v-if="suggestion" :suggestion="suggestion" @apply="applySuggestion" />

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiSelect v-if="!project" v-model="form.project_id" :label="t('tasks.project')" :options="[none, ...projects.map((p) => ({ value: p.id, label: field(p, 'name') }))]" :error="errors.project_id" />
        <UiSelect v-model="form.assignee_id" :label="t('tasks.assignee')" :options="[none, ...people.map((u) => ({ value: u.id, label: u.name }))]" :error="errors.assignee_id" />
        <UiSelect v-model="form.priority" :label="t('tasks.priority')" :options="options(PRIORITIES, 'priority')" :error="errors.priority" />
        <UiSelect v-model="form.type" :label="t('work.type')" :options="[automatic, ...options(TASK_TYPES, 'work.types')]" :error="errors.type" />
        <UiSelect v-model="form.points" :label="t('work.points')" :options="[automatic, ...TASK_POINTS.map((p) => ({ value: p, label: String(p) }))]" :error="errors.points" />
        <UiInput v-model="form.estimated_hours" type="number" min="0" step="0.5" :label="t('projects.estimated_hours')" :placeholder="t('work.automatic')" :error="errors.estimated_hours" />
        <UiInput v-model="form.due_date" type="date" :label="t('tasks.due_date')" :error="errors.due_date" />
        <UiSelect v-if="context?.sprints?.length" v-model="form.sprint_id" :label="t('projects.sprint')" :options="[none, ...context.sprints.filter((s) => s.status !== 'completed').map((s) => ({ value: s.id, label: field(s, 'name') }))]" :error="errors.sprint_id" />
        <UiSelect v-if="context?.milestones?.length" v-model="form.milestone_id" :label="t('projects.milestone')" :options="[none, ...context.milestones.map((m) => ({ value: m.id, label: field(m, 'title') }))]" :error="errors.milestone_id" />
        <UiInput v-model="form.title_en" :label="t('projects.title_en')" :error="errors.title_en" dir="ltr" />
      </div>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="task-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
