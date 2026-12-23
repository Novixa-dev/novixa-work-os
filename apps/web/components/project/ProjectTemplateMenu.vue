<script setup lang="ts">
import { LayoutTemplate } from 'lucide-vue-next'
import type { ProjectTemplate } from '~/types/project'
import { fieldErrors } from '~/utils/api-errors'

/** Adds a template's tasks to this project, or saves this project's tasks as a new template. */
const { api, projectId, project, refresh } = useProjectHub()
const auth = useAuth()
const { t, isRtl } = useI18n()
const { field } = useLocalized()

const open = ref(false)
const busy = ref(false)
const templates = ref<ProjectTemplate[]>([])
const chosen = ref('')
const name = ref('')
const errors = ref<Record<string, string>>({})

watch(open, async (isOpen) => {
  if (!isOpen) return
  chosen.value = ''
  name.value = field(project.value, 'name')
  errors.value = {}
  try {
    templates.value = (await api.get<{ data: ProjectTemplate[] }>('/project-templates')).data
  } catch {
    // toasted by useApi
  }
})

async function submit(change: () => Promise<unknown>) {
  busy.value = true
  errors.value = {}
  try {
    await change()
    open.value = false
    await refresh()
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    busy.value = false
  }
}

const apply = () => submit(() => api.post(`/projects/${projectId}/apply-template`, { template_id: Number(chosen.value) }))
const saveAs = () => submit(() => api.post(`/projects/${projectId}/save-as-template`, { name_ar: name.value }))
</script>

<template>
  <UiButton variant="outline" size="sm" @click="open = true"><LayoutTemplate class="w-3.5 h-3.5" aria-hidden="true" />{{ t('work.templates.title') }}</UiButton>
  <UiModal v-model="open" :title="t('work.templates.title')">
    <form class="flex flex-col sm:flex-row sm:items-end gap-3" @submit.prevent="apply">
      <UiSelect v-model="chosen" class="flex-1" :label="t('work.templates.add_tasks')" :options="[{ value: '', label: t('work.templates.choose') }, ...templates.map((tpl) => ({ value: tpl.id, label: `${field(tpl, 'name')} (${t('work.templates.count', { count: tpl.tasks_count })})` }))]" :error="errors.template_id" />
      <UiButton type="submit" :disabled="!chosen" :loading="busy">{{ t('work.add') }}</UiButton>
    </form>
    <form v-if="auth.isAdmin.value" class="mt-5 pt-5 border-t border-slate-100 dark:border-white/[0.06] flex flex-col sm:flex-row sm:items-end gap-3" @submit.prevent="saveAs">
      <UiInput v-model="name" class="flex-1" :label="t('work.templates.save_as')" :error="errors.name_ar" required />
      <UiButton type="submit" variant="outline" :loading="busy">{{ t('projects.save') }}</UiButton>
    </form>
  </UiModal>
</template>
