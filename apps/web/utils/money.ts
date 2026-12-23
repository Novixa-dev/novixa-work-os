/** Amounts travel as whole minor units. Every supported currency is kept with two decimals. */
const MINOR = 100

/** Browsers write "US$" and "YER" inside Arabic text, where they read badly. */
const ARABIC_SYMBOL: Record<string, string> = { USD: '$', EUR: '€', SAR: 'ر.س', YER: 'ر.ي', AED: 'د.إ' }

export function formatMoney(minor: number, currency: string, locale: 'ar' | 'en'): string {
  const digits = { minimumFractionDigits: minor % MINOR === 0 ? 0 : 2, maximumFractionDigits: 2 }
  const amount = minor / MINOR
  if (locale === 'ar') return `${new Intl.NumberFormat('en-US', digits).format(amount)} ${ARABIC_SYMBOL[currency] ?? currency}`
  return new Intl.NumberFormat('en-US', { style: 'currency', currency, ...digits }).format(amount)
}

/** "1,250.5" or "١٢٥٠٫٥" to 125050; null when it is not an amount. */
export function toMinor(input: string | number): number | null {
  const text = String(input)
    .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
    .replace(/٫/g, '.')
    .replace(/[,٬\s]/g, '')
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(text)
  if (!match) return null
  return Number(match[1]) * MINOR + Number((match[2] ?? '').padEnd(2, '0'))
}

/** Value for an amount field. */
export function fromMinor(minor: number | null | undefined): string {
  return minor ? String(minor / MINOR) : ''
}
