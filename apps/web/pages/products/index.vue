<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  Boxes,
  Plus,
  Search,
  ExternalLink,
  Globe,
  Code2,
  BookOpen,
  FolderKanban,
  CheckSquare,
  Sparkles,
  ArrowRight,
  ArrowLeft,
  ChevronDown,
} from 'lucide-vue-next'
import type { Component } from 'vue'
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
const auth = useAuth()
const router = useRouter()

const loading = ref(true)
const products = ref<any[]>([])
const searchQuery = ref('')
const selectedStatus = ref('')

// Modals
const showCreateModal = ref(false)
const showWorkModal = ref(false)
const selectedProduct = ref<any>(null)
const productWork = ref<{ projects: any[], tasks: any[] }>({ projects: [], tasks: [] })
const loadingWork = ref(false)
const submitting = ref(false)
const formError = ref('')

// Product Form
const productForm = ref({
  name_ar: '',
  name_en: '',
  slug: '',
  tagline_ar: '',
  tagline_en: '',
  description_ar: '',
  description_en: '',
  lifecycle_status: 'active',
  owner_id: '',
  repository_url: '',
  website_url: '',
  demo_url: '',
  documentation_url: '',
})

const usersList = ref<any[]>([])

async function fetchProducts() {
  loading.value = true
  try {
    const params: any = {}
    if (selectedStatus.value) params.status = selectedStatus.value
    if (searchQuery.value) params.search = searchQuery.value

    const res = await api.get('/products', { params })
    products.value = (Array.isArray(res.data) ? res.data : [])
  } catch (err) {
    console.error('Failed to load products', err)
  } finally {
    loading.value = false
  }
}

async function fetchUsers() {
  try {
    const res = await api.get('/users?per_page=100')
    usersList.value = (Array.isArray(res.data) ? res.data : [])
  } catch (err) {
    console.error('Failed to load users', err)
  }
}

function openCreateModal() {
  productForm.value = {
    name_ar: '',
    name_en: '',
    slug: '',
    tagline_ar: '',
    tagline_en: '',
    description_ar: '',
    description_en: '',
    lifecycle_status: 'active',
    owner_id: auth.user.value?.id?.toString() || '',
    repository_url: '',
    website_url: '',
    demo_url: '',
    documentation_url: '',
  }
  formError.value = ''
  showCreateModal.value = true
}

async function handleCreateProduct() {
  if (!productForm.value.name_ar || !productForm.value.name_en || !productForm.value.slug) {
    formError.value = locale.value === 'ar' ? 'يرجى ملء الحقول الإلزامية (الاسم والرمز التعريفي)' : 'Please fill required fields (Name & Slug)'
    return
  }
  submitting.value = true
  formError.value = ''
  try {
    const payload: any = { ...productForm.value }
    if (!payload.owner_id) delete payload.owner_id
    if (!payload.repository_url) delete payload.repository_url
    if (!payload.website_url) delete payload.website_url
    if (!payload.demo_url) delete payload.demo_url
    if (!payload.documentation_url) delete payload.documentation_url

    await api.post('/products', payload)
    showCreateModal.value = false
    await fetchProducts()
  } catch (err: any) {
    formError.value = err?.data?.message || 'Failed to create product'
  } finally {
    submitting.value = false
  }
}

async function viewLinkedWork(product: any) {
  selectedProduct.value = product
  showWorkModal.value = true
  loadingWork.value = true
  try {
    const res = await api.get(`/products/${product.id}/work`)
    productWork.value = {
      projects: res.projects || [],
      tasks: res.tasks || []
    }
  } catch (err) {
    console.error('Failed to load product work', err)
  } finally {
    loadingWork.value = false
  }
}

function navigateToTasksForProduct(productId: number) {
  router.push({ path: '/tasks', query: { product_id: productId.toString() } })
}

const statusOptions = [
  { value: '', label_ar: 'كل الحالات', label_en: 'All Statuses' },
  { value: 'active', label_ar: 'نشط في السوق', label_en: 'Active' },
  { value: 'in_development', label_ar: 'قيد التطوير', label_en: 'In Development' },
  { value: 'beta', label_ar: 'نسخة تجريبية (بيتا)', label_en: 'Beta' },
  { value: 'ideation', label_ar: 'فكرة وتخطيط', label_en: 'Ideation' },
  { value: 'sunset', label_ar: 'متقاعد (Sunset)', label_en: 'Sunset' },
]

// --- Presentation helpers -------------------------------------------------

type BadgeColor = 'slate' | 'blue' | 'teal' | 'amber' | 'rose' | 'emerald' | 'purple'

const lifecycleMeta: Record<string, { ar: string; en: string; color: BadgeColor }> = {
  active: { ar: 'نشط في السوق', en: 'Active', color: 'emerald' },
  in_development: { ar: 'قيد التطوير', en: 'In Development', color: 'blue' },
  active_development: { ar: 'قيد التطوير', en: 'In Development', color: 'blue' },
  beta: { ar: 'نسخة تجريبية', en: 'Beta', color: 'amber' },
  ideation: { ar: 'فكرة وتخطيط', en: 'Ideation', color: 'purple' },
  sunset: { ar: 'متقاعد', en: 'Sunset', color: 'slate' },
}

/** Human label for a lifecycle value; unknown values fall back to a readable form of the raw value. */
function lifecycleLabel(status: string): string {
  const meta = lifecycleMeta[status]
  if (meta) return locale.value === 'ar' ? meta.ar : meta.en
  return (status || '—').replace(/_/g, ' ')
}

function lifecycleColor(status: string): BadgeColor {
  return lifecycleMeta[status]?.color ?? 'slate'
}

function secondaryLinks(product: any): { key: string; href: string; label: string; icon: Component }[] {
  return [
    { key: 'website', href: product.website_url, label: t('products.website_url'), icon: Globe },
    { key: 'repo', href: product.repository_url, label: t('products.repo_url'), icon: Code2 },
    { key: 'docs', href: product.documentation_url, label: t('products.docs_url'), icon: BookOpen },
  ].filter(l => !!l.href)
}

const userSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون مالك' : 'No Owner' },
  ...usersList.value.map(u => ({ value: u.id.toString(), label: u.name }))
])

onMounted(async () => {
  await Promise.all([fetchProducts(), fetchUsers()])
})
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="hidden sm:flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500/15 to-brand-teal/10 ring-1 ring-inset ring-primary-500/20 text-primary-600 dark:text-primary-400">
          <Boxes class="w-6 h-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
            {{ t('products.title') }}
            <span
              v-if="!loading"
              class="inline-flex items-center h-6 px-2 rounded-full text-xs font-semibold tabular-nums bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]"
            >
              {{ products.length }}
            </span>
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-2xl leading-relaxed">
            {{ t('products.subtitle') }}
          </p>
        </div>
      </div>

      <UiButton
        v-if="!auth.isGuest.value"
        variant="primary"
        @click="openCreateModal"
      >
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ t('products.create_product') }}
      </UiButton>
    </div>

    <!-- Filters Bar -->
    <div class="surface flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 p-2.5">
      <div class="relative flex-1">
        <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
        <input
          v-model="searchQuery"
          type="search"
          :placeholder="locale === 'ar' ? 'بحث في المنتجات...' : 'Search products...'"
          :aria-label="locale === 'ar' ? 'بحث في المنتجات' : 'Search products'"
          class="field h-10 ps-10 pe-3.5"
          @input="fetchProducts"
        />
      </div>

      <div class="relative sm:w-56">
        <select
          v-model="selectedStatus"
          class="field h-10 ps-3.5 pe-9 appearance-none cursor-pointer dark:bg-[#0F1628]"
          :aria-label="locale === 'ar' ? 'تصفية حسب الحالة' : 'Filter by status'"
          @change="fetchProducts"
        >
          <option v-for="st in statusOptions" :key="st.value" :value="st.value">
            {{ locale === 'ar' ? st.label_ar : st.label_en }}
          </option>
        </select>
        <ChevronDown class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 end-3 pointer-events-none" aria-hidden="true" />
      </div>
    </div>

    <!-- Loading (skeleton cards) -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" role="status" aria-live="polite">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="n in 3" :key="n" class="surface p-5 space-y-4" aria-hidden="true">
        <div class="flex items-start justify-between">
          <div class="skeleton h-12 w-12 rounded-2xl" />
          <div class="skeleton h-5 w-16 rounded-full" />
        </div>
        <div class="skeleton h-5 w-3/5" />
        <div class="skeleton h-3 w-2/5" />
        <div class="space-y-2">
          <div class="skeleton h-3 w-full" />
          <div class="skeleton h-3 w-4/5" />
        </div>
        <div class="skeleton h-16 w-full rounded-xl" />
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="products.length === 0" class="surface border-dashed py-16 px-8 text-center">
      <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
        <Boxes class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
      </div>
      <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100 mb-1.5">
        {{ locale === 'ar' ? 'لا توجد منتجات' : 'No products found' }}
      </h3>
      <p class="text-sm text-slate-500 dark:text-slate-400 max-w-sm mx-auto mb-5">
        {{ locale === 'ar' ? 'أضف منتجات نوڤيكسا لربطها بالمشاريع والمهام.' : 'Add Novixa products to link them with projects and tasks.' }}
      </p>
      <UiButton v-if="!auth.isGuest.value" variant="primary" @click="openCreateModal">
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ t('products.create_product') }}
      </UiButton>
    </div>

    <!-- Products Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <UiCard
        v-for="product in products"
        :key="product.id"
        class="group relative flex flex-col hover:border-slate-300 dark:hover:border-white/[0.12] hover:shadow-lift dark:hover:bg-[#0F1628]"
        body-class="flex-1 flex flex-col !p-5"
      >
        <!-- Soft brand glow -->
        <span
          class="pointer-events-none absolute -top-16 -end-16 h-40 w-40 rounded-full bg-gradient-to-br from-primary-500/20 to-teal-400/10 blur-3xl opacity-60 group-hover:opacity-100 transition-opacity"
          aria-hidden="true"
        />

        <div class="relative flex-1">
          <!-- Card Top Bar -->
          <div class="flex items-start justify-between gap-3 mb-4">
            <div class="relative w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-500 via-primary-600 to-teal-500 text-white flex items-center justify-center font-bold text-lg shadow-glow">
              {{ (product.name_ar || product.name_en || '?').charAt(0) }}
              <span class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-white/20" aria-hidden="true" />
            </div>
            <UiBadge :color="lifecycleColor(product.lifecycle_status)" dot>
              {{ lifecycleLabel(product.lifecycle_status) }}
            </UiBadge>
          </div>

          <!-- Titles -->
          <h3 class="text-[17px] font-bold leading-snug text-slate-900 dark:text-white">
            {{ locale === 'ar' ? (product.name_ar || product.name_en) : (product.name_en || product.name_ar) }}
          </h3>
          <span class="mt-0.5 inline-block text-[11px] font-mono text-slate-400 dark:text-slate-500" dir="ltr">#{{ product.slug }}</span>

          <p
            v-if="product.tagline_ar || product.tagline_en"
            class="mt-2.5 text-[13px] font-semibold text-primary-600 dark:text-teal-300 leading-snug"
          >
            {{ locale === 'ar' ? (product.tagline_ar || product.tagline_en) : (product.tagline_en || product.tagline_ar) }}
          </p>

          <p class="mt-2 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400 line-clamp-3 min-h-[60px]">
            {{ locale === 'ar' ? (product.description_ar || product.description_en) : (product.description_en || product.description_ar) || '—' }}
          </p>

          <!-- External Links -->
          <div
            v-if="product.demo_url || product.website_url || product.repository_url || product.documentation_url"
            class="flex flex-wrap items-center gap-1.5 mt-4"
          >
            <a
              v-if="product.demo_url"
              :href="product.demo_url"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-lg text-[11px] font-semibold bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/15 hover:bg-teal-100 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20 dark:hover:bg-teal-500/15 transition-colors"
            >
              <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
              {{ t('products.demo_url') }}
              <ExternalLink class="w-3 h-3 opacity-60" aria-hidden="true" />
            </a>
            <a
              v-for="link in secondaryLinks(product)"
              :key="link.key"
              :href="link.href"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200/80 hover:bg-slate-200/70 dark:bg-white/[0.04] dark:text-slate-300 dark:ring-white/[0.06] dark:hover:bg-white/[0.08] transition-colors"
            >
              <component :is="link.icon" class="w-3.5 h-3.5" aria-hidden="true" />
              {{ link.label }}
              <ExternalLink class="w-3 h-3 opacity-60" aria-hidden="true" />
            </a>
          </div>

          <!-- Stats Counters -->
          <div class="grid grid-cols-2 gap-px mt-4 overflow-hidden rounded-xl bg-slate-200/70 dark:bg-white/[0.05] ring-1 ring-slate-200/70 dark:ring-white/[0.05]">
            <div class="flex items-center gap-2.5 p-3 bg-slate-50 dark:bg-[#0D1322]">
              <span class="h-8 w-8 shrink-0 rounded-lg flex items-center justify-center bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
                <FolderKanban class="w-4 h-4" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate">{{ t('products.linked_projects') }}</div>
                <div class="text-base font-bold tabular-nums text-slate-900 dark:text-white">{{ product.projects_count || 0 }}</div>
              </div>
            </div>
            <div class="flex items-center gap-2.5 p-3 bg-slate-50 dark:bg-[#0D1322]">
              <span class="h-8 w-8 shrink-0 rounded-lg flex items-center justify-center bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300">
                <CheckSquare class="w-4 h-4" aria-hidden="true" />
              </span>
              <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 truncate">{{ t('products.linked_tasks') }}</div>
                <div class="text-base font-bold tabular-nums text-slate-900 dark:text-white">{{ product.tasks_count || 0 }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer -->
        <div class="relative pt-4 mt-5 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2">
          <div class="flex items-center gap-2 min-w-0">
            <div class="w-7 h-7 shrink-0 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 dark:from-white/[0.08] dark:to-white/[0.03] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200 dark:ring-white/10 font-bold flex items-center justify-center text-[11px]">
              {{ product.owner?.name?.charAt(0) || '—' }}
            </div>
            <span class="text-xs text-slate-600 dark:text-slate-400 truncate">
              {{ product.owner?.name || t('products.owner') }}
            </span>
          </div>

          <UiButton
            variant="outline"
            size="sm"
            class="shrink-0"
            @click="viewLinkedWork(product)"
          >
            <span>{{ locale === 'ar' ? 'الأعمال والمشاريع' : 'Work & Sprints' }}</span>
            <component :is="isRtl ? ArrowLeft : ArrowRight" class="w-3.5 h-3.5 transition-transform group-hover:ltr:translate-x-0.5 group-hover:rtl:-translate-x-0.5" aria-hidden="true" />
          </UiButton>
        </div>
      </UiCard>
    </div>

    <!-- Create Product Modal -->
    <UiModal
      v-model="showCreateModal"
      :title="t('products.create_product')"
      max-width="2xl"
    >
      <form class="space-y-4" @submit.prevent="handleCreateProduct">
        <div v-if="formError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-xs">
          {{ formError }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2">
            <UiInput
              v-model="productForm.name_ar"
              :label="locale === 'ar' ? 'اسم المنتج (بالعربية)' : 'Product Name (Arabic)'"
              :placeholder="locale === 'ar' ? 'مثال: نوفيكسا عقار' : 'e.g. Novixa Aqar'"
              required
            />
          </div>
          <UiInput
            v-model="productForm.slug"
            :label="locale === 'ar' ? 'الرمز التعريفي (Slug)' : 'Slug'"
            placeholder="novixa-aqar"
            required
          />
        </div>

        <UiInput
          v-model="productForm.name_en"
          :label="locale === 'ar' ? 'اسم المنتج (بالإنجليزية)' : 'Product Name (English)'"
          placeholder="e.g. Novixa Aqar"
          required
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="productForm.tagline_ar"
            :label="locale === 'ar' ? 'الشعار التسويقي (بالعربية)' : 'Tagline (Arabic)'"
            :placeholder="locale === 'ar' ? 'منصة التسويق وإدارة العقارات المتكاملة' : 'Arabic marketing tagline'"
          />
          <UiInput
            v-model="productForm.tagline_en"
            :label="locale === 'ar' ? 'الشعار التسويقي (بالإنجليزية)' : 'Tagline (English)'"
            placeholder="Integrated real estate ERP and marketing"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiSelect
            v-model="productForm.lifecycle_status"
            :label="t('products.lifecycle')"
            :options="[
              { value: 'ideation', label: locale === 'ar' ? 'فكرة وتخطيط' : 'Ideation' },
              { value: 'in_development', label: locale === 'ar' ? 'قيد التطوير' : 'In Development' },
              { value: 'beta', label: locale === 'ar' ? 'إطلاق تجريبي (بيتا)' : 'Beta' },
              { value: 'active', label: locale === 'ar' ? 'نشط في السوق' : 'Active' },
              { value: 'sunset', label: locale === 'ar' ? 'متقاعد' : 'Sunset' }
            ]"
          />
          <UiSelect
            v-model="productForm.owner_id"
            :label="t('products.owner')"
            :options="userSelectOptions"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="productForm.demo_url"
            :label="t('products.demo_url')"
            placeholder="https://demo.aqar.novixa.io"
          />
          <UiInput
            v-model="productForm.website_url"
            :label="t('products.website_url')"
            placeholder="https://aqar.novixa.io"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="productForm.repository_url"
            :label="t('products.repo_url')"
            placeholder="https://github.com/novixa/aqar"
          />
          <UiInput
            v-model="productForm.documentation_url"
            :label="t('products.docs_url')"
            placeholder="https://docs.novixa.io/aqar"
          />
        </div>

        <UiTextarea
          v-model="productForm.description_ar"
          :label="locale === 'ar' ? 'وصف المنتج وقيمته السوقية' : 'Description & Value Prop'"
          :rows="3"
        />

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showCreateModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'حفظ المنتج' : 'Save Product') }}
          </UiButton>
        </div>
      </form>
    </UiModal>

    <!-- Product Linked Work Modal -->
    <UiModal
      v-model="showWorkModal"
      :title="`${locale === 'ar' ? 'المشاريع والمهام المرتبطة بـ' : 'Linked Work for'} ${selectedProduct ? (locale === 'ar' ? selectedProduct.name_ar : selectedProduct.name_en) : ''}`"
      max-width="3xl"
    >
      <div v-if="loadingWork" class="space-y-3" role="status" aria-live="polite">
        <span class="sr-only">{{ t('app.loading') }}</span>
        <div v-for="n in 4" :key="n" class="skeleton h-11 w-full rounded-xl" aria-hidden="true" />
      </div>

      <div v-else class="space-y-7">
        <!-- Linked Projects -->
        <section>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white mb-3 flex items-center gap-2">
            <span class="h-7 w-7 rounded-lg flex items-center justify-center bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-300">
              <FolderKanban class="w-4 h-4" aria-hidden="true" />
            </span>
            {{ t('products.linked_projects') }}
            <span class="text-slate-400 tabular-nums">({{ productWork.projects.length }})</span>
          </h4>
          <div v-if="productWork.projects.length === 0" class="text-xs text-slate-500 dark:text-slate-400 py-6 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/[0.06] text-center">
            {{ locale === 'ar' ? 'لا توجد مشاريع مخصصة لهذا المنتج حالياً.' : 'No active projects linked.' }}
          </div>
          <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05] rounded-xl ring-1 ring-slate-200/80 dark:ring-white/[0.06] overflow-hidden">
            <li
              v-for="proj in productWork.projects"
              :key="proj.id"
              class="flex items-center justify-between gap-3 px-3.5 py-3 text-xs bg-white dark:bg-white/[0.02]"
            >
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="shrink-0 inline-flex items-center h-5 px-1.5 rounded text-[10px] font-mono font-semibold bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300" dir="ltr">{{ proj.code }}</span>
                <span class="font-semibold text-slate-800 dark:text-slate-100 truncate">
                  {{ locale === 'ar' ? (proj.name_ar || proj.name_en) : (proj.name_en || proj.name_ar) }}
                </span>
              </div>
              <div class="flex items-center gap-3 shrink-0">
                <UiBadge :status="proj.status" dot>
                  {{ t(`status.${proj.status}`) }}
                </UiBadge>
                <div class="hidden sm:flex items-center gap-2">
                  <div class="w-16 h-1.5 rounded-full overflow-hidden bg-slate-200/80 dark:bg-white/[0.06]">
                    <div class="h-full rounded-full bg-primary-500" :style="{ width: `${proj.progress_percentage || 0}%` }" />
                  </div>
                  <span class="w-9 text-end font-semibold tabular-nums text-slate-600 dark:text-slate-300" dir="ltr">{{ proj.progress_percentage || 0 }}%</span>
                </div>
              </div>
            </li>
          </ul>
        </section>

        <!-- Linked Tasks -->
        <section>
          <div class="flex items-center justify-between gap-3 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white flex items-center gap-2">
              <span class="h-7 w-7 rounded-lg flex items-center justify-center bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-300">
                <CheckSquare class="w-4 h-4" aria-hidden="true" />
              </span>
              {{ t('products.linked_tasks') }}
              <span class="text-slate-400 tabular-nums">({{ productWork.tasks.length }})</span>
            </h4>
            <UiButton
              v-if="selectedProduct"
              variant="outline"
              size="sm"
              @click="navigateToTasksForProduct(selectedProduct.id)"
            >
              {{ locale === 'ar' ? 'فتح لوحة المهام' : 'Open Tasks Board' }}
              <component :is="isRtl ? ArrowLeft : ArrowRight" class="w-3.5 h-3.5" aria-hidden="true" />
            </UiButton>
          </div>

          <div v-if="productWork.tasks.length === 0" class="text-xs text-slate-500 dark:text-slate-400 py-6 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/[0.06] text-center">
            {{ locale === 'ar' ? 'لا توجد مهام نشطة مرتبطة بهذا المنتج.' : 'No active tasks linked.' }}
          </div>
          <ul v-else class="divide-y divide-slate-100 dark:divide-white/[0.05] rounded-xl ring-1 ring-slate-200/80 dark:ring-white/[0.06] overflow-hidden max-h-72 overflow-y-auto">
            <li
              v-for="task in productWork.tasks"
              :key="task.id"
              class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs bg-white dark:bg-white/[0.02]"
            >
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="shrink-0 font-mono text-[11px] font-semibold text-slate-400 dark:text-slate-500" dir="ltr">{{ task.code }}</span>
                <span class="truncate text-slate-700 dark:text-slate-200">
                  {{ locale === 'ar' ? (task.title_ar || task.title_en) : (task.title_en || task.title_ar) }}
                </span>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <span v-if="task.assignee" class="hidden sm:inline text-slate-500 dark:text-slate-400 text-[11px] truncate max-w-[110px]">
                  {{ task.assignee.name }}
                </span>
                <UiBadge :status="task.status" dot>
                  {{ t(`status.${task.status}`) }}
                </UiBadge>
              </div>
            </li>
          </ul>
        </section>
      </div>
    </UiModal>
  </div>
</template>
