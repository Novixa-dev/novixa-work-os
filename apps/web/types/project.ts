export type TaskStatus = 'backlog' | 'todo' | 'in_progress' | 'in_review' | 'done' | 'cancelled'
export type Priority = 'low' | 'medium' | 'high' | 'urgent'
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
  start_date: string | null
  due_date: string | null
  progress_percentage: number
  can?: { update: boolean; archive: boolean; contribute: boolean }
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
  is_taken: boolean
  is_overdue: boolean
}
