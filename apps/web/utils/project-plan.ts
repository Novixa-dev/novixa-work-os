const LISTS = ['milestones', 'sprints', 'tasks', 'links', 'notes'] as const

export interface PlanPreview {
  plan: { project: { code: string; name_ar: string; name_en?: string } } & Record<string, unknown>
  counts: Record<(typeof LISTS)[number], number>
}

/** Reads a plan file for the preview; null when it is not a project plan. The API does the full validation. */
export function parsePlanFile(text: string): PlanPreview | null {
  let plan
  try {
    plan = JSON.parse(text)
  } catch {
    return null
  }
  if (plan?.version !== 1 || typeof plan.project?.code !== 'string' || typeof plan.project?.name_ar !== 'string') return null

  const counts = Object.fromEntries(LISTS.map((key) => [key, Array.isArray(plan[key]) ? plan[key].length : 0]))
  return { plan, counts: counts as PlanPreview['counts'] }
}
