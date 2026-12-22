import { pickLocalizedMessage } from './localized-message'

/** First validation message per field from a 422 response, in the active language. */
export function fieldErrors(err: unknown, arabic: boolean): Record<string, string> {
  const errors = (err as { data?: { errors?: Record<string, string[]> } } | null)?.data?.errors ?? {}
  return Object.fromEntries(
    Object.entries(errors)
      .filter(([, messages]) => messages?.length)
      .map(([field, messages]) => [field, pickLocalizedMessage(messages[0], arabic)]),
  )
}
