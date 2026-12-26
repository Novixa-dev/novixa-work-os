<template>
  <div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
      <div>
        <p class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5 flex items-center gap-1.5">
          <CalendarDays class="w-3.5 h-3.5" aria-hidden="true" />
          {{ todayLabel }}
        </p>
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">
          {{ t('dashboard.welcome', { name: user?.name || '' }) }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">
          {{ t('dashboard.overview_title') }}
        </p>
      </div>

      <div class="flex items-center gap-2.5">
        <NuxtLink
          to="/tasks"
          class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-sm font-semibold border border-slate-200 dark:border-white/[0.1] bg-white dark:bg-transparent hover:bg-slate-50 dark:hover:bg-white/[0.05] text-slate-700 dark:text-slate-200 shadow-soft dark:shadow-none transition-colors"
        >
          <ListTodo class="w-4 h-4" aria-hidden="true" />
          {{ isRtl ? 'عرض كافة المهام' : 'View All Tasks' }}
        </NuxtLink>
        <NuxtLink
          to="/my-work"
          class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-sm font-semibold text-white bg-gradient-to-b from-primary-500 to-primary-600 hover:to-primary-700 shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_1px_2px_rgb(15_23_42/0.2)] hover:shadow-glow transition-all"
        >
          <Sparkles class="w-4 h-4" aria-hidden="true" />
          {{ isRtl ? 'تركيزي اليوم' : 'My Day' }}
        </NuxtLink>
      </div>
    </div>

    <!-- First-run onboarding: only while the workspace has no work in it yet -->
    <DashboardGettingStarted v-if="!loading && isEmptyWorkspace" />

    <!-- Loading Skeleton -->
    <div v-if="loading" class="grid grid-cols-2 lg:grid-cols-5 gap-4" role="status" aria-live="polite">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="i in 5" :key="i" class="surface p-5 space-y-4" aria-hidden="true">
        <div class="flex items-center justify-between">
          <div class="skeleton h-3 w-20" />
          <div class="skeleton h-9 w-9 rounded-xl" />
        </div>
        <div class="skeleton h-7 w-14" />
      </div>
    </div>

    <!-- Metrics Cards -->
    <div v-else class="grid grid-cols-2 lg:grid-cols-5 gap-3.5 sm:gap-4">
      <div
        v-for="m in metricCards"
        :key="m.key"
        :class="[
          'surface relative overflow-hidden p-4 sm:p-5 transition-[box-shadow,border-color] duration-200 hover:shadow-card',
          m.wide ? 'col-span-2 lg:col-span-1' : '',
          m.alert ? '!border-rose-200 dark:!border-rose-500/25 bg-gradient-to-br from-rose-50/80 to-white dark:from-rose-500/[0.08] dark:to-[#0D1322]' : '',
        ]"
      >
        <span
          class="pointer-events-none absolute -top-10 -end-10 h-28 w-28 rounded-full blur-2xl opacity-60 dark:opacity-40"
          :class="m.glow"
          aria-hidden="true"
        />
        <div class="relative flex items-start justify-between gap-2">
          <span class="text-xs font-semibold leading-5" :class="m.alert ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400'">
            {{ m.label }}
          </span>
          <span class="h-9 w-9 shrink-0 rounded-xl flex items-center justify-center ring-1 ring-inset" :class="m.iconClass">
            <component :is="m.icon" class="w-[18px] h-[18px]" aria-hidden="true" />
          </span>
        </div>
        <p
          class="relative text-[28px] leading-none font-bold tracking-tight mt-3 tabular-nums"
          :class="m.valueClass"
          dir="ltr"
          :style="isRtl ? 'text-align: right' : ''"
        >
          {{ m.value }}
        </p>
      </div>
    </div>

    <!-- Overdue Alert Banner (if any) -->
    <div
      v-if="overdueTasks.length > 0"
      class="relative overflow-hidden p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-rose-50 to-rose-50/40 dark:from-rose-500/[0.1] dark:to-rose-500/[0.03] ring-1 ring-inset ring-rose-200 dark:ring-rose-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
      role="alert"
    >
      <div class="flex items-center gap-3.5">
        <span class="h-11 w-11 rounded-xl bg-rose-100 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 ring-1 ring-inset ring-rose-200 dark:ring-rose-500/25 flex items-center justify-center shrink-0">
          <AlertTriangle class="w-5 h-5" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-sm font-bold text-rose-900 dark:text-rose-200">{{ t('dashboard.overdue_title') }}</h2>
          <p class="text-xs text-rose-700 dark:text-rose-300/90 mt-1">
            {{ isRtl ? `لديك ${overdueTasks.length} مهام تتطلب اتخاذ إجراء فوري.` : `You have ${overdueTasks.length} tasks requiring immediate attention.` }}
          </p>
        </div>
      </div>
      <NuxtLink
        to="/my-work?tab=overdue"
        class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-soft transition-colors shrink-0"
      >
        {{ isRtl ? 'معالجة المتأخرات' : 'Resolve Overdue' }}
        <component :is="isRtl ? ArrowLeft : ArrowRight" class="w-3.5 h-3.5" aria-hidden="true" />
      </NuxtLink>
    </div>

    <!-- Two-Column Grid: My Day Focus & Active Projects -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- My Day Focus -->
      <UiCard body-class="!p-0">
        <template #header>
          <div class="flex items-center gap-2.5">
            <span class="h-8 w-8 rounded-lg flex items-center justify-center bg-teal-50 text-teal-600 ring-1 ring-inset ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20">
              <Sun class="w-4 h-4" aria-hidden="true" />
            </span>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('dashboard.my_day_title') }}</h2>
          </div>
        </template>
        <template #action>
          <NuxtLink to="/my-work" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300">
            {{ isRtl ? 'عرض الكل' : 'View all' }}
            <component :is="isRtl ? ChevronLeft : ChevronRight" class="w-3.5 h-3.5" aria-hidden="true" />
          </NuxtLink>
        </template>

        <div v-if="myDayTasks.length === 0" class="py-12 px-6 text-center">
          <div class="mx-auto mb-3 h-11 w-11 rounded-2xl flex items-center justify-center bg-slate-100 dark:bg-white/[0.04] text-slate-400">
            <Coffee class="w-5 h-5" aria-hidden="true" />
          </div>
          <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xs mx-auto leading-relaxed">{{ t('dashboard.my_day_empty') }}</p>
        </div>

        <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
          <li
            v-for="task in myDayTasks"
            :key="task.id"
            class="group px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 dark:hover:bg-white/[0.02] transition-colors"
          >
            <div class="flex items-center gap-3 min-w-0">
              <button
                type="button"
                class="h-5 w-5 rounded-md border-2 border-slate-300 dark:border-slate-600 hover:border-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 flex items-center justify-center shrink-0 transition-colors"
                :aria-label="isRtl ? `إكمال المهمة ${task.code}` : `Complete task ${task.code}`"
                @click="completeTask(task)"
              >
                <Check class="w-3 h-3 text-transparent group-hover:text-emerald-500/40 hover:!text-emerald-500" aria-hidden="true" />
              </button>
              <div class="min-w-0">
                <NuxtLink :to="`/tasks?code=${task.code}`" class="block text-[13px] font-semibold text-slate-900 dark:text-slate-100 truncate hover:text-primary-600 dark:hover:text-primary-400">
                  {{ loc(task, 'title') }}
                </NuxtLink>
                <p class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                  <span class="font-mono" dir="ltr">{{ task.code }}</span>
                  <template v-if="task.project">
                    <span class="text-slate-300 dark:text-slate-600" aria-hidden="true">•</span>
                    <span class="truncate">{{ loc(task.project, 'name') }}</span>
                  </template>
                </p>
              </div>
            </div>

            <UiBadge :priority="task.priority">
              {{ t(`priority.${task.priority}`) }}
            </UiBadge>
          </li>
        </ul>
      </UiCard>

      <!-- Active Projects -->
      <UiCard body-class="!p-0">
        <template #header>
          <div class="flex items-center gap-2.5">
            <span class="h-8 w-8 rounded-lg flex items-center justify-center bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20">
              <FolderKanban class="w-4 h-4" aria-hidden="true" />
            </span>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('dashboard.active_projects_title') }}</h2>
          </div>
        </template>
        <template #action>
          <NuxtLink to="/projects" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:text-primary-700 dark:hover:text-primary-300">
            {{ isRtl ? 'عرض الكل' : 'View all' }}
            <component :is="isRtl ? ChevronLeft : ChevronRight" class="w-3.5 h-3.5" aria-hidden="true" />
          </NuxtLink>
        </template>

        <div v-if="activeProjects.length === 0" class="py-12 px-6 text-center text-xs text-slate-500 dark:text-slate-400">
          <div class="mx-auto mb-3 h-11 w-11 rounded-2xl flex items-center justify-center bg-slate-100 dark:bg-white/[0.04] text-slate-400">
            <FolderKanban class="w-5 h-5" aria-hidden="true" />
          </div>
          {{ isRtl ? 'لا توجد مشاريع نشطة بعد.' : 'No active projects yet.' }}
          <NuxtLink to="/projects" class="font-semibold text-primary-600 dark:text-primary-400 hover:underline">{{ isRtl ? 'أنشئ مشروعاً' : 'Create one' }}</NuxtLink>
        </div>
        <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
          <li v-for="project in activeProjects" :key="project.id">
            <NuxtLink
              :to="`/projects/${project.id}`"
              class="block px-5 py-3.5 hover:bg-slate-50/80 dark:hover:bg-white/[0.02] transition-colors"
            >
              <div class="flex items-center justify-between gap-3 mb-2.5">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="shrink-0 inline-flex items-center h-5 px-1.5 rounded text-[10px] font-mono font-semibold bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" dir="ltr">
                    {{ project.code }}
                  </span>
                  <h3 class="text-[13px] font-semibold text-slate-900 dark:text-slate-100 truncate">
                    {{ loc(project, 'name') }}
                  </h3>
                </div>
                <span class="text-sm font-bold text-slate-900 dark:text-white tabular-nums" dir="ltr">
                  {{ project.progress_percentage || 0 }}%
                </span>
              </div>

              <div
                class="w-full bg-slate-200/80 dark:bg-white/[0.06] rounded-full h-1.5 overflow-hidden"
                role="progressbar"
                :aria-valuenow="project.progress_percentage || 0"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="loc(project, 'name')"
              >
                <div
                  class="h-full rounded-full transition-all duration-500"
                  :class="(project.progress_percentage || 0) >= 100 ? 'bg-emerald-500' : 'ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-primary-600 to-primary-400'"
                  :style="{ width: `${project.progress_percentage || 0}%` }"
                />
              </div>

              <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400 mt-2.5">
                <span class="flex items-center gap-1.5 min-w-0">
                  <span class="h-5 w-5 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-200 text-[10px] font-bold flex items-center justify-center">
                    {{ project.lead?.name?.charAt(0) || '—' }}
                  </span>
                  <span class="truncate">{{ project.lead ? project.lead.name : (isRtl ? 'بدون قائد' : 'No lead') }}</span>
                </span>
                <span v-if="project.due_date" class="flex items-center gap-1 shrink-0">
                  <CalendarDays class="w-3 h-3" aria-hidden="true" />
                  <span class="sr-only">{{ isRtl ? 'التسليم:' : 'Due:' }}</span>
                  <span class="tabular-nums" dir="ltr">{{ project.due_date }}</span>
                </span>
              </div>
            </NuxtLink>
          </li>
        </ul>
      </UiCard>
    </div>

    <!-- Bottom Two-Column: Client Follow-ups & Recent Activity Feed -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <!-- Client Follow-ups (CRM) -->
      <UiCard v-if="!isGuest" body-class="!p-0">
        <template #header>
          <div class="flex items-center gap-2.5">
            <span class="h-8 w-8 rounded-lg flex items-center justify-center bg-purple-50 text-purple-600 ring-1 ring-inset ring-purple-600/15 dark:bg-purple-500/10 dark:text-purple-300 dark:ring-purple-400/20">
              <PhoneCall class="w-4 h-4" aria-hidden="true" />
            </span>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('dashboard.upcoming_followups') }}</h2>
          </div>
        </template>

        <div v-if="followUps.length === 0" class="py-12 px-6 text-center">
          <div class="mx-auto mb-3 h-11 w-11 rounded-2xl flex items-center justify-center bg-slate-100 dark:bg-white/[0.04] text-slate-400">
            <CalendarCheck class="w-5 h-5" aria-hidden="true" />
          </div>
          <p class="text-xs text-slate-500 dark:text-slate-400">{{ t('dashboard.followup_empty') }}</p>
        </div>

        <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
          <li
            v-for="f in followUps"
            :key="f.id"
            class="px-5 py-3.5 flex items-start justify-between gap-3"
          >
            <div class="flex items-start gap-3 min-w-0">
              <span class="h-8 w-8 shrink-0 rounded-full bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 text-xs font-bold flex items-center justify-center">
                {{ f.client_name?.charAt(0) || '—' }}
              </span>
              <div class="min-w-0">
                <p class="text-[13px] font-semibold text-slate-900 dark:text-slate-100 truncate">
                  {{ f.client_name }}
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1">
                  {{ f.summary }}
                </p>
              </div>
            </div>
            <UiBadge color="blue" size="sm">
              <span class="tabular-nums" dir="ltr">{{ f.date }}</span>
            </UiBadge>
          </li>
        </ul>
      </UiCard>

      <!-- Recent Activity Audit Log -->
      <UiCard body-class="!p-0">
        <template #header>
          <div class="flex items-center gap-2.5">
            <span class="h-8 w-8 rounded-lg flex items-center justify-center bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]">
              <Activity class="w-4 h-4" aria-hidden="true" />
            </span>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('dashboard.recent_activity_title') }}</h2>
          </div>
        </template>

        <div v-if="recentActivity.length === 0" class="py-12 px-6 text-center text-xs text-slate-500 dark:text-slate-400">
          —
        </div>
        <ol v-else class="px-5 py-4">
          <li
            v-for="(log, idx) in recentActivity"
            :key="log.id"
            class="relative flex items-start gap-3 pb-4 last:pb-0"
          >
            <!-- Timeline rail -->
            <span
              v-if="idx < recentActivity.length - 1"
              class="absolute top-7 bottom-0 start-[13px] w-px bg-slate-200 dark:bg-white/[0.07]"
              aria-hidden="true"
            />
            <span class="relative h-7 w-7 shrink-0 rounded-full bg-gradient-to-br from-primary-100 to-slate-100 dark:from-primary-500/20 dark:to-white/[0.04] ring-2 ring-white dark:ring-[#0D1322] text-[11px] font-bold text-primary-700 dark:text-primary-200 flex items-center justify-center">
              {{ log.user?.name?.charAt(0) || 'S' }}
            </span>
            <div class="min-w-0 flex-1 flex items-start justify-between gap-3 pt-0.5">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">
                  {{ log.user ? log.user.name : 'System' }}
                </p>
                <p class="mt-0.5 text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate" dir="ltr" :style="isRtl ? 'text-align: right' : ''">
                  {{ log.action }}
                </p>
              </div>
              <span class="text-[11px] text-slate-400 dark:text-slate-500 shrink-0 tabular-nums">
                {{ formatTime(log.created_at) }}
              </span>
            </div>
          </li>
        </ol>
      </UiCard>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { Component } from 'vue'
import {
  Activity,
  AlertTriangle,
  ArrowLeft,
  ArrowRight,
  CalendarCheck,
  CalendarDays,
  Check,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  Clock,
  Coffee,
  FolderKanban,
  ListTodo,
  PhoneCall,
  Sparkles,
  Sun,
  TrendingUp,
} from 'lucide-vue-next'
import UiBadge from '~/components/ui/UiBadge.vue'
import UiButton from '~/components/ui/UiButton.vue'
import UiCard from '~/components/ui/UiCard.vue'

const { t, isRtl, locale } = useI18n()
const { user, isGuest } = useAuth()
const api = useApi()

const loading = ref(true)
const metrics = ref<any>({
  active_projects: 0,
  pending_tasks: 0,
  overdue_tasks: 0,
  today_tasks: 0,
  pipeline_value: 0,
})

const myDayTasks = ref<any[]>([])
const isEmptyWorkspace = computed(
  () =>
    !metrics.value.active_projects &&
    !metrics.value.pending_tasks &&
    !metrics.value.overdue_tasks &&
    activeProjects.value.length === 0 &&
    myDayTasks.value.length === 0 &&
    overdueTasks.value.length === 0 &&
    followUps.value.length === 0,
)
const overdueTasks = ref<any[]>([])
const activeProjects = ref<any[]>([])
const followUps = ref<any[]>([])
const recentActivity = ref<any[]>([])

onMounted(async () => {
  await loadDashboard()
})

useLiveSync(['dashboard', 'tasks', 'projects', 'clients'], () => loadDashboard(true), { pollMs: 30_000 })

async function loadDashboard(silent = false) {
  if (!silent) loading.value = true
  try {
    const res = await api.get<any>('/dashboard', { silent })
    metrics.value = res.metrics || {}
    myDayTasks.value = res.my_day_tasks || []
    overdueTasks.value = res.overdue_tasks || []
    activeProjects.value = res.active_projects || []
    followUps.value = res.follow_ups || []
    recentActivity.value = res.recent_activity || []
  } catch (e) {
  } finally {
    loading.value = false
  }
}

async function completeTask(task: any) {
  try {
    await api.patch(`/tasks/${task.id}/status`, { status: 'done' })
    myDayTasks.value = myDayTasks.value.filter(t => t.id !== task.id)
    metrics.value.pending_tasks = Math.max(0, metrics.value.pending_tasks - 1)
  } catch (e) {}
}

// --- Presentation helpers -------------------------------------------------

/** Bilingual field with fallback, e.g. loc(task, 'title') -> title_ar / title_en. */
function loc(obj: any, base: string): string {
  if (!obj) return ''
  const ar = obj[`${base}_ar`]
  const en = obj[`${base}_en`]
  return (isRtl.value ? (ar || en) : (en || ar)) || ''
}

const todayLabel = computed(() =>
  new Date().toLocaleDateString(locale.value === 'ar' ? 'ar-u-ca-gregory-nu-latn' : 'en-GB', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }),
)

interface MetricCard {
  key: string
  label: string
  value: string | number
  icon: Component
  iconClass: string
  valueClass: string
  glow: string
  alert?: boolean
  wide?: boolean
}

const metricCards = computed<MetricCard[]>(() => {
  const overdue = Number(metrics.value.overdue_tasks || 0)
  return [
    {
      key: 'active_projects',
      label: t('dashboard.active_projects'),
      value: metrics.value.active_projects ?? 0,
      icon: FolderKanban,
      iconClass: 'bg-blue-50 text-blue-600 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20',
      valueClass: 'text-slate-900 dark:text-white',
      glow: 'bg-blue-400/20',
    },
    {
      key: 'pending_tasks',
      label: t('dashboard.pending_tasks'),
      value: metrics.value.pending_tasks ?? 0,
      icon: Clock,
      iconClass: 'bg-amber-50 text-amber-600 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
      valueClass: 'text-slate-900 dark:text-white',
      glow: 'bg-amber-400/20',
    },
    {
      key: 'overdue_tasks',
      label: t('dashboard.overdue_tasks'),
      value: overdue,
      icon: AlertTriangle,
      iconClass: 'bg-rose-50 text-rose-600 ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/20',
      valueClass: overdue > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white',
      glow: 'bg-rose-400/20',
      alert: overdue > 0,
    },
    {
      key: 'today_tasks',
      label: t('dashboard.today_tasks'),
      value: metrics.value.today_tasks ?? 0,
      icon: CheckCircle2,
      iconClass: 'bg-teal-50 text-teal-600 ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20',
      valueClass: 'text-slate-900 dark:text-white',
      glow: 'bg-teal-400/20',
    },
    {
      key: 'pipeline_value',
      label: t('dashboard.pipeline_value'),
      value: '$' + Number(metrics.value.pipeline_value || 0).toLocaleString(),
      icon: TrendingUp,
      iconClass: 'bg-emerald-50 text-emerald-600 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
      valueClass: 'text-emerald-600 dark:text-emerald-400',
      glow: 'bg-emerald-400/20',
      wide: true,
    },
  ]
})

function formatTime(isoStr: string) {
  if (!isoStr) return ''
  const d = new Date(isoStr)
  return d.toLocaleTimeString(isRtl.value ? 'ar-u-nu-latn' : 'en-GB', { hour: '2-digit', minute: '2-digit' })
}
</script>
