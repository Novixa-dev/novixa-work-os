import { describe, expect, it } from 'vitest'
import { scopesForEndpoint, scopesForNotificationType } from '../composables/useLiveSync'

describe('useLiveSync scope mapping', () => {
  it('maps API mutation endpoints to reactive scopes', () => {
    expect(scopesForEndpoint('/tasks/42/move')).toEqual(['tasks', 'projects', 'dashboard'])
    expect(scopesForEndpoint('/projects/7/sprints')).toEqual(['projects', 'dashboard', 'finance'])
    expect(scopesForEndpoint('/clients/3')).toEqual(['clients', 'dashboard'])
    expect(scopesForEndpoint('/opportunities/9/stage')).toEqual(['clients', 'dashboard'])
    expect(scopesForEndpoint('/company-accounts/1')).toEqual(['vault'])
    expect(scopesForEndpoint('/users')).toEqual(['team'])
  })

  it('maps incoming notification types to reactive scopes', () => {
    expect(scopesForNotificationType('task.assigned')).toEqual(['tasks', 'projects', 'dashboard'])
    expect(scopesForNotificationType('comment.added')).toEqual(['tasks', 'projects', 'dashboard'])
    expect(scopesForNotificationType('project.updated')).toEqual(['projects', 'dashboard'])
    expect(scopesForNotificationType('deal.won')).toEqual(['clients', 'dashboard'])
    expect(scopesForNotificationType('vault.expiring_soon')).toEqual(['vault'])
    expect(scopesForNotificationType('finance.payment_due')).toEqual(['finance', 'projects', 'dashboard'])
  })
})
