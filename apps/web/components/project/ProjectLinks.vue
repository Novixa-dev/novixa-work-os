<script setup lang="ts">
import { ExternalLink, Link as LinkIcon, Pencil, Plus, Trash2 } from 'lucide-vue-next'
import type { ProjectLink } from '~/types/project'
import { LINK_CATEGORIES } from '~/utils/project-options'

const { api, project, projectId, run, canContribute, canManageEntry } = useProjectHub()
const { t } = useI18n()
const { options } = useLocalized()
const { confirm } = useConfirm()

const open = ref(false)
const saving = ref(false)
const editing = ref<ProjectLink | null>(null)
const errors = ref<Record<string, string>>({})
const form = ref({ title: '', category: 'repo', url: '', note: '' })
const url = `/projects/${projectId}/links`

function openForm(link: ProjectLink | null) {
  editing.value = link
  errors.value = {}
  form.value = { title: link?.title ?? '', category: link?.category ?? 'repo', url: link?.url ?? '', note: link?.note ?? '' }
  open.value = true
}

async function save() {
  saving.value = true
  const body = { ...form.value, url: form.value.url || null, note: form.value.note || null }
  const ok = await run(() => (editing.value ? api.patch(`${url}/${editing.value.id}`, body) : api.post(url, body)), errors)
  saving.value = false
  if (ok) open.value = false
}

async function remove(link: ProjectLink) {
  const ok = await confirm({ title: t('projects.delete_link'), message: link.title, confirmLabel: t('projects.delete'), danger: true })
  if (ok) await run(() => api.delete(`${url}/${link.id}`))
}
</script>

<template>
  <div class="space-y-4">
    <ProjectSectionHeader :title="t('projects.tab_links')" :hint="t('projects.links_hint')">
      <UiButton v-if="canContribute" size="sm" @click="openForm(null)"><Plus class="w-3.5 h-3.5" aria-hidden="true" />{{ t('projects.add_link') }}</UiButton>
    </ProjectSectionHeader>

    <ProjectEmpty v-if="!project?.links?.length" :icon="LinkIcon" :title="t('projects.no_links')" :hint="t('projects.links_hint')" />

    <ul v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
      <li v-for="link in project.links" :key="link.id" class="surface p-4 flex flex-col">
        <div class="flex items-center justify-between gap-2 min-h-8">
          <UiBadge variant="neutral">{{ t(`projects.link_categories.${link.category}`) }}</UiBadge>
          <div v-if="canManageEntry(link)" class="flex">
            <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="`${t('projects.edit')}: ${link.title}`" @click="openForm(link)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="`${t('projects.delete')}: ${link.title}`" @click="remove(link)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
          </div>
        </div>
        <h3 class="text-sm font-semibold text-slate-900 dark:text-white mt-2">{{ link.title }}</h3>
        <p v-if="link.note" class="text-sm text-slate-600 dark:text-slate-300 whitespace-pre-line mt-1">{{ link.note }}</p>
        <a v-if="link.url" :href="link.url" target="_blank" rel="noopener noreferrer" class="mt-auto pt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline min-w-0">
          <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" /><span class="truncate" dir="ltr">{{ link.url }}</span>
        </a>
      </li>
    </ul>

    <UiModal v-model="open" :title="t(editing ? 'projects.edit_link' : 'projects.add_link')">
      <form id="project-link-form" class="space-y-4" @submit.prevent="save">
        <UiInput v-model="form.title" :label="t('projects.card_title')" :error="errors.title" required />
        <UiSelect v-model="form.category" :label="t('projects.type_label')" :options="options(LINK_CATEGORIES, 'projects.link_categories')" :error="errors.category" />
        <UiInput v-model="form.url" type="url" :label="t('projects.url')" :error="errors.url" placeholder="https://" dir="ltr" />
        <UiTextarea v-model="form.note" :label="t('projects.note')" :error="errors.note" />
      </form>
      <template #footer>
        <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="project-link-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
