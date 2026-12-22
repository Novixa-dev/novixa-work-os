<script setup lang="ts">
import type { ProjectSprint } from '~/types/project'
import { summarizeTasks } from '~/utils/project-stats'

const props = defineProps<{ sprint: ProjectSprint | null }>()
const open = defineModel<boolean>({ required: true })

const { api, project, tasks, projectId, run } = useProjectHub()
const { t } = useI18n()
const { field } = useLocalized()

const saving = ref(false)
const target = ref('')

const unfinished = computed(() => summarizeTasks(tasks.value.filter((task) => task.sprint_id === props.sprint?.id)).open)
const nextSprints = computed(() => (project.value?.sprints ?? []).filter((s) => s.id !== props.sprint?.id && s.status !== 'completed'))
const targetOptions = computed(() => [
  { value: '', label: t('projects.keep_in_sprint') },
  ...nextSprints.value.map((s) => ({ value: s.id, label: field(s, 'name') })),
])

watch(open, (isOpen) => {
  if (isOpen) target.value = String(nextSprints.value[0]?.id ?? '')
})

async function close() {
  saving.value = true
  const ok = await run(() => api.patch(`/projects/${projectId}/sprints/${props.sprint?.id}`, { status: 'completed', carry_over_to: Number(target.value) || null }))
  saving.value = false
  if (ok) open.value = false
}
</script>

<template>
  <UiModal v-model="open" :title="t('projects.complete_sprint')" :subtitle="field(sprint, 'name')" max-width="md">
    <form id="project-sprint-close" class="space-y-4" @submit.prevent="close">
      <p class="text-sm text-slate-600 dark:text-slate-300">{{ unfinished ? t('projects.unfinished_tasks', { count: unfinished }) : t('projects.all_tasks_finished') }}</p>
      <UiSelect v-if="unfinished" v-model="target" :label="t('projects.move_unfinished')" :options="targetOptions" />
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-sprint-close" :loading="saving">{{ t('projects.complete_sprint') }}</UiButton>
    </template>
  </UiModal>
</template>
