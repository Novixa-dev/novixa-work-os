<script setup lang="ts">
import { fieldErrors } from '~/utils/api-errors'

interface WorkRules { hours_per_point: number; daily_hours: number; auto_estimate: boolean; auto_sprints: boolean; auto_milestones: boolean }

const api = useApi()
const { t, isRtl } = useI18n()

const TOGGLES = ['auto_estimate', 'auto_sprints', 'auto_milestones'] as const
const rules = ref<WorkRules | null>(null)
const errors = ref<Record<string, string>>({})
const saving = ref(false)

onMounted(async () => {
  try {
    rules.value = (await api.get<{ rules: WorkRules }>('/settings/work-rules')).rules
  } catch {
    // toasted by useApi
  }
})

async function save() {
  if (!rules.value) return
  saving.value = true
  errors.value = {}
  try {
    const body = { ...rules.value, hours_per_point: Number(rules.value.hours_per_point), daily_hours: Number(rules.value.daily_hours) }
    rules.value = (await api.put<{ rules: WorkRules }>('/settings/work-rules', body)).rules
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UiCard :title="t('work.rules.title')" :subtitle="t('work.rules.hint')">
    <form v-if="rules" class="space-y-5" @submit.prevent="save">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiInput v-model="rules.hours_per_point" type="number" min="0.5" step="0.5" :label="t('work.rules.hours_per_point')" :error="errors.hours_per_point" required />
        <UiInput v-model="rules.daily_hours" type="number" min="1" step="0.5" :label="t('work.rules.daily_hours')" :error="errors.daily_hours" required />
      </div>
      <label v-for="key in TOGGLES" :key="key" class="flex items-start gap-3">
        <input v-model="rules[key]" type="checkbox" class="mt-0.5 h-4 w-4 rounded accent-primary-600" />
        <span>
          <span class="block text-sm font-semibold text-slate-900 dark:text-white">{{ t(`work.rules.${key}`) }}</span>
          <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ t(`work.rules.${key}_hint`) }}</span>
        </span>
      </label>
      <div class="flex justify-end"><UiButton type="submit" :loading="saving">{{ t('settings.save_changes') }}</UiButton></div>
    </form>
    <div v-else class="skeleton h-40 rounded-xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
  </UiCard>
</template>
