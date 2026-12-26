<script setup lang="ts">
import { CheckCheck, Circle, Sun } from 'lucide-vue-next'
import type { PersonRef, ProjectTask } from '~/types/project'

const TABS = ['my_day', 'my_tasks', 'overdue', 'assigned_by_me'] as const
type Tab = (typeof TABS)[number]
type MyTask = ProjectTask & { is_my_day: boolean }

const api = useApi()
const auth = useAuth()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const { field, date } = useLocalized()

const lists = ref<Partial<Record<Tab, MyTask[]>>>({})
const people = ref<PersonRef[]>([])
const loading = ref(true)
const openId = ref<number | null>(null)

const activeTab = computed<Tab>({
  get: () => TABS.find((tab) => tab === route.query.tab) ?? 'my_day',
  set: (tab) => router.replace({ query: { ...route.query, tab } }),
})
const tasks = computed(() => lists.value[activeTab.value] ?? [])

async function load() {
  try {
    lists.value = await api.get<Record<Tab, MyTask[]>>('/tasks/my-work')
  } catch {
    // toasted by useApi
  } finally {
    loading.value = false
  }
}

async function change(request: Promise<unknown>) {
  try {
    await request
    await load()
  } catch {
    // toasted by useApi
  }
}

useLiveSync('tasks', load, { pollMs: 30_000 })

onMounted(async () => {
  load()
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
    <div>
      <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">{{ t('nav.my_work') }}</h1>
      <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">{{ t('work.my_work_hint') }}</p>
    </div>

    <div class="flex gap-1.5 overflow-x-auto" role="group" :aria-label="t('nav.my_work')">
      <button
        v-for="tab in TABS"
        :key="tab"
        type="button"
        class="h-9 px-3.5 rounded-xl text-sm font-semibold whitespace-nowrap inline-flex items-center gap-2 transition-colors"
        :class="activeTab === tab ? 'bg-primary-600 text-white' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/[0.05]'"
        :aria-pressed="activeTab === tab"
        @click="activeTab = tab"
      >{{ t(`nav.${tab}`) }}<span class="text-xs tabular-nums opacity-80">{{ lists[tab]?.length ?? 0 }}</span></button>
    </div>

    <div v-if="loading" class="skeleton h-56 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
    <ProjectEmpty v-else-if="!tasks.length" :icon="CheckCheck" :title="t(activeTab === 'my_day' ? 'work.my_day_empty' : 'work.my_work_empty')" />

    <ul v-else class="surface divide-y divide-slate-100 dark:divide-white/[0.05]">
      <li v-for="task in tasks" :key="task.id" class="px-4 py-3 flex items-start gap-3 hover:bg-slate-50/80 dark:hover:bg-white/[0.025]">
        <button v-if="task.assignee_id === auth.user.value?.id" type="button" class="icon-btn-sm shrink-0 hover:!text-emerald-600" :title="t('work.finish')" :aria-label="`${t('work.finish')}: ${task.code}`" @click="change(api.patch(`/tasks/${task.id}/status`, { status: 'done' }))"><Circle class="w-4 h-4" aria-hidden="true" /></button>
        <div class="flex-1 min-w-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="min-w-0">
            <button type="button" class="text-start text-sm font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400" @click="openId = task.id">{{ field(task, 'title') }}</button>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><bdi class="font-mono">{{ task.code }}</bdi><template v-if="task.project"> · {{ field(task.project, 'name') }}</template></p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
            <span v-if="task.due_date" :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-slate-500 dark:text-slate-400'">{{ date(task.due_date) }}</span>
            <TaskPoints :points="task.points" :auto="task.estimate_source === 'auto'" />
            <UiBadge :priority="task.priority">{{ t(`priority.${task.priority}`) }}</UiBadge>
            <UiBadge :status="task.status" dot>{{ t(`status.${task.status}`) }}</UiBadge>
          </div>
        </div>
        <button type="button" class="icon-btn-sm shrink-0" :class="task.is_my_day ? '!text-amber-500' : ''" :title="t('tasks.toggle_my_day')" :aria-label="`${t('tasks.toggle_my_day')}: ${task.code}`" :aria-pressed="task.is_my_day" @click="change(api.patch(`/tasks/${task.id}/my-day`))"><Sun class="w-4 h-4" aria-hidden="true" /></button>
      </li>
    </ul>

    <TaskDrawer v-model:task-id="openId" :people="people" @changed="load" />
  </div>
</template>
