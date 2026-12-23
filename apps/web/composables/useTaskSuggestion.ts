import type { TaskSuggestion } from '~/types/project'

export interface SuggestionInput {
  title: string
  description?: string | null
  project_id?: number | null
  sprint_id?: number | null
  assignee_id?: number | null
}

/** Asks the API to size a task. Only the answer to the latest question is kept. */
export function useTaskSuggestion() {
  const api = useApi()
  const suggestion = ref<TaskSuggestion | null>(null)
  const loading = ref(false)
  let latest = 0

  async function suggest(input: SuggestionInput) {
    const request = ++latest
    loading.value = true
    try {
      const res = await api.post<{ suggestion: TaskSuggestion }>('/tasks/suggest', input, { silent: true })
      if (request === latest) suggestion.value = res.suggestion
    } catch {
      if (request === latest) suggestion.value = null // the task can be saved without it
    } finally {
      if (request === latest) loading.value = false
    }
  }

  function clear() {
    latest++
    suggestion.value = null
    loading.value = false
  }

  return { suggestion, loading, suggest, clear }
}
