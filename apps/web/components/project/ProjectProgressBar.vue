<script setup lang="ts">
defineProps<{ percent: number; label: string }>()
</script>

<template>
  <div
    class="w-full h-1.5 rounded-full overflow-hidden bg-slate-200/80 dark:bg-white/[0.06]"
    role="progressbar"
    :aria-valuenow="percent"
    aria-valuemin="0"
    aria-valuemax="100"
    :aria-label="label"
  >
    <div
      class="h-full rounded-full transition-all duration-500"
      :class="percent >= 100 ? 'bg-emerald-500' : 'ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-primary-600 to-primary-400'"
      :style="{ width: `${percent}%` }"
    />
  </div>
</template>
