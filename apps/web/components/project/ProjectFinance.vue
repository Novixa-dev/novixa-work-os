<script setup lang="ts">
import { Check, HandCoins, Pencil, Plus, Settings2, Trash2, Wallet } from 'lucide-vue-next'
import type { MemberShare, ProjectFinance, Transaction } from '~/types/finance'
import { localDate } from '~/utils/project-stats'

const { api, projectId, users } = useProjectHub()
const { t } = useI18n()
const { date, money } = useLocalized()
const { confirm } = useConfirm()

const url = `/projects/${projectId}/finance`
const transactionsUrl = `/projects/${projectId}/transactions`

const finance = ref<ProjectFinance | null>(null)
const failed = ref(false)
const termsOpen = ref(false)
const formOpen = ref(false)
const editing = ref<Transaction | null>(null)
const draft = ref<Partial<Transaction>>({})

const admin = computed(() => (finance.value?.can_manage ? finance.value : null))
const tiles = computed(() => {
  const s = admin.value?.summary
  if (!s) return []
  return [
    { key: 'contract', amount: s.contract_minor },
    { key: 'received', amount: s.received_minor, tone: 'text-emerald-700 dark:text-emerald-400' },
    { key: 'outstanding', amount: s.outstanding_minor, note: s.overdue_minor ? t('finance.of_which_overdue', { amount: money(s.overdue_minor, s.currency) }) : undefined, tone: s.overdue_minor ? 'text-rose-600 dark:text-rose-400' : undefined },
    { key: 'expenses', amount: s.expenses_minor },
    { key: 'company', amount: s.company_minor, note: t('finance.percent_of_net', { percent: s.company_percent }) },
  ]
})

async function load() {
  failed.value = false
  try {
    finance.value = await api.get<ProjectFinance>(url)
  } catch {
    failed.value = !finance.value
  }
}

function openForm(transaction: Transaction | null, prefill: Partial<Transaction> = {}) {
  editing.value = transaction
  draft.value = prefill
  formOpen.value = true
}

const pay = (member: MemberShare) => openForm(null, { kind: 'payout', user: member.user, amount_minor: member.balance_minor, title: t('finance.payout_title', { name: member.user.name }), paid_on: localDate() })

async function markPaid(row: Transaction) {
  try {
    await api.put(`${transactionsUrl}/${row.id}`, { ...row, user_id: row.user?.id ?? null, paid_on: localDate() })
    await load()
  } catch {
    // toasted by useApi
  }
}

async function remove(row: Transaction) {
  const ok = await confirm({ title: t('finance.delete_transaction'), message: row.title, confirmLabel: t('projects.delete'), danger: true })
  if (!ok) return
  try {
    await api.delete(`${transactionsUrl}/${row.id}`)
    await load()
  } catch {
    // toasted by useApi
  }
}

onMounted(load)
</script>

<template>
  <ProjectEmpty v-if="failed" :icon="Wallet" :title="t('app.error')"><UiButton variant="outline" @click="load">{{ t('app.retry') }}</UiButton></ProjectEmpty>
  <div v-else-if="!finance" class="skeleton h-64 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>

  <div v-else class="space-y-5">
    <ProjectSectionHeader :title="t('finance.title')" :hint="t(admin ? 'finance.project_hint' : 'finance.mine_hint')">
      <template v-if="admin" #default>
        <UiButton variant="outline" size="sm" @click="termsOpen = true"><Settings2 class="w-3.5 h-3.5" aria-hidden="true" />{{ t('finance.terms') }}</UiButton>
        <UiButton size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('finance.add_transaction') }}</UiButton>
      </template>
    </ProjectSectionHeader>

    <template v-if="admin">
      <FinanceTiles :tiles="tiles" :currency="admin.currency" />

      <section class="surface overflow-hidden">
        <header class="p-4 sm:px-5">
          <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('finance.shares') }}</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ t(`finance.shares_hint.${admin.settings.team_split}`) }}</p>
        </header>
        <div class="relative overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-xs font-semibold text-slate-500 dark:text-slate-400 border-y border-slate-100 dark:border-white/[0.06]">
              <tr>
                <th scope="col" class="py-2.5 px-4 sm:px-5 text-start">{{ t('finance.person') }}</th>
                <th scope="col" class="py-2.5 px-4 text-start whitespace-nowrap">{{ t('work.effort.share') }}</th>
                <th scope="col" class="py-2.5 px-4 text-start">{{ t('finance.earned') }}</th>
                <th scope="col" class="py-2.5 px-4 text-start whitespace-nowrap">{{ t('finance.paid') }}</th>
                <th scope="col" class="py-2.5 px-4 text-start whitespace-nowrap">{{ t('finance.balance') }}</th>
                <th scope="col"><span class="sr-only">{{ t('projects.actions') }}</span></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05] tabular-nums">
              <tr v-for="m in admin.summary.members" :key="m.user.id">
                <th scope="row" class="py-3 px-4 sm:px-5 text-start font-semibold text-slate-900 dark:text-white whitespace-nowrap">{{ m.user.name }}</th>
                <td class="py-3 px-4 text-slate-600 dark:text-slate-300"><span dir="ltr">{{ m.effort_percent }}%</span></td>
                <td class="py-3 px-4 whitespace-nowrap text-slate-900 dark:text-white">{{ money(m.earned_minor, admin.currency) }}<span v-if="m.expected_minor !== m.earned_minor" class="block text-xs text-slate-500 dark:text-slate-400">{{ t('finance.expected', { amount: money(m.expected_minor, admin.currency) }) }}</span></td>
                <td class="py-3 px-4 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ money(m.paid_minor, admin.currency) }}</td>
                <td class="py-3 px-4 whitespace-nowrap font-semibold" :class="m.balance_minor > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'">{{ m.balance_minor === 0 ? t('finance.settled') : money(m.balance_minor, admin.currency) }}</td>
                <td class="py-2 px-4 text-end"><UiButton v-if="m.balance_minor > 0" size="sm" variant="outline" :aria-label="`${t('finance.pay')}: ${m.user.name}`" @click="pay(m)"><HandCoins class="w-3.5 h-3.5" aria-hidden="true" />{{ t('finance.pay') }}</UiButton></td>
              </tr>
              <tr class="bg-slate-50/60 dark:bg-white/[0.02]">
                <th scope="row" class="py-3 px-4 sm:px-5 text-start font-semibold text-slate-900 dark:text-white">{{ t('finance.company') }}</th>
                <td class="py-3 px-4 text-slate-600 dark:text-slate-300"><span dir="ltr">{{ admin.summary.company_percent }}%</span></td>
                <td class="py-3 px-4 whitespace-nowrap text-slate-900 dark:text-white" colspan="4">{{ money(admin.summary.company_minor, admin.currency) }}<span v-if="admin.summary.company_expected_minor !== admin.summary.company_minor" class="block text-xs text-slate-500 dark:text-slate-400">{{ t('finance.expected', { amount: money(admin.summary.company_expected_minor, admin.currency) }) }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="admin.summary.unassigned_minor > 0" class="px-4 sm:px-5 py-3 text-xs text-amber-700 dark:text-amber-400 border-t border-slate-100 dark:border-white/[0.06]">{{ t('finance.unassigned', { amount: money(admin.summary.unassigned_minor, admin.currency) }) }}</p>
      </section>

      <section class="surface">
        <h3 class="p-4 sm:px-5 text-sm font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-white/[0.06]">{{ t('finance.transactions') }}</h3>
        <p v-if="!admin.transactions.length" class="p-5 text-sm text-slate-500 dark:text-slate-400">{{ t('finance.no_transactions') }}</p>
        <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
          <li v-for="row in admin.transactions" :key="row.id" class="px-4 sm:px-5 py-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <div class="flex-1 min-w-[12rem]">
              <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ row.title }}</p>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ t(`finance.kinds.${row.kind}`) }}<template v-if="row.user"> · {{ row.user.name }}</template><template v-if="row.reference"> · <bdi>{{ row.reference }}</bdi></template></p>
            </div>
            <UiBadge :variant="row.paid_on ? 'success' : row.is_overdue ? 'danger' : 'warning'">{{ row.paid_on ? t('finance.paid_at', { date: date(row.paid_on) }) : row.due_date ? t(row.is_overdue ? 'finance.late_since' : 'finance.due_at', { date: date(row.due_date) }) : t('finance.unpaid') }}</UiBadge>
            <span class="text-sm font-bold tabular-nums" :class="row.kind === 'client_payment' ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-900 dark:text-white'">{{ row.kind === 'client_payment' ? '+' : '−' }} {{ money(row.amount_minor, admin.currency) }}</span>
            <span class="flex">
              <button v-if="!row.paid_on" type="button" class="icon-btn-sm hover:!text-emerald-600" :title="t('finance.mark_paid')" :aria-label="`${t('finance.mark_paid')}: ${row.title}`" @click="markPaid(row)"><Check class="w-4 h-4" aria-hidden="true" /></button>
              <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${row.title}`" @click="openForm(row)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
              <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${row.title}`" @click="remove(row)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
            </span>
          </li>
        </ul>
      </section>

      <FinanceTermsForm v-model="termsOpen" :url="url" :settings="admin.settings" @saved="load" />
      <FinanceTransactionForm v-model="formOpen" :url="transactionsUrl" :currency="admin.currency" :people="users" :editing="editing" :draft="draft" @saved="load" />
    </template>

    <template v-else-if="finance.mine">
      <FinanceTiles :currency="finance.currency" :tiles="[{ key: 'earned', amount: finance.mine.earned_minor }, { key: 'expected_total', amount: finance.mine.expected_minor }, { key: 'paid', amount: finance.mine.paid_minor }, { key: 'balance', amount: finance.mine.balance_minor }]" />
    </template>
    <ProjectEmpty v-else :icon="Wallet" :title="t('finance.no_share')" />
  </div>
</template>
