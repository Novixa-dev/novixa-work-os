<script setup lang="ts">
import type { NamedRef, PersonRef, Project, ProjectTemplate } from '~/types/project'
import { PRIORITIES, PROJECT_STATUSES, PROJECT_TYPES } from '~/utils/project-options'
import { fieldErrors } from '~/utils/api-errors'

/** Creates a project, or edits `project` when given. */
const props = defineProps<{ project?: Project | null; users: PersonRef[] }>()
const emit = defineEmits<{ saved: [project: Project] }>()
const open = defineModel<boolean>({ required: true })

const api = useApi()
const auth = useAuth()
const { t, isRtl } = useI18n()
const { field, options } = useLocalized()

const saving = ref(false)
const errors = ref<Record<string, string>>({})
const products = ref<NamedRef[]>([])
const clients = ref<NamedRef[]>([])
const templates = ref<ProjectTemplate[]>([])
const templateId = ref('')
const form = ref(blank())

function blank() {
  const p = props.project
  return {
    code: p?.code ?? '',
    name_ar: p?.name_ar ?? '',
    name_en: p?.name_en ?? '',
    description_ar: p?.description_ar ?? '',
    description_en: p?.description_en ?? '',
    type: p?.type ?? 'client_delivery',
    status: p?.status ?? 'planning',
    priority: p?.priority ?? 'medium',
    lead_id: String((p ? p.lead_id : auth.user.value?.id) ?? ''),
    product_id: String(p?.product_id ?? ''),
    client_id: String(p?.client_id ?? ''),
    start_date: p?.start_date ?? '',
    due_date: p?.due_date ?? '',
    is_focused: p?.is_focused ?? false,
    member_ids: (p?.members ?? []).map((m) => m.id),
  }
}

watch(open, async (isOpen) => {
  if (!isOpen) return
  form.value = blank()
  errors.value = {}
  templateId.value = ''
  if (!props.project && !templates.value.length) {
    api.get<{ data: ProjectTemplate[] }>('/project-templates', { silent: true })
      .then((res) => { templates.value = res.data })
      .catch(() => {}) // a project can be created without a template
  }
  if (products.value.length || clients.value.length) return
  const [productRes, clientRes] = await Promise.allSettled([
    api.get<{ data: NamedRef[] }>('/products', { params: { per_page: 100 } }),
    api.get<{ data: NamedRef[] }>('/clients', { params: { per_page: 100 } }),
  ])
  if (productRes.status === 'fulfilled') products.value = productRes.value.data
  if (clientRes.status === 'fulfilled') clients.value = clientRes.value.data
})

const none = computed(() => ({ value: '', label: t('projects.none') }))

/** Keeps the current choice selectable even when it is missing from the loaded page. */
function refOptions(list: NamedRef[], current?: NamedRef | null) {
  const all = current && !list.some((item) => item.id === current.id) ? [current, ...list] : list
  return [none.value, ...all.map((item) => ({ value: item.id, label: field(item, 'name') }))]
}

const people = computed(() => {
  const known = new Map(props.users.map((u) => [u.id, u]))
  for (const member of props.project?.members ?? []) if (!known.has(member.id)) known.set(member.id, member)
  return [...known.values()]
})

async function save() {
  saving.value = true
  errors.value = {}
  const f = form.value
  const body = {
    ...f,
    name_en: f.name_en || null,
    description_ar: f.description_ar || null,
    description_en: f.description_en || null,
    lead_id: Number(f.lead_id) || null,
    product_id: Number(f.product_id) || null,
    client_id: Number(f.client_id) || null,
    start_date: f.start_date || null,
    due_date: f.due_date || null,
  }
  try {
    const res = props.project
      ? await api.put<{ project: Project }>(`/projects/${props.project.id}`, body)
      : await api.post<{ project: Project }>('/projects', body)
    if (!props.project && templateId.value) {
      // The project exists by now, so a failed template (toasted by useApi) must not keep the form open.
      await api.post(`/projects/${res.project.id}/apply-template`, { template_id: Number(templateId.value) }).catch(() => {})
    }
    open.value = false
    emit('saved', res.project)
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <UiModal v-model="open" :title="t(project ? 'projects.edit_project' : 'projects.create_project')" max-width="2xl">
    <form id="project-form" class="space-y-4" @submit.prevent="save">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <UiInput v-model="form.name_ar" :label="t('projects.name_ar')" :error="errors.name_ar" required />
        <UiInput v-model="form.name_en" :label="t('projects.name_en')" :error="errors.name_en" dir="ltr" />
        <UiInput v-model="form.code" :label="t('projects.code')" :error="errors.code" :hint="t('projects.code_hint')" maxlength="20" dir="ltr" required />
        <UiSelect v-if="!project && templates.length" v-model="templateId" class="sm:col-span-2" :label="t('work.templates.use')" :options="[none, ...templates.map((tpl) => ({ value: tpl.id, label: `${field(tpl, 'name')} (${t('work.templates.count', { count: tpl.tasks_count })})` }))]" />
        <UiSelect v-model="form.type" :label="t('projects.type')" :options="options(PROJECT_TYPES, 'projects.types')" :error="errors.type" />
        <UiSelect v-model="form.status" :label="t('projects.status')" :options="options(PROJECT_STATUSES, 'status')" :error="errors.status" />
        <UiSelect v-model="form.priority" :label="t('projects.priority')" :options="options(PRIORITIES, 'priority')" :error="errors.priority" />
        <UiInput v-model="form.start_date" type="date" :label="t('projects.start_date')" :error="errors.start_date" />
        <UiInput v-model="form.due_date" type="date" :label="t('projects.due_date')" :error="errors.due_date" />
        <UiSelect v-model="form.product_id" :label="t('tasks.product')" :options="refOptions(products, project?.product)" :error="errors.product_id" />
        <UiSelect v-model="form.client_id" :label="t('tasks.client')" :options="refOptions(clients, project?.client)" :error="errors.client_id" />
        <UiSelect v-model="form.lead_id" :label="t('projects.lead')" :options="[none, ...people.map((u) => ({ value: u.id, label: u.name }))]" :error="errors.lead_id" />
      </div>
      <UiTextarea v-model="form.description_ar" :label="t('projects.description_ar')" :error="errors.description_ar" />
      <UiTextarea v-model="form.description_en" :label="t('projects.description_en')" :error="errors.description_en" dir="ltr" />
      <label class="flex items-center gap-2 text-sm font-medium text-slate-800 dark:text-slate-200">
        <input v-model="form.is_focused" type="checkbox" class="h-4 w-4 rounded accent-primary-600" />{{ t('work.portfolio.focus_label') }}
      </label>
      <fieldset v-if="people.length">
        <legend class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ t('projects.members') }}</legend>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          <label v-for="u in people" :key="u.id" class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
            <input v-model="form.member_ids" type="checkbox" :value="u.id" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" />{{ u.name }}
          </label>
        </div>
      </fieldset>
    </form>
    <template #footer>
      <UiButton variant="outline" @click="open = false">{{ t('projects.cancel') }}</UiButton>
      <UiButton type="submit" form="project-form" :loading="saving">{{ t('projects.save') }}</UiButton>
    </template>
  </UiModal>
</template>
