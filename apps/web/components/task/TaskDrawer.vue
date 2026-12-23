<script setup lang="ts">
import { Check, Download, GitBranch, Hand, ListChecks, Paperclip, Pencil, Plus, Sparkles, Trash2, Undo2, X } from 'lucide-vue-next'
import type { PersonRef, Project, ProjectTask, TaskAttachment, TaskDetail } from '~/types/project'
import { PRIORITIES, TASK_POINTS, TASK_STATUSES, TASK_TYPES } from '~/utils/project-options'
import { isOpenTask } from '~/utils/project-stats'

/** Everything about one task, edited in place. `taskId` null means closed. */
const props = defineProps<{ project?: Project | null; people: PersonRef[] }>()
const emit = defineEmits<{ changed: [] }>()
const taskId = defineModel<number | null>('taskId', { required: true })

const api = useApi()
const auth = useAuth()
const { t } = useI18n()
const { field, options } = useLocalized()
const { confirm } = useConfirm()
const { suggestion, loading: suggesting, suggest, clear } = useTaskSuggestion()

const task = ref<TaskDetail | null>(null)
const loadedProject = ref<Project | null>(null)
const renderKey = ref(0)
const editing = ref(false)
const saving = ref(false)
const text = ref({ title_ar: '', title_en: '', description_ar: '' })
const newSubtask = ref('')
const linking = ref(false)
const candidates = ref<ProjectTask[]>([])

const open = computed({ get: () => taskId.value !== null, set: (value) => { if (!value) taskId.value = null } })
const context = computed(() => props.project ?? loadedProject.value)
const editable = computed(() => task.value?.can.update ?? false)
const claimable = computed(() => task.value !== null && !auth.isGuest.value && task.value.assignee_id === null && isOpenTask(task.value))
const mine = computed(() => task.value !== null && task.value.assignee_id === auth.user.value?.id && isOpenTask(task.value))

async function load() {
  const id = taskId.value
  if (id === null) return
  try {
    const fresh = (await api.get<{ task: TaskDetail }>(`/tasks/${id}`)).task
    if (taskId.value !== id) return // another task was opened meanwhile
    task.value = fresh
  } catch {
    if (taskId.value === id) taskId.value = null // toasted by useApi
    return
  }
  const projectId = task.value.project_id
  if (props.project || !projectId || loadedProject.value?.id === projectId) return
  loadedProject.value = null
  try {
    loadedProject.value = (await api.get<{ project: Project }>(`/projects/${projectId}`)).project
  } catch {
    // toasted; sprint and milestone stay hidden
  }
}

watch(taskId, () => {
  task.value = null
  editing.value = false
  linking.value = false
  newSubtask.value = ''
  clear()
  load()
}, { immediate: true })

/** Runs a change, then shows what the API saved. Returns whether it succeeded. */
async function act(change: () => Promise<unknown>): Promise<boolean> {
  let ok = true
  try {
    await change()
    emit('changed')
  } catch {
    ok = false // toasted by useApi
  }
  await load()
  if (!ok) renderKey.value++ // redraw the fields with the saved values
  return ok
}

const update = (patch: Partial<Record<keyof ProjectTask, unknown>>) => act(() => api.patch(`/tasks/${taskId.value}`, patch))

/** Browsers report a date while its year is still being typed ("0002"). */
function setDueDate(value: string) {
  if (!value || value >= '2000') update({ due_date: value || null })
}
const pick = (key: keyof ProjectTask, value: string | number) => update({ [key]: Number(value) || null })

const none = computed(() => ({ value: '', label: t('projects.none') }))
const peopleOptions = computed(() => {
  const current = task.value?.assignee
  const all = current && !props.people.some((p) => p.id === current.id) ? [current, ...props.people] : props.people
  return [none.value, ...all.map((p) => ({ value: p.id, label: p.name }))]
})
const sprintOptions = computed(() => [none.value, ...(context.value?.sprints ?? []).filter((s) => s.status !== 'completed' || s.id === task.value?.sprint_id).map((s) => ({ value: s.id, label: field(s, 'name') }))])
const milestoneOptions = computed(() => [none.value, ...(context.value?.milestones ?? []).map((m) => ({ value: m.id, label: field(m, 'title') }))])

function edit() {
  text.value = { title_ar: task.value?.title_ar ?? '', title_en: task.value?.title_en ?? '', description_ar: task.value?.description_ar ?? '' }
  editing.value = true
}

async function saveText() {
  saving.value = true
  const ok = await update({ title_ar: text.value.title_ar, title_en: text.value.title_en || null, description_ar: text.value.description_ar || null })
  saving.value = false
  if (ok) editing.value = false
}

function askSuggestion() {
  if (!task.value) return
  suggest({ title: task.value.title_ar, description: task.value.description_ar, project_id: task.value.project_id, sprint_id: task.value.sprint_id, assignee_id: task.value.assignee_id })
}

async function applySuggestion() {
  const s = suggestion.value
  if (!s || !task.value) return
  const ok = await update({
    type: s.type, points: s.points, estimated_hours: s.hours,
    due_date: task.value.due_date ?? s.due_date,
    assignee_id: task.value.assignee_id ?? s.assignee?.id ?? null,
  })
  if (ok) clear()
}

async function addSubtask() {
  const title = newSubtask.value.trim()
  if (!title || !task.value) return
  const ok = await act(() => api.post('/tasks', { title_ar: title, parent_id: task.value?.id, project_id: task.value?.project_id, status: 'todo' }))
  if (ok) newSubtask.value = ''
}

const toggleSubtask = (sub: ProjectTask) => act(() => api.patch(`/tasks/${sub.id}/status`, { status: sub.status === 'done' ? 'todo' : 'done' }))

async function startLinking() {
  linking.value = true
  try {
    const res = await api.get<{ data: ProjectTask[] }>('/tasks', { params: { project_id: task.value?.project_id ?? undefined, per_page: 100 } })
    const taken = new Set([task.value?.id, ...(task.value?.dependencies ?? []).map((d) => d.id)])
    candidates.value = res.data.filter((c) => !taken.has(c.id))
  } catch {
    linking.value = false
  }
}

async function link(event: Event) {
  const id = Number((event.target as HTMLSelectElement).value)
  if (id && await act(() => api.post(`/tasks/${taskId.value}/dependencies`, { depends_on_task_id: id, type: 'blocks' }))) linking.value = false
}

async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  const body = new FormData()
  body.append('file', file)
  saving.value = true
  await act(() => api.post(`/tasks/${taskId.value}/attachments`, body))
  saving.value = false
  input.value = ''
}

async function download(file: TaskAttachment) {
  try {
    const blob = await api.get<Blob>(`/attachments/${file.id}/download`, { responseType: 'blob' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = file.filename
    link.click()
    setTimeout(() => URL.revokeObjectURL(link.href), 1000)
  } catch {
    // toasted by useApi
  }
}

async function remove() {
  const ok = await confirm({ title: t('work.delete_task'), message: field(task.value, 'title'), confirmLabel: t('projects.delete'), danger: true })
  if (!ok) return
  try {
    await api.delete(`/tasks/${taskId.value}`)
    taskId.value = null
    emit('changed')
  } catch {
    // toasted by useApi
  }
}
</script>

<template>
  <UiDrawer v-model="open" :label="task ? `${task.code} ${field(task, 'title')}` : t('app.loading')">
    <template #header>
      <template v-if="task">
        <bdi class="font-mono text-sm font-semibold text-slate-600 dark:text-slate-300">{{ task.code }}</bdi>
        <NuxtLink v-if="task.project && !project" :to="`/projects/${task.project.id}?tab=tasks`" class="text-sm text-primary-600 dark:text-primary-400 truncate hover:underline">{{ field(task.project, 'name') }}</NuxtLink>
        <button v-if="task.can.delete" type="button" class="icon-btn ms-auto hover:!text-rose-600" :title="t('projects.delete')" :aria-label="t('work.delete_task')" @click="remove"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
      </template>
    </template>

    <div v-if="!task" class="space-y-4" role="status">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div class="skeleton h-7 w-2/3" /><div class="skeleton h-4 w-full" /><div class="skeleton h-40 w-full rounded-xl" />
    </div>

    <div v-else class="space-y-5">
      <form v-if="editing" class="space-y-3" @submit.prevent="saveText">
        <UiInput v-model="text.title_ar" :label="t('projects.title_ar')" required />
        <UiInput v-model="text.title_en" :label="t('projects.title_en')" dir="ltr" />
        <UiTextarea v-model="text.description_ar" :label="t('tasks.description')" :rows="6" />
        <div class="flex justify-end gap-2">
          <UiButton variant="outline" size="sm" @click="editing = false">{{ t('projects.cancel') }}</UiButton>
          <UiButton type="submit" size="sm" :loading="saving">{{ t('projects.save') }}</UiButton>
        </div>
      </form>
      <div v-else>
        <div class="flex items-start gap-2">
          <h2 class="flex-1 text-xl font-bold leading-snug text-slate-900 dark:text-white">{{ field(task, 'title') }}</h2>
          <button v-if="editable" type="button" class="icon-btn-sm" :title="t('tasks.edit_task')" :aria-label="t('tasks.edit_task')" @click="edit"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
        </div>
        <p v-if="field(task, 'description')" class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">{{ field(task, 'description') }}</p>
      </div>

      <div v-if="claimable || mine || editable" class="flex flex-wrap gap-2">
        <UiButton v-if="claimable" size="sm" @click="act(() => api.post(`/tasks/${task?.id}/claim`))"><Hand class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.claim_task') }}</UiButton>
        <UiButton v-if="mine && task.status !== 'done'" size="sm" @click="update({ status: 'done' })"><Check class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.finish') }}</UiButton>
        <UiButton v-if="mine" size="sm" variant="outline" @click="act(() => api.post(`/tasks/${task?.id}/release`))"><Undo2 class="w-3.5 h-3.5 rtl:-scale-x-100" aria-hidden="true" />{{ t('projects.release_task') }}</UiButton>
        <UiButton v-if="editable" size="sm" variant="outline" :loading="suggesting" @click="askSuggestion"><Sparkles class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.estimate') }}</UiButton>
      </div>
      <TaskSuggestion v-if="suggestion" :suggestion="suggestion" @apply="applySuggestion" />

      <fieldset :key="renderKey" :disabled="!editable" class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-3 min-w-0">
        <legend class="sr-only">{{ t('work.details') }}</legend>
        <UiSelect :model-value="task.status" :label="t('tasks.status')" :options="options(TASK_STATUSES, 'status')" @update:model-value="update({ status: $event })" />
        <UiSelect :model-value="task.assignee_id ?? ''" :label="t('tasks.assignee')" :options="peopleOptions" @update:model-value="pick('assignee_id', $event)" />
        <UiSelect :model-value="task.priority" :label="t('tasks.priority')" :options="options(PRIORITIES, 'priority')" @update:model-value="update({ priority: $event })" />
        <UiSelect :model-value="task.type ?? ''" :label="t('work.type')" :options="[none, ...options(TASK_TYPES, 'work.types')]" @update:model-value="update({ type: $event || null })" />
        <UiSelect :model-value="task.points ?? ''" :label="t('work.points')" :options="[none, ...TASK_POINTS.map((p) => ({ value: p, label: String(p) }))]" @update:model-value="pick('points', $event)" />
        <UiInput :model-value="task.estimated_hours ?? ''" type="number" min="0" step="0.5" :label="t('projects.estimated_hours')" @change="update({ estimated_hours: ($event.target as HTMLInputElement).value === '' ? null : Number(($event.target as HTMLInputElement).value) })" />
        <UiInput :model-value="task.due_date ?? ''" type="date" :label="t('tasks.due_date')" @change="setDueDate(($event.target as HTMLInputElement).value)" />
        <UiSelect v-if="sprintOptions.length > 1" :model-value="task.sprint_id ?? ''" :label="t('projects.sprint')" :options="sprintOptions" @update:model-value="pick('sprint_id', $event)" />
        <UiSelect v-if="milestoneOptions.length > 1" :model-value="task.milestone_id ?? ''" :label="t('projects.milestone')" :options="milestoneOptions" @update:model-value="pick('milestone_id', $event)" />
      </fieldset>

      <TaskSection :title="t('tasks.subtasks')" :icon="ListChecks" :note="task.subtasks.length ? `${task.subtasks.filter((s) => s.status === 'done').length}/${task.subtasks.length}` : undefined">
        <ul v-if="task.subtasks.length" class="mb-3 space-y-1">
          <li v-for="sub in task.subtasks" :key="`${sub.id}-${renderKey}`">
            <label class="flex items-center gap-3 px-2 py-1.5 rounded-lg text-sm hover:bg-slate-50 dark:hover:bg-white/[0.03]">
              <input type="checkbox" class="h-4 w-4 rounded accent-primary-600" :checked="sub.status === 'done'" :disabled="auth.isGuest.value" @change="toggleSubtask(sub)" />
              <span :class="sub.status === 'done' ? 'line-through text-slate-500 dark:text-slate-400' : 'text-slate-800 dark:text-slate-200'">{{ field(sub, 'title') }}</span>
            </label>
          </li>
        </ul>
        <form v-if="!auth.isGuest.value" class="flex gap-2" @submit.prevent="addSubtask">
          <input v-model="newSubtask" type="text" maxlength="255" class="field h-9 px-3" :placeholder="t('tasks.add_subtask')" :aria-label="t('tasks.add_subtask')" />
          <UiButton type="submit" size="sm" variant="outline" class="!h-9" :disabled="!newSubtask.trim()"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('work.add') }}</UiButton>
        </form>
      </TaskSection>

      <TaskTime v-if="!auth.isGuest.value" :task="task" :act="act" />

      <TaskSection v-if="editable || task.dependencies.length || task.dependents.length" :title="t('tasks.dependencies')" :icon="GitBranch">
        <template #action>
          <button v-if="editable && !linking" type="button" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline" @click="startLinking">{{ t('tasks.add_dependency') }}</button>
        </template>
        <select v-if="linking" class="field h-10 px-3 mb-3 dark:bg-[#0F1628]" :aria-label="t('work.waits_for')" @change="link">
          <option value="">{{ t('work.choose_task') }}</option>
          <option v-for="c in candidates" :key="c.id" :value="c.id">{{ c.code }} · {{ field(c, 'title') }}</option>
        </select>
        <p v-if="!task.dependencies.length && !task.dependents.length" class="text-sm text-slate-500 dark:text-slate-400">{{ t('work.no_dependencies') }}</p>
        <ul class="space-y-1 text-sm">
          <li v-for="d in task.dependencies" :key="d.id" class="flex items-center gap-2">
            <span class="text-slate-500 dark:text-slate-400 shrink-0">{{ t('work.waits_for') }}</span>
            <button type="button" class="truncate text-start text-slate-800 dark:text-slate-200 hover:text-primary-600" @click="taskId = d.id">{{ field(d, 'title') }}</button>
            <UiBadge :status="d.status">{{ t(`status.${d.status}`) }}</UiBadge>
            <button v-if="editable" type="button" class="icon-btn-sm ms-auto hover:!text-rose-600" :aria-label="`${t('work.unlink')}: ${d.code}`" @click="act(() => api.delete(`/tasks/${task?.id}/dependencies/${d.id}`))"><X class="w-4 h-4" aria-hidden="true" /></button>
          </li>
          <li v-for="d in task.dependents" :key="d.id" class="flex items-center gap-2 min-h-8">
            <span class="text-slate-500 dark:text-slate-400 shrink-0">{{ t('work.holds_up') }}</span>
            <button type="button" class="truncate text-start text-slate-800 dark:text-slate-200 hover:text-primary-600" @click="taskId = d.id">{{ field(d, 'title') }}</button>
          </li>
        </ul>
      </TaskSection>

      <TaskSection v-if="editable || task.attachments.length" :title="t('tasks.attachments')" :icon="Paperclip">
        <template #action>
          <label v-if="editable" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline cursor-pointer focus-within:outline focus-within:outline-2 rounded">
            {{ saving ? t('app.loading') : t('work.upload') }}
            <input type="file" class="sr-only" accept=".pdf,.docx,.xlsx,.png,.jpg,.jpeg,.webp,.zip" :disabled="saving" @change="upload" />
          </label>
        </template>
        <ul v-if="task.attachments.length" class="space-y-1 text-sm">
          <li v-for="file in task.attachments" :key="file.id">
            <button type="button" class="w-full flex items-center gap-2 px-2 h-9 rounded-lg text-start text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.03]" @click="download(file)">
              <Download class="w-4 h-4 text-slate-400 shrink-0" aria-hidden="true" /><bdi class="truncate">{{ file.filename }}</bdi>
              <span class="ms-auto text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap" dir="ltr">{{ Math.max(1, Math.round(file.size_bytes / 1024)) }} KB</span>
            </button>
          </li>
        </ul>
        <p v-else class="text-sm text-slate-500 dark:text-slate-400">{{ t('work.upload_hint') }}</p>
      </TaskSection>

      <TaskComments :task="task" :people="people" :act="act" />
    </div>
  </UiDrawer>
</template>
