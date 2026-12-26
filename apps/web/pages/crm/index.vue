<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  Users,
  TrendingUp,
  Plus,
  Search,
  Building2,
  Phone,
  Mail,
  MapPin,
  Calendar,
  DollarSign,
  Rocket,
  CheckCircle2,
  MessageSquare,
  ArrowRight,
  ArrowLeft,
  ChevronRight,
  ChevronLeft,
  Briefcase,
  UserRound,
  Video,
  MessageCircle,
  Navigation,
  Trophy,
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

const activeTab = ref<'pipeline' | 'clients'>('pipeline')
const loading = ref(true)

// Data lists
const clients = ref<any[]>([])
const opportunities = ref<any[]>([])
const usersList = ref<any[]>([])
const productsList = ref<any[]>([])
const searchQuery = ref('')

// Modals
const showClientModal = ref(false)
const showOppModal = ref(false)
const showInteractionModal = ref(false)
const showConvertModal = ref(false)
const selectedClient = ref<any>(null)
const selectedOpp = ref<any>(null)
const clientInteractions = ref<any[]>([])
const loadingInteractions = ref(false)

const submitting = ref(false)
const formError = ref('')

// Forms
const clientForm = ref({
  name_ar: '',
  name_en: '',
  industry: '',
  city: '',
  website: '',
  account_manager_id: '',
  contact_name: '',
  contact_email: '',
  contact_phone: '',
  contact_title: '',
})

const oppForm = ref({
  client_id: '',
  product_id: '',
  title_ar: '',
  title_en: '',
  stage: 'lead',
  estimated_value: '',
  currency: 'USD',
  owner_id: '',
  expected_close_date: '',
  next_follow_up_date: '',
  notes: '',
})

const interactionForm = ref({
  channel: 'meeting',
  interaction_date: new Date().toISOString().split('T')[0],
  notes: '',
  next_follow_up_date: '',
})

const convertForm = ref({
  code: '',
  name_ar: '',
  due_date: '',
})

const pipelineStages = [
  { id: 'lead', label_ar: 'عميل محتمل (Lead)', label_en: 'Lead', color: 'border-slate-300 dark:border-slate-700' },
  { id: 'qualified', label_ar: 'مؤهل (Qualified)', label_en: 'Qualified', color: 'border-blue-400' },
  { id: 'proposal', label_ar: 'تقديم العرض (Proposal)', label_en: 'Proposal', color: 'border-amber-400' },
  { id: 'negotiation', label_ar: 'تفاوض (Negotiation)', label_en: 'Negotiation', color: 'border-purple-400' },
  { id: 'won', label_ar: 'صفقة رابحة (Won 🎉)', label_en: 'Won 🎉', color: 'border-emerald-500 bg-emerald-50/20 dark:bg-emerald-950/10' },
  { id: 'lost', label_ar: 'خسارة (Lost)', label_en: 'Lost', color: 'border-rose-400' },
]

async function fetchData() {
  loading.value = true
  try {
    const [cRes, oRes, uRes, pRes] = await Promise.all([
      api.get('/clients?per_page=100'),
      api.get('/opportunities'),
      api.get('/users?per_page=100'),
      api.get('/products'),
    ])
    clients.value = (Array.isArray(cRes.data) ? cRes.data : [])
    opportunities.value = (Array.isArray(oRes.data) ? oRes.data : [])
    usersList.value = (Array.isArray(uRes.data) ? uRes.data : [])
    productsList.value = (Array.isArray(pRes.data) ? pRes.data : [])
  } catch (err) {
    console.error('Failed to load CRM data', err)
  } finally {
    loading.value = false
  }
}

function openCreateClient() {
  clientForm.value = {
    name_ar: '',
    name_en: '',
    industry: '',
    city: 'المكلا / حضرموت',
    website: '',
    account_manager_id: auth.user.value?.id?.toString() || '',
    contact_name: '',
    contact_email: '',
    contact_phone: '',
    contact_title: '',
  }
  formError.value = ''
  showClientModal.value = true
}

async function handleCreateClient() {
  if (!clientForm.value.name_ar && !clientForm.value.name_en) {
    formError.value = locale.value === 'ar' ? 'يرجى كتابة اسم العميل / المؤسسة' : 'Client name is required'
    return
  }
  submitting.value = true
  formError.value = ''
  try {
    const payload: any = {
      name_ar: clientForm.value.name_ar,
      name_en: clientForm.value.name_en || clientForm.value.name_ar,
      industry: clientForm.value.industry,
      city: clientForm.value.city,
      website: clientForm.value.website,
      account_manager_id: clientForm.value.account_manager_id || null,
    }
    if (clientForm.value.contact_name) {
      payload.primary_contact = {
        name: clientForm.value.contact_name,
        email: clientForm.value.contact_email,
        phone: clientForm.value.contact_phone,
        job_title: clientForm.value.contact_title,
      }
    }
    await api.post('/clients', payload)
    showClientModal.value = false
    await fetchData()
  } catch (err: any) {
    formError.value = err?.data?.message || 'Failed to save client'
  } finally {
    submitting.value = false
  }
}

function openCreateOpp(presetClientId?: number) {
  oppForm.value = {
    client_id: presetClientId ? presetClientId.toString() : (clients.value[0]?.id?.toString() || ''),
    product_id: '',
    title_ar: '',
    title_en: '',
    stage: 'lead',
    estimated_value: '',
    currency: 'USD',
    owner_id: auth.user.value?.id?.toString() || '',
    expected_close_date: '',
    next_follow_up_date: '',
    notes: '',
  }
  formError.value = ''
  showOppModal.value = true
}

async function handleCreateOpp() {
  if (!oppForm.value.title_ar || !oppForm.value.client_id) {
    formError.value = locale.value === 'ar' ? 'عنوان الفرصة والعميل مطلوبان' : 'Title and Client are required'
    return
  }
  submitting.value = true
  formError.value = ''
  try {
    const payload: any = { ...oppForm.value }
    if (!payload.product_id) delete payload.product_id
    if (!payload.owner_id) delete payload.owner_id
    if (!payload.estimated_value) delete payload.estimated_value
    if (!payload.expected_close_date) delete payload.expected_close_date
    if (!payload.next_follow_up_date) delete payload.next_follow_up_date

    await api.post('/opportunities', payload)
    showOppModal.value = false
    await fetchData()
  } catch (err: any) {
    formError.value = err?.data?.message || 'Failed to create opportunity'
  } finally {
    submitting.value = false
  }
}

async function updateOppStage(opp: any, newStage: string) {
  try {
    await api.patch(`/opportunities/${opp.id}/stage`, { stage: newStage })
    opp.stage = newStage
    await fetchData()
  } catch (err) {
    console.error('Failed to change stage', err)
  }
}

function openConvertModal(opp: any) {
  selectedOpp.value = opp
  convertForm.value = {
    code: `PRJ-${Math.floor(100 + Math.random() * 900)}`,
    name_ar: `مشروع تسليم: ${opp.title_ar}`,
    due_date: opp.expected_close_date || '',
  }
  formError.value = ''
  showConvertModal.value = true
}

async function handleConvertWonDeal() {
  submitting.value = true
  formError.value = ''
  try {
    const res = await api.post(`/opportunities/${selectedOpp.value.id}/convert-to-project`, convertForm.value)
    showConvertModal.value = false
    await fetchData()
    if (res.project?.id) {
      router.push({ path: '/projects' })
    }
  } catch (err: any) {
    formError.value = err?.data?.message || 'Failed to convert deal to project'
  } finally {
    submitting.value = false
  }
}

async function openInteractionHistory(client: any) {
  selectedClient.value = client
  showInteractionModal.value = true
  loadingInteractions.value = true
  interactionForm.value = {
    channel: 'meeting',
    interaction_date: new Date().toISOString().split('T')[0],
    notes: '',
    next_follow_up_date: '',
  }
  try {
    const res = await api.get(`/clients/${client.id}/interactions`)
    clientInteractions.value = (Array.isArray(res.data) ? res.data : [])
  } catch (err) {
    console.error('Failed to load interactions', err)
  } finally {
    loadingInteractions.value = false
  }
}

async function handleAddInteraction() {
  if (!interactionForm.value.notes) return
  submitting.value = true
  try {
    await api.post(`/clients/${selectedClient.value.id}/interactions`, interactionForm.value)
    interactionForm.value.notes = ''
    const res = await api.get(`/clients/${selectedClient.value.id}/interactions`)
    clientInteractions.value = (Array.isArray(res.data) ? res.data : [])
    await fetchData()
  } catch (err) {
    console.error('Failed to add interaction', err)
  } finally {
    submitting.value = false
  }
}

// Stage summaries
function getOppsByStage(stageId: string) {
  return opportunities.value.filter(o => o.stage === stageId)
}

function getStageTotal(stageId: string) {
  const opps = getOppsByStage(stageId)
  const sum = opps.reduce((acc, curr) => acc + Number(curr.estimated_value || 0), 0)
  return sum.toLocaleString()
}

const clientSelectOptions = computed(() => [
  ...clients.value.map(c => ({
    value: c.id.toString(),
    label: locale.value === 'ar' ? (c.name_ar || c.name_en) : (c.name_en || c.name_ar)
  }))
])

const productSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون منتج محدد' : 'No Product' },
  ...productsList.value.map(p => ({
    value: p.id.toString(),
    label: locale.value === 'ar' ? (p.name_ar || p.name_en) : (p.name_en || p.name_ar)
  }))
])

const userSelectOptions = computed(() => [
  { value: '', label: locale.value === 'ar' ? 'بدون مسؤول' : 'Unassigned' },
  ...usersList.value.map(u => ({ value: u.id.toString(), label: u.name }))
])

const filteredClients = computed(() => {
  if (!searchQuery.value) return clients.value
  const q = searchQuery.value.toLowerCase()
  return clients.value.filter(c =>
    (c.name_ar && c.name_ar.toLowerCase().includes(q)) ||
    (c.name_en && c.name_en.toLowerCase().includes(q)) ||
    (c.industry && c.industry.toLowerCase().includes(q)) ||
    (c.city && c.city.toLowerCase().includes(q))
  )
})

// --- Presentation helpers -------------------------------------------------

const tabs = computed<{ id: 'pipeline' | 'clients'; label: string; icon: Component; count: number }[]>(() => [
  { id: 'pipeline', label: t('crm.pipeline_tab'), icon: TrendingUp, count: opportunities.value.length },
  { id: 'clients', label: t('crm.clients_tab'), icon: Users, count: clients.value.length },
])

interface StageStyle { column: string; dot: string }

const defaultStageStyle: StageStyle = {
  column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]',
  dot: 'bg-slate-400 ring-slate-400/15',
}

const stageStyles: Record<string, StageStyle> = {
  lead: { column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]', dot: 'bg-slate-400 ring-slate-400/15' },
  qualified: { column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]', dot: 'bg-blue-500 ring-blue-500/15' },
  proposal: { column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]', dot: 'bg-amber-500 ring-amber-500/15' },
  negotiation: { column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]', dot: 'bg-purple-500 ring-purple-500/15' },
  won: { column: 'bg-emerald-50/70 ring-emerald-200/80 dark:bg-emerald-500/[0.04] dark:ring-emerald-400/15', dot: 'bg-emerald-500 ring-emerald-500/15' },
  lost: { column: 'bg-slate-100/70 ring-slate-200/80 dark:bg-white/[0.02] dark:ring-white/[0.05]', dot: 'bg-rose-500 ring-rose-500/15' },
}

function stageMeta(id: string): StageStyle {
  return stageStyles[id] ?? defaultStageStyle
}

function sumValues(stages: string[]): number {
  return opportunities.value
    .filter(o => stages.includes(o.stage))
    .reduce((acc, o) => acc + Number(o.estimated_value || 0), 0)
}

const summaryStats = computed(() => [
  {
    key: 'open',
    label: locale.value === 'ar' ? 'قيمة الفرص المفتوحة' : 'Open pipeline',
    value: '$' + sumValues(['lead', 'qualified', 'proposal', 'negotiation']).toLocaleString(),
    icon: TrendingUp,
    iconClass: 'bg-blue-50 text-blue-600 ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20',
  },
  {
    key: 'won',
    label: locale.value === 'ar' ? 'قيمة الصفقات الرابحة' : 'Won value',
    value: '$' + sumValues(['won']).toLocaleString(),
    icon: Trophy,
    iconClass: 'bg-emerald-50 text-emerald-600 ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
  },
  {
    key: 'deals',
    label: locale.value === 'ar' ? 'عدد الصفقات' : 'Deals',
    value: opportunities.value.length,
    icon: Briefcase,
    iconClass: 'bg-purple-50 text-purple-600 ring-purple-600/15 dark:bg-purple-500/10 dark:text-purple-300 dark:ring-purple-400/20',
  },
  {
    key: 'clients',
    label: locale.value === 'ar' ? 'العملاء' : 'Clients',
    value: clients.value.length,
    icon: Building2,
    iconClass: 'bg-teal-50 text-teal-600 ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20',
  },
])

const channels: Record<string, { ar: string; en: string; icon: Component; iconClass: string }> = {
  meeting: { ar: 'اجتماع', en: 'Meeting', icon: Video, iconClass: 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300' },
  call: { ar: 'مكالمة هاتفية', en: 'Phone call', icon: Phone, iconClass: 'bg-teal-50 text-teal-600 dark:bg-teal-500/15 dark:text-teal-300' },
  whatsapp: { ar: 'واتساب', en: 'WhatsApp', icon: MessageCircle, iconClass: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300' },
  email: { ar: 'بريد إلكتروني', en: 'Email', icon: Mail, iconClass: 'bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-300' },
  site_visit: { ar: 'زيارة ميدانية', en: 'Site visit', icon: Navigation, iconClass: 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300' },
}

function channelMeta(channel: string) {
  const c = channels[channel]
  if (!c) return { label: (channel || '—').replace(/_/g, ' '), icon: MessageSquare, iconClass: 'bg-slate-100 text-slate-600 dark:bg-white/[0.06] dark:text-slate-300' }
  return { label: locale.value === 'ar' ? c.ar : c.en, icon: c.icon, iconClass: c.iconClass }
}

useLiveSync('clients', fetchData, { pollMs: 45_000 })
onMounted(fetchData)
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="hidden sm:flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500/15 to-brand-teal/10 ring-1 ring-inset ring-primary-500/20 text-primary-600 dark:text-primary-400">
          <Briefcase class="w-6 h-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">
            {{ t('crm.title') }}
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-2xl leading-relaxed">
            {{ locale === 'ar' ? 'إدارة العملاء والشركات في حضرموت والخليج، وتتبع خط أنابيب الصفقات والفرص' : 'Manage clients and track the deals and opportunities pipeline.' }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <UiButton
          v-if="!auth.isGuest.value"
          variant="outline"
          @click="openCreateClient"
        >
          <Building2 class="w-4 h-4" aria-hidden="true" />
          {{ t('crm.create_client') }}
        </UiButton>
        <UiButton
          v-if="!auth.isGuest.value"
          variant="primary"
          @click="openCreateOpp()"
        >
          <Plus class="w-4 h-4" aria-hidden="true" />
          {{ t('crm.create_opportunity') }}
        </UiButton>
      </div>
    </div>

    <!-- Summary strip -->
    <div v-if="!loading" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
      <div v-for="s in summaryStats" :key="s.key" class="surface p-4 flex items-center gap-3.5">
        <span class="h-10 w-10 shrink-0 rounded-xl flex items-center justify-center ring-1 ring-inset" :class="s.iconClass">
          <component :is="s.icon" class="w-5 h-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
          <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">{{ s.label }}</div>
          <div class="text-lg font-bold tabular-nums text-slate-900 dark:text-white truncate" dir="ltr" :style="isRtl ? 'text-align: right' : ''">{{ s.value }}</div>
        </div>
      </div>
    </div>

    <!-- Tabs Navigation -->
    <div
      class="inline-flex items-center h-11 p-1 gap-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]"
      role="tablist"
      :aria-label="t('crm.title')"
    >
      <button
        v-for="tab in tabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.id"
        class="h-9 px-4 rounded-lg text-sm font-semibold flex items-center gap-2 transition-all"
        :class="activeTab === tab.id
          ? 'bg-white dark:bg-white/[0.1] text-slate-900 dark:text-white shadow-soft'
          : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
        @click="activeTab = tab.id"
      >
        <component :is="tab.icon" class="w-4 h-4" aria-hidden="true" />
        <span>{{ tab.label }}</span>
        <span
          class="inline-flex items-center justify-center min-w-[22px] h-5 px-1.5 rounded-full text-[11px] font-bold tabular-nums"
          :class="activeTab === tab.id ? 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300' : 'bg-slate-200/70 text-slate-600 dark:bg-white/[0.06] dark:text-slate-400'"
        >
          {{ tab.count }}
        </span>
      </button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex gap-4 overflow-hidden" role="status" aria-live="polite">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div v-for="n in 4" :key="n" class="flex-1 min-w-[260px] rounded-2xl bg-slate-100/70 dark:bg-white/[0.02] p-3 space-y-3" aria-hidden="true">
        <div class="skeleton h-4 w-24" />
        <div class="skeleton h-28 w-full rounded-xl" />
        <div class="skeleton h-28 w-full rounded-xl" />
      </div>
    </div>

    <!-- TAB 1: DEAL PIPELINE KANBAN -->
    <div v-else-if="activeTab === 'pipeline'" class="overflow-x-auto pb-4 -mx-1 px-1">
      <div class="flex gap-4 min-w-[1200px]">
        <section
          v-for="st in pipelineStages"
          :key="st.id"
          class="flex-1 rounded-2xl p-2.5 flex flex-col min-w-[260px] max-w-[340px] ring-1 ring-inset"
          :class="stageMeta(st.id).column"
          :aria-label="locale === 'ar' ? st.label_ar : st.label_en"
        >
          <!-- Stage Header -->
          <div class="px-2 pt-1 pb-3">
            <div class="flex items-center justify-between gap-2">
              <span class="flex items-center gap-2 min-w-0">
                <span class="h-2 w-2 shrink-0 rounded-full ring-4" :class="stageMeta(st.id).dot" />
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">
                  {{ locale === 'ar' ? st.label_ar : st.label_en }}
                </span>
              </span>
              <span class="inline-flex items-center justify-center min-w-[22px] h-5 px-1.5 rounded-full text-[10px] font-bold tabular-nums bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200 dark:ring-white/[0.08]">
                {{ getOppsByStage(st.id).length }}
              </span>
            </div>
            <div class="mt-1.5 ps-4 text-[11px] font-semibold tabular-nums text-slate-500 dark:text-slate-400" dir="ltr" :style="isRtl ? 'text-align: right' : ''">
              ${{ getStageTotal(st.id) }}
            </div>
          </div>

          <!-- Stage Opportunity Cards -->
          <div class="space-y-2.5 flex-1 overflow-y-auto max-h-[calc(100vh-300px)]">
            <div
              v-if="getOppsByStage(st.id).length === 0"
              class="h-24 flex items-center justify-center text-[11px] text-slate-400 dark:text-slate-500 border-2 border-dashed border-slate-200 dark:border-white/[0.06] rounded-xl"
            >
              {{ locale === 'ar' ? 'لا توجد صفقات هنا' : 'No deals' }}
            </div>

            <article
              v-for="opp in getOppsByStage(st.id)"
              :key="opp.id"
              class="p-3.5 rounded-xl bg-white dark:bg-[#0F1628] border border-slate-200/80 dark:border-white/[0.06] shadow-soft dark:shadow-none hover:shadow-card hover:border-slate-300 dark:hover:border-white/[0.12] transition-all"
            >
              <!-- Deal Client -->
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 min-w-0 text-[11px] font-semibold text-primary-600 dark:text-teal-300">
                  <Building2 class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                  <span class="truncate">{{ locale === 'ar' ? (opp.client?.name_ar || opp.client?.name_en) : (opp.client?.name_en || opp.client?.name_ar) }}</span>
                </span>
                <span v-if="opp.product" class="shrink-0 inline-flex items-center h-5 px-1.5 rounded text-[10px] font-mono font-medium bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-300" dir="ltr">
                  {{ opp.product.slug }}
                </span>
              </div>

              <!-- Deal Title -->
              <h4 class="text-[13px] font-bold text-slate-900 dark:text-white leading-snug mb-3">
                {{ locale === 'ar' ? (opp.title_ar || opp.title_en) : (opp.title_en || opp.title_ar) }}
              </h4>

              <!-- Value & Currency -->
              <div class="flex items-baseline justify-between gap-2 mb-3 px-2.5 py-2 rounded-lg bg-emerald-50/60 dark:bg-emerald-500/[0.06] ring-1 ring-inset ring-emerald-600/10 dark:ring-emerald-400/10" dir="ltr">
                <span class="flex items-center gap-1 text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                  <DollarSign class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" aria-hidden="true" />
                  {{ opp.estimated_value ? Number(opp.estimated_value).toLocaleString() : '0' }}
                </span>
                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">{{ opp.currency || 'USD' }}</span>
              </div>

              <!-- Won Delivery Project Conversion -->
              <div v-if="opp.stage === 'won'" class="mb-3">
                <div v-if="opp.won_delivery_project_id" class="px-2.5 py-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/15 dark:ring-emerald-400/20 text-[11px] font-semibold flex items-center gap-1.5">
                  <CheckCircle2 class="w-4 h-4 shrink-0" aria-hidden="true" />
                  <span>{{ locale === 'ar' ? 'تم إنشاء مشروع التسليم بنجاح' : 'Delivery project active' }}</span>
                </div>
                <button
                  v-else-if="!auth.isGuest.value"
                  type="button"
                  class="w-full h-8 inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-soft transition-all"
                  @click="openConvertModal(opp)"
                >
                  <Rocket class="w-3.5 h-3.5" aria-hidden="true" />
                  <span>{{ t('crm.convert_to_project') }}</span>
                </button>
              </div>

              <!-- Footer with owner & stage shifters -->
              <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100 dark:border-white/[0.06]">
                <div class="flex items-center gap-1.5 min-w-0">
                  <div class="w-6 h-6 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-200 font-bold flex items-center justify-center text-[10px]" aria-hidden="true">
                    {{ opp.owner?.name?.charAt(0) || 'U' }}
                  </div>
                  <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    {{ opp.owner?.name }}
                  </span>
                </div>

                <!-- Shift Stage Buttons -->
                <div class="flex items-center gap-0.5 shrink-0">
                  <button
                    v-if="pipelineStages.findIndex(s => s.id === opp.stage) > 0"
                    type="button"
                    class="icon-btn-sm h-7 w-7"
                    :title="locale === 'ar' ? 'المرحلة السابقة' : 'Previous Stage'"
                    :aria-label="locale === 'ar' ? 'المرحلة السابقة' : 'Previous Stage'"
                    @click="updateOppStage(opp, pipelineStages[pipelineStages.findIndex(s => s.id === opp.stage) - 1].id)"
                  >
                    <component :is="isRtl ? ChevronRight : ChevronLeft" class="w-4 h-4" aria-hidden="true" />
                  </button>
                  <button
                    v-if="pipelineStages.findIndex(s => s.id === opp.stage) < pipelineStages.length - 1"
                    type="button"
                    class="icon-btn-sm h-7 w-7"
                    :title="locale === 'ar' ? 'المرحلة التالية' : 'Next Stage'"
                    :aria-label="locale === 'ar' ? 'المرحلة التالية' : 'Next Stage'"
                    @click="updateOppStage(opp, pipelineStages[pipelineStages.findIndex(s => s.id === opp.stage) + 1].id)"
                  >
                    <component :is="isRtl ? ChevronLeft : ChevronRight" class="w-4 h-4" aria-hidden="true" />
                  </button>
                </div>
              </div>
            </article>
          </div>
        </section>
      </div>
    </div>

    <!-- TAB 2: CLIENTS DIRECTORY -->
    <div v-else class="space-y-5">
      <!-- Search -->
      <div class="surface p-2.5">
        <div class="relative">
          <Search class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
          <input
            v-model="searchQuery"
            type="search"
            :placeholder="locale === 'ar' ? 'بحث في العملاء والمؤسسات...' : 'Search clients...'"
            :aria-label="locale === 'ar' ? 'بحث في العملاء' : 'Search clients'"
            class="field h-10 ps-10 pe-3.5"
          />
        </div>
      </div>

      <!-- Empty -->
      <div v-if="filteredClients.length === 0" class="surface border-dashed py-16 px-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
          <Users class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
        </div>
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">
          {{ searchQuery
            ? (locale === 'ar' ? 'لا توجد نتائج مطابقة لبحثك.' : 'No clients match your search.')
            : (locale === 'ar' ? 'لا يوجد عملاء بعد.' : 'No clients yet.') }}
        </p>
      </div>

      <!-- Clients Grid -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <UiCard
          v-for="client in filteredClients"
          :key="client.id"
          class="group flex flex-col hover:border-slate-300 dark:hover:border-white/[0.12] hover:shadow-lift dark:hover:bg-[#0F1628]"
          body-class="flex-1 flex flex-col !p-5"
        >
          <div class="flex-1">
            <div class="flex items-start gap-3 mb-4">
              <div class="w-11 h-11 shrink-0 rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 dark:from-white/[0.08] dark:to-white/[0.03] ring-1 ring-inset ring-slate-200 dark:ring-white/10 text-slate-700 dark:text-slate-200 font-bold flex items-center justify-center text-base" aria-hidden="true">
                {{ (client.name_ar || client.name_en || '?').charAt(0) }}
              </div>
              <div class="min-w-0 flex-1">
                <h3 class="text-[15px] font-bold leading-snug text-slate-900 dark:text-white">
                  {{ locale === 'ar' ? (client.name_ar || client.name_en) : (client.name_en || client.name_ar) }}
                </h3>
                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                  <span v-if="client.industry" class="inline-flex items-center h-5 px-1.5 rounded text-[11px] font-semibold bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-teal-300">
                    {{ client.industry }}
                  </span>
                  <span v-if="client.city" class="inline-flex items-center gap-1 h-5 px-1.5 rounded text-[11px] font-medium bg-slate-100 dark:bg-white/[0.05] text-slate-600 dark:text-slate-400">
                    <MapPin class="w-3 h-3" aria-hidden="true" />
                    {{ client.city }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Contacts info -->
            <dl
              v-if="client.primary_contact?.name || client.primary_contact?.phone || client.primary_contact?.email"
              class="space-y-2 text-xs rounded-xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] p-3"
            >
              <div v-if="client.primary_contact?.name" class="flex items-center gap-2">
                <dt class="sr-only">{{ locale === 'ar' ? 'جهة الاتصال' : 'Contact' }}</dt>
                <UserRound class="w-3.5 h-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                <dd class="min-w-0 truncate">
                  <span class="font-semibold text-slate-800 dark:text-slate-100">{{ client.primary_contact.name }}</span>
                  <span class="text-slate-500 dark:text-slate-400"> · {{ client.primary_contact.job_title || (locale === 'ar' ? 'جهة الاتصال' : 'Contact') }}</span>
                </dd>
              </div>
              <div v-if="client.primary_contact?.phone" class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                <dt class="sr-only">{{ locale === 'ar' ? 'الهاتف' : 'Phone' }}</dt>
                <Phone class="w-3.5 h-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                <dd class="tabular-nums" dir="ltr">{{ client.primary_contact.phone }}</dd>
              </div>
              <div v-if="client.primary_contact?.email" class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                <dt class="sr-only">{{ locale === 'ar' ? 'البريد' : 'Email' }}</dt>
                <Mail class="w-3.5 h-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                <dd class="truncate" dir="ltr">{{ client.primary_contact.email }}</dd>
              </div>
            </dl>
            <p v-else class="text-xs text-slate-400 dark:text-slate-500 italic">
              {{ locale === 'ar' ? 'لا توجد بيانات اتصال.' : 'No contact details.' }}
            </p>
          </div>

          <!-- Footer Actions -->
          <div class="pt-4 mt-5 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2">
            <span class="flex items-center gap-1.5 min-w-0 text-[11px] text-slate-500 dark:text-slate-400">
              <Briefcase class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
              <span class="sr-only">{{ t('crm.account_manager') }}:</span>
              <span class="truncate" :title="t('crm.account_manager')">{{ client.account_manager?.name || '—' }}</span>
            </span>

            <div class="flex items-center gap-1.5 shrink-0">
              <UiButton
                variant="outline"
                size="sm"
                @click="openInteractionHistory(client)"
              >
                <MessageSquare class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ t('crm.interactions') }}</span>
              </UiButton>
              <UiButton
                v-if="!auth.isGuest.value"
                variant="primary"
                size="sm"
                @click="openCreateOpp(client.id)"
              >
                <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ locale === 'ar' ? 'صفقة' : 'Deal' }}</span>
              </UiButton>
            </div>
          </div>
        </UiCard>
      </div>
    </div>

    <!-- Create Client Modal -->
    <UiModal
      v-model="showClientModal"
      :title="t('crm.create_client')"
      max-width="xl"
    >
      <form class="space-y-4" @submit.prevent="handleCreateClient">
        <div v-if="formError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-xs">
          {{ formError }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="clientForm.name_ar"
            :label="locale === 'ar' ? 'اسم المؤسسة / العميل (بالعربية)' : 'Company Name (Arabic)'"
            placeholder="مثال: شركة دار حضرموت للتطوير العقاري"
            required
          />
          <UiInput
            v-model="clientForm.name_en"
            :label="locale === 'ar' ? 'اسم العميل (بالإنجليزية)' : 'Company Name (English)'"
            placeholder="e.g. Dar Hadramout Real Estate"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="clientForm.industry"
            :label="t('crm.industry')"
            placeholder="عقارات، لوجستيات، تجارة..."
          />
          <UiInput
            v-model="clientForm.city"
            :label="t('crm.city')"
            placeholder="المكلا، الرياض، دبي..."
          />
        </div>

        <UiSelect
          v-model="clientForm.account_manager_id"
          :label="t('crm.account_manager')"
          :options="userSelectOptions"
        />

        <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-lg space-y-3 border border-slate-100 dark:border-slate-800">
          <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200">
            {{ locale === 'ar' ? 'بيانات جهة الاتصال الرئيسية' : 'Primary Contact' }}
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiInput
              v-model="clientForm.contact_name"
              :label="locale === 'ar' ? 'اسم الشخص المسؤول' : 'Contact Person'"
              placeholder="مثال: م. عمر الكثيري"
            />
            <UiInput
              v-model="clientForm.contact_title"
              :label="locale === 'ar' ? 'المسمى الوظيفي' : 'Job Title'"
              placeholder="المدير العام"
            />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiInput
              v-model="clientForm.contact_phone"
              :label="locale === 'ar' ? 'رقم الهاتف / واتساب' : 'Phone / WhatsApp'"
              placeholder="+967 770 000 000"
            />
            <UiInput
              v-model="clientForm.contact_email"
              type="email"
              :label="locale === 'ar' ? 'البريد الإلكتروني' : 'Email Address'"
              placeholder="contact@company.com"
            />
          </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showClientModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'حفظ العميل' : 'Save Client') }}
          </UiButton>
        </div>
      </form>
    </UiModal>

    <!-- Create Opportunity Modal -->
    <UiModal
      v-model="showOppModal"
      :title="t('crm.create_opportunity')"
      max-width="xl"
    >
      <form class="space-y-4" @submit.prevent="handleCreateOpp">
        <div v-if="formError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-xs">
          {{ formError }}
        </div>

        <UiSelect
          v-model="oppForm.client_id"
          :label="t('crm.clients_tab')"
          :options="clientSelectOptions"
          required
        />

        <UiInput
          v-model="oppForm.title_ar"
          :label="locale === 'ar' ? 'عنوان الصفقة / الفرصة (بالعربية)' : 'Deal Title (Arabic)'"
          placeholder="مثال: ترقية منصة عقار وتسليم لوحة التحكم"
          required
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiSelect
            v-model="oppForm.product_id"
            :label="t('products.title')"
            :options="productSelectOptions"
          />
          <UiSelect
            v-model="oppForm.stage"
            :label="t('crm.stage')"
            :options="[
              { value: 'lead', label: 'عميل محتمل (Lead)' },
              { value: 'qualified', label: 'مؤهل (Qualified)' },
              { value: 'proposal', label: 'تقديم العرض (Proposal)' },
              { value: 'negotiation', label: 'تفاوض (Negotiation)' },
              { value: 'won', label: 'صفقة رابحة (Won 🎉)' },
              { value: 'lost', label: 'خسارة (Lost)' }
            ]"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="oppForm.estimated_value"
            type="number"
            :label="t('crm.estimated_value')"
            placeholder="15000"
          />
          <UiSelect
            v-model="oppForm.currency"
            label="العملة / Currency"
            :options="[
              { value: 'USD', label: 'USD ($)' },
              { value: 'SAR', label: 'SAR (ريال سعودي)' },
              { value: 'YER', label: 'YER (ريال يمني)' }
            ]"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiSelect
            v-model="oppForm.owner_id"
            :label="t('crm.account_manager')"
            :options="userSelectOptions"
          />
          <UiInput
            v-model="oppForm.expected_close_date"
            type="date"
            :label="locale === 'ar' ? 'تاريخ الإغلاق المتوقع' : 'Expected Close Date'"
          />
        </div>

        <UiTextarea
          v-model="oppForm.notes"
          :label="locale === 'ar' ? 'ملاحظات وتفاصيل الصفقة' : 'Deal Notes'"
          :rows="3"
        />

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showOppModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'إنشاء الصفقة' : 'Create Deal') }}
          </UiButton>
        </div>
      </form>
    </UiModal>

    <!-- Convert Won Deal to Delivery Project Modal -->
    <UiModal
      v-model="showConvertModal"
      :title="t('crm.won_dialog_title')"
      max-width="md"
    >
      <form class="space-y-4" @submit.prevent="handleConvertWonDeal">
        <div class="p-3 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg text-emerald-800 dark:text-emerald-200 text-xs">
          {{ t('crm.won_dialog_desc') }}
        </div>

        <UiInput
          v-model="convertForm.code"
          :label="t('projects.code')"
          placeholder="PRJ-102"
          required
        />

        <UiInput
          v-model="convertForm.name_ar"
          :label="t('projects.name')"
          required
        />

        <UiInput
          v-model="convertForm.due_date"
          type="date"
          :label="t('projects.due_date')"
        />

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="outline" @click="showConvertModal = false">
            {{ locale === 'ar' ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting" class="bg-emerald-600 hover:bg-emerald-700">
            {{ submitting ? t('app.loading') : (locale === 'ar' ? 'بدء مشروع التسليم الآن 🚀' : 'Start Delivery Project 🚀') }}
          </UiButton>
        </div>
      </form>
    </UiModal>

    <!-- Client Interactions Drawer / Modal -->
    <UiModal
      v-model="showInteractionModal"
      :title="`${t('crm.interactions')} — ${selectedClient ? (locale === 'ar' ? selectedClient.name_ar : selectedClient.name_en) : ''}`"
      max-width="2xl"
    >
      <div class="space-y-7">
        <!-- Log new interaction form -->
        <form class="rounded-2xl bg-slate-50 dark:bg-white/[0.025] ring-1 ring-inset ring-slate-200/70 dark:ring-white/[0.05] p-4 space-y-3.5" @submit.prevent="handleAddInteraction">
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100 flex items-center gap-2">
            <span class="h-6 w-6 rounded-md flex items-center justify-center bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300">
              <Plus class="w-3.5 h-3.5" aria-hidden="true" />
            </span>
            {{ t('crm.add_interaction') }}
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiSelect
              v-model="interactionForm.channel"
              :label="t('crm.channel')"
              :options="[
                { value: 'meeting', label: 'اجتماع حضوري / زووم' },
                { value: 'call', label: 'مكالمة هاتفية' },
                { value: 'whatsapp', label: 'مراسلة واتساب' },
                { value: 'email', label: 'بريد إلكتروني' },
                { value: 'site_visit', label: 'زيارة موقع ميدانية' }
              ]"
            />
            <UiInput
              v-model="interactionForm.interaction_date"
              type="date"
              :label="locale === 'ar' ? 'تاريخ التفاعل' : 'Date'"
            />
          </div>
          <UiTextarea
            v-model="interactionForm.notes"
            :label="locale === 'ar' ? 'ملخص ما تم الاتفاق عليه ومخرجات التواصل' : 'Meeting Notes & Agreement'"
            :rows="2"
            required
          />
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <UiInput
              v-model="interactionForm.next_follow_up_date"
              type="date"
              :label="t('crm.next_follow_up')"
              class="sm:w-52"
            />
            <UiButton type="submit" variant="primary" :loading="submitting">
              {{ locale === 'ar' ? 'تسجيل الملاحظة' : 'Log Note' }}
            </UiButton>
          </div>
        </form>

        <!-- Timeline of past interactions -->
        <section>
          <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100 mb-4">
            {{ locale === 'ar' ? 'سجل التواصل والمتابعات السابقة' : 'Past Interactions Log' }}
          </h4>
          <div v-if="loadingInteractions" class="space-y-3" role="status" aria-live="polite">
            <span class="sr-only">{{ t('app.loading') }}</span>
            <div v-for="n in 3" :key="n" class="skeleton h-16 w-full rounded-xl" aria-hidden="true" />
          </div>
          <div v-else-if="clientInteractions.length === 0" class="py-8 text-center text-xs text-slate-500 dark:text-slate-400 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/[0.06]">
            {{ locale === 'ar' ? 'لا توجد تسجيلات تواصل سابقة لهذا العميل.' : 'No interactions recorded yet.' }}
          </div>
          <ol v-else class="max-h-80 overflow-y-auto pe-1">
            <li
              v-for="(item, idx) in clientInteractions"
              :key="item.id"
              class="relative flex gap-3 pb-4 last:pb-0"
            >
              <span
                v-if="idx < clientInteractions.length - 1"
                class="absolute top-9 bottom-0 start-[15px] w-px bg-slate-200 dark:bg-white/[0.07]"
                aria-hidden="true"
              />
              <span class="relative h-8 w-8 shrink-0 rounded-full flex items-center justify-center ring-4 ring-white dark:ring-[#0D1322]" :class="channelMeta(item.channel).iconClass">
                <component :is="channelMeta(item.channel).icon" class="w-4 h-4" aria-hidden="true" />
              </span>
              <div class="flex-1 min-w-0 rounded-xl bg-white dark:bg-white/[0.025] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.05] px-3.5 py-2.5 text-xs">
                <div class="flex items-center justify-between gap-2 mb-1">
                  <span class="font-bold text-slate-800 dark:text-slate-100">{{ channelMeta(item.channel).label }}</span>
                  <span class="text-[11px] text-slate-400 dark:text-slate-500 tabular-nums" dir="ltr">{{ item.interaction_date }}</span>
                </div>
                <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">{{ item.notes }}</p>
                <div v-if="item.next_follow_up_date" class="mt-2 inline-flex items-center gap-1.5 h-6 px-2 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/15 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                  <Calendar class="w-3 h-3" aria-hidden="true" />
                  <span>{{ t('crm.next_follow_up') }}:</span>
                  <span class="tabular-nums" dir="ltr">{{ item.next_follow_up_date }}</span>
                </div>
              </div>
            </li>
          </ol>
        </section>
      </div>
    </UiModal>
  </div>
</template>
