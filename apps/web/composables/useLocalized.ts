import { formatDate, formatDateTime } from '~/utils/format-date'
import { formatMoney } from '~/utils/money'

/** Reads bilingual `*_ar` / `*_en` fields in the active language, falling back to the other one. */
export function useLocalized() {
  const { locale, t } = useI18n()

  function field(entity: object | null | undefined, name: string): string {
    const record = (entity ?? {}) as Record<string, unknown>
    const other = locale.value === 'ar' ? 'en' : 'ar'
    return String(record[`${name}_${locale.value}`] || record[`${name}_${other}`] || '')
  }

  function date(value: string | null | undefined): string {
    return formatDate(value, locale.value)
  }

  function dateTime(value: string | null | undefined): string {
    return formatDateTime(value, locale.value)
  }

  function money(minor: number, currency: string): string {
    return formatMoney(minor, currency, locale.value)
  }

  /** Select options for API enum values whose labels live under `prefix` in the locale files. */
  function options(values: readonly string[], prefix: string): { value: string; label: string }[] {
    return values.map((value) => ({ value, label: t(`${prefix}.${value}`) }))
  }

  return { field, date, dateTime, money, options }
}
