<script setup lang="ts">
import { CheckSquare, LayoutGrid, List as ListIcon, Plus, Search } from 'lucide-vue-next'
import type { ProjectTask } from '~/types/project'
import { TASK_STATUSES } from '~/utils/project-options'
import { isOpenTask } from '~/utils/project-stats'

const filter = defineModel<string>('filter', { default: 'all' })

const { project, tasks, canContribute } = useProjectHub()
const auth = useAuth()
const { t } = useI18n()
const { field, date } = useLocalized()

const FILTERS = ['all', 'open', 'mine', 'unassigned', 'overdue', 'done']
const view = ref<'list' | 'board'>('list')
const search = ref('')
const sprintFilter = ref('')

const formOpen = ref(false)
const editing = ref<ProjectTask | null>(null)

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
const views = computed(() => [
  { value: 'list' as const, label: t('tasks.list_view'), icon: ListIcon },
  { value: 'board' as const, label: t('tasks.kanban_view'), icon: LayoutGrid },
])

function openForm(task: ProjectTask | null) {
  editing.value = task
  formOpen.value = true
}
</script>

<template>
  <div class="space-y-4">
    <div class="surface p-3 space-y-3">
      <div class="flex flex-col md:flex-row md:items-center gap-2.5">
        <div class="relative flex-1">
          <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
          <input v-model="search" type="search" class="field h-10 ps-10 pe-3.5" :placeholder="t('projects.search_tasks')" :aria-label="t('projects.search_tasks')" />
        </div>
        <select v-if="project?.sprints?.length" v-model="sprintFilter" class="field h-10 px-3 md:w-56 cursor-pointer dark:bg-[#0F1628]" :aria-label="t('projects.sprint')">
          <option value="">{{ t('projects.all_sprints') }}</option>
          <option v-for="s in project.sprints" :key="s.id" :value="String(s.id)">{{ field(s, 'name') }}</option>
          <option value="none">{{ t('projects.no_sprint') }}</option>
        </select>
        <div class="flex items-center justify-between gap-2.5">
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
          <UiButton v-if="canContribute" @click="openForm(null)"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
        </div>
      </div>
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
    </div>

    <ProjectEmpty v-if="!visible.length" :icon="CheckSquare" :title="t(tasks.length ? 'tasks.empty_tasks' : 'projects.no_tasks')">
      <UiButton v-if="canContribute && !tasks.length" @click="openForm(null)"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
    </ProjectEmpty>

    <div v-else-if="view === 'list'" class="surface overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-white/[0.06]">
          <tr>
            <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.task_title') }}</th>
            <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.priority') }}</th>
            <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.assignee') }}</th>
            <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.due_date') }}</th>
            <th scope="col" class="py-3 px-4 text-start">{{ t('tasks.status') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
          <tr v-for="task in visible" :key="task.id" class="hover:bg-slate-50/80 dark:hover:bg-white/[0.025] transition-colors">
            <td class="py-3 px-4 min-w-[240px]">
              <NuxtLink :to="{ path: '/tasks', query: { code: task.code } }" class="font-medium text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ field(task, 'title') }}</NuxtLink>
              <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5"><bdi class="font-mono">{{ task.code }}</bdi><template v-if="task.sprint_id"> · {{ sprintNames.get(task.sprint_id) }}</template></span>
            </td>
            <td class="py-3 px-4"><UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge></td>
            <td class="py-3 px-4 whitespace-nowrap text-slate-700 dark:text-slate-300">{{ task.assignee?.name || t('projects.no_assignee') }}</td>
            <td class="py-3 px-4 whitespace-nowrap" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-medium' : 'text-slate-500 dark:text-slate-400'">
              {{ date(task.due_date) }}<span v-if="task.is_overdue" class="sr-only">, {{ t('projects.filters.overdue') }}</span>
            </td>
            <td class="py-3 px-4"><ProjectTaskActions :task="task" @edit="openForm" /></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else class="flex gap-4 overflow-x-auto pb-3" tabindex="0" role="group" :aria-label="t('tasks.kanban_view')">
      <section v-for="status in TASK_STATUSES" :key="status" class="w-72 shrink-0 rounded-2xl bg-slate-50 dark:bg-white/[0.02] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.05] p-3">
        <h3 class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-200 mb-3">
          {{ t(`status.${status}`) }}
          <span class="tabular-nums text-slate-500 dark:text-slate-400">{{ visible.filter((x) => x.status === status).length }}</span>
        </h3>
        <ul class="space-y-2.5">
          <li v-for="task in visible.filter((x) => x.status === status)" :key="task.id" class="surface p-3 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <bdi class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ task.code }}</bdi>
              <UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge>
            </div>
            <NuxtLink :to="{ path: '/tasks', query: { code: task.code } }" class="block text-sm font-medium leading-snug text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ field(task, 'title') }}</NuxtLink>
            <p class="flex items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
              <span class="truncate">{{ task.assignee?.name || t('projects.no_assignee') }}</span>
              <span v-if="task.due_date" class="shrink-0" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-medium' : ''">{{ date(task.due_date) }}</span>
            </p>
            <ProjectTaskActions :task="task" @edit="openForm" />
          </li>
        </ul>
      </section>
    </div>

    <ProjectTaskForm v-model="formOpen" :task="editing" :sprint-id="Number(sprintFilter) || null" />
  </div>
</template>
