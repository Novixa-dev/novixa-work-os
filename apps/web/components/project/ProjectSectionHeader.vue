<script setup lang="ts">
defineProps<{ title: string; hint?: string }>()
</script>

<template>
  <div class="surface flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4">
    <div>
      <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ title }}</h2>
      <p v-if="hint" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ hint }}</p>
    </div>
    <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
      <slot />
    </div>
  </div>
</template>
