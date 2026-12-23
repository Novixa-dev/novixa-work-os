import type { Project, ProjectMilestone, ProjectSprint, ProjectTask, TaskStatus } from '~/types/project'

const DAY_MS = 86_400_000

/** Calendar date (YYYY-MM-DD) in the viewer's timezone. */
export function localDate(now: Date = new Date()): string {
  const month = String(now.getMonth() + 1).padStart(2, '0')
  return `${now.getFullYear()}-${month}-${String(now.getDate()).padStart(2, '0')}`
}

/** Whole days from `today` to `date`; negative when the date has passed. */
export function daysUntil(date: string, today: string): number {
  return Math.round((Date.parse(date) - Date.parse(today)) / DAY_MS)
}

export function isOpenTask(task: Pick<ProjectTask, 'status'>): boolean {
  return task.status !== 'done' && task.status !== 'cancelled'
}

export interface TaskSummary {
  /** Planned work: every task except cancelled ones. */
  total: number
  done: number
  open: number
  overdue: number
  unassigned: number
  /** Share of finished weight, ignoring cancelled tasks (same rule as the API). */
  percent: number
  points: number
  donePoints: number
  remainingHours: number
  byStatus: Record<TaskStatus, number>
}

export function summarizeTasks(tasks: ProjectTask[]): TaskSummary {
  const byStatus: Record<TaskStatus, number> = { backlog: 0, todo: 0, in_progress: 0, in_review: 0, done: 0, cancelled: 0 }
  for (const task of tasks) byStatus[task.status]++

  const open = tasks.filter(isOpenTask)
  const counted = tasks.length - byStatus.cancelled
  const weight = (list: ProjectTask[]) => list.reduce((sum, t) => sum + (t.points ?? 1), 0)
  const points = weight(tasks.filter((t) => t.status !== 'cancelled'))
  const donePoints = weight(tasks.filter((t) => t.status === 'done'))

  return {
    total: counted,
    done: byStatus.done,
    open: open.length,
    overdue: open.filter((t) => t.is_overdue).length,
    unassigned: open.filter((t) => t.assignee_id === null).length,
    percent: weightedPercent(donePoints, points),
    points,
    donePoints,
    remainingHours: open.reduce((sum, t) => sum + (t.estimated_hours ?? 0), 0),
    byStatus,
  }
}

/** Rounding must not announce 100% while something is still open. */
function weightedPercent(done: number, total: number): number {
  if (total === 0) return 0
  return done === total ? 100 : Math.min(99, Math.round((done / total) * 100))
}

export interface Workload {
  id: number
  name: string
  open: number
  overdue: number
}

/** Open tasks per assignee, busiest first. */
export function workloadByAssignee(tasks: ProjectTask[]): Workload[] {
  const people = new Map<number, Workload>()
  for (const task of tasks) {
    if (!task.assignee || !isOpenTask(task)) continue
    const entry = people.get(task.assignee.id) ?? { id: task.assignee.id, name: task.assignee.name, open: 0, overdue: 0 }
    entry.open++
    if (task.is_overdue) entry.overdue++
    people.set(entry.id, entry)
  }
  return [...people.values()].sort((a, b) => b.open - a.open || a.name.localeCompare(b.name))
}

export function activeSprint(sprints: ProjectSprint[] = []): ProjectSprint | null {
  return sprints.find((s) => s.status === 'active') ?? null
}

/** The unfinished milestone with the earliest date; undated ones come last. */
export function nextMilestone(milestones: ProjectMilestone[] = []): ProjectMilestone | null {
  const pending = milestones.filter((m) => m.status !== 'completed')
  return pending.sort((a, b) => (a.due_date ?? '9999').localeCompare(b.due_date ?? '9999'))[0] ?? null
}

export type ProjectHealth = 'on_track' | 'at_risk' | 'late'

/** Null when the project is not running (paused, finished or archived). */
export function projectHealth(project: Project, tasks: ProjectTask[], today: string): ProjectHealth | null {
  if (project.status !== 'active' && project.status !== 'planning') return null
  if (project.due_date && project.due_date < today) return 'late'

  const milestoneLate = (project.milestones ?? []).some((m) => m.status !== 'completed' && m.due_date !== null && m.due_date < today)
  return milestoneLate || summarizeTasks(tasks).overdue > 0 ? 'at_risk' : 'on_track'
}
