<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ icon: Component; title: string; hint?: string }>()
</script>

<template>
  <div class="surface border-dashed py-14 px-8 text-center">
    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
      <component :is="icon" class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
    </div>
    <h3 class="text-base font-semibold text-slate-800 dark:text-slate-100">{{ title }}</h3>
    <p v-if="hint" class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto mt-1.5">{{ hint }}</p>
    <div v-if="$slots.default" class="mt-5 flex justify-center gap-2">
      <slot />
    </div>
  </div>
</template>
