<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  FolderKanban,
  Plus,
  Link as LinkIcon,
  Search,
  Calendar,
  CheckCircle2,
  Clock,
  Layers,
  Archive,
  RotateCcw,
  Flag,
  ArrowRight,
  ArrowLeft,
  LayoutGrid,
  List as ListIcon,
  CheckSquare,
  ChevronDown,
  Flame,
  Building2,
  Boxes,
} from 'lucide-vue-next'
import { useI18n } from '~/composables/useI18n'
import { useApi } from '~/composables/useApi'
import { useAuth } from '~/composables/useAuth'
import UiCard from '~/components/ui/UiCard.vue'
import UiBadge from '~/components/ui/UiBadge.vue'
import UiButton from '~/components/ui/UiButton.vue'
import UiInput from '~/components/ui/UiInput.vue'
import UiSelect from '~/components/ui/UiSelect.vue'
import UiTextarea from '~/components/ui/UiTextarea.vue'
import UiModal from '~/components/ui/UiModal.vue'

const { t, locale, isRtl } = useI18n()
const api = useApi()
const { confirm } = useConfirm()
const auth = useAuth()
const router = useRouter()

const loading = ref(true)
const projects = ref<any[]>([])
const searchQuery = ref('')
const selectedStatus = ref('')
const selectedType = ref('')
const viewMode = ref<'grid' | 'table'>('grid')

// Modals
const showCreateModal = ref(false)
const showMilestoneModal = ref(false)
const showLinksModal = ref(false)
const linksProject = ref<any>(null)
const linkForm = ref({ title: '', url: '', note: '' })
const linkError = ref('')
const selectedProjectForMilestone = ref<any>(null)
const submitting = ref(false)
const formError = ref('')

// Form states
const projectForm = ref({
  code: '',
  name_ar: '',
  name_en: '',
  description_ar: '',
  description_en: '',
  type: 'client_delivery',
  status: 'active',
  priority: 'medium',
  lead_id: '',
  product_id: '',
  client_id: '',
  target_end_date: '',
})

const milestoneForm = ref({
  title_ar: '',
  title_en: '',
  due_date: '',
})

// Aux data for selects
const usersList = ref<any[]>([])
const productsList = ref<any[]>([])
const clientsList = ref<any[]>([])

const projectsTotal = ref(0)
const projectsPage = ref(1)
const loadingMore = ref(false)

function projectParams(page: number) {
  const params: any = { page, per_page: 30 }
  if (selectedStatus.value) params.status = selectedStatus.value
  if (selectedType.value) params.type = selectedType.value
  if (searchQuery.value) params.search = searchQuery.value
  return params
}

async function fetchProjects() {
  loading.value = true
  try {
    const res = await api.get('/projects', { params: projectParams(1) })
    projects.value = Array.isArray(res.data) ? res.data : []
    projectsTotal.value = res.meta?.total ?? projects.value.length
    projectsPage.value = 1
  } catch (err) {
    console.error('Failed to load projects', err)
  } finally {
    loading.value = false
  }
}

async function loadMoreProjects() {
  loadingMore.value = true
  try {
    const res = await api.get('/projects', { params: projectParams(projectsPage.value + 1) })
    projects.value = [...projects.value, ...(Array.isArray(res.data) ? res.data : [])]
    projectsTotal.value = res.meta?.total ?? projectsTotal.value
    projectsPage.value++
  } catch (err) {
    console.error('Failed to load more projects', err)
  } finally {
    loadingMore.value = false
  }
}

async function fetchAuxData() {
  try {
    const [uRes, pRes, cRes] = await Promise.all([
      api.get('/users'),
      api.get('/products'),
      api.get('/clients')
    ])
    usersList.value = (Array.isArray(uRes.data) ? uRes.data : [])
    productsList.value = (Array.isArray(pRes.data) ? pRes.data : [])
    clientsList.value = (Array.isArray(cRes.data) ? cRes.data : [])
  } catch (err) {
    console.error('Failed to load aux data', err)
  }
}

function openCreateModal() {
  projectForm.value = {
    code: `PRJ-${Math.floor(100 + Math.random() * 900)}`,
    name_ar: '',
    name_en: '',
    description_ar: '',
    description_en: '',
    type: 'client_delivery',
    status: 'active',
    priority: 'medium',
    lead_id: auth.user.value?.id?.toString() || '',
    product_id: '',
    client_id: '',
    target_end_date: '',
  }
  formError.value = ''
  showCreateModal.value = true
}

async function handleCreateProject() {
  if (!projectForm.value.name_ar && !projectForm.value.name_en) {
    formError.value = locale.value === 'ar' ? 'يرجى إدخال اسم المشروع' : 'Project name is required'
    return
  }
  submitting.value = true
  formError.value = ''
  try {
    const payload: any = { ...projectForm.value }
    if (!payload.product_id) delete payload.product_id
    if (!payload.client_id) delete payload.client_id
    if (!payload.lead_id) delete payload.lead_id
    if (!payload.target_end_date) delete payload.target_end_date

    await api.post('/projects', payload)
    showCreateModal.value = false
    await fetchProjects()
  } catch (err: any) {
    formError.value = err?.data?.message || 'Failed to save project'
  } finally {
    submitting.value = false
  }
}

async function openLinks(project: any) {
  linksProject.value = project
  linkForm.value = { title: '', url: '', note: '' }
  linkError.value = ''
  showLinksModal.value = true
  try {
    const res = await api.get<{ project: any }>(`/projects/${project.id}`, { silent: true })
    linksProject.value = res.project
  } catch {
    // keep the list data already on screen
  }
}

async function addLink() {
  if (!linksProject.value) return
  linkError.value = ''
  if (!linkForm.value.title.trim() || (!linkForm.value.url.trim() && !linkForm.value.note.trim())) {
    linkError.value = locale.value === 'ar' ? 'أدخل عنواناً ورابطاً أو ملاحظة' : 'Enter a title and a link or a note'
    return
  }
  submitting.value = true
  try {
    const payload = {
      title: linkForm.value.title.trim(),
      url: linkForm.value.url.trim() || null,
      note: linkForm.value.note.trim() || null,
    }
    const res = await api.post<{ link: any }>(`/projects/${linksProject.value.id}/links`, payload)
    linksProject.value.links = [res.link, ...(linksProject.value.links || [])]
    linkForm.value = { title: '', url: '', note: '' }
  } catch {
    // validation message toasted by useApi
  } finally {
    submitting.value = false
  }
}

async function removeLink(link: any) {
  try {
    await api.delete(`/projects/${linksProject.value.id}/links/${link.id}`)
    linksProject.value.links = linksProject.value.links.filter((l: any) => l.id !== link.id)
  } catch {
    // toasted by useApi
  }
}

function openAddMilestone(project: any) {
  selectedProjectForMilestone.value = project
  milestoneForm.value = {
    title_ar: '',
    title_en: '',
    due_date: '',
  }
  showMilestoneModal.value = true
}

async function handleAddMilestone() {
  if (!milestoneForm.value.title_ar && !milestoneForm.value.title_en) return
  submitting.value = true
  try {
    await api.post(`/projects/${selectedProjectForMilestone.value.id}/milestones`, milestoneForm.value)
    showMilestoneModal.value = false
    await fetchProjects()
  } catch (err) {
    console.error('Failed to add milestone', err)
  } finally {
    submitting.value = false
  }
}

async function toggleArchiveProject(project: any) {
  const archiving = project.status !== 'archived'
  const ok = await confirm({
    title: archiving
      ? (isRtl.value ? 'أرشفة المشروع؟' : 'Archive this project?')
      : (isRtl.value ? 'استعادة المشروع؟' : 'Restore this project?'),
    message: isRtl.value ? project.name_ar : project.name_en || project.name_ar,
    confirmLabel: archiving ? (isRtl.value ? 'أرشفة' : 'Archive') : (isRtl.value ? 'استعادة' : 'Restore'),
    danger: archiving,
  })
  if (!ok) return
  try {
    await api.patch(`/projects/${project.id}/archive`)
    await fetchProjects()
  } catch (err) {
    console.error('Failed to toggle archive', err)
  }
}

// Presentational: thin status-tinted accent line at the top of each project card.
function accentByStatus(status: string): string {
  switch (status) {
    case 'active': return 'via-primary-500'
    case 'completed': return 'via-emerald-500'
    case 'on_hold': return 'via-amber-500'
    case 'planning': return 'via-teal-500'
    default: return 'via-slate-400'
  }
}

function navigateToTasks(projectId: number) {
  router.push({ path: '/tasks', query: { project_id: projectId.toString() } })
}

const statusOptions = [
  { value: '', label_ar: 'كل الحالات', label_en: 'All Statuses' },
  { value: 'planning', label_ar: 'تخطيط', label_en: 'Planning' },
  { value: 'active', label_ar: 'نشط', label_en: 'Active' },
  { value: 'on_hold', label_ar: 'معلق', label_en: 'On Hold' },
  { value: 'completed', label_ar: 'مكتمل', label_en: 'Completed' },
  { value: 'archived', label_ar: 'مؤرشف', label_en: 'Archived' },
]

const typeOptions = [
  { value: '', label_ar: 'جميع الأنواع', label_en: 'All Types' },
  { value: 'client_delivery', label_ar: 'تسليم عميل', label_en: 'Client Delivery' },
  { value: 'product_rd', label_ar: 'تطوير منتج (R&D)', label_en: 'Product R&D' },
  { value: 'internal', label_ar: 'داخلي', label_en: 'Internal' },
]

const userSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون تعيين' : 'Unassigned' },
  ...usersList.value.map(u => ({ value: u.id.toString(), label: u.name }))
])

const productSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون منتج مرتبط' : 'No Product' },
  ...productsList.value.map(p => ({
    value: p.id.toString(),
    label: locale.value === 'ar' ? (p.name_ar || p.name_en) : (p.name_en || p.name_ar)
  }))
])

const clientSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون عميل مرتبط' : 'No Client' },
  ...clientsList.value.map(c => ({
    value: c.id.toString(),
    label: locale.value === 'ar' ? (c.name_ar || c.name_en) : (c.name_en || c.name_ar)
  }))
])

onMounted(async () => {
  await Promise.all([fetchProjects(), fetchAuxData()])
})
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="hidden sm:flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500/15 to-brand-teal/10 ring-1 ring-inset ring-primary-500/20 text-primary-600 dark:text-primary-400">
          <FolderKanban class="w-6 h-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
            {{ t('projects.title') }}
            <span
              v-if="!loading"
              class="inline-flex items-center h-6 px-2 rounded-full text-xs font-semibold tabular-nums bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]"
            >
              {{ projectsTotal }}
            </span>
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-2xl leading-relaxed">
            {{ locale === 'ar' ? 'إدارة مشاريع نوفيكسا، مبادرات التسليم، وتتبع الإنجاز والمحطات الرئيسية' : 'Manage Novixa delivery initiatives, product sprints, and track milestones.' }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <!-- View mode switcher -->
        <div
          class="flex items-center h-10 p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]"
          role="group"
          :aria-label="locale === 'ar' ? 'طريقة العرض' : 'View mode'"
        >
          <button
            type="button"
            class="h-8 w-8 inline-flex items-center justify-center rounded-lg transition-all"
            :class="viewMode === 'grid' ? 'bg-white dark:bg-white/[0.1] text-primary-600 dark:text-white shadow-soft' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
            :title="locale === 'ar' ? 'عرض شبكي' : 'Grid View'"
            :aria-label="locale === 'ar' ? 'عرض شبكي' : 'Grid View'"
            :aria-pressed="viewMode === 'grid'"
            @click="viewMode = 'grid'"
          >
            <LayoutGrid class="w-4 h-4" aria-hidden="true" />
          </button>
          <button
            type="button"
            class="h-8 w-8 inline-flex items-center justify-center rounded-lg transition-all"
            :class="viewMode === 'table' ? 'bg-white dark:bg-white/[0.1] text-primary-600 dark:text-white shadow-soft' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
            :title="locale === 'ar' ? 'عرض جدول' : 'Table View'"
            :aria-label="locale === 'ar' ? 'عرض جدول' : 'Table View'"
            :aria-pressed="viewMode === 'table'"
            @click="viewMode = 'table'"
          >
            <ListIcon class="w-4 h-4" aria-hidden="true" />
          </button>
        </div>

        <UiButton
          v-if="!auth.isGuest.value"
          variant="primary"
          @click="openCreateModal"
        >
          <Plus class="w-4 h-4" aria-hidden="true" />
          {{ t('projects.create_project') }}
        </UiButton>
      </div>
    </div>

    <!-- Filters Bar -->
    <div class="surface flex flex-col md:flex-row items-stretch md:items-center gap-2.5 p-2.5">
      <div class="relative flex-1">
        <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
        <input
          v-model="searchQuery"
          type="search"
          :placeholder="locale === 'ar' ? 'بحث بالاسم، الرمز...' : 'Search by name, code...'"
          :aria-label="locale === 'ar' ? 'بحث في المشاريع' : 'Search projects'"
          class="field h-10 ps-10 pe-3.5"
          @input="fetchProjects"
        />
      </div>

      <div class="flex items-center gap-2.5">
        <!-- Status Filter -->
        <div class="relative flex-1 md:flex-none">
          <select
            v-model="selectedStatus"
            class="field h-10 ps-3.5 pe-9 appearance-none cursor-pointer md:min-w-[150px] dark:bg-[#0F1628]"
            :aria-label="locale === 'ar' ? 'تصفية حسب الحالة' : 'Filter by status'"
            @change="fetchProjects"
          >
            <option v-for="st in statusOptions" :key="st.value" :value="st.value">
              {{ locale === 'ar' ? st.label_ar : st.label_en }}
            </option>
          </select>
          <ChevronDown class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 end-3 pointer-events-none" aria-hidden="true" />
        </div>

        <!-- Type Filter -->
        <div class="relative flex-1 md:flex-none">
          <select
            v-model="selectedType"
            class="field h-10 ps-3.5 pe-9 appearance-none cursor-pointer md:min-w-[170px] dark:bg-[#0F1628]"
            :aria-label="locale === 'ar' ? 'تصفية حسب النوع' : 'Filter by type'"
            @change="fetchProjects"
          >
            <option v-for="tp in typeOptions" :key="tp.value" :value="tp.value">
              {{ locale === 'ar' ? tp.label_ar : tp.label_en }}
            </option>
          </select>
          <ChevronDown class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 end-3 pointer-events-none" aria-hidden="true" />
        </div>
      </div>
    </div>

    <!-- Loading (skeleton cards) -->
    <div
      v-if="loading"
      class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5"
      role="status"
      aria-live="polite"
    >
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="n in 3" :key="n" class="surface p-5 space-y-4" aria-hidden="true">
        <div class="flex items-center justify-between">
          <div class="skeleton h-6 w-20" />
          <div class="flex gap-1.5">
            <div class="skeleton h-5 w-12 rounded-full" />
            <div class="skeleton h-5 w-14 rounded-full" />
          </div>
        </div>
        <div class="skeleton h-5 w-4/5" />
        <div class="space-y-2">
          <div class="skeleton h-3 w-full" />
          <div class="skeleton h-3 w-2/3" />
        </div>
        <div class="skeleton h-16 w-full rounded-xl" />
        <div class="flex items-center justify-between pt-2">
          <div class="skeleton h-7 w-28 rounded-full" />
          <div class="skeleton h-8 w-24 rounded-xl" />
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="projects.length === 0" class="surface border-dashed py-16 px-8 text-center">
      <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
        <FolderKanban class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
      </div>
      <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 mb-1.5">
        {{ t('projects.empty_projects') }}
      </h3>
      <p class="text-sm text-slate-500 dark:text-slate-400 max-w-sm mx-auto mb-5">
        {{ locale === 'ar' ? 'ابدأ بإنشاء أول مشروع لنوفيكسا أو تسليم عميل.' : 'Get started by creating your first Novixa delivery or product project.' }}
      </p>
      <UiButton v-if="!auth.isGuest.value" variant="primary" @click="openCreateModal">
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ t('projects.create_project') }}
      </UiButton>
    </div>

    <!-- Grid Cards View -->
    <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <UiCard
        v-for="project in projects"
        :key="project.id"
        class="group relative flex flex-col hover:border-slate-300 dark:hover:border-white/[0.12] hover:shadow-lift dark:hover:bg-[#0F1628]"
        body-class="flex-1 flex flex-col !p-5"
      >
        <!-- Top accent tinted by status -->
        <span
          class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent to-transparent opacity-70 group-hover:opacity-100 transition-opacity"
          :class="accentByStatus(project.status)"
          aria-hidden="true"
        />

        <div class="flex-1">
          <!-- Card Header -->
          <div class="flex items-center justify-between gap-2 mb-3.5">
            <span class="inline-flex items-center h-6 px-2 rounded-md text-[11px] font-mono font-semibold tracking-wide bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]" dir="ltr">
              {{ project.code }}
            </span>
            <div class="flex items-center gap-1.5">
              <UiBadge :status="project.status" dot>
                {{ t(`status.${project.status}`) }}
              </UiBadge>
              <UiBadge :priority="project.priority">
                <Flame v-if="project.priority === 'urgent' || project.priority === 'high'" class="w-3 h-3 me-1" aria-hidden="true" />
                {{ t(`priority.${project.priority}`) }}
              </UiBadge>
            </div>
          </div>

          <!-- Title & Description -->
          <h3 class="text-[15px] font-bold leading-snug text-slate-900 dark:text-white line-clamp-1 mb-1.5">
            <NuxtLink
              :to="`/projects/${project.id}`"
              class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
            >
              {{ locale === 'ar' ? (project.name_ar || project.name_en) : (project.name_en || project.name_ar) }}
            </NuxtLink>
          </h3>
          <p class="text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-2 mb-4 min-h-[42px]">
            {{ locale === 'ar' ? (project.description_ar || project.description_en) : (project.description_en || project.description_ar) || '—' }}
          </p>

          <!-- Chips for Product / Client / Type -->
          <div class="flex flex-wrap items-center gap-1.5 mb-4">
            <span v-if="project.client" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20 max-w-full">
              <Building2 class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ locale === 'ar' ? (project.client.name_ar || project.client.name_en) : (project.client.name_en || project.client.name_ar) }}</span>
            </span>
            <span v-if="project.product" class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20 max-w-full">
              <Boxes class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ locale === 'ar' ? (project.product.name_ar || project.product.name_en) : (project.product.name_en || project.product.name_ar) }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600 dark:bg-white/[0.04] dark:text-slate-400">
              <Layers class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              {{ project.type === 'client_delivery' ? (locale === 'ar' ? 'تسليم عميل' : 'Client Delivery') : project.type === 'product_rd' ? 'R&D' : (locale === 'ar' ? 'داخلي' : 'Internal') }}
            </span>
          </div>

          <!-- Progress -->
          <div class="mb-4 rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] p-3.5">
            <div class="flex items-center justify-between text-xs mb-2.5">
              <span class="flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300">
                <CheckSquare class="w-3.5 h-3.5 text-primary-500" aria-hidden="true" />
                {{ t('projects.progress') }}
              </span>
              <span class="flex items-baseline gap-1.5 tabular-nums" dir="ltr">
                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ project.completed_tasks_count || 0 }}/{{ project.tasks_count || 0 }}</span>
                <span class="text-sm font-bold text-slate-900 dark:text-white">{{ project.progress_percentage || 0 }}%</span>
              </span>
            </div>
            <div
              class="w-full h-1.5 rounded-full overflow-hidden bg-slate-200/80 dark:bg-white/[0.06]"
              role="progressbar"
              :aria-valuenow="project.progress_percentage || 0"
              aria-valuemin="0"
              aria-valuemax="100"
              :aria-label="t('projects.progress')"
            >
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="(project.progress_percentage || 0) >= 100 ? 'bg-emerald-500' : 'ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-primary-600 to-primary-400'"
                :style="{ width: `${project.progress_percentage || 0}%` }"
              ></div>
            </div>
          </div>

          <!-- Milestones preview -->
          <div v-if="project.milestones && project.milestones.length > 0" class="mb-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2 flex items-center justify-between">
              <span>{{ t('projects.milestones') }}</span>
              <span class="tabular-nums">{{ project.milestones.filter((m: any) => m.status === 'completed').length }}/{{ project.milestones.length }}</span>
            </div>
            <div class="space-y-1">
              <div
                v-for="m in project.milestones.slice(0, 2)"
                :key="m.id"
                class="flex items-center justify-between gap-2 text-xs px-2.5 py-1.5 rounded-lg bg-slate-50 dark:bg-white/[0.025]"
              >
                <div class="flex items-center gap-1.5 min-w-0">
                  <CheckCircle2 v-if="m.status === 'completed'" class="w-3.5 h-3.5 text-emerald-500 shrink-0" aria-hidden="true" />
                  <Clock v-else class="w-3.5 h-3.5 text-amber-500 shrink-0" aria-hidden="true" />
                  <span class="truncate text-slate-700 dark:text-slate-300 text-[12px]">
                    {{ locale === 'ar' ? (m.title_ar || m.title_en) : (m.title_en || m.title_ar) }}
                  </span>
                </div>
                <span v-if="m.due_date" class="text-[11px] text-slate-400 shrink-0 tabular-nums" dir="ltr">
                  {{ m.due_date }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Card Footer -->
        <div class="pt-4 mt-auto border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2">
          <!-- Lead Info -->
          <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 shrink-0 rounded-full bg-gradient-to-br from-primary-100 to-primary-200 dark:from-primary-500/25 dark:to-brand-teal/20 text-primary-700 dark:text-primary-200 ring-1 ring-inset ring-primary-600/10 dark:ring-white/10 font-bold flex items-center justify-center text-[11px]">
              {{ project.lead?.name?.charAt(0) || '—' }}
            </div>
            <span class="text-xs text-slate-600 dark:text-slate-400 truncate">
              {{ project.lead?.name || t('tasks.assignee') }}
            </span>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-0.5 shrink-0">
            <button
              type="button"
              class="icon-btn-sm"
              :title="locale === 'ar' ? 'إضافة محطة رئيسية' : 'Add Milestone'"
              :aria-label="locale === 'ar' ? 'إضافة محطة رئيسية' : 'Add Milestone'"
              @click="openAddMilestone(project)"
            >
              <Flag class="w-4 h-4" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="icon-btn-sm hover:!text-primary-600 dark:hover:!text-primary-400"
              :title="locale === 'ar' ? 'الروابط والملاحظات' : 'Links & notes'"
              :aria-label="locale === 'ar' ? 'الروابط والملاحظات' : 'Links & notes'"
              @click="openLinks(project)"
            >
              <LinkIcon class="w-4 h-4" aria-hidden="true" />
            </button>
            <button
              v-if="!auth.isGuest.value"
              type="button"
              class="icon-btn-sm hover:!text-amber-600 dark:hover:!text-amber-400"
              :title="project.status === 'archived' ? (locale === 'ar' ? 'استعادة' : 'Restore') : (locale === 'ar' ? 'أرشفة' : 'Archive')"
              :aria-label="project.status === 'archived' ? (locale === 'ar' ? 'استعادة' : 'Restore') : (locale === 'ar' ? 'أرشفة' : 'Archive')"
              @click="toggleArchiveProject(project)"
            >
              <RotateCcw v-if="project.status === 'archived'" class="w-4 h-4" aria-hidden="true" />
              <Archive v-else class="w-4 h-4" aria-hidden="true" />
            </button>
            <UiButton
              variant="primary"
              size="sm"
              class="ms-1.5"
              @click="router.push(`/projects/${project.id}`)"
            >
              <span>{{ locale === 'ar' ? 'مساحة العمل' : 'Workspace' }}</span>
              <component :is="isRtl ? ArrowLeft : ArrowRight" class="w-3.5 h-3.5 transition-transform group-hover:ltr:translate-x-0.5 group-hover:rtl:-translate-x-0.5" aria-hidden="true" />
            </UiButton>
          </div>
        </div>
      </UiCard>
    </div>

    <!-- Table View -->
    <div v-else class="surface overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-start">
          <thead class="bg-slate-50/80 dark:bg-white/[0.02] text-[11px] uppercase tracking-wider font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-white/[0.06]">
            <tr>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.code') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.name') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.type') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.status') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.lead') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.progress') }}</th>
              <th scope="col" class="py-3 px-4 text-start">{{ t('projects.due_date') }}</th>
              <th scope="col" class="py-3 px-4"><span class="sr-only">{{ locale === 'ar' ? 'إجراءات' : 'Actions' }}</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-white/[0.05]">
            <tr
              v-for="project in projects"
              :key="project.id"
              class="hover:bg-slate-50/80 dark:hover:bg-white/[0.025] transition-colors"
            >
              <td class="py-3.5 px-4 font-mono font-semibold text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap" dir="ltr">
                {{ project.code }}
              </td>
              <td class="py-3.5 px-4 font-medium text-slate-900 dark:text-white min-w-[220px]">
                <NuxtLink :to="`/projects/${project.id}`" class="hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                  {{ locale === 'ar' ? (project.name_ar || project.name_en) : (project.name_en || project.name_ar) }}
                </NuxtLink>
                <div v-if="project.client" class="mt-0.5 flex items-center gap-1 text-xs font-normal text-slate-400">
                  <Building2 class="w-3 h-3" aria-hidden="true" />
                  {{ locale === 'ar' ? project.client.name_ar : project.client.name_en }}
                </div>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-400 whitespace-nowrap">
                {{ project.type === 'client_delivery' ? (locale === 'ar' ? 'تسليم عميل' : 'Client Delivery') : project.type === 'product_rd' ? 'R&D' : (locale === 'ar' ? 'داخلي' : 'Internal') }}
              </td>
              <td class="py-3.5 px-4">
                <UiBadge :status="project.status" dot>
                  {{ t(`status.${project.status}`) }}
                </UiBadge>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-700 dark:text-slate-300 whitespace-nowrap">
                {{ project.lead?.name || '—' }}
              </td>
              <td class="py-3.5 px-4 text-xs">
                <div class="flex items-center gap-2.5">
                  <div class="w-20 bg-slate-200/80 dark:bg-white/[0.06] h-1.5 rounded-full overflow-hidden">
                    <div class="bg-primary-500 h-full rounded-full" :style="{ width: `${project.progress_percentage || 0}%` }"></div>
                  </div>
                  <span class="text-slate-600 dark:text-slate-300 text-[11px] font-semibold tabular-nums">{{ project.progress_percentage || 0 }}%</span>
                </div>
              </td>
              <td class="py-3.5 px-4 text-xs text-slate-500 tabular-nums whitespace-nowrap">
                {{ project.target_end_date || '—' }}
              </td>
              <td class="py-3.5 px-4">
                <div class="flex items-center justify-end gap-1">
                  <UiButton variant="outline" size="sm" @click="router.push(`/projects/${project.id}`)">
                    <span>{{ locale === 'ar' ? 'عرض التفاصيل' : 'Details' }}</span>
                  </UiButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <UiLoadMore :shown="projects.length" :total="projectsTotal" :loading="loadingMore" @more="loadMoreProjects" />

    <!-- Create Project Modal -->
    <UiModal
      v-model="showLinksModal"
      :title="locale === 'ar' ? 'الروابط والملاحظات' : 'Links & notes'"
    >
      <div class="space-y-4">
        <p class="text-xs text-slate-500">
          {{ linksProject ? (locale === 'ar' ? linksProject.name_ar : (linksProject.name_en || linksProject.name_ar)) : '' }}
        </p>

        <ul v-if="linksProject?.links?.length" class="space-y-2 max-h-64 overflow-y-auto">
          <li
            v-for="l in linksProject.links"
            :key="l.id"
            class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 text-xs flex items-start justify-between gap-2"
          >
            <div class="min-w-0">
              <div class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ l.title }}</div>
              <a
                v-if="l.url"
                :href="l.url"
                target="_blank"
                rel="noopener noreferrer"
                class="text-primary-600 hover:underline break-all"
              >{{ l.url }}</a>
              <p v-if="l.note" class="mt-0.5 text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ l.note }}</p>
            </div>
            <button
              v-if="!auth.isGuest.value"
              type="button"
              class="text-slate-400 hover:text-rose-600 shrink-0"
              :aria-label="locale === 'ar' ? 'حذف' : 'Delete'"
              @click="removeLink(l)"
            >
              ×
            </button>
          </li>
        </ul>
        <p v-else class="text-xs text-slate-400">
          {{ locale === 'ar' ? 'لا توجد روابط أو ملاحظات بعد.' : 'No links or notes yet.' }}
        </p>

        <form v-if="!auth.isGuest.value" class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-800" @submit.prevent="addLink">
          <UiInput v-model="linkForm.title" :label="locale === 'ar' ? 'العنوان' : 'Title'" required />
          <UiInput v-model="linkForm.url" :label="locale === 'ar' ? 'الرابط (https://…)' : 'URL (https://…)'" type="url" dir="ltr" />
          <UiTextarea v-model="linkForm.note" :label="locale === 'ar' ? 'ملاحظة' : 'Note'" :rows="2" />
          <p v-if="linkError" role="alert" class="text-xs text-rose-600">{{ linkError }}</p>
          <UiButton type="submit" :loading="submitting">{{ locale === 'ar' ? 'إضافة' : 'Add' }}</UiButton>
        </form>
      </div>
    </UiModal>

    <UiModal
      v-model="showCreateModal"
      :title="t('projects.create_project')"
      max-width="2xl"
    >
      <form class="space-y-4" @submit.prevent="handleCreateProject">
        <div v-if="formError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-xs">
          {{ formError }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <UiInput
            v-model="projectForm.code"
            :label="t('projects.code')"
            placeholder="PRJ-101"
            required
          />
          <div class="sm:col-span-2">
            <UiInput
              v-model="projectForm.name_ar"
              :label="locale === 'ar' ? 'اسم المشروع (بالعربية)' : 'Project Name (Arabic)'"
              placeholder="مثال: ترقية منصة عقار هضبة حضرموت"
              required
            />
          </div>
        </div>

        <UiInput
          v-model="projectForm.name_en"
          :label="locale === 'ar' ? 'اسم المشروع (بالإنجليزية - اختياري)' : 'Project Name (English)'"
          placeholder="e.g. Hadramout Aqar Platform Upgrade"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiSelect
            v-model="projectForm.type"
            :label="t('projects.type')"
            :options="[
              { value: 'client_delivery', label: locale === 'ar' ? 'تسليم عميل' : 'Client Delivery' },
              { value: 'product_rd', label: locale === 'ar' ? 'تطوير منتج (R&D)' : 'Product R&D' },
              { value: 'internal', label: locale === 'ar' ? 'داخلي للمؤسسة' : 'Internal Ops' }
            ]"
          />
          <UiSelect
            v-model="projectForm.priority"
            :label="t('projects.priority')"
            :options="[
              { value: 'low', label: t('priority.low') },
              { value: 'medium', label: t('priority.medium') },
              { value: 'high', label: t('priority.high') },
              { value: 'urgent', label: t('priority.urgent') }
            ]"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <UiSelect
            v-model="projectForm.lead_id"
            :label="t('projects.lead')"
            :options="userSelectOptions"
          />
          <UiSelect
            v-model="projectForm.product_id"
            :label="t('products.title')"
            :options="productSelectOptions"
          />
          <UiSelect
            v-model="projectForm.client_id"
            :label="t('crm.clients_tab')"
            :options="clientSelectOptions"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="projectForm.target_end_date"
            type="date"
            :label="t('projects.due_date')"
          />
          <UiSelect
            v-model="projectForm.status"
            :label="t('projects.status')"
            :options="[
              { value: 'planning', label: t('status.planning') },
              { value: 'active', label: t('status.active') },
              { value: 'on_hold', label: t('status.on_hold') }
            ]"
          />
        </div>

        <UiTextarea
          v-model="projectForm.description_ar"
          :label="t('projects.description')"
          :rows="3"
          :placeholder="locale === 'ar' ? 'أهداف ومخرجات المشروع الرئيسية...' : 'Main objectives and deliverables...'"
        />

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showCreateModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'إنشاء المشروع' : 'Create Project') }}
          </UiButton>
        </div>
      </form>
    </UiModal>

    <!-- Add Milestone Modal -->
    <UiModal
      v-model="showMilestoneModal"
      :title="t('projects.add_milestone')"
      max-width="md"
    >
      <form class="space-y-4" @submit.prevent="handleAddMilestone">
        <p class="text-xs text-slate-500">
          {{ locale === 'ar' ? 'إضافة محطة رئيسية لمشروع:' : 'Add milestone to project:' }}
          <strong class="text-slate-800 dark:text-slate-200">
            {{ selectedProjectForMilestone ? (locale === 'ar' ? selectedProjectForMilestone.name_ar : selectedProjectForMilestone.name_en) : '' }}
          </strong>
        </p>

        <UiInput
          v-model="milestoneForm.title_ar"
          :label="locale === 'ar' ? 'عنوان المحطة (بالعربية)' : 'Milestone Title (Arabic)'"
          placeholder="مثال: إطلاق النسخة التجريبية (Beta Launch)"
          required
        />

        <UiInput
          v-model="milestoneForm.title_en"
          :label="locale === 'ar' ? 'عنوان المحطة (بالإنجليزية)' : 'Milestone Title (English)'"
          placeholder="e.g. Beta Release"
        />

        <UiInput
          v-model="milestoneForm.due_date"
          type="date"
          :label="t('projects.due_date')"
        />

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showMilestoneModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'حفظ المحطة' : 'Save Milestone') }}
          </UiButton>
        </div>
      </form>
    </UiModal>
  </div>
</template>
