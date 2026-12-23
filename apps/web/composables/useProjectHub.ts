import type { InjectionKey, Ref } from 'vue'
import type { PersonRef, Project, ProjectTask } from '~/types/project'
import { applyDrop, type TaskPlacement } from '~/utils/task-board'

const PAGE_SIZE = 100

/** Loads one project with its tasks and gives the hub's tabs one way to change it. */
function createProjectHub(projectId: string) {
  const api = useApi()
  const auth = useAuth()
  const { isRtl } = useI18n()

  const project = ref<Project | null>(null)
  const tasks = ref<ProjectTask[]>([])
  const users = ref<PersonRef[]>([])
  const loading = ref(true)
  const failed = ref(false)

  async function loadProject() {
    project.value = (await api.get<{ project: Project }>(`/projects/${projectId}`)).project
  }

  async function loadTasks() {
    const all: ProjectTask[] = []
    for (let page = 1, last = 1; page <= last; page++) {
      const res = await api.get<{ data: ProjectTask[]; meta: { last_page: number } }>('/tasks', {
        params: { project_id: projectId, per_page: PAGE_SIZE, page },
      })
      all.push(...res.data)
      last = res.meta.last_page
    }
    tasks.value = all
  }

  async function load() {
    loading.value = true
    failed.value = false
    try {
      await Promise.all([loadProject(), loadTasks()])
    } catch {
      failed.value = true // useApi already showed the reason
    } finally {
      loading.value = false
    }
    if (auth.isGuest.value || users.value.length) return
    try {
      users.value = (await api.get<{ data: PersonRef[] }>('/users', { silent: true })).data
    } catch {
      users.value = project.value?.members ?? []
    }
  }

  /**
   * Run a change, then refresh the hub. Returns whether it succeeded; useApi toasts the
   * message and `errors`, when given, receives the per-field validation messages.
   */
  async function run(change: () => Promise<unknown>, errors?: Ref<Record<string, string>>): Promise<boolean> {
    if (errors) errors.value = {}
    try {
      await change()
    } catch (err) {
      if (errors) errors.value = fieldErrors(err, isRtl.value)
      return false
    }
    // The change is saved: a failed refresh must not be reported as a failed change.
    await refresh()
    return true
  }

  const refresh = () => Promise.allSettled([loadProject(), loadTasks()])

  /** Moves a card at once and puts it back when the API refuses. */
  async function moveTask(task: ProjectTask, placement: TaskPlacement, orderedIds: number[]) {
    const before = tasks.value
    tasks.value = applyDrop(before, task.id, placement, orderedIds)
    try {
      await api.patch(`/tasks/${task.id}/move`, { ...placement, ordered_ids: orderedIds })
      await refresh()
    } catch {
      tasks.value = before
    }
  }

  const canUpdate = computed(() => project.value?.can?.update ?? false)
  const canContribute = computed(() => project.value?.can?.contribute ?? false)

  const canEditTask = useTaskAccess()

  /** Cards, links and reports: their author or any manager. */
  function canManageEntry(entry: { user_id: number }): boolean {
    return !auth.isGuest.value && (auth.isManager.value || entry.user_id === auth.user.value?.id)
  }

  return { projectId, api, project, tasks, users, loading, failed, load, run, refresh, moveTask, canUpdate, canContribute, canEditTask, canManageEntry }
}

export type ProjectHub = ReturnType<typeof createProjectHub>

const hubKey: InjectionKey<ProjectHub> = Symbol('project-hub')

export function provideProjectHub(projectId: string): ProjectHub {
  const hub = createProjectHub(projectId)
  provide(hubKey, hub)
  return hub
}

export function useProjectHub(): ProjectHub {
  const hub = inject(hubKey)
  if (!hub) throw new Error('useProjectHub() must be used inside the project page')
  return hub
}
