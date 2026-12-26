<script setup lang="ts">
import type { Component } from 'vue'
import { ArrowLeft, ArrowRight, CheckSquare, FileCheck, Flag, FolderKanban, Key, LayoutDashboard, Link as LinkIcon, Repeat, Users, Wallet } from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const { t, isRtl } = useI18n()

const auth = useAuth()
const hub = provideProjectHub(String(route.params.id))
const { project, tasks, users, loading, failed } = hub

const editOpen = ref(false)
const taskFilter = ref('all')

const tabs = computed<{ id: string; label: string; icon: Component; count?: number }[]>(() => [
  { id: 'overview', label: t('projects.tab_overview'), icon: LayoutDashboard },
  { id: 'tasks', label: t('projects.tab_tasks'), icon: CheckSquare, count: tasks.value.length },
  { id: 'sprints', label: t('projects.tab_sprints'), icon: Repeat, count: project.value?.sprints?.length ?? 0 },
  { id: 'milestones', label: t('projects.tab_milestones'), icon: Flag, count: project.value?.milestones?.length ?? 0 },
  ...(auth.isGuest.value ? [] : [
    { id: 'team', label: t('work.effort.tab'), icon: Users },
    { id: 'finance', label: t('finance.tab'), icon: Wallet },
  ]),
  { id: 'links', label: t('projects.tab_links'), icon: LinkIcon, count: project.value?.links?.length ?? 0 },
  { id: 'notes', label: t('projects.tab_notes'), icon: Key, count: project.value?.notes?.length ?? 0 },
  { id: 'reports', label: t('projects.tab_reports'), icon: FileCheck, count: project.value?.reports?.length ?? 0 },
])

// The tab lives in the URL so a section can be linked to and survives a refresh.
const activeTab = computed(() => {
  const wanted = String(route.query.tab ?? '')
  return tabs.value.some((tab) => tab.id === wanted) ? wanted : 'overview'
})

function openTab(tab: string, filter = 'all') {
  taskFilter.value = filter
  router.replace({ query: { ...route.query, tab } })
}

/** Arrow keys, Home and End move between tabs, following the reading direction. */
async function onTabKey(event: KeyboardEvent, index: number) {
  const forward = isRtl.value ? 'ArrowLeft' : 'ArrowRight'
  const back = isRtl.value ? 'ArrowRight' : 'ArrowLeft'
  const last = tabs.value.length - 1
  const target = { [forward]: index === last ? 0 : index + 1, [back]: index === 0 ? last : index - 1, Home: 0, End: last }[event.key]
  if (target === undefined) return
  event.preventDefault()
  const id = tabs.value[target].id
  openTab(id)
  await nextTick()
  document.getElementById(`tab-${id}`)?.focus()
}

useLiveSync(['projects', 'tasks', 'finance'], () => { void hub.refresh() }, { pollMs: 30_000 })
onMounted(hub.load)
</script>

<template>
  <div class="space-y-5">
    <nav class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400" :aria-label="t('projects.breadcrumb')">
      <NuxtLink to="/projects" class="inline-flex items-center gap-1.5 font-medium hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
        <component :is="isRtl ? ArrowRight : ArrowLeft" class="w-4 h-4" aria-hidden="true" />{{ t('projects.title') }}
      </NuxtLink>
      <template v-if="project">
        <span aria-hidden="true">/</span>
        <bdi class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ project.code }}</bdi>
      </template>
    </nav>

    <div v-if="loading" class="space-y-5" role="status" aria-live="polite">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div class="surface p-6 space-y-4" aria-hidden="true">
        <div class="skeleton h-6 w-40" />
        <div class="skeleton h-8 w-2/3" />
        <div class="skeleton h-4 w-full" />
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-hidden="true"><div v-for="n in 3" :key="n" class="skeleton h-24 rounded-2xl" /></div>
    </div>

    <ProjectEmpty v-else-if="failed || !project" :icon="FolderKanban" :title="t('projects.load_failed')" :hint="t('projects.load_failed_hint')">
      <UiButton variant="outline" @click="hub.load">{{ t('app.retry') }}</UiButton>
    </ProjectEmpty>

    <template v-else>
      <ProjectHero @edit="editOpen = true" />

      <div class="flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-white/[0.08]" role="tablist" :aria-label="t('projects.hub')">
        <button
          v-for="(tab, index) in tabs"
          :id="`tab-${tab.id}`"
          :key="tab.id"
          type="button"
          role="tab"
          :aria-selected="activeTab === tab.id"
          aria-controls="project-panel"
          :tabindex="activeTab === tab.id ? 0 : -1"
          class="shrink-0 inline-flex items-center gap-2 px-3 py-3 -mb-px border-b-2 text-sm font-medium whitespace-nowrap transition-colors focus:outline-none focus-visible:bg-primary-50 dark:focus-visible:bg-white/[0.05]"
          :class="activeTab === tab.id ? 'border-primary-600 text-primary-600 dark:text-primary-400 dark:border-primary-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
          @click="openTab(tab.id)"
          @keydown="onTabKey($event, index)"
        >
          <component :is="tab.icon" class="w-4 h-4" aria-hidden="true" />{{ tab.label }}
          <span v-if="tab.count" class="px-1.5 rounded-full text-xs tabular-nums bg-slate-100 dark:bg-white/[0.06] text-slate-600 dark:text-slate-300">{{ tab.count }}</span>
        </button>
      </div>

      <div id="project-panel" role="tabpanel" :aria-labelledby="`tab-${activeTab}`">
        <ProjectOverview v-if="activeTab === 'overview'" @open="openTab" />
        <ProjectTasks v-else-if="activeTab === 'tasks'" v-model:filter="taskFilter" />
        <ProjectSprints v-else-if="activeTab === 'sprints'" />
        <ProjectMilestones v-else-if="activeTab === 'milestones'" />
        <TeamEffort v-else-if="activeTab === 'team'" :url="`/projects/${hub.projectId}/effort`" :title="t('work.effort.title')" />
        <ProjectFinance v-else-if="activeTab === 'finance'" />
        <ProjectNotes v-else-if="activeTab === 'notes'" />
        <ProjectReports v-else-if="activeTab === 'reports'" />
        <ProjectLinks v-else />
      </div>

      <ProjectForm v-model="editOpen" :project="project" :users="users" @saved="hub.run(async () => {})" />
    </template>
  </div>
</template>
