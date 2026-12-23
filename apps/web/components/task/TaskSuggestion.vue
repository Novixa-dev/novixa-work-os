<script setup lang="ts">
import { Sparkles } from 'lucide-vue-next'
import type { TaskSuggestion } from '~/types/project'

/** What the automatic estimate proposes, and why. */
defineProps<{ suggestion: TaskSuggestion }>()
const emit = defineEmits<{ apply: [] }>()

const { t } = useI18n()
const { date } = useLocalized()

function reason(item: TaskSuggestion['reasons'][number]): string {
  const params = item.key === 'type' ? { type: t(`work.types.${item.params.type}`) } : item.params
  return t(`work.reasons.${item.key}`, params)
}
</script>

<template>
  <div class="rounded-xl p-4 bg-violet-50/70 dark:bg-violet-500/[0.07] ring-1 ring-inset ring-violet-600/15 dark:ring-violet-400/20" role="status">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white"><Sparkles class="w-4 h-4 text-violet-600 dark:text-violet-300" aria-hidden="true" />{{ t('work.suggestion') }}</p>
        <p class="mt-1.5 text-sm text-slate-700 dark:text-slate-200">
          {{ t('work.suggestion_line', { points: suggestion.points, hours: suggestion.hours }) }}<template v-if="suggestion.due_date"> · {{ t('work.suggestion_due', { date: date(suggestion.due_date) }) }}</template><template v-if="suggestion.assignee"> · {{ t('work.suggestion_assignee', { name: suggestion.assignee.name }) }}</template>
        </p>
        <ul class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
          <li v-for="item in suggestion.reasons" :key="item.key">{{ reason(item) }}</li>
        </ul>
      </div>
      <UiButton variant="outline" size="sm" class="shrink-0" @click="emit('apply')">{{ t('work.use_suggestion') }}</UiButton>
    </div>
  </div>
</template>
