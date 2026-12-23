<script setup lang="ts">
defineProps<{ points: number | null; auto?: boolean }>()
const { t } = useI18n()
</script>

<template>
  <span
    class="inline-flex items-center gap-1 h-5 px-1.5 rounded-md text-xs font-semibold tabular-nums ring-1 ring-inset"
    :class="points ? 'bg-violet-50 text-violet-700 ring-violet-600/15 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/20' : 'text-slate-500 dark:text-slate-400 ring-slate-200 dark:ring-white/[0.08]'"
    :title="auto ? t('work.auto_estimated') : t('work.points')"
  >{{ points ? t('work.points_short', { points }) : t('work.no_points') }}</span>
</template>
