import type { Project, ProjectStatus } from '~/types/project'

/** Columns of the portfolio board and what dropping a project into one means. */
export const PORTFOLIO: { key: string; status: ProjectStatus; is_focused: boolean; dot: string }[] = [
  { key: 'focus', status: 'active', is_focused: true, dot: 'bg-amber-400' },
  { key: 'started', status: 'active', is_focused: false, dot: 'bg-blue-500' },
  { key: 'not_started', status: 'planning', is_focused: false, dot: 'bg-slate-400' },
  { key: 'paused', status: 'on_hold', is_focused: false, dot: 'bg-rose-400' },
  { key: 'done', status: 'completed', is_focused: false, dot: 'bg-emerald-500' },
]

export function portfolioColumn(project: Pick<Project, 'status' | 'is_focused'>): string {
  if (project.status === 'completed') return 'done'
  if (project.status === 'on_hold') return 'paused'
  if (project.is_focused) return 'focus'
  return project.status === 'planning' ? 'not_started' : 'started'
}
