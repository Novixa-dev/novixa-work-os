import type { MilestoneStatus, NoteType, Priority, ProjectStatus, ProjectType, ReportStatus, ReportType, TaskStatus, TaskType } from '~/types/project'

// Values accepted by the API. Labels live in the locale files under the matching key.
export const TASK_STATUSES: TaskStatus[] = ['backlog', 'todo', 'in_progress', 'in_review', 'done', 'cancelled']
export const PRIORITIES: Priority[] = ['urgent', 'high', 'medium', 'low']
export const PROJECT_STATUSES: ProjectStatus[] = ['planning', 'active', 'on_hold', 'completed', 'archived']
export const PROJECT_TYPES: ProjectType[] = ['internal_product', 'client_delivery', 'operational']
export const MILESTONE_STATUSES: MilestoneStatus[] = ['pending', 'in_progress', 'completed']
export const NOTE_TYPES: NoteType[] = ['credential', 'plan', 'dashboard', 'note', 'custom']
export const NOTE_ENVIRONMENTS = ['production', 'staging', 'development', 'internal']
export const REPORT_TYPES: ReportType[] = ['progress_report', 'suggestion', 'risk', 'review']
export const REPORT_STATUSES: ReportStatus[] = ['open', 'reviewed', 'approved', 'resolved']
export const LINK_CATEGORIES = ['repo', 'docs', 'figma', 'design', 'dashboard', 'staging', 'other']
export const TASK_TYPES: TaskType[] = ['feature', 'bug', 'design', 'test', 'docs', 'infra', 'planning']
export const TASK_POINTS = [1, 2, 3, 5, 8, 13]
export const CURRENCIES = ['USD', 'SAR', 'YER', 'AED', 'EUR']
export const TRANSACTION_KINDS = ['client_payment', 'expense', 'payout'] as const

/** Status colour used by board columns and charts. */
export const STATUS_DOT: Record<TaskStatus, string> = {
  backlog: 'bg-slate-400',
  todo: 'bg-teal-500',
  in_progress: 'bg-blue-500',
  in_review: 'bg-amber-500',
  done: 'bg-emerald-500',
  cancelled: 'bg-rose-400',
}
