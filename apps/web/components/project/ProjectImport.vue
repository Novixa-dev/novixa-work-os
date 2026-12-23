<script setup lang="ts">
import { parsePlanFile, type PlanPreview } from '~/utils/project-plan'

const emit = defineEmits<{ imported: [projectIds: number[]] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const { t, isRtl } = useI18n()
const { field } = useLocalized()

const saving = ref(false)
const plans = ref<PlanPreview[]>([])
const problems = ref<string[]>([])
const inputKey = ref(0)

const COUNTS = ['milestones', 'sprints', 'tasks', 'links', 'notes'] as const

watch(open, (isOpen) => {
  if (!isOpen) return
  plans.value = []
  problems.value = []
  inputKey.value++ // a fresh file input
})

async function choose(event: Event) {
  plans.value = []
  problems.value = []
  const file = (event.target as HTMLInputElement).files?.[0]
  if (!file) return
  plans.value = parsePlanFile(await file.text()) ?? []
  if (!plans.value.length) problems.value = [t('projects.import_invalid')]
}

async function submit() {
  saving.value = true
  problems.value = []
  const imported: number[] = []
  const rest = [...plans.value]
  try {
    // One request per project: a problem in one of them does not undo the others.
    while (rest.length) {
      const res = await api.post<{ project: { id: number } }>('/projects/import', rest[0].plan, { silent: plans.value.length > 1 })
      imported.push(res.project.id)
      rest.shift()
    }
    open.value = false
    emit('imported', imported)
  } catch (err) {
    const code = rest[0].plan.project.code
    const found = Object.entries(fieldErrors(err, isRtl.value))
    problems.value = found.length ? found.map(([path, message]) => `${code} · ${path}: ${message}`) : [`${code}: ${t('app.error')}`]
    plans.value = rest // the button continues from the one that failed
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UiModal v-model="open" :title="t('projects.import_plan')" :subtitle="t('projects.import_hint')">
    <form id="project-import-form" class="space-y-4" @submit.prevent="submit">
      <label class="block">
        <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ t('projects.import_file') }}</span>
        <input :key="inputKey" type="file" accept="application/json,.json" class="block w-full text-sm text-slate-600 dark:text-slate-300 file:me-3 file:h-10 file:px-4 file:rounded-xl file:border-0 file:bg-slate-100 dark:file:bg-white/[0.06] file:text-slate-800 dark:file:text-slate-100 file:font-semibold file:cursor-pointer" @change="choose" />
      </label>

      <ul v-if="plans.length" class="space-y-2 max-h-72 overflow-y-auto">
        <li v-for="{ plan, counts } in plans" :key="plan.project.code" class="rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] px-4 py-3">
          <p class="text-sm font-semibold text-slate-900 dark:text-white"><bdi class="font-mono">{{ plan.project.code }}</bdi> · {{ field(plan.project, 'name') }}</p>
          <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ COUNTS.filter((key) => counts[key]).map((key) => `${t(`projects.import_counts.${key}`)}: ${counts[key]}`).join(' · ') }}</p>
        </li>
      </ul>

      <ul v-if="problems.length" role="alert" class="space-y-1 text-xs text-rose-600 dark:text-rose-400 max-h-40 overflow-y-auto">
        <li v-for="problem in problems" :key="problem">{{ problem }}</li>
      </ul>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-import-form" :disabled="!plans.length" :loading="saving">{{ t('projects.import_action') }}</UiButton>
    </template>
  </UiModal>
</template>
