<script setup lang="ts">
import { parseMarkdown, type Span } from '~/utils/markdown'

const props = defineProps<{ source: string }>()
const blocks = computed(() => parseMarkdown(props.source))

const HEADING: Record<number, string> = { 1: 'text-xl', 2: 'text-lg', 3: 'text-base', 4: 'text-sm' }

const Inline = (p: { spans: Span[] }) => p.spans.map((span) => {
  if (span.mark === 'bold') return h('strong', { class: 'font-bold text-slate-900 dark:text-white' }, span.text)
  if (span.mark === 'code') return h('code', { dir: 'ltr', class: 'px-1.5 py-0.5 rounded bg-slate-100 dark:bg-white/[0.07] font-mono text-[0.9em]' }, span.text)
  if (span.mark === 'link') return h('a', { href: span.href, target: '_blank', rel: 'noopener noreferrer', class: 'text-primary-600 dark:text-primary-400 underline' }, span.text)
  return span.text
})
Inline.props = ['spans']
</script>

<template>
  <div class="space-y-3 text-sm leading-relaxed text-slate-700 dark:text-slate-300">
    <template v-for="(block, i) in blocks" :key="i">
      <component :is="`h${Math.min(block.level + 1, 5)}`" v-if="block.type === 'heading'" class="pt-2 font-bold text-slate-900 dark:text-white" :class="HEADING[block.level]"><Inline :spans="block.spans" /></component>
      <p v-else-if="block.type === 'paragraph'" class="whitespace-pre-line"><Inline :spans="block.spans" /></p>
      <pre v-else-if="block.type === 'code'" dir="ltr" class="p-3 rounded-xl overflow-x-auto text-xs font-mono bg-slate-100 dark:bg-white/[0.05]">{{ block.text }}</pre>
      <component :is="block.ordered ? 'ol' : 'ul'" v-else class="space-y-1.5 ps-5" :class="block.ordered ? 'list-decimal' : 'list-disc'">
        <li v-for="(item, n) in block.items" :key="n"><Inline :spans="item" /></li>
      </component>
    </template>
  </div>
</template>
