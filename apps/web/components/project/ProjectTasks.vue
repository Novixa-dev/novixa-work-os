<script setup lang="ts">
import { CheckSquare, LayoutGrid, List as ListIcon, Plus, Search, Sparkles } from 'lucide-vue-next'
import type { ProjectTask, TaskStatus } from '~/types/project'
import { STATUS_DOT, TASK_STATUSES } from '~/utils/project-options'
import { isOpenTask } from '~/utils/project-stats'
import { byBoardOrder, type TaskPlacement } from '~/utils/task-board'

const filter = defineModel<string>('filter', { default: 'all' })

const { api, project, projectId, tasks, users, run, refresh, moveTask, canUpdate, canContribute, canEditTask } = useProjectHub()
const auth = useAuth()
const { t } = useI18n()
const { field, date } = useLocalized()

const FILTERS = ['all', 'open', 'mine', 'unassigned', 'overdue', 'done']
const GROUPS = ['status', 'sprint', 'assignee'] as const
const view = ref<'board' | 'list'>('board')
const group = ref<(typeof GROUPS)[number]>('status')
const search = ref('')
const sprintFilter = ref('')
const formOpen = ref(false)
const openId = ref<number | null>(null)
const estimating = ref(false)
const adding = ref<string | null>(null)
const quickTitle = ref('')

const visible = computed(() => {
  const query = search.value.trim().toLowerCase()
  return tasks.value.filter((task) => {
    if (query && ![task.code, task.title_ar, task.title_en].some((text) => text?.toLowerCase().includes(query))) return false
    if (sprintFilter.value === 'none' && task.sprint_id !== null) return false
    if (sprintFilter.value && sprintFilter.value !== 'none' && String(task.sprint_id) !== sprintFilter.value) return false
    switch (filter.value) {
      case 'open': return isOpenTask(task)
      case 'mine': return task.assignee_id === auth.user.value?.id
      case 'unassigned': return task.assignee_id === null && isOpenTask(task)
      case 'overdue': return task.is_overdue
      case 'done': return task.status === 'done'
      default: return true
    }
  })
})

const sprintNames = computed(() => new Map((project.value?.sprints ?? []).map((s) => [s.id, field(s, 'name')])))
const unestimated = computed(() => tasks.value.filter((task) => task.points === null).length)
const people = computed(() => {
  const known = new Map((project.value?.members ?? []).map((m) => [m.id, m]))
  for (const task of tasks.value) if (task.assignee && !known.has(task.assignee.id)) known.set(task.assignee.id, task.assignee)
  return [...known.values()]
})

// Column keys carry the value a dropped card gets: "3" is an id, "" means none.
const columns = computed(() => {
  const all = [...visible.value].sort(byBoardOrder)
  const column = (key: string, title: string, items: ProjectTask[], dot?: string) => {
    const points = items.reduce((sum, task) => sum + (task.points ?? 0), 0)
    return { key, title, items, dot, note: points ? t('work.points_short', { points }) : undefined }
  }
  if (group.value === 'sprint') {
    const sprints = (project.value?.sprints ?? []).filter((s) => s.status !== 'completed' || all.some((task) => task.sprint_id === s.id))
    return [
      column('', t('projects.no_sprint'), all.filter((task) => task.sprint_id === null)),
      ...sprints.map((s) => column(String(s.id), field(s, 'name'), all.filter((task) => task.sprint_id === s.id), s.status === 'active' ? 'bg-blue-500' : 'bg-slate-400')),
    ]
  }
  if (group.value === 'assignee') {
    return [
      column('', t('projects.no_assignee'), all.filter((task) => task.assignee_id === null)),
      ...people.value.map((p) => column(String(p.id), p.name, all.filter((task) => task.assignee_id === p.id))),
    ]
  }
  return TASK_STATUSES
    .map((status) => column(status, t(`status.${status}`), all.filter((task) => task.status === status), STATUS_DOT[status]))
    .filter((c) => c.key !== 'cancelled' || c.items.length)
})

const views = computed(() => [
  { value: 'board' as const, label: t('tasks.kanban_view'), icon: LayoutGrid },
  { value: 'list' as const, label: t('tasks.list_view'), icon: ListIcon },
])

function placement(column: string): TaskPlacement {
  if (group.value === 'status') return { status: column as TaskStatus }
  return { [group.value === 'sprint' ? 'sprint_id' : 'assignee_id']: Number(column) || null }
}

async function estimateAll() {
  estimating.value = true
  await run(() => api.post(`/projects/${projectId}/estimate-tasks`))
  estimating.value = false
}

async function quickAdd(column: string) {
  const title = quickTitle.value.trim()
  if (!title) return
  const sprint = Number(sprintFilter.value) || null
  const ok = await run(() => api.post('/tasks', { title_ar: title, project_id: Number(projectId), sprint_id: sprint, ...placement(column) }))
  if (ok) quickTitle.value = '' // stays open for the next one
}

function startAdding(column: string) {
  adding.value = column
  quickTitle.value = ''
}

const vFocus = { mounted: (el: HTMLElement) => el.focus() }
</script>

<template>
  <div class="space-y-4">
    <div class="surface p-3 space-y-3">
      <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
        <div class="relative flex-1">
          <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
          <input v-model="search" type="search" class="field h-10 ps-10 pe-3.5" :placeholder="t('projects.search_tasks')" :aria-label="t('projects.search_tasks')" />
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <select v-if="project?.sprints?.length" v-model="sprintFilter" class="field h-10 px-3 !w-auto flex-1 sm:flex-none sm:max-w-[13rem] cursor-pointer dark:bg-[#0F1628]" :aria-label="t('projects.sprint')">
            <option value="">{{ t('projects.all_sprints') }}</option>
            <option v-for="s in project.sprints" :key="s.id" :value="String(s.id)">{{ field(s, 'name') }}</option>
            <option value="none">{{ t('projects.no_sprint') }}</option>
          </select>
          <select v-if="view === 'board'" v-model="group" class="field h-10 px-3 !w-auto flex-1 sm:flex-none cursor-pointer dark:bg-[#0F1628]" :aria-label="t('work.group_by')">
            <option v-for="g in GROUPS" :key="g" :value="g">{{ t(`work.groups.${g}`) }}</option>
          </select>
          <div class="flex items-center h-10 p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" role="group">
            <button
              v-for="v in views"
              :key="v.value"
              type="button"
              class="h-8 w-8 inline-flex items-center justify-center rounded-lg transition-all"
              :class="view === v.value ? 'bg-white dark:bg-white/[0.1] text-primary-600 dark:text-white shadow-soft' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
              :title="v.label"
              :aria-label="v.label"
              :aria-pressed="view === v.value"
              @click="view = v.value"
            >
              <component :is="v.icon" class="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
          <UiButton v-if="canContribute" @click="formOpen = true"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-1">
        <div class="flex flex-wrap gap-1" role="group" :aria-label="t('projects.filter_tasks')">
          <button
            v-for="f in FILTERS"
            :key="f"
            type="button"
            class="px-3 h-8 rounded-lg text-xs font-medium transition-colors"
            :class="filter === f ? 'bg-primary-50 dark:bg-primary-500/15 text-primary-700 dark:text-primary-300' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/[0.05]'"
            :aria-pressed="filter === f"
            @click="filter = f"
          >{{ t(`projects.filters.${f}`) }}</button>
        </div>
        <UiButton v-if="canUpdate && unestimated" variant="ghost" size="sm" class="ms-auto" :loading="estimating" @click="estimateAll"><Sparkles class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.estimate_all', { count: unestimated }) }}</UiButton>
      </div>
    </div>

    <ProjectEmpty v-if="!tasks.length || (view === 'list' && !visible.length)" :icon="CheckSquare" :title="t(tasks.length ? 'tasks.empty_tasks' : 'projects.no_tasks')">
      <UiButton v-if="canContribute && !tasks.length" @click="formOpen = true"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
    </ProjectEmpty>

    <UiBoard
      v-else-if="view === 'board'"
      :key="group"
      :columns="columns"
      :label="t('tasks.kanban_view')"
      :empty="t('work.drop_here')"
      :can-move="canEditTask"
      @move="({ item, column, orderedIds }) => moveTask(item, placement(column), orderedIds)"
    >
      <template #card="{ item }"><TaskCard :task="item" :show-status="group !== 'status'" @open="openId = item.id" /></template>
      <template #footer="{ column }">
        <form v-if="canContribute && adding === column.key" class="mt-2" @submit.prevent="quickAdd(column.key)">
          <input v-model="quickTitle" v-focus type="text" maxlength="255" class="field h-10 px-3" :placeholder="t('work.quick_add_placeholder')" :aria-label="t('tasks.task_title')" @keydown.esc="adding = null" @blur="quickTitle || (adding = null)" />
        </form>
        <button v-else-if="canContribute && column.key !== 'cancelled'" type="button" class="mt-2 w-full h-9 px-2 flex items-center gap-1.5 rounded-lg text-xs font-medium text-slate-500 dark:text-slate-400 hover:bg-slate-200/60 dark:hover:bg-white/[0.05] hover:text-slate-800 dark:hover:text-slate-200" @click="startAdding(column.key)"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</button>
      </template>
    </UiBoard>

    <template v-else>
      <!-- A table hides its last columns on a phone, so small screens get cards. -->
      <ul class="md:hidden space-y-2.5">
        <li v-for="task in visible" :key="task.id"><TaskCard :task="task" show-status @open="openId = task.id" /></li>
      </ul>
      <div class="hidden md:block surface overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-white/[0.06]">
            <tr>
              <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.task_title') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.priority') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('work.points') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.assignee') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.due_date') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.status') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
            <tr v-for="task in visible" :key="task.id" class="hover:bg-slate-50/80 dark:hover:bg-white/[0.025] transition-colors">
              <td class="py-3 px-4 min-w-[240px]">
                <button type="button" class="text-start font-medium text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400" @click="openId = task.id">{{ field(task, 'title') }}</button>
                <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5"><bdi class="font-mono">{{ task.code }}</bdi><template v-if="task.sprint_id"> · {{ sprintNames.get(task.sprint_id) }}</template></span>
              </td>
              <td class="py-3 px-4"><UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge></td>
              <td class="py-3 px-4"><TaskPoints :points="task.points" :auto="task.estimate_source === 'auto'" /></td>
              <td class="py-3 px-4 whitespace-nowrap text-slate-700 dark:text-slate-300">{{ task.assignee?.name || t('projects.no_assignee') }}</td>
              <td class="py-3 px-4 whitespace-nowrap" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-medium' : 'text-slate-500 dark:text-slate-400'">
                {{ date(task.due_date) }}<span v-if="task.is_overdue" class="sr-only">, {{ t('projects.filters.overdue') }}</span>
              </td>
              <td class="py-3 px-4"><ProjectTaskActions :task="task" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <TaskForm v-model="formOpen" :project="project" :people="users" :sprint-id="Number(sprintFilter) || null" @created="refresh" />
    <TaskDrawer v-model:task-id="openId" :project="project" :people="users" @changed="refresh" />
  </div>
</template>
