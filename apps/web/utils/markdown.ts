/** The small part of Markdown our documents use. Text stays text: nothing here produces HTML. */
export interface Span { text: string; mark?: 'bold' | 'code' | 'link'; href?: string }
export type Block =
  | { type: 'heading'; level: number; spans: Span[] }
  | { type: 'paragraph'; spans: Span[] }
  | { type: 'list'; ordered: boolean; items: Span[][] }
  | { type: 'code'; text: string }

const INLINE = /\*\*(.+?)\*\*|`([^`]+)`|\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g
const ITEM = /^\s*(?:[-*]|(\d+)[.)])\s+(.*)$/

export function parseInline(text: string): Span[] {
  const spans: Span[] = []
  let last = 0
  for (const match of text.matchAll(INLINE)) {
    if (match.index > last) spans.push({ text: text.slice(last, match.index) })
    if (match[1]) spans.push({ text: match[1], mark: 'bold' })
    else if (match[2]) spans.push({ text: match[2], mark: 'code' })
    else spans.push({ text: match[3], mark: 'link', href: match[4] })
    last = match.index + match[0].length
  }
  if (last < text.length) spans.push({ text: text.slice(last) })
  return spans
}

export function parseMarkdown(source: string): Block[] {
  const blocks: Block[] = []
  let code: string[] | null = null
  let previousBlank = true

  for (const line of source.replace(/\r/g, '').split('\n')) {
    if (line.startsWith('```')) {
      if (code) blocks.push({ type: 'code', text: code.join('\n') })
      code = code ? null : []
      continue
    }
    if (code) {
      code.push(line)
      continue
    }
    const last = blocks.at(-1)
    const heading = /^(#{1,4})\s+(.*)$/.exec(line)
    const item = ITEM.exec(line)
    if (heading) {
      blocks.push({ type: 'heading', level: heading[1].length, spans: parseInline(heading[2]) })
    } else if (item) {
      const ordered = item[1] !== undefined
      if (last?.type === 'list' && last.ordered === ordered) last.items.push(parseInline(item[2]))
      else blocks.push({ type: 'list', ordered, items: [parseInline(item[2])] })
    } else if (line.trim()) {
      if (last?.type === 'paragraph' && !previousBlank) last.spans.push({ text: '\n' }, ...parseInline(line))
      else blocks.push({ type: 'paragraph', spans: parseInline(line) })
    }
    previousBlank = !line.trim()
  }
  if (code) blocks.push({ type: 'code', text: code.join('\n') })
  return blocks
}

/** First lines as plain text, for previews. */
export function plainText(source: string): string {
  return parseMarkdown(source)
    .flatMap((block) => (block.type === 'code' ? [] : block.type === 'list' ? block.items.flatMap((item) => [...item, { text: ' ' }]) : [...block.spans, { text: ' ' }]))
    .map((span) => span.text)
    .join('')
    .trim()
}
