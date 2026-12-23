<script setup lang="ts">
import { Hand, Pencil, Undo2 } from 'lucide-vue-next'
import type { ProjectTask, TaskStatus } from '~/types/project'
import { TASK_STATUSES } from '~/utils/project-options'
import { isOpenTask } from '~/utils/project-stats'

const props = defineProps<{ task: ProjectTask }>()
const emit = defineEmits<{ edit: [task: ProjectTask] }>()

const { api, run, canContribute, canEditTask } = useProjectHub()
const auth = useAuth()
const { t } = useI18n()

const busy = ref(false)
const editable = computed(() => canEditTask(props.task))
const claimable = computed(() => canContribute.value && props.task.assignee_id === null && isOpenTask(props.task))
const mine = computed(() => props.task.assignee_id === auth.user.value?.id && isOpenTask(props.task))

async function act(change: () => Promise<unknown>) {
  busy.value = true
  await run(change)
  busy.value = false
}

async function setStatus(event: Event) {
  const select = event.target as HTMLSelectElement
  await act(() => api.patch(`/tasks/${props.task.id}/status`, { status: select.value as TaskStatus }))
  select.value = props.task.status // stays on the old value when the API refused
}
</script>

<template>
  <div class="flex items-center gap-1">
    <select
      v-if="editable"
      class="field h-8 ps-2.5 pe-2 text-xs cursor-pointer min-w-[7.5rem] dark:bg-[#0F1628]"
      :value="task.status"
      :disabled="busy"
      :aria-label="`${t('tasks.status')}: ${task.code}`"
      @change="setStatus"
    >
      <option v-for="status in TASK_STATUSES" :key="status" :value="status">{{ t(`status.${status}`) }}</option>
    </select>
    <UiBadge v-else :status="task.status">{{ t(`status.${task.status}`) }}</UiBadge>

    <button v-if="claimable" type="button" class="icon-btn-sm" :disabled="busy" :title="t('projects.claim_task')" :aria-label="`${t('projects.claim_task')}: ${task.code}`" @click="act(() => api.post(`/tasks/${task.id}/claim`))">
      <Hand class="w-4 h-4" aria-hidden="true" />
    </button>
    <button v-else-if="mine" type="button" class="icon-btn-sm" :disabled="busy" :title="t('projects.release_task')" :aria-label="`${t('projects.release_task')}: ${task.code}`" @click="act(() => api.post(`/tasks/${task.id}/release`))">
      <Undo2 class="w-4 h-4 rtl:-scale-x-100" aria-hidden="true" />
    </button>
    <button v-if="editable" type="button" class="icon-btn-sm" :title="t('tasks.edit_task')" :aria-label="`${t('tasks.edit_task')}: ${task.code}`" @click="emit('edit', task)">
      <Pencil class="w-4 h-4" aria-hidden="true" />
    </button>
  </div>
</template>
