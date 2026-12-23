<script setup lang="ts">
import { BookOpen, FileText, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'
import type { PersonRef } from '~/types/project'
import { fieldErrors } from '~/utils/api-errors'
import { plainText } from '~/utils/markdown'

interface KnowledgeDoc {
  id: number
  title_ar: string
  title_en: string | null
  slug: string
  category: string
  content_ar: string
  content_en: string | null
  author: PersonRef | null
  can_edit: boolean
  created_at: string
  updated_at: string
}

const CATEGORIES = ['sop', 'architecture', 'playbook', 'onboarding'] as const

const api = useApi()
const auth = useAuth()
const { t, isRtl } = useI18n()
const { field, date, options } = useLocalized()
const { confirm } = useConfirm()

const docs = ref<KnowledgeDoc[]>([])
const loading = ref(true)
const failed = ref(false)
const category = ref('')
const search = ref('')
const selectedId = ref<number | null>(null)
const selected = computed(() => docs.value.find((doc) => doc.id === selectedId.value) ?? docs.value[0] ?? null)

const formOpen = ref(false)
const editing = ref<KnowledgeDoc | null>(null)
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const form = ref(blank())

function blank() {
  const from = editing.value
  return {
    title_ar: from?.title_ar ?? '',
    title_en: from?.title_en ?? '',
    slug: from?.slug ?? '',
    category: from?.category ?? 'sop',
    content_ar: from?.content_ar ?? '',
    content_en: from?.content_en ?? '',
  }
}

let latestRequest = 0
async function load() {
  const request = ++latestRequest
  failed.value = false
  try {
    const res = await api.get<{ data: KnowledgeDoc[] }>('/knowledge', { params: { category: category.value || undefined, search: search.value || undefined } })
    if (request === latestRequest) docs.value = res.data
  } catch {
    if (request === latestRequest) failed.value = true
  } finally {
    if (request === latestRequest) loading.value = false
  }
}

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(timer)
  timer = setTimeout(load, 300)
})
watch(category, load)
onBeforeUnmount(() => clearTimeout(timer))
onMounted(load)

function openForm(doc: KnowledgeDoc | null) {
  editing.value = doc
  form.value = blank()
  errors.value = {}
  formOpen.value = true
}

async function save() {
  saving.value = true
  errors.value = {}
  const body = { ...form.value, title_en: form.value.title_en || null, content_en: form.value.content_en || null }
  try {
    const res = editing.value
      ? await api.put<{ page: { id: number } }>(`/knowledge/${editing.value.id}`, body)
      : await api.post<{ page: { id: number } }>('/knowledge', body)
    selectedId.value = res.page.id
    formOpen.value = false
    await load()
  } catch (err) {
    errors.value = fieldErrors(err, isRtl.value)
  } finally {
    saving.value = false
  }
}

async function remove(doc: KnowledgeDoc) {
  const ok = await confirm({ title: t('knowledge.delete'), message: field(doc, 'title'), confirmLabel: t('projects.delete'), danger: true })
  if (!ok) return
  try {
    await api.delete(`/knowledge/${doc.id}`)
    await load()
  } catch {
    // toasted by useApi
  }
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">{{ t('knowledge.title') }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">{{ t('knowledge.hint') }}</p>
      </div>
      <UiButton v-if="!auth.isGuest.value" class="self-start sm:self-auto" @click="openForm(null)"><Plus class="w-4 h-4" aria-hidden="true" />{{ t('knowledge.create_page') }}</UiButton>
    </div>

    <div class="surface flex flex-col sm:flex-row gap-2.5 p-2.5">
      <div class="relative flex-1">
        <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
        <input v-model="search" type="search" class="field h-10 ps-10 pe-3.5" :placeholder="t('knowledge.search')" :aria-label="t('knowledge.search')" />
      </div>
      <select v-model="category" class="field h-10 px-3 sm:!w-60 cursor-pointer dark:bg-[#0F1628]" :aria-label="t('knowledge.category')">
        <option value="">{{ t('knowledge.all') }}</option>
        <option v-for="o in options(CATEGORIES, 'knowledge')" :key="o.value" :value="o.value">{{ o.label }}</option>
      </select>
    </div>

    <div v-if="loading" class="skeleton h-80 rounded-2xl" role="status"><span class="sr-only">{{ t('app.loading') }}</span></div>
    <ProjectEmpty v-else-if="failed" :icon="BookOpen" :title="t('app.error')"><UiButton variant="outline" @click="load">{{ t('app.retry') }}</UiButton></ProjectEmpty>
    <ProjectEmpty v-else-if="!selected" :icon="FileText" :title="t('knowledge.empty')" />

    <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
      <ul class="lg:col-span-4 space-y-2">
        <li v-for="doc in docs" :key="doc.id">
          <button
            type="button"
            class="w-full text-start p-3.5 rounded-xl border transition-colors"
            :class="selected.id === doc.id ? 'bg-primary-50/60 dark:bg-primary-500/10 border-primary-300 dark:border-primary-500/40' : 'bg-white dark:bg-[#0F1628] border-slate-200 dark:border-white/[0.06] hover:border-slate-300 dark:hover:border-white/[0.14]'"
            :aria-pressed="selected.id === doc.id"
            @click="selectedId = doc.id"
          >
            <span class="block text-sm font-bold text-slate-900 dark:text-white">{{ field(doc, 'title') }}</span>
            <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ t(`knowledge.${doc.category}`) }}</span>
            <span class="text-xs leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2 mt-1.5">{{ plainText(field(doc, 'content')) }}</span>
          </button>
        </li>
      </ul>

      <article class="lg:col-span-8 surface p-5 sm:p-6 min-w-0">
        <header class="pb-4 mb-4 border-b border-slate-100 dark:border-white/[0.06]">
          <div class="flex items-start justify-between gap-3">
            <h2 class="text-xl font-bold leading-snug text-slate-900 dark:text-white">{{ field(selected, 'title') }}</h2>
            <div v-if="selected.can_edit" class="flex shrink-0">
              <button type="button" class="icon-btn-sm" :title="t('projects.edit')" :aria-label="t('projects.edit')" @click="openForm(selected)"><Pencil class="w-4 h-4" aria-hidden="true" /></button>
              <button type="button" class="icon-btn-sm hover:!text-rose-600" :title="t('projects.delete')" :aria-label="t('projects.delete')" @click="remove(selected)"><Trash2 class="w-4 h-4" aria-hidden="true" /></button>
            </div>
          </div>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">{{ selected.author?.name }} · {{ t('knowledge.updated', { date: date(selected.updated_at) }) }}</p>
        </header>
        <UiMarkdown :source="field(selected, 'content')" />
      </article>
    </div>

    <UiModal v-model="formOpen" :title="t(editing ? 'knowledge.edit' : 'knowledge.create_page')" max-width="2xl">
      <form id="knowledge-form" class="space-y-4" @submit.prevent="save">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <UiInput v-model="form.title_ar" :label="t('projects.title_ar')" :error="errors.title_ar" required />
          <UiInput v-model="form.title_en" :label="t('projects.title_en')" :error="errors.title_en" dir="ltr" />
          <UiInput v-model="form.slug" :label="t('knowledge.slug')" :error="errors.slug" dir="ltr" placeholder="deploy-guide" required />
          <UiSelect v-model="form.category" :label="t('knowledge.category')" :options="options(CATEGORIES, 'knowledge')" />
        </div>
        <UiTextarea v-model="form.content_ar" :label="t('knowledge.content_ar')" :rows="10" :error="errors.content_ar" required />
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ t('knowledge.format_hint') }}</p>
        <UiTextarea v-model="form.content_en" :label="t('knowledge.content_en')" :rows="5" :error="errors.content_en" dir="ltr" />
      </form>
      <template #footer>
        <UiButton variant="outline" @click="formOpen = false">{{ t('projects.cancel') }}</UiButton>
        <UiButton type="submit" form="knowledge-form" :loading="saving">{{ t('projects.save') }}</UiButton>
      </template>
    </UiModal>
  </div>
</template>
