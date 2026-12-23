<script setup lang="ts">
defineProps<{ tiles: { key: string; amount: number; tone?: string; note?: string }[]; currency: string }>()
const { t } = useI18n()
const { money } = useLocalized()
</script>

<template>
  <dl class="grid grid-cols-2 lg:grid-cols-5 gap-3">
    <div v-for="tile in tiles" :key="tile.key" class="surface p-4">
      <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t(`finance.${tile.key}`) }}</dt>
      <dd class="mt-1.5 text-lg font-bold tabular-nums" :class="tile.tone ?? 'text-slate-900 dark:text-white'">{{ money(tile.amount, currency) }}</dd>
      <dd v-if="tile.note" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ tile.note }}</dd>
    </div>
  </dl>
</template>
