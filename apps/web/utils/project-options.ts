import type { MilestoneStatus, NoteType, Priority, ProjectStatus, ProjectType, ReportStatus, ReportType, TaskStatus } from '~/types/project'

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
