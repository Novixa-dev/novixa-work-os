import type { ProjectTask } from '~/types/project'

/** Mirrors TaskPolicy::update; the API stays the authority. */
export function useTaskAccess() {
  const auth = useAuth()
  return function canEditTask(task: ProjectTask): boolean {
    const me = auth.user.value
    if (!me || auth.isGuest.value) return false
    return auth.isManager.value || task.assignee_id === me.id || task.reporter_id === me.id
  }
}
