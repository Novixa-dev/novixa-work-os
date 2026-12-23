<script setup lang="ts">
withDefaults(defineProps<{ name: string; size?: 'sm' | 'md' }>(), { size: 'sm' })
</script>

<template>
  <span
    class="shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-200 font-bold flex items-center justify-center text-xs"
    :class="size === 'sm' ? 'h-5 w-5' : 'h-8 w-8'"
    aria-hidden="true"
  >{{ name.charAt(0) }}</span>
</template>
