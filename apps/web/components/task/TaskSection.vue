<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ title: string; icon: Component; note?: string }>()
</script>

<template>
  <section class="pt-5 border-t border-slate-100 dark:border-white/[0.06]">
    <div class="flex items-center justify-between gap-3 mb-3">
      <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
        <component :is="icon" class="w-4 h-4 text-slate-400" aria-hidden="true" />{{ title }}
        <span v-if="note" class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400">{{ note }}</span>
      </h3>
      <slot name="action" />
    </div>
    <slot />
  </section>
</template>
