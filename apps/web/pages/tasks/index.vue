<script setup lang="ts">
import { Hand, LayoutGrid, List as ListIcon, ListTodo, Plus, Search } from 'lucide-vue-next'
import type { PersonRef, ProjectTask, TaskStatus } from '~/types/project'
import { PRIORITIES, STATUS_DOT, TASK_STATUSES } from '~/utils/project-options'
import { applyDrop, byBoardOrder } from '~/utils/task-board'

const PAGE_SIZE = 100

const { t } = useI18n()
const { field, date, options } = useLocalized()
const auth = useAuth()
const api = useApi()
const route = useRoute()
const router = useRouter()
const canEditTask = useTaskAccess()

const view = ref<'board' | 'list'>('board')
const loading = ref(true)
const loadingMore = ref(false)
const failed = ref(false)
const tasks = ref<ProjectTask[]>([])
const total = ref(0)
const page = ref(1)
const people = ref<PersonRef[]>([])
const formOpen = ref(false)
const openId = ref<number | null>(null)

const search = ref('')
const status = ref('')
const priority = ref('')
const assignee = ref('')

const statusOptions = computed(() => [{ value: '', label: t('projects.all_statuses') }, ...options(TASK_STATUSES, 'status')])
const priorityOptions = computed(() => [{ value: '', label: t('work.all_priorities') }, ...options(PRIORITIES, 'priority')])
const views = computed(() => [
  { value: 'board' as const, label: t('tasks.kanban_view'), icon: LayoutGrid },
  { value: 'list' as const, label: t('tasks.list_view'), icon: ListIcon },
])

function fetchPage(number: number) {
  return api.get<{ data: ProjectTask[]; meta: { total: number } }>('/tasks', {
    params: {
      page: number,
      per_page: PAGE_SIZE,
      search: search.value.trim() || undefined,
      status: status.value || undefined,
      priority: priority.value || undefined,
      unassigned: assignee.value === 'none' ? 1 : undefined,
      assignee_id: Number(assignee.value) || undefined,
    },
  })
}

let latestRequest = 0

async function load() {
  const request = ++latestRequest
  failed.value = false
  try {
    const res = await fetchPage(1)
    if (request !== latestRequest) return // a newer search already replaced this one
    tasks.value = res.data
    total.value = res.meta.total
    page.value = 1
  } catch {
    if (request === latestRequest) failed.value = true
  } finally {
    if (request === latestRequest) loading.value = false
  }
}

async function loadMore() {
  loadingMore.value = true
  try {
    const res = await fetchPage(page.value + 1)
    tasks.value = [...tasks.value, ...res.data]
    total.value = res.meta.total
    page.value++
  } catch {
    // toasted by useApi
  } finally {
    loadingMore.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(load, 300)
})
watch([status, priority, assignee], load)
onBeforeUnmount(() => clearTimeout(searchTimer))

const columns = computed(() => {
  const all = [...tasks.value].sort(byBoardOrder)
  return TASK_STATUSES
    .map((key) => ({ key: key as string, title: t(`status.${key}`), dot: STATUS_DOT[key], items: all.filter((task) => task.status === key) }))
    .filter((column) => column.key !== 'cancelled' || column.items.length)
})

async function move(task: ProjectTask, column: string, orderedIds: number[]) {
  const before = tasks.value
  const placement = { status: column as TaskStatus }
  tasks.value = applyDrop(before, task.id, placement, orderedIds)
  try {
    await api.patch(`/tasks/${task.id}/move`, { ...placement, ordered_ids: orderedIds })
  } catch {
    tasks.value = before
  }
}

/** Notifications and search link to a task by its code. */
async function openFromLink() {
  const code = String(route.query.code ?? '')
  if (!code) return
  try {
    const res = await api.get<{ data: ProjectTask[] }>('/tasks', { params: { search: code, include_subtasks: 1 } })
    openId.value = res.data.find((task) => task.code === code)?.id ?? null
  } catch {
    // toasted by useApi
  }
}

watch(() => route.query.code, openFromLink)
watch(openId, (id) => {
  if (id === null && route.query.code) router.replace({ query: {} })
})

useLiveSync('tasks', load, { pollMs: 30_000 })

onMounted(async () => {
  load()
  openFromLink()
  if (auth.isGuest.value) return
  try {
    people.value = (await api.get<{ data: PersonRef[] }>('/users', { silent: true })).data
  } catch {
    // the page works without the list of people
  }
})
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
          {{ t('tasks.title') }}
          <span v-if="!loading" class="inline-flex items-center h-6 px-2 rounded-full text-xs font-semibold tabular-nums bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]">{{ total }}</span>
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">{{ t('work.tasks_hint') }}</p>
      </div>
      <div class="flex items-center gap-2.5">
        <div class="flex items-center h-10 p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" role="group" :aria-label="t('projects.view_mode')">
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
          ><component :is="v.icon" class="w-4 h-4" aria-hidden="true" /></button>
        </div>
        <UiButton v-if="!auth.isGuest.value" @click="formOpen = true"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('tasks.create_task') }}</UiButton>
      </div>
    </div>

    <div class="surface flex flex-col lg:flex-row lg:items-center gap-2.5 p-2.5">
      <div class="relative flex-1">
        <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
        <input v-model="search" type="search" class="field h-10 ps-10 pe-3.5" :placeholder="t('projects.search_tasks')" :aria-label="t('projects.search_tasks')" />
      </div>
      <div class="grid grid-cols-2 sm:flex gap-2.5">
        <select v-model="status" class="field h-10 px-3 sm:!w-auto cursor-pointer dark:bg-[#0F1628]" :aria-label="t('tasks.status')">
          <option v-for="o in statusOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
        <select v-model="priority" class="field h-10 px-3 sm:!w-auto cursor-pointer dark:bg-[#0F1628]" :aria-label="t('tasks.priority')">
          <option v-for="o in priorityOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
        <select v-if="people.length" v-model="assignee" class="field h-10 px-3 sm:!w-auto cursor-pointer dark:bg-[#0F1628]" :aria-label="t('tasks.assignee')">
          <option value="">{{ t('work.all_people') }}</option>
          <option value="none">{{ t('work.available') }}</option>
          <option v-for="p in people" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3" role="status">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="n in 4" :key="n" class="skeleton h-64 rounded-2xl" aria-hidden="true" />
    </div>
    <ProjectEmpty v-else-if="failed" :icon="ListTodo" :title="t('app.error')"><UiButton variant="outline" @click="load">{{ t('app.retry') }}</UiButton></ProjectEmpty>
    <ProjectEmpty v-else-if="!tasks.length" :icon="ListTodo" :title="t('tasks.empty_tasks')" />

    <UiBoard
      v-else-if="view === 'board'"
      :columns="columns"
      :label="t('tasks.kanban_view')"
      :empty="t('work.drop_here')"
      :can-move="canEditTask"
      @move="({ item, column, orderedIds }) => move(item, column, orderedIds)"
    >
      <template #card="{ item }"><TaskCard :task="item" show-project @open="openId = item.id" /></template>
    </UiBoard>

    <ul v-else class="surface divide-y divide-slate-100 dark:divide-white/[0.05]">
      <li v-for="task in tasks" :key="task.id" class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 hover:bg-slate-50/80 dark:hover:bg-white/[0.025]">
        <div class="min-w-0">
          <button type="button" class="text-start text-sm font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400" @click="openId = task.id">{{ field(task, 'title') }}</button>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            <bdi class="font-mono">{{ task.code }}</bdi><template v-if="task.project"> · {{ field(task.project, 'name') }}</template> ·
            <span v-if="task.assignee">{{ task.assignee.name }}</span>
            <span v-else class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400"><Hand class="w-3 h-3" aria-hidden="true" />{{ t('work.available') }}</span>
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
          <span v-if="task.due_date" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-slate-500 dark:text-slate-400'">{{ date(task.due_date) }}</span>
          <TaskPoints :points="task.points" :auto="task.estimate_source === 'auto'" />
          <UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge>
          <UiBadge :status="task.status" dot>{{ t(`status.${task.status}`) }}</UiBadge>
        </div>
      </li>
    </ul>

    <UiLoadMore :shown="tasks.length" :total="total" :loading="loadingMore" @more="loadMore" />

    <TaskForm v-model="formOpen" :people="people" @created="load" />
    <TaskDrawer v-model:task-id="openId" :people="people" @changed="load" />
  </div>
</template>
