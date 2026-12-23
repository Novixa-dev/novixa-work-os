<script setup lang="ts">
import { parsePlanFile, type PlanPreview } from '~/utils/project-plan'

const emit = defineEmits<{ imported: [projectId: number] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const { t, isRtl } = useI18n()
const { field } = useLocalized()

const saving = ref(false)
const preview = ref<PlanPreview | null>(null)
const problems = ref<string[]>([])
const inputKey = ref(0)

const COUNTS = ['milestones', 'sprints', 'tasks', 'links', 'notes'] as const

watch(open, (isOpen) => {
  if (!isOpen) return
  preview.value = null
  problems.value = []
  inputKey.value++ // a fresh file input
})

async function choose(event: Event) {
  preview.value = null
  problems.value = []
  const file = (event.target as HTMLInputElement).files?.[0]
  if (!file) return
  preview.value = parsePlanFile(await file.text())
  if (!preview.value) problems.value = [t('projects.import_invalid')]
}

async function submit() {
  if (!preview.value) return
  saving.value = true
  problems.value = []
  try {
    const res = await api.post<{ project: { id: number } }>('/projects/import', preview.value.plan)
    open.value = false
    emit('imported', res.project.id)
  } catch (err) {
    problems.value = Object.entries(fieldErrors(err, isRtl.value)).map(([path, message]) => `${path}: ${message}`)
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

      <div v-if="preview" class="rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] p-4">
        <p class="text-sm font-semibold text-slate-900 dark:text-white"><bdi class="font-mono">{{ preview.plan.project.code }}</bdi> · {{ field(preview.plan.project, 'name') }}</p>
        <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1.5 text-xs">
          <div v-for="key in COUNTS" :key="key" class="flex justify-between">
            <dt class="text-slate-500 dark:text-slate-400">{{ t(`projects.import_counts.${key}`) }}</dt>
            <dd class="font-semibold tabular-nums text-slate-900 dark:text-white">{{ preview.counts[key] }}</dd>
          </div>
        </dl>
      </div>

      <ul v-if="problems.length" role="alert" class="space-y-1 text-xs text-rose-600 dark:text-rose-400 max-h-40 overflow-y-auto">
        <li v-for="problem in problems" :key="problem">{{ problem }}</li>
      </ul>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-import-form" :disabled="!preview" :loading="saving">{{ t('projects.import_action') }}</UiButton>
    </template>
  </UiModal>
</template>
