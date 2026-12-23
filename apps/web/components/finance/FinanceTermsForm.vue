<script setup lang="ts">
import type { FinanceSettings } from '~/types/finance'
import { fieldErrors } from '~/utils/api-errors'
import { fromMinor, toMinor } from '~/utils/money'
import { CURRENCIES } from '~/utils/project-options'

const props = defineProps<{ url: string; settings: FinanceSettings }>()
const emit = defineEmits<{ saved: [] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const { t, isRtl } = useI18n()
const { options } = useLocalized()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function blank() {
  const s = props.settings
  return { currency: s.currency, contract: fromMinor(s.contract_minor), company_share_mode: s.company_share_mode, company_share_percent: String(s.company_share_percent ?? ''), team_split: s.team_split }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
})

async function save() {
  const f = form.value
  const contract = f.contract === '' ? 0 : toMinor(f.contract)
  errors.value = contract === null ? { contract_minor: t('finance.bad_amount') } : {}
  if (contract === null) return
  saving.value = true
  try {
    await api.put(props.url, {
      currency: f.currency,
      contract_minor: contract,
      company_share_mode: f.company_share_mode,
      company_share_percent: f.company_share_mode === 'percent' && f.company_share_percent !== '' ? Number(f.company_share_percent) : null,
      team_split: f.team_split,
    })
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
  <UiModal v-model="open" :title="t('finance.terms')">
    <form id="terms-form" class="space-y-4" @submit.prevent="save">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiInput v-model="form.contract" inputmode="decimal" :label="t('finance.contract')" :error="errors.contract_minor" dir="ltr" />
        <UiSelect v-model="form.currency" :label="t('finance.currency')" :options="options(CURRENCIES, 'finance.currencies')" :error="errors.currency" />
      </div>
      <UiSelect v-model="form.company_share_mode" :label="t('finance.company_share')" :options="options(['equal_member', 'percent'], 'finance.company_modes')" :error="errors.company_share_mode" />
      <UiInput v-if="form.company_share_mode === 'percent'" v-model="form.company_share_percent" type="number" min="0" max="100" step="0.01" :label="t('finance.company_percent')" :error="errors.company_share_percent" required />
      <UiSelect v-model="form.team_split" :label="t('finance.team_split')" :options="options(['effort', 'equal'], 'finance.splits')" :error="errors.team_split" />
      <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ t('finance.how_it_works') }}</p>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="terms-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
