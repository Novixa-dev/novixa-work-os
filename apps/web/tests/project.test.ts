import { describe, it, expect } from 'vitest'
import { activeSprint, daysUntil, localDate, nextMilestone, projectHealth, summarizeTasks, workloadByAssignee } from '../utils/project-stats'
import { formatDate } from '../utils/format-date'
import { parsePlanFile } from '../utils/project-plan'
import { applyDrop, mentionedIds, mentionQuery } from '../utils/task-board'
import { portfolioColumn, PORTFOLIO } from '../utils/portfolio'
import { formatMoney, fromMinor, toMinor } from '../utils/money'
import { parseMarkdown } from '../utils/markdown'
import { fieldErrors } from '../utils/api-errors'
import * as optionLists from '../utils/project-options'
import ar from '../locales/ar.json'
import type { Project, ProjectMilestone, ProjectSprint, ProjectTask } from '../types/project'

let nextId = 1
function task(overrides: Partial<ProjectTask> = {}): ProjectTask {
  const id = nextId++
  return {
    id, code: `T-${id}`, title_ar: 'مهمة', title_en: null, description_ar: null, description_en: null,
    status: 'todo', priority: 'medium', assignee_id: null, assignee: null, reporter_id: null,
    sprint_id: null, milestone_id: null, due_date: null, estimated_hours: null, actual_hours: null, type: null, points: null, estimate_source: null, kanban_order: 0, project_id: null, is_taken: false, is_overdue: false,
    ...overrides,
  }
}

const project = (overrides: Partial<Project> = {}) =>
  ({ id: 1, status: 'active', due_date: null, milestones: [], ...overrides }) as Project
const milestone = (id: number, due_date: string | null, status: ProjectMilestone['status'] = 'pending'): ProjectMilestone =>
  ({ id, title_ar: `م${id}`, title_en: null, due_date, status })

describe('summarizeTasks()', () => {
  it('counts by state and ignores cancelled tasks in the percentage', () => {
    const summary = summarizeTasks([
      task({ status: 'done', estimated_hours: 9 }),
      task({ status: 'in_progress', assignee_id: 5, estimated_hours: 3 }),
      task({ is_overdue: true, estimated_hours: 1.5 }),
      task({ status: 'cancelled' }),
    ])
    expect(summary).toMatchObject({ total: 3, done: 1, open: 2, overdue: 1, unassigned: 1, percent: 33, remainingHours: 4.5 })
    expect(summary.byStatus.cancelled).toBe(1)
  })

  it('weighs progress by points and never rounds up to 100%', () => {
    expect(summarizeTasks([task({ status: 'done', points: 8 }), task({ points: 2 })]).percent).toBe(80)
    expect(summarizeTasks([...Array(40)].map(() => task({ status: 'done', points: 13 })).concat(task({ points: 1 }))).percent).toBe(99)
  })

  it('is zero for no tasks or only cancelled ones', () => {
    expect(summarizeTasks([]).percent).toBe(0)
    expect(summarizeTasks([task({ status: 'cancelled' })]).percent).toBe(0)
  })
})

describe('workloadByAssignee()', () => {
  it('lists open work only, busiest first', () => {
    const omar = { id: 1, name: 'Omar' }
    const sara = { id: 2, name: 'Sara' }
    const rows = workloadByAssignee([
      task({ assignee_id: 1, assignee: omar }),
      task({ assignee_id: 1, assignee: omar, status: 'done' }),
      task({ assignee_id: 2, assignee: sara, is_overdue: true }),
      task({ assignee_id: 2, assignee: sara }),
      task(),
    ])
    expect(rows).toEqual([{ id: 2, name: 'Sara', open: 2, overdue: 1 }, { id: 1, name: 'Omar', open: 1, overdue: 0 }])
  })
})

describe('project schedule', () => {
  it('finds the active sprint', () => {
    const sprints = [{ id: 1, status: 'completed' }, { id: 2, status: 'active' }] as ProjectSprint[]
    expect(activeSprint(sprints)?.id).toBe(2)
    expect(activeSprint([])).toBeNull()
  })

  it('picks the earliest unfinished milestone and leaves the source order alone', () => {
    const list = [milestone(1, null), milestone(2, '2027-03-01'), milestone(3, '2027-01-01', 'completed'), milestone(4, '2027-02-01')]
    expect(nextMilestone(list)?.id).toBe(4)
    expect(list.map((m) => m.id)).toEqual([1, 2, 3, 4])
  })

  it('counts whole calendar days', () => {
    expect(daysUntil('2027-01-10', '2027-01-07')).toBe(3)
    expect(daysUntil('2027-01-07', '2027-01-10')).toBe(-3)
    expect(localDate(new Date(2027, 0, 5, 23, 59))).toBe('2027-01-05')
  })

  it.each([
    ['on_track', project({ due_date: '2027-06-01' }), []],
    ['late', project({ due_date: '2026-12-31' }), []],
    ['at_risk', project(), [task({ is_overdue: true })]],
    ['at_risk', project({ milestones: [milestone(1, '2026-12-01')] }), []],
    [null, project({ status: 'on_hold', due_date: '2026-01-01' }), []],
  ])('reports health %s', (expected, subject, tasks) => {
    expect(projectHealth(subject, tasks, '2027-01-01')).toBe(expected)
  })
})

describe('formatDate()', () => {
  it('uses the Gregorian calendar and Latin digits in both languages', () => {
    expect(formatDate('2027-01-15', 'ar')).toMatch(/15.*يناير.*2027/)
    expect(formatDate('2027-01-15', 'en')).toBe('15 Jan 2027')
  })

  it('shows a dash for missing or broken values', () => {
    expect(formatDate(null, 'ar')).toBe('—')
    expect(formatDate('not a date', 'en')).toBe('—')
  })
})

describe('parsePlanFile()', () => {
  it('reads a plan and counts its items', () => {
    const preview = parsePlanFile(JSON.stringify({ version: 1, project: { code: 'X', name_ar: 'س' }, tasks: [{}, {}] }))
    expect(preview?.[0].counts).toEqual({ milestones: 0, sprints: 0, tasks: 2, links: 0, notes: 0 })
  })

  it('reads several plans, and rejects the file when one of them is broken', () => {
    const plan = (code: string) => ({ version: 1, project: { code, name_ar: 'س' } })
    expect(parsePlanFile(JSON.stringify({ version: 1, projects: [plan('A'), plan('B')] }))?.map((p) => p.plan.project.code)).toEqual(['A', 'B'])
    expect(parsePlanFile(JSON.stringify({ version: 1, projects: [plan('A'), { version: 1 }] }))).toBeNull()
    expect(parsePlanFile('{"version":1,"projects":[]}')).toBeNull()
  })

  it.each(['not json', 'null', '[]', '{"version":2,"project":{"code":"X","name_ar":"س"}}', '{"version":1}'])('rejects %s', (text) => {
    expect(parsePlanFile(text)).toBeNull()
  })
})

describe('task board', () => {
  it('moves a task and numbers the column in its new order', () => {
    const [a, b, c] = [task(), task(), task({ status: 'done', kanban_order: 7 })]
    const after = applyDrop([a, b, c], b.id, { status: 'in_progress' }, [b.id, a.id])
    expect(after.map((t) => [t.status, t.kanban_order])).toEqual([['todo', 1], ['in_progress', 0], ['done', 7]])
  })

  it('finds mentions, preferring the longer name', () => {
    const people = [{ id: 1, name: 'Ali' }, { id: 2, name: 'Ali Omar' }]
    expect(mentionedIds('hi @Ali Omar', people)).toEqual([2])
    expect(mentionedIds('@Ali Omar and @Ali', people)).toEqual([2, 1])
    expect(mentionQuery('hello @Al')).toBe('Al')
    expect(mentionQuery('mail a@b')).toBeNull()
  })
})

describe('portfolioColumn()', () => {
  it.each(PORTFOLIO)('a project dropped in $key stays there', ({ key, status, is_focused }) => {
    expect(portfolioColumn({ status, is_focused })).toBe(key)
  })
  it('does not keep a finished project in focus', () => {
    expect(portfolioColumn({ status: 'completed', is_focused: true })).toBe('done')
  })
})

describe('money', () => {
  it.each([['1,250.5', 125050], ['١٢٥٠٫٥', 125050], ['0.07', 7], ['1.234', null], ['-5', null], ['', null]])('reads %s', (text, minor) => {
    expect(toMinor(text)).toBe(minor)
  })
  it('writes amounts back', () => {
    expect(fromMinor(125050)).toBe('1250.5')
    expect(formatMoney(125000, 'USD', 'en')).toBe('$1,250')
    expect(formatMoney(125050, 'SAR', 'ar')).toBe('1,250.50 ر.س')
  })
})

describe('fieldErrors()', () => {
  it('returns the first message per field in the active language', () => {
    const err = { data: { errors: { status: ['نص عربي / English text', 'second'] } } }
    expect(fieldErrors(err, true)).toEqual({ status: 'نص عربي' })
    expect(fieldErrors(err, false)).toEqual({ status: 'English text' })
    expect(fieldErrors(new Error('network'), true)).toEqual({})
  })
})

describe('option labels', () => {
  it.each([
    ['PROJECT_TYPES', ar.projects.types],
    ['PROJECT_STATUSES', ar.status],
    ['TASK_STATUSES', ar.status],
    ['PRIORITIES', ar.priority],
    ['TASK_TYPES', ar.work.types],
    ['MILESTONE_STATUSES', ar.projects.milestone_status],
    ['NOTE_TYPES', ar.projects.note_types],
    ['NOTE_ENVIRONMENTS', ar.projects.environments],
    ['REPORT_TYPES', ar.projects.report_types],
    ['REPORT_STATUSES', ar.projects.report_status],
    ['LINK_CATEGORIES', ar.projects.link_categories],
  ] as const)('every value of %s has a label', (list, labels) => {
    for (const value of optionLists[list]) expect(labels).toHaveProperty(value)
  })
})

describe('parseMarkdown()', () => {
  it('reads headings, lists, code and inline marks', () => {
    const blocks = parseMarkdown('## عنوان\n\n1. **أولًا:** شغّل `up`\n2. ثانيًا\n\nنص [رابط](https://x.dev)\n```\na **b**\n```')
    expect(blocks.map((b) => b.type)).toEqual(['heading', 'list', 'paragraph', 'code'])
    expect(blocks[1]).toMatchObject({ ordered: true, items: [[{ text: 'أولًا:', mark: 'bold' }, { text: ' شغّل ' }, { text: 'up', mark: 'code' }], [{ text: 'ثانيًا' }]] })
    expect(blocks[3]).toEqual({ type: 'code', text: 'a **b**' })
  })
  it('never links to a script', () => {
    expect(parseMarkdown('[x](javascript:alert(1))')[0]).toMatchObject({ spans: [{ text: '[x](javascript:alert(1))' }] })
  })
})
