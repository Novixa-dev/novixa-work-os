<script setup lang="ts">
import type { Transaction, TransactionKind } from '~/types/finance'
import type { PersonRef } from '~/types/project'
import { fieldErrors } from '~/utils/api-errors'
import { fromMinor, toMinor } from '~/utils/money'
import { TRANSACTION_KINDS } from '~/utils/project-options'
import { localDate } from '~/utils/project-stats'

/** Records money in or out of one project. `draft` prefills a new entry, for example a payout. */
const props = defineProps<{ url: string; currency: string; people: PersonRef[]; editing: Transaction | null; draft: Partial<Transaction> }>()
const emit = defineEmits<{ saved: [] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const { t, isRtl } = useI18n()
const { options } = useLocalized()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function blank() {
  const from = props.editing ?? props.draft
  return {
    kind: (from.kind ?? 'client_payment') as TransactionKind,
    title: from.title ?? '',
    amount: fromMinor(from.amount_minor),
    user_id: String(from.user?.id ?? ''),
    due_date: from.due_date ?? '',
    paid: Boolean(from.paid_on),
    paid_on: from.paid_on ?? '',
    reference: from.reference ?? '',
    note: from.note ?? '',
  }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
})
watch(() => form.value.paid, (paid) => {
  if (paid) form.value.paid_on ||= localDate()
})

const payees = computed(() => {
  const current = props.editing?.user ?? props.draft.user
  const all = current && !props.people.some((p) => p.id === current.id) ? [current, ...props.people] : props.people
  return [{ value: '', label: t('finance.choose_person') }, ...all.map((p) => ({ value: p.id, label: p.name }))]
})

async function save() {
  const f = form.value
  const amount = toMinor(f.amount)
  errors.value = amount ? {} : { amount_minor: t('finance.bad_amount') }
  if (!amount) return
  saving.value = true
  const body = {
    kind: f.kind,
    title: f.title,
    amount_minor: amount,
    user_id: f.kind === 'payout' ? Number(f.user_id) || null : null,
    due_date: f.due_date || null,
    paid_on: f.paid ? f.paid_on || null : null,
    reference: f.reference || null,
    note: f.note || null,
  }
  try {
    if (props.editing) await api.put(`${props.url}/${props.editing.id}`, body)
    else await api.post(props.url, body)
    open.value = false
    emit('saved')
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UiModal v-model="open" :title="t(editing ? 'finance.edit_transaction' : 'finance.add_transaction')">
    <form id="transaction-form" class="space-y-4" @submit.prevent="save">
      <UiSelect v-model="form.kind" :label="t('finance.kind')" :options="options(TRANSACTION_KINDS, 'finance.kinds')" :error="errors.kind" />
      <UiSelect v-if="form.kind === 'payout'" v-model="form.user_id" :label="t('finance.person')" :options="payees" :error="errors.user_id" required />
      <UiInput v-model="form.title" :label="t('finance.title_label')" :placeholder="t(`finance.title_examples.${form.kind}`)" :error="errors.title" required />
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiInput v-model="form.amount" inputmode="decimal" :label="`${t('finance.amount')} (${currency})`" :error="errors.amount_minor" dir="ltr" required />
        <UiInput v-model="form.due_date" type="date" :label="t('tasks.due_date')" :error="errors.due_date" />
      </div>
      <label class="flex items-center gap-2 text-sm font-medium text-slate-800 dark:text-slate-200">
        <input v-model="form.paid" type="checkbox" class="h-4 w-4 rounded accent-primary-600" />{{ t('finance.already_paid') }}
      </label>
      <UiInput v-if="form.paid" v-model="form.paid_on" type="date" :label="t('finance.paid_on')" :error="errors.paid_on" required />
      <UiInput v-model="form.reference" :label="t('finance.reference')" :error="errors.reference" />
      <UiTextarea v-model="form.note" :label="t('projects.note')" :rows="2" :error="errors.note" />
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="transaction-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
