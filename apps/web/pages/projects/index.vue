<script setup lang="ts">
import {
  Archive,
  ArrowLeft,
  ArrowRight,
  Boxes,
  Building2,
  CheckCircle2,
  CheckSquare,
  ChevronDown,
  Clock,
  Flame,
  FolderKanban,
  Layers,
  Columns3,
  LayoutGrid,
  List as ListIcon,
  Plus,
  RotateCcw,
  Search,
  Upload,
} from 'lucide-vue-next'
import type { PersonRef, Project, ProjectStatus } from '~/types/project'
import { PORTFOLIO, portfolioColumn } from '~/utils/portfolio'
import { PROJECT_STATUSES, PROJECT_TYPES } from '~/utils/project-options'

const PAGE_SIZE = 100

const { t, isRtl } = useI18n()
const { field, date, options } = useLocalized()
const api = useApi()
const { confirm } = useConfirm()
const auth = useAuth()
const router = useRouter()

const loading = ref(true)
const loadingMore = ref(false)
const failed = ref(false)
const projects = ref<Project[]>([])
const projectsTotal = ref(0)
const page = ref(1)
const users = ref<PersonRef[]>([])

const searchQuery = ref('')
const selectedStatus = ref('')
const selectedType = ref('')
const viewMode = ref<'board' | 'grid' | 'table'>('board')
const createOpen = ref(false)
const importOpen = ref(false)

const statusOptions = computed(() => [{ value: '', label: t('projects.all_statuses') }, ...options(PROJECT_STATUSES, 'status')])
const typeOptions = computed(() => [{ value: '', label: t('projects.all_types') }, ...options(PROJECT_TYPES, 'projects.types')])
const filtered = computed(() => Boolean(searchQuery.value || selectedStatus.value || selectedType.value))

function fetchPage(number: number) {
  return api.get<{ data: Project[]; meta: { total: number } }>('/projects', {
    params: {
      page: number,
      per_page: PAGE_SIZE,
      status: selectedStatus.value || undefined,
      type: selectedType.value || undefined,
      search: searchQuery.value.trim() || undefined,
    },
  })
}

let latestRequest = 0

async function fetchProjects() {
  const request = ++latestRequest
  failed.value = false
  try {
    const res = await fetchPage(1)
    if (request !== latestRequest) return // a newer search already replaced this one
    projects.value = res.data
    projectsTotal.value = res.meta.total
    page.value = 1
  } catch {
    if (request === latestRequest) failed.value = true
  } finally {
    if (request === latestRequest) loading.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(searchQuery, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchProjects, 300)
})
watch([selectedStatus, selectedType], fetchProjects)
onBeforeUnmount(() => clearTimeout(searchTimer))

async function loadMoreProjects() {
  loadingMore.value = true
  try {
    const res = await fetchPage(page.value + 1)
    projects.value = [...projects.value, ...res.data]
    projectsTotal.value = res.meta.total
    page.value++
  } catch {
    // toasted by useApi
  } finally {
    loadingMore.value = false
  }
}

function onImported(ids: number[]) {
  if (ids.length === 1) router.push(`/projects/${ids[0]}`)
  else fetchProjects()
}

async function openCreate() {
  createOpen.value = true
  if (users.value.length) return
  try {
    users.value = (await api.get<{ data: PersonRef[] }>('/users')).data
  } catch {
    // toasted by useApi; the project can still be created without choosing people
  }
}

async function toggleArchiveProject(project: Project) {
  const key = project.status === 'archived' ? 'restore' : 'archive'
  const ok = await confirm({
    title: t(`projects.${key}_confirm`),
    message: field(project, 'name'),
    confirmLabel: t(`projects.${key}`),
    danger: key === 'archive',
  })
  if (!ok) return
  try {
    await api.patch(`/projects/${project.id}/archive`)
    await fetchProjects()
  } catch {
    // toasted by useApi
  }
}

// Presentational: thin status-tinted accent line at the top of each project card.
const accentByStatus: Record<ProjectStatus, string> = {
  active: 'via-primary-500',
  completed: 'via-emerald-500',
  on_hold: 'via-amber-500',
  planning: 'via-teal-500',
  archived: 'via-slate-400',
}

const views = computed(() => [
  { value: 'board' as const, label: t('work.portfolio.board'), icon: Columns3 },
  { value: 'grid' as const, label: t('projects.grid_view'), icon: LayoutGrid },
  { value: 'table' as const, label: t('projects.table_view'), icon: ListIcon },
])

// The API already sorts by the order chosen on the board.
const board = computed(() => PORTFOLIO.map((column) => ({
  key: column.key,
  title: t(`work.portfolio.${column.key}`),
  dot: column.dot,
  items: projects.value.filter((project) => project.status !== 'archived' && portfolioColumn(project) === column.key),
})))

async function arrange(project: Project, key: string, orderedIds: number[]) {
  const target = PORTFOLIO.find((column) => column.key === key)
  if (!target) return
  const before = projects.value
  const { status, is_focused } = target
  const position = new Map(orderedIds.map((id, index) => [id, index]))
  projects.value = before
    .map((p) => (p.id === project.id ? { ...p, status, is_focused } : p))
    .sort((a, b) => (position.has(a.id) && position.has(b.id) ? position.get(a.id)! - position.get(b.id)! : 0))
  try {
    await api.patch(`/projects/${project.id}/arrange`, { status, is_focused, ordered_ids: orderedIds })
    await fetchProjects()
  } catch {
    projects.value = before
  }
}

useLiveSync('projects', fetchProjects, { pollMs: 45_000 })
onMounted(fetchProjects)
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="hidden sm:flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500/15 to-brand-teal/10 ring-1 ring-inset ring-primary-500/20 text-primary-600 dark:text-primary-400">
          <FolderKanban class="w-6 h-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
            {{ t('projects.title') }}
            <span
              v-if="!loading"
              class="inline-flex items-center h-6 px-2 rounded-full text-xs font-semibold tabular-nums bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]"
            >
              {{ projectsTotal }}
            </span>
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-2xl leading-relaxed">
            {{ t('projects.list_hint') }}
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <!-- View mode switcher -->
        <div
          class="flex items-center h-10 p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]"
          role="group"
          :aria-label="t('projects.view_mode')"
        >
          <button
            v-for="v in views"
            :key="v.value"
            type="button"
            class="h-8 w-8 inline-flex items-center justify-center rounded-lg transition-all"
            :class="viewMode === v.value ? 'bg-white dark:bg-white/[0.1] text-primary-600 dark:text-white shadow-soft' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
            :title="v.label"
            :aria-label="v.label"
            :aria-pressed="viewMode === v.value"
            @click="viewMode = v.value"
          >
            <component :is="v.icon" class="w-4 h-4" aria-hidden="true" />
          </button>
        </div>

        <UiButton v-if="auth.isAdmin.value" variant="outline" @click="importOpen = true">
          <Upload class="w-4 h-4" aria-hidden="true" />
          {{ t('projects.import_plan') }}
        </UiButton>
        <UiButton
          v-if="auth.isManager.value"
          variant="primary"
          @click="openCreate"
        >
          <Plus class="w-4 h-4" aria-hidden="true" />
          {{ t('projects.create_project') }}
        </UiButton>
      </div>
    </div>

    <!-- Filters Bar -->
    <div class="surface flex flex-col md:flex-row items-stretch md:items-center gap-2.5 p-2.5">
      <div class="relative flex-1">
        <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
        <input
          v-model="searchQuery"
          type="search"
          :placeholder="t('projects.search')"
          :aria-label="t('projects.search')"
          class="field h-10 ps-10 pe-3.5"
        />
      </div>

      <div class="flex items-center gap-2.5">
        <!-- Status Filter -->
        <div class="relative flex-1 md:flex-none">
          <select
            v-model="selectedStatus"
            class="field h-10 ps-3.5 pe-9 appearance-none cursor-pointer md:min-w-[150px] dark:bg-[#0F1628]"
            :aria-label="t('projects.status')"
          >
            <option v-for="st in statusOptions" :key="st.value" :value="st.value">
              {{ st.label }}
            </option>
          </select>
          <ChevronDown class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 end-3 pointer-events-none" aria-hidden="true" />
        </div>

        <!-- Type Filter -->
        <div class="relative flex-1 md:flex-none">
          <select
            v-model="selectedType"
            class="field h-10 ps-3.5 pe-9 appearance-none cursor-pointer md:min-w-[170px] dark:bg-[#0F1628]"
            :aria-label="t('projects.type')"
          >
            <option v-for="tp in typeOptions" :key="tp.value" :value="tp.value">
              {{ tp.label }}
            </option>
          </select>
          <ChevronDown class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 end-3 pointer-events-none" aria-hidden="true" />
        </div>
      </div>
    </div>

    <!-- Loading (skeleton cards) -->
    <div
      v-if="loading"
      class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5"
      role="status"
      aria-live="polite"
    >
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="n in 3" :key="n" class="surface p-5 space-y-4" aria-hidden="true">
        <div class="flex items-center justify-between">
          <div class="skeleton h-6 w-20" />
          <div class="flex gap-1.5">
            <div class="skeleton h-5 w-12 rounded-full" />
            <div class="skeleton h-5 w-14 rounded-full" />
          </div>
        </div>
        <div class="skeleton h-5 w-4/5" />
        <div class="space-y-2">
          <div class="skeleton h-3 w-full" />
          <div class="skeleton h-3 w-2/3" />
        </div>
        <div class="skeleton h-16 w-full rounded-xl" />
        <div class="flex items-center justify-between pt-2">
          <div class="skeleton h-7 w-28 rounded-full" />
          <div class="skeleton h-8 w-24 rounded-xl" />
        </div>
      </div>
    </div>

    <ProjectEmpty v-else-if="failed" :icon="FolderKanban" :title="t('app.error')">
      <UiButton variant="outline" @click="fetchProjects">{{ t('app.retry') }}</UiButton>
    </ProjectEmpty>

    <!-- Empty State -->
    <div v-else-if="projects.length === 0" class="surface border-dashed py-16 px-8 text-center">
      <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
        <FolderKanban class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
      </div>
      <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 mb-1.5">
        {{ t('projects.empty_projects') }}
      </h3>
      <p class="text-sm text-slate-500 dark:text-slate-400 max-w-sm mx-auto mb-5">
        {{ t('projects.empty_hint') }}
      </p>
      <UiButton v-if="auth.isManager.value && !filtered" variant="primary" @click="openCreate">
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ t('projects.create_project') }}
      </UiButton>
    </div>

    <!-- Portfolio board: what we focus on, what started, what is done -->
    <UiBoard
      v-else-if="viewMode === 'board' && selectedStatus !== 'archived'"
      :columns="board"
      :label="t('work.portfolio.board')"
      :empty="t('work.portfolio.empty')"
      :can-move="() => auth.isAdmin.value"
      @move="({ item, column, orderedIds }) => arrange(item, column, orderedIds)"
    >
      <template #card="{ item }"><ProjectBoardCard :project="item" /></template>
    </UiBoard>

    <!-- Grid Cards View -->
    <div v-else-if="viewMode !== 'table'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <UiCard
        v-for="project in projects"
        :key="project.id"
        class="group relative flex flex-col hover:border-slate-300 dark:hover:border-white/[0.12] hover:shadow-lift dark:hover:bg-[#0F1628]"
        body-class="flex-1 flex flex-col !p-5"
      >
        <!-- Top accent tinted by status -->
        <span
          class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent to-transparent opacity-70 group-hover:opacity-100 transition-opacity"
          :class="accentByStatus[project.status]"
          aria-hidden="true"
        />

        <div class="flex-1">
          <!-- Card Header -->
          <div class="flex items-center justify-between gap-2 mb-3.5">
            <span class="inline-flex items-center h-6 px-2 rounded-md text-[11px] font-mono font-semibold tracking-wide bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" dir="ltr">
              {{ project.code }}
            </span>
            <div class="flex items-center gap-1.5">
              <UiBadge :status="project.status" dot>
                {{ t(`status.${project.status}`) }}
              </UiBadge>
              <UiBadge :priority="project.priority">
                <Flame v-if="project.priority === 'urgent' || project.priority === 'high'" class="w-3 h-3 me-1" aria-hidden="true" />
                {{ t(`priority.${project.priority}`) }}
              </UiBadge>
            </div>
          </div>

          <!-- Title & Description -->
          <h3 class="text-[15px] font-bold leading-snug text-slate-900 dark:text-white line-clamp-1 mb-1.5">
            <NuxtLink
              :to="`/projects/${project.id}`"
              class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
            >
              {{ field(project, 'name') }}
            </NuxtLink>
          </h3>
          <p class="text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2 mb-4 min-h-[42px]">
            {{ field(project, 'description') || '—' }}
          </p>

          <!-- Chips for Product / Client / Type -->
          <div class="flex flex-wrap items-center gap-1.5 mb-4">
            <span v-if="project.client" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20 max-w-full">
              <Building2 class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ field(project.client, 'name') }}</span>
            </span>
            <span v-if="project.product" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20 max-w-full">
              <Boxes class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ field(project.product, 'name') }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 dark:bg-white/[0.04] dark:text-slate-400">
              <Layers class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              {{ t(`projects.types.${project.type}`) }}
            </span>
          </div>

          <!-- Progress -->
          <div class="mb-4 rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] p-3.5">
            <div class="flex items-center justify-between text-xs mb-2.5">
              <span class="flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300">
                <CheckSquare class="w-3.5 h-3.5 text-primary-500" aria-hidden="true" />
                {{ t('projects.progress') }}
              </span>
              <span class="flex items-baseline gap-1.5 tabular-nums" dir="ltr">
                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ project.completed_tasks_count || 0 }}/{{ project.tasks_count || 0 }}</span>
                <span class="text-sm font-bold text-slate-900 dark:text-white">{{ project.progress_percentage || 0 }}%</span>
              </span>
            </div>
            <div
              class="w-full h-1.5 rounded-full overflow-hidden bg-slate-200/80 dark:bg-white/[0.06]"
              role="progressbar"
              :aria-valuenow="project.progress_percentage || 0"
              aria-valuemin="0"
              aria-valuemax="100"
              :aria-label="t('projects.progress')"
            >
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="(project.progress_percentage || 0) >= 100 ? 'bg-emerald-500' : 'ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-primary-600 to-primary-400'"
                :style="{ width: `${project.progress_percentage || 0}%` }"
              ></div>
            </div>
          </div>

          <!-- Milestones preview -->
          <div v-if="project.milestones && project.milestones.length > 0" class="mb-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2 flex items-center justify-between">
              <span>{{ t('projects.milestones') }}</span>
              <span class="tabular-nums">{{ project.milestones.filter((m) => m.status === 'completed').length }}/{{ project.milestones.length }}</span>
            </div>
            <div class="space-y-1">
              <div
                v-for="m in project.milestones.slice(0, 2)"
                :key="m.id"
                class="flex items-center justify-between gap-2 text-xs px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-white/[0.025]"
              >
                <div class="flex items-center gap-1.5 min-w-0">
                  <CheckCircle2 v-if="m.status === 'completed'" class="w-3.5 h-3.5 text-emerald-500 shrink-0" aria-hidden="true" />
                  <Clock v-else class="w-3.5 h-3.5 text-amber-500 shrink-0" aria-hidden="true" />
                  <span class="truncate text-slate-700 dark:text-slate-300 text-[12px]">
                    {{ field(m, 'title') }}
                  </span>
                </div>
                <span v-if="m.due_date" class="text-[11px] text-slate-500 dark:text-slate-400 shrink-0">
                  {{ date(m.due_date) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Card Footer -->
        <div class="pt-4 mt-auto border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2">
          <!-- Lead Info -->
          <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 shrink-0 rounded-full bg-gradient-to-br from-primary-100 to-primary-200 dark:from-primary-500/25 dark:to-brand-teal/20 text-primary-700 dark:text-primary-200 ring-1 ring-inset ring-primary-600/10 dark:ring-white/10 font-bold flex items-center justify-center text-[11px]">
              {{ project.lead?.name?.charAt(0) || '—' }}
            </div>
            <span class="text-xs text-slate-600 dark:text-slate-400 truncate">
              {{ project.lead?.name || t('projects.no_assignee') }}
            </span>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-0.5 shrink-0">
            <button
              v-if="auth.isAdmin.value"
              type="button"
              class="icon-btn-sm hover:!text-amber-600 dark:hover:!text-amber-400"
              :title="t(project.status === 'archived' ? 'projects.restore' : 'projects.archive')"
              :aria-label="t(project.status === 'archived' ? 'projects.restore' : 'projects.archive')"
              @click="toggleArchiveProject(project)"
            >
              <RotateCcw v-if="project.status === 'archived'" class="w-4 h-4" aria-hidden="true" />
              <Archive v-else class="w-4 h-4" aria-hidden="true" />
            </button>
            <UiButton
              variant="primary"
              size="sm"
              class="ms-1.5"
              @click="router.push(`/projects/${project.id}`)"
            >
              <span>{{ t('projects.open_project') }}</span>
              <component :is="isRtl ? ArrowLeft : ArrowRight" class="w-3.5 h-3.5 transition-transform group-hover:ltr:translate-x-0.5 group-hover:rtl:-translate-x-0.5" aria-hidden="true" />
            </UiButton>
          </div>
        </div>
      </UiCard>
    </div>

    <!-- Table View -->
    <div v-else class="surface overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-start">
          <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-[11px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-white/[0.06]">
            <tr>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.code') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.name') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.type') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.status') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.lead') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.progress') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.due_date') }}</th>
              <th scope="col" class="py-3 px-4"><span class="sr-only">{{ t('projects.actions') }}</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
            <tr
              v-for="project in projects"
              :key="project.id"
              class="hover:bg-slate-50/80 dark:hover:bg-white/[0.025] transition-colors"
            >
              <td class="py-3.5 px-4 font-mono font-semibold text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap" dir="ltr">
                {{ project.code }}
              </td>
              <td class="py-3.5 px-4 font-medium text-slate-900 dark:text-white min-w-[220px]">
                <NuxtLink :to="`/projects/${project.id}`" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                  {{ field(project, 'name') }}
                </NuxtLink>
                <div v-if="project.client" class="mt-0.5 flex items-center gap-1 text-xs font-normal text-slate-400">
                  <Building2 class="w-3 h-3" aria-hidden="true" />
                  {{ field(project.client, 'name') }}
                </div>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-400 whitespace-nowrap">
                {{ t(`projects.types.${project.type}`) }}
              </td>
              <td class="py-3.5 px-4">
                <UiBadge :status="project.status" dot>
                  {{ t(`status.${project.status}`) }}
                </UiBadge>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                {{ project.lead?.name || '—' }}
              </td>
              <td class="py-3.5 px-4 text-xs">
                <div class="flex items-center gap-2.5">
                  <div class="w-20 bg-slate-200/80 dark:bg-white/[0.06] h-1.5 rounded-full overflow-hidden">
                    <div class="bg-primary-500 h-full rounded-full" :style="{ width: `${project.progress_percentage || 0}%` }"></div>
                  </div>
                  <span class="text-slate-600 dark:text-slate-300 text-[11px] font-semibold tabular-nums">{{ project.progress_percentage || 0 }}%</span>
                </div>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500 tabular-nums whitespace-nowrap">
                {{ date(project.due_date) }}
              </td>
              <td class="py-3.5 px-4">
                <div class="flex items-center justify-end gap-1">
                  <UiButton variant="outline" size="sm" @click="router.push(`/projects/${project.id}`)">
                    <span>{{ t('projects.open_project') }}</span>
                  </UiButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <UiLoadMore :shown="projects.length" :total="projectsTotal" :loading="loadingMore" @more="loadMoreProjects" />

    <ProjectForm v-model="createOpen" :users="users" @saved="(created) => router.push(`/projects/${created.id}`)" />
    <ProjectImport v-model="importOpen" @imported="onImported" />
  </div>
</template>
