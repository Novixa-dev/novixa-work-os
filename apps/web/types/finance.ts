import type { NamedRef, PersonRef } from '~/types/project'

export type TransactionKind = 'client_payment' | 'expense' | 'payout'

export interface Transaction {
  id: number
  kind: TransactionKind
  title: string
  amount_minor: number
  due_date: string | null
  paid_on: string | null
  is_overdue: boolean
  user: PersonRef | null
  reference: string | null
  note: string | null
}

export interface MemberShare {
  user: PersonRef
  done_points: number
  effort_percent: number
  earned_minor: number
  expected_minor: number
  paid_minor: number
  balance_minor: number
}

export interface FinanceSummary {
  currency: string
  contract_minor: number
  received_minor: number
  outstanding_minor: number
  overdue_minor: number
  expenses_minor: number
  payouts_minor: number
  company_percent: number
  company_minor: number
  company_expected_minor: number
  unassigned_minor: number
  members: MemberShare[]
}

export interface FinanceSettings {
  currency: string
  contract_minor: number
  company_share_mode: 'equal_member' | 'percent'
  company_share_percent: number | null
  team_split: 'effort' | 'equal'
}

/** What GET /projects/{id}/finance answers: everything for admins, one's own share for the team. */
export type ProjectFinance =
  | { can_manage: false; currency: string; mine: MemberShare | null; payouts: Transaction[] }
  | { can_manage: true; currency: string; mine: MemberShare | null; summary: FinanceSummary; settings: FinanceSettings; transactions: Transaction[] }

export interface FinanceOverview {
  totals: (Pick<FinanceSummary, 'currency' | 'contract_minor' | 'received_minor' | 'outstanding_minor' | 'overdue_minor' | 'expenses_minor' | 'company_minor'> & { team_balance_minor: number })[]
  projects: (FinanceSummary & { project: NamedRef & { code: string; status: string }; client: Omit<NamedRef, 'id'> | null })[]
  upcoming: (Transaction & { currency: string; project: NamedRef & { code: string } })[]
}
