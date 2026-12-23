<script setup lang="ts">
import type { ProjectSprint } from '~/types/project'

const props = defineProps<{ sprint?: ProjectSprint | null }>()
const open = defineModel<boolean>({ required: true })

const { api, projectId, run } = useProjectHub()
const { t } = useI18n()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function blank() {
  const s = props.sprint
  return {
    name_ar: s?.name_ar ?? '',
    name_en: s?.name_en ?? '',
    goal_ar: s?.goal_ar ?? '',
    goal_en: s?.goal_en ?? '',
    start_date: s?.start_date ?? '',
    end_date: s?.end_date ?? '',
  }
}

watch(open, (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
})

async function save() {
  saving.value = true
  const body = Object.fromEntries(Object.entries(form.value).map(([key, value]) => [key, value || null]))
  const url = `/projects/${projectId}/sprints`
  const ok = await run(() => (props.sprint ? api.patch(`${url}/${props.sprint.id}`, body) : api.post(url, body)), errors)
  saving.value = false
  if (ok) open.value = false
}
</script>

<template>
  <UiModal v-model="open" :title="t(sprint ? 'projects.edit_sprint' : 'projects.add_sprint')" max-width="xl">
    <form id="project-sprint-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4" @submit.prevent="save">
      <UiInput v-model="form.name_ar" :label="t('projects.name_ar')" :error="errors.name_ar" required />
      <UiInput v-model="form.name_en" :label="t('projects.name_en')" :error="errors.name_en" dir="ltr" />
      <UiTextarea v-model="form.goal_ar" :label="t('projects.goal_ar')" :error="errors.goal_ar" />
      <UiTextarea v-model="form.goal_en" :label="t('projects.goal_en')" :error="errors.goal_en" dir="ltr" />
      <UiInput v-model="form.start_date" type="date" :label="t('projects.start_date')" :error="errors.start_date" />
      <UiInput v-model="form.end_date" type="date" :label="t('projects.end_date')" :error="errors.end_date" />
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-sprint-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
