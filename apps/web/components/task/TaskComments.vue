<script setup lang="ts">
import { MessageSquare, Trash2 } from 'lucide-vue-next'
import type { PersonRef, TaskDetail } from '~/types/project'
import { mentionedIds, mentionQuery } from '~/utils/task-board'

const props = defineProps<{ task: TaskDetail; people: PersonRef[]; act: (change: () => Promise<unknown>) => Promise<boolean> }>()

const api = useApi()
const auth = useAuth()
const { t } = useI18n()
const { dateTime } = useLocalized()
const { confirm } = useConfirm()

const text = ref('')
const saving = ref(false)
const query = ref<string | null>(null)
const input = ref<HTMLTextAreaElement | null>(null)

const matches = computed(() => {
  if (query.value === null) return []
  const wanted = query.value.toLowerCase()
  return props.people.filter((p) => p.id !== auth.user.value?.id && p.name.toLowerCase().includes(wanted)).slice(0, 5)
})

function onInput() {
  query.value = mentionQuery(text.value.slice(0, input.value?.selectionStart ?? text.value.length))
}

async function mention(person: PersonRef) {
  const cursor = input.value?.selectionStart ?? text.value.length
  const before = text.value.slice(0, cursor).replace(/@[^\s@]*$/, `@${person.name} `)
  text.value = before + text.value.slice(cursor)
  query.value = null
  await nextTick()
  input.value?.focus()
  input.value?.setSelectionRange(before.length, before.length)
}

async function send() {
  const comment = text.value.trim()
  if (!comment || saving.value) return
  saving.value = true
  const ok = await props.act(() => api.post(`/tasks/${props.task.id}/comments`, { comment, mention_ids: mentionedIds(comment, props.people) }))
  saving.value = false
  if (ok) text.value = ''
}

async function remove(id: number) {
  const ok = await confirm({ title: t('work.delete_comment'), confirmLabel: t('projects.delete'), danger: true })
  if (ok) await props.act(() => api.delete(`/tasks/${props.task.id}/comments/${id}`))
}
</script>

<template>
  <TaskSection :title="t('tasks.comments')" :icon="MessageSquare" :note="task.comments.length ? String(task.comments.length) : undefined">
    <ul v-if="task.comments.length" class="space-y-3 mb-4">
      <li v-for="c in task.comments" :key="c.id" class="flex gap-2.5">
        <UiAvatar :name="c.user.name" size="md" />
        <div class="flex-1 min-w-0 rounded-xl px-3 py-2 bg-slate-50 dark:bg-white/[0.03]">
          <p class="flex items-center gap-2 text-xs">
            <span class="font-semibold text-slate-900 dark:text-white">{{ c.user.name }}</span>
            <span class="text-slate-500 dark:text-slate-400">{{ dateTime(c.created_at) }}</span>
            <button v-if="c.user.id === auth.user.value?.id || auth.isAdmin.value" type="button" class="ms-auto text-slate-400 hover:text-rose-600" :aria-label="t('work.delete_comment')" @click="remove(c.id)"><Trash2 class="w-3.5 h-3.5" aria-hidden="true" /></button>
          </p>
          <p class="mt-1 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line break-words">{{ c.comment }}</p>
        </div>
      </li>
    </ul>

    <form class="space-y-2" @submit.prevent="send">
      <div class="relative">
        <textarea ref="input" v-model="text" rows="2" maxlength="5000" class="field px-3 py-2.5" :placeholder="t('work.comment_placeholder')" :aria-label="t('tasks.add_comment')" @input="onInput" @keydown.ctrl.enter.prevent="send" @keydown.meta.enter.prevent="send" />
        <ul v-if="matches.length" class="absolute z-10 start-0 bottom-full mb-1 w-64 surface shadow-lift p-1">
          <li v-for="person in matches" :key="person.id">
            <button type="button" class="w-full flex items-center gap-2 px-2 h-9 rounded-lg text-sm text-start text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/[0.06]" @click="mention(person)"><UiAvatar :name="person.name" />{{ person.name }}</button>
          </li>
        </ul>
      </div>
      <div class="flex justify-end"><UiButton type="submit" size="sm" :loading="saving" :disabled="!text.trim()">{{ t('tasks.send_comment') }}</UiButton></div>
    </form>
  </TaskSection>
</template>
