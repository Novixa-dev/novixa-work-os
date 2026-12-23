<script setup lang="ts">
import { AlertTriangle, Users } from 'lucide-vue-next'
import type { EffortRow } from '~/types/project'
import { localDate } from '~/utils/project-stats'

/** Who finished what. `url` answers with one row per person, for a project or the whole team. */
const props = defineProps<{ url: string; title: string }>()

const api = useApi()
const { t } = useI18n()

const PERIODS = ['all', '7', '30', '90'] as const
const period = ref<(typeof PERIODS)[number]>('all')
const rows = ref<EffortRow[] | null>(null)
const failed = ref(false)
let latest = 0

async function load() {
  const request = ++latest
  failed.value = false
  const from = new Date()
  from.setDate(from.getDate() - Number(period.value) + 1)
  try {
    const res = await api.get<{ data: EffortRow[] }>(props.url, { params: period.value === 'all' ? {} : { from: localDate(from) } })
    if (request === latest) rows.value = res.data
  } catch {
    if (request === latest) failed.value = true
  }
}

const totals = computed(() => (rows.value ?? []).reduce((sum, row) => ({
  points: sum.points + row.done_points, tasks: sum.tasks + row.done_tasks, hours: sum.hours + row.hours_logged,
}), { points: 0, tasks: 0, hours: 0 }))

function facts(row: EffortRow) {
  return [
    { key: 'done_tasks', value: String(row.done_tasks) },
    { key: 'done_points', value: String(row.done_points) },
    { key: 'open_tasks', value: String(row.open_tasks) },
    { key: 'hours_logged', value: String(row.hours_logged) },
    { key: 'hours_estimated', value: String(row.hours_estimated) },
    { key: 'on_time', value: row.on_time_percent === null ? '—' : `${row.on_time_percent}%` },
  ]
}

watch([period, () => props.url], load, { immediate: true })
defineExpose({ load })
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="title" :hint="t('work.effort.hint')">
      <select v-model="period" class="field h-9 px-3 !w-auto cursor-pointer dark:bg-[#0F1628]" :aria-label="t('work.effort.period')">
        <option v-for="p in PERIODS" :key="p" :value="p">{{ t(`work.effort.periods.${p}`) }}</option>
      </select>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="failed" :icon="Users" :title="t('app.error')"><UiButton variant="outline" @click="load">{{ t('app.retry') }}</UiButton></ProjectEmpty>
    <div v-else-if="!rows" class="skeleton h-48 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
    <ProjectEmpty v-else-if="!rows.length" :icon="Users" :title="t('work.effort.empty')" />

    <div v-else class="surface">
      <p class="px-4 sm:px-5 py-3 text-xs text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-white/[0.06]">{{ t('work.effort.totals', { points: totals.points, tasks: totals.tasks, hours: Math.round(totals.hours * 10) / 10 }) }}</p>
      <ul class="divide-y divide-slate-100 dark:divide-white/[0.05]">
        <li v-for="row in rows" :key="row.user.id" class="p-4 sm:px-5 grid gap-x-6 gap-y-3 lg:grid-cols-[14rem_1fr_minmax(0,30rem)] lg:items-center">
          <div class="flex items-center gap-3 min-w-0">
            <UiAvatar :name="row.user.name" size="md" />
            <div class="min-w-0">
              <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">{{ row.user.name }}</p>
              <p v-if="row.user.job_title" class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ row.user.job_title }}</p>
            </div>
          </div>
          <div>
            <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
              <span class="text-slate-500 dark:text-slate-400">{{ t('work.effort.share') }}</span>
              <span class="flex items-center gap-2">
                <UiBadge v-if="row.overdue_tasks" variant="danger"><AlertTriangle class="w-3 h-3 me-1" aria-hidden="true" />{{ t('projects.overview.overdue_count', { count: row.overdue_tasks }) }}</UiBadge>
                <span class="font-bold tabular-nums text-slate-900 dark:text-white" dir="ltr">{{ row.effort_percent }}%</span>
              </span>
            </div>
            <ProjectProgressBar :percent="row.effort_percent" :label="`${t('work.effort.share')}: ${row.user.name}`" />
          </div>
          <dl class="grid grid-cols-3 sm:grid-cols-6 gap-2 text-center">
            <div v-for="fact in facts(row)" :key="fact.key" class="flex flex-col-reverse">
              <dt class="text-xs leading-tight text-slate-500 dark:text-slate-400">{{ t(`work.effort.${fact.key}`) }}</dt>
              <dd class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white" dir="ltr">{{ fact.value }}</dd>
            </div>
          </dl>
        </li>
      </ul>
    </div>
  </div>
</template>
