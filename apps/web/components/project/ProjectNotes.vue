<script setup lang="ts">
import { Key, Plus } from 'lucide-vue-next'
import type { NoteType, ProjectNote } from '~/types/project'
import { NOTE_ENVIRONMENTS, NOTE_TYPES } from '~/utils/project-options'

const { api, project, projectId, run, canContribute } = useProjectHub()
const { t } = useI18n()
const { options } = useLocalized()

const open = ref(false)
const saving = ref(false)
const editing = ref<ProjectNote | null>(null)
const errors = ref<Record<string, string>>({})
const form = ref(blank(null))
const url = `/projects/${projectId}/notes`

const isAccess = computed(() => form.value.type === 'credential' || form.value.type === 'dashboard')

function blank(note: ProjectNote | null) {
  return {
    title: note?.title ?? '',
    type: note?.type ?? ('credential' as NoteType),
    content: note?.content ?? '',
    url: note?.url ?? '',
    username: note?.username ?? '',
    password: '',
    environment: note?.environment ?? '',
    is_pinned: note?.is_pinned ?? false,
  }
}

function openForm(note: ProjectNote | null) {
  editing.value = note
  errors.value = {}
  form.value = blank(note)
  open.value = true
}

async function save() {
  saving.value = true
  const { password, ...rest } = form.value
  const body: Record<string, unknown> = {
    ...rest,
    content: rest.content || null,
    url: rest.url || null,
    username: rest.username || null,
    environment: rest.environment || null,
  }
  // An empty field keeps the stored password; the API never sends it back to prefill the form.
  if (password) body.password = password
  const ok = await run(() => (editing.value ? api.patch(`${url}/${editing.value.id}`, body) : api.post(url, body)), errors)
  saving.value = false
  if (ok) open.value = false
}
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('projects.tab_notes')" :hint="t('projects.notes_hint')">
      <UiButton v-if="canContribute" size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.add_card') }}</UiButton>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="!project?.notes?.length" :icon="Key" :title="t('projects.no_notes')" :hint="t('projects.notes_hint')" />
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <ProjectNoteCard v-for="note in project.notes" :key="note.id" :note="note" @edit="openForm" />
    </div>

    <UiModal v-model="open" :title="t(editing ? 'projects.edit_card' : 'projects.add_card')" max-width="xl">
      <form id="project-note-form" class="space-y-4" autocomplete="off" @submit.prevent="save">
        <UiInput v-model="form.title" :label="t('projects.card_title')" :error="errors.title" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <UiSelect v-model="form.type" :label="t('projects.type_label')" :options="options(NOTE_TYPES, 'projects.note_types')" :error="errors.type" />
          <UiSelect v-model="form.environment" :label="t('projects.environment')" :options="[{ value: '', label: t('projects.none') }, ...options(NOTE_ENVIRONMENTS, 'projects.environments')]" :error="errors.environment" />
          <template v-if="isAccess || form.username || editing?.has_password">
            <UiInput v-model="form.username" :label="t('projects.username')" :error="errors.username" dir="ltr" autocomplete="off" />
            <UiInput v-model="form.password" type="password" :label="t('projects.password')" :error="errors.password" :hint="editing?.has_password ? t('projects.password_keep') : undefined" dir="ltr" autocomplete="new-password" />
          </template>
        </div>
        <UiInput v-model="form.url" type="url" :label="t('projects.url')" :error="errors.url" placeholder="https://" dir="ltr" />
        <UiTextarea v-model="form.content" :label="t('projects.content')" :rows="5" :error="errors.content" />
        <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
          <input v-model="form.is_pinned" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" />{{ t('projects.pin') }}
        </label>
      </form>
      <template #footer>
        <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="project-note-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
