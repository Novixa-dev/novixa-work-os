/** Format an API date ("2027-01-15" or ISO timestamp) for display: Gregorian calendar, Latin digits. */
export function formatDate(value: string | null | undefined, locale: 'ar' | 'en'): string {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return new Intl.DateTimeFormat(locale === 'ar' ? 'ar-u-ca-gregory-nu-latn' : 'en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    // A date without a time is a calendar day, so it must not shift with the viewer's timezone.
    ...(value.length === 10 ? { timeZone: 'UTC' } : {}),
  }).format(date)
}

/** "23 Dec, 14:05" in the viewer's timezone. */
export function formatDateTime(value: string | null | undefined, locale: 'ar' | 'en'): string {
  const date = new Date(value ?? '')
  if (Number.isNaN(date.getTime())) return '—'
  return new Intl.DateTimeFormat(locale === 'ar' ? 'ar-u-ca-gregory-nu-latn' : 'en-GB', {
    day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit',
  }).format(date)
}
