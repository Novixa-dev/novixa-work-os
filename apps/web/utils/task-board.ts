import type { PersonRef, ProjectTask } from '~/types/project'

export type TaskPlacement = Partial<Pick<ProjectTask, 'status' | 'sprint_id' | 'assignee_id'>>

export function byBoardOrder(a: ProjectTask, b: ProjectTask): number {
  return a.kanban_order - b.kanban_order || a.id - b.id
}

/** The task list as it will look once the API has accepted a drop. */
export function applyDrop(tasks: ProjectTask[], id: number, placement: TaskPlacement, orderedIds: number[]): ProjectTask[] {
  const position = new Map(orderedIds.map((taskId, index) => [taskId, index]))
  return tasks.map((task) => {
    const kanban_order = position.get(task.id) ?? task.kanban_order
    return task.id === id ? { ...task, ...placement, kanban_order } : { ...task, kanban_order }
  })
}

/** People whose "@name" appears in a comment. Longer names win, so "@Ali Omar" does not also mention "Ali". */
export function mentionedIds(text: string, people: PersonRef[]): number[] {
  let rest = text
  const ids: number[] = []
  for (const person of [...people].sort((a, b) => b.name.length - a.name.length)) {
    if (!rest.includes(`@${person.name}`)) continue
    ids.push(person.id)
    rest = rest.replaceAll(`@${person.name}`, '')
  }
  return ids
}

/** The unfinished "@…" at the end of the text, or null when no name is being typed. */
export function mentionQuery(textBeforeCursor: string): string | null {
  return /(?:^|\s)@([^\s@]*)$/.exec(textBeforeCursor)?.[1] ?? null
}
