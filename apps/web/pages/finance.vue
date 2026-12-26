<script setup lang="ts">
import { Lock, Wallet } from 'lucide-vue-next'
import type { FinanceOverview } from '~/types/finance'

const auth = useAuth()
const api = useApi()
const { t } = useI18n()
const { field, date, money } = useLocalized()

const data = ref<FinanceOverview | null>(null)
const failed = ref(false)

async function load() {
  failed.value = false
  try {
    data.value = await api.get<FinanceOverview>('/finance')
  } catch {
    failed.value = true
  }
}

const tiles = (total: FinanceOverview['totals'][number]) => [
  { key: 'received', amount: total.received_minor, tone: 'text-emerald-700 dark:text-emerald-400' },
  { key: 'outstanding', amount: total.outstanding_minor, note: total.overdue_minor ? t('finance.of_which_overdue', { amount: money(total.overdue_minor, total.currency) }) : undefined, tone: total.overdue_minor ? 'text-rose-600 dark:text-rose-400' : undefined },
  { key: 'expenses', amount: total.expenses_minor },
  { key: 'company', amount: total.company_minor },
  { key: 'team_balance', amount: total.team_balance_minor, tone: total.team_balance_minor > 0 ? 'text-amber-700 dark:text-amber-400' : undefined },
]

useLiveSync('finance', () => { if (auth.isAdmin.value) load() }, { pollMs: 45_000 })
onMounted(() => { if (auth.isAdmin.value) load() })
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">{{ t('finance.title') }}</h1>
      <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">{{ t('finance.page_hint') }}</p>
    </div>

    <ProjectEmpty v-if="!auth.isAdmin.value" :icon="Lock" :title="t('work.no_access')" />
    <ProjectEmpty v-else-if="failed" :icon="Wallet" :title="t('app.error')"><UiButton variant="outline" @click="load">{{ t('app.retry') }}</UiButton></ProjectEmpty>
    <div v-else-if="!data" class="skeleton h-64 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
    <ProjectEmpty v-else-if="!data.projects.length" :icon="Wallet" :title="t('finance.empty')" :hint="t('finance.empty_hint')">
      <UiButton variant="outline" @click="navigateTo('/projects')">{{ t('projects.title') }}</UiButton>
    </ProjectEmpty>

    <template v-else>
      <section v-for="total in data.totals" :key="total.currency" class="space-y-2.5">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ t(`finance.currencies.${total.currency}`) }}</h2>
        <FinanceTiles :tiles="tiles(total)" :currency="total.currency" />
      </section>

      <div class="grid grid-cols-1 xl:grid-cols-[2fr_1fr] gap-5 items-start">
        <section class="surface overflow-hidden">
          <h2 class="p-4 sm:px-5 text-sm font-bold text-slate-900 dark:text-white">{{ t('finance.by_project') }}</h2>
          <div class="relative overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-xs font-semibold text-slate-500 dark:text-slate-400 border-y border-slate-100 dark:border-white/[0.06]">
                <tr>
                  <th scope="col" class="py-2.5 px-4 sm:px-5 text-start">{{ t('tasks.project') }}</th>
                  <th v-for="key in ['contract', 'received', 'outstanding', 'company']" :key="key" scope="col" class="py-2.5 px-4 text-start whitespace-nowrap">{{ t(`finance.${key}`) }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
                <tr v-for="row in data.projects" :key="row.project.id">
                  <th scope="row" class="py-3 px-4 sm:px-5 text-start min-w-[12rem]">
                    <NuxtLink :to="`/projects/${row.project.id}?tab=finance`" class="font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ field(row.project, 'name') }}</NuxtLink>
                    <span v-if="row.client" class="block text-xs font-normal text-slate-500 dark:text-slate-400">{{ field(row.client, 'name') }}</span>
                  </th>
                  <td class="py-3 px-4 whitespace-nowrap tabular-nums">{{ money(row.contract_minor, row.currency) }}</td>
                  <td class="py-3 px-4 whitespace-nowrap tabular-nums text-emerald-700 dark:text-emerald-400">{{ money(row.received_minor, row.currency) }}</td>
                  <td class="py-3 px-4 whitespace-nowrap tabular-nums" :class="row.overdue_minor ? 'text-rose-600 dark:text-rose-400 font-semibold' : ''">{{ money(row.outstanding_minor, row.currency) }}</td>
                  <td class="py-3 px-4 whitespace-nowrap tabular-nums">{{ money(row.company_minor, row.currency) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="surface">
          <h2 class="p-4 sm:px-5 text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-white/[0.06]">{{ t('finance.upcoming') }}</h2>
          <p v-if="!data.upcoming.length" class="p-5 text-sm text-slate-500 dark:text-slate-400">{{ t('finance.no_upcoming') }}</p>
          <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
            <li v-for="row in data.upcoming" :key="row.id" class="px-4 sm:px-5 py-3 flex items-start justify-between gap-3 text-sm">
              <div class="min-w-0">
                <NuxtLink :to="`/projects/${row.project.id}?tab=finance`" class="font-semibold text-slate-900 dark:text-white hover:text-primary-600 dark:hover:text-primary-400">{{ row.title }}</NuxtLink>
                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ field(row.project, 'name') }}</p>
              </div>
              <div class="text-end shrink-0">
                <p class="font-bold tabular-nums text-slate-900 dark:text-white">{{ money(row.amount_minor, row.currency) }}</p>
                <p class="text-xs" :class="row.is_overdue ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-slate-500 dark:text-slate-400'">{{ t(row.is_overdue ? 'finance.late_since' : 'finance.due_at', { date: date(row.due_date) }) }}</p>
              </div>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </div>
</template>
