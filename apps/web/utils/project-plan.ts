const LISTS = ['milestones', 'sprints', 'tasks', 'links', 'notes'] as const

export interface PlanPreview {
  plan: { project: { code: string; name_ar: string; name_en?: string } } & Record<string, unknown>
  counts: Record<(typeof LISTS)[number], number>
}

/**
 * Reads a plan file for the preview: one plan, or several under `projects`. Null when any of them is not a
 * project plan. The API does the full validation.
 */
export function parsePlanFile(text: string): PlanPreview[] | null {
  let file
  try {
    file = JSON.parse(text)
  } catch {
    return null
  }
  const plans = Array.isArray(file?.projects) ? file.projects : [file]
  if (!plans.length || !plans.every(isPlan)) return null

  return plans.map((plan: PlanPreview['plan']) => ({
    plan,
    counts: Object.fromEntries(LISTS.map((key) => [key, Array.isArray(plan[key]) ? plan[key].length : 0])) as PlanPreview['counts'],
  }))
}

function isPlan(plan: { version?: unknown; project?: { code?: unknown; name_ar?: unknown } } | null): boolean {
  return plan?.version === 1 && typeof plan.project?.code === 'string' && typeof plan.project?.name_ar === 'string'
}
