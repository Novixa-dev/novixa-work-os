export type TaskStatus = 'backlog' | 'todo' | 'in_progress' | 'in_review' | 'done' | 'cancelled'
export type Priority = 'low' | 'medium' | 'high' | 'urgent'
export type TaskType = 'feature' | 'bug' | 'design' | 'test' | 'docs' | 'infra' | 'planning'
export type ProjectStatus = 'planning' | 'active' | 'on_hold' | 'completed' | 'archived'
export type ProjectType = 'internal_product' | 'client_delivery' | 'operational'
export type SprintStatus = 'planned' | 'active' | 'completed'
export type MilestoneStatus = 'pending' | 'in_progress' | 'completed'
export type NoteType = 'note' | 'credential' | 'plan' | 'dashboard' | 'custom'
export type ReportType = 'progress_report' | 'suggestion' | 'risk' | 'review'
export type ReportStatus = 'open' | 'reviewed' | 'approved' | 'resolved'

export interface PersonRef {
  id: number
  name: string
}

export interface NamedRef {
  id: number
  name_ar: string
  name_en: string | null
}

export interface ProjectSprint {
  id: number
  number: number
  name_ar: string
  name_en: string | null
  goal_ar: string | null
  goal_en: string | null
  start_date: string | null
  end_date: string | null
  status: SprintStatus
}

export interface ProjectMilestone {
  id: number
  title_ar: string
  title_en: string | null
  due_date: string | null
  status: MilestoneStatus
}

export interface ProjectNote {
  id: number
  title: string
  type: NoteType
  content: string | null
  url: string | null
  username: string | null
  has_password: boolean
  environment: string | null
  color: string | null
  is_pinned: boolean
  user_id: number
  author: PersonRef | null
  created_at: string | null
}

export interface ProjectReport {
  id: number
  title: string
  type: ReportType
  content: string
  status: ReportStatus
  user_id: number
  author: PersonRef | null
  created_at: string | null
}

export interface ProjectLink {
  id: number
  title: string
  category: string
  url: string | null
  note: string | null
  user_id: number
  author: PersonRef | null
}

export interface Project {
  id: number
  code: string
  name_ar: string
  name_en: string | null
  description_ar: string | null
  description_en: string | null
  type: ProjectType
  status: ProjectStatus
  priority: Priority
  lead_id: number | null
  lead?: PersonRef | null
  product_id: number | null
  product?: NamedRef | null
  client_id: number | null
  client?: NamedRef | null
  members?: PersonRef[]
  links?: ProjectLink[]
  notes?: ProjectNote[]
  reports?: ProjectReport[]
  milestones?: ProjectMilestone[]
  sprints?: ProjectSprint[]
  tasks_count?: number
  completed_tasks_count?: number
  overdue_tasks_count?: number
  is_focused: boolean
  sort_order: number
  start_date: string | null
  due_date: string | null
  progress_percentage: number
  can?: { update: boolean; archive: boolean; contribute: boolean; manage_finance: boolean }
}

export interface ProjectTask {
  id: number
  code: string
  title_ar: string
  title_en: string | null
  description_ar: string | null
  description_en: string | null
  status: TaskStatus
  priority: Priority
  assignee_id: number | null
  assignee?: PersonRef | null
  reporter_id: number | null
  sprint_id: number | null
  milestone_id: number | null
  due_date: string | null
  estimated_hours: number | null
  actual_hours: number | null
  type: TaskType | null
  /** Weight of the task. Null until somebody, or the automatic estimate, sets it. */
  points: number | null
  estimate_source: 'auto' | 'manual' | null
  kanban_order: number
  project_id: number | null
  project?: (NamedRef & { code: string }) | null
  parent_id?: number | null
  comments_count?: number
  subtasks_count?: number
  attachments_count?: number
  is_taken: boolean
  is_overdue: boolean
}

export interface TaskComment {
  id: number
  user: PersonRef
  comment: string
  created_at: string | null
}

export interface TaskAttachment {
  id: number
  filename: string
  size_bytes: number
}

export interface TimeEntry {
  id: number
  user: PersonRef
  hours: number
  spent_on: string
  note: string | null
}

export interface TaskDetail extends ProjectTask {
  subtasks: ProjectTask[]
  dependencies: ProjectTask[]
  dependents: ProjectTask[]
  comments: TaskComment[]
  attachments: TaskAttachment[]
  time_entries: TimeEntry[]
  can: { update: boolean; delete: boolean }
}

export interface TaskSuggestion {
  type: TaskType
  points: number
  hours: number
  reasons: { key: string; params: Record<string, string | number> }[]
  due_date: string | null
  sprint_id: number | null
  assignee: PersonRef | null
}

export interface EffortRow {
  user: PersonRef & { job_title: string | null }
  done_tasks: number
  done_points: number
  effort_percent: number
  open_tasks: number
  open_points: number
  overdue_tasks: number
  hours_logged: number
  hours_estimated: number
  on_time_percent: number | null
}

export interface TemplateTask {
  title_ar: string
  title_en?: string | null
  type?: TaskType | null
  priority?: Priority | null
  points?: number | null
}

export interface ProjectTemplate {
  id: number
  name_ar: string
  name_en: string | null
  description_ar: string | null
  phases: { title_ar: string; title_en?: string | null; tasks: TemplateTask[] }[]
  tasks_count: number
}
