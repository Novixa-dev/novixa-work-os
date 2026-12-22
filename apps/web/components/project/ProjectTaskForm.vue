<script setup lang="ts">
import type { ProjectTask } from '~/types/project'
import { PRIORITIES, TASK_STATUSES } from '~/utils/project-options'

const props = defineProps<{ task?: ProjectTask | null; sprintId?: number | null }>()
const open = defineModel<boolean>({ required: true })

const { api, project, users, projectId, run } = useProjectHub()
const { t } = useI18n()
const { field, options } = useLocalized()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function blank() {
  const task = props.task
  return {
    title_ar: task?.title_ar ?? '',
    title_en: task?.title_en ?? '',
    description_ar: task?.description_ar ?? '',
    status: task?.status ?? 'todo',
    priority: task?.priority ?? 'medium',
    assignee_id: String(task?.assignee_id ?? ''),
    sprint_id: String((task ? task.sprint_id : props.sprintId) ?? ''),
    milestone_id: String(task?.milestone_id ?? ''),
    due_date: task?.due_date ?? '',
    estimated_hours: String(task?.estimated_hours ?? ''),
  }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
})

const none = computed(() => ({ value: '', label: t('projects.none') }))
const assigneeOptions = computed(() => [none.value, ...users.value.map((u) => ({ value: u.id, label: u.name }))])
const sprintOptions = computed(() => [
  none.value,
  ...(project.value?.sprints ?? [])
    .filter((s) => s.status !== 'completed' || s.id === props.task?.sprint_id)
    .map((s) => ({ value: s.id, label: field(s, 'name') })),
])
const milestoneOptions = computed(() => [none.value, ...(project.value?.milestones ?? []).map((m) => ({ value: m.id, label: field(m, 'title') }))])

async function save() {
  saving.value = true
  const body = {
    ...form.value,
    title_en: form.value.title_en || null,
    description_ar: form.value.description_ar || null,
    assignee_id: Number(form.value.assignee_id) || null,
    sprint_id: Number(form.value.sprint_id) || null,
    milestone_id: Number(form.value.milestone_id) || null,
    due_date: form.value.due_date || null,
    estimated_hours: form.value.estimated_hours === '' ? null : Number(form.value.estimated_hours),
  }
  const ok = await run(
    () => (props.task ? api.patch(`/tasks/${props.task.id}`, body) : api.post('/tasks', { ...body, project_id: Number(projectId) })),
    errors,
  )
  saving.value = false
  if (ok) open.value = false
}
</script>

<template>
  <UiModal v-model="open" :title="task ? t('tasks.edit_task') : t('tasks.create_task')" :subtitle="task?.code" max-width="xl">
    <form id="project-task-form" class="space-y-4" @submit.prevent="save">
      <UiInput v-model="form.title_ar" :label="t('projects.title_ar')" :error="errors.title_ar" required />
      <UiInput v-model="form.title_en" :label="t('projects.title_en')" :error="errors.title_en" dir="ltr" />
      <UiTextarea v-model="form.description_ar" :label="t('tasks.description')" :error="errors.description_ar" />
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiSelect v-model="form.status" :label="t('tasks.status')" :options="options(TASK_STATUSES, 'status')" :error="errors.status" />
        <UiSelect v-model="form.priority" :label="t('tasks.priority')" :options="options(PRIORITIES, 'priority')" :error="errors.priority" />
        <UiSelect v-model="form.assignee_id" :label="t('tasks.assignee')" :options="assigneeOptions" :error="errors.assignee_id" />
        <UiInput v-model="form.due_date" type="date" :label="t('tasks.due_date')" :error="errors.due_date" />
        <UiSelect v-model="form.sprint_id" :label="t('projects.sprint')" :options="sprintOptions" :error="errors.sprint_id" />
        <UiSelect v-model="form.milestone_id" :label="t('projects.milestone')" :options="milestoneOptions" :error="errors.milestone_id" />
        <UiInput v-model="form.estimated_hours" type="number" min="0" step="0.5" :label="t('projects.estimated_hours')" :error="errors.estimated_hours" />
      </div>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-task-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
