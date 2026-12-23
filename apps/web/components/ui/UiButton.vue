<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :class="[
      'inline-flex items-center justify-center font-semibold whitespace-nowrap transition-all duration-150 focus:outline-none focus-visible:ring-4 active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100 select-none',
      sizeClasses[size],
      variantClasses[variant],
      rounded ? 'rounded-full' : 'rounded-xl',
    ]"
    @click="$emit('click', $event)"
  >
    <svg
      v-if="loading"
      class="animate-spin -ms-1 me-2 h-4 w-4 text-current"
      fill="none"
      viewBox="0 0 24 24"
    >
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
    </svg>

    <slot name="prefix" />
    <span :class="['inline-flex items-center justify-center [gap:inherit]', { 'opacity-90': loading }]"><slot /></span>
    <slot name="suffix" />
  </button>
</template>

<script setup lang="ts">
interface Props {
  variant?: 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger'
  size?: 'sm' | 'md' | 'lg'
  type?: 'button' | 'submit' | 'reset'
  disabled?: boolean
  loading?: boolean
  rounded?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  size: 'md',
  type: 'button',
  disabled: false,
  loading: false,
  rounded: false,
})

defineEmits<{
  (e: 'click', event: MouseEvent): void
}>()

const sizeClasses = {
  sm: 'h-8 px-3 text-xs gap-1.5',
  md: 'h-10 px-4 text-sm gap-2',
  lg: 'h-11 px-5 text-sm gap-2.5',
}

const variantClasses = {
  primary: 'bg-gradient-to-b from-primary-500 to-primary-600 hover:from-primary-500 hover:to-primary-700 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.15),0_1px_2px_rgb(15_23_42/0.2)] hover:shadow-glow focus-visible:ring-primary-500/30',
  secondary: 'bg-slate-100 hover:bg-slate-200 text-slate-800 dark:bg-white/[0.06] dark:hover:bg-white/[0.1] dark:text-slate-100 focus-visible:ring-slate-400/30',
  outline: 'border border-slate-200 dark:border-white/[0.1] bg-white dark:bg-transparent hover:bg-slate-50 dark:hover:bg-white/[0.05] hover:border-slate-300 dark:hover:border-white/[0.16] text-slate-700 dark:text-slate-200 shadow-soft dark:shadow-none focus-visible:ring-slate-400/30',
  ghost: 'hover:bg-slate-100 dark:hover:bg-white/[0.06] text-slate-600 dark:text-slate-300 focus-visible:ring-slate-400/30',
  danger: 'bg-rose-600 hover:bg-rose-700 text-white shadow-soft focus-visible:ring-rose-500/30',
}
</script>
