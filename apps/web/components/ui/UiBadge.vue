<template>
  <span
    :class="[
      'inline-flex items-center font-semibold whitespace-nowrap leading-5 select-none',
      size === 'sm' ? 'px-2 text-[11px]' : 'px-2.5 py-0.5 text-xs',
      rounded ? 'rounded-full' : 'rounded-md',
      colorClasses[resolvedColor],
    ]"
  >
    <span v-if="dot" class="me-1.5 h-1.5 w-1.5 rounded-full" :class="dotClasses[resolvedColor]" />
    <slot />
  </span>
</template>

<script setup lang="ts">
type BadgeColor = 'slate' | 'blue' | 'teal' | 'amber' | 'rose' | 'emerald' | 'purple'
// Semantic aliases used across pages (e.g. variant="success").
type BadgeVariant = 'primary' | 'success' | 'info' | 'warning' | 'danger' | 'neutral' | 'purple'

interface Props {
  color?: BadgeColor
  variant?: BadgeVariant
  status?: string
  priority?: string
  size?: 'sm' | 'md'
  rounded?: boolean
  dot?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  color: 'slate',
  size: 'sm',
  rounded: true,
  dot: false,
})

const resolvedColor = computed<BadgeColor>(() => {
  if (props.priority) {
    switch (props.priority) {
      case 'urgent': return 'rose'
      case 'high': return 'amber'
      case 'medium': return 'blue'
      case 'low': return 'slate'
    }
  }

  if (props.status) {
    switch (props.status) {
      case 'done':
      case 'completed':
      case 'won':
        return 'emerald'
      case 'in_progress':
      case 'active':
        return 'blue'
      case 'in_review':
      case 'on_hold':
      case 'proposal':
      case 'negotiation':
        return 'amber'
      case 'todo':
      case 'planning':
      case 'qualified':
        return 'teal'
      case 'cancelled':
      case 'lost':
        return 'rose'
      case 'backlog':
      case 'archived':
      case 'lead':
        return 'slate'
    }
  }

  if (props.variant) return variantColors[props.variant]

  return props.color
})

const variantColors: Record<BadgeVariant, BadgeColor> = {
  primary: 'blue',
  success: 'emerald',
  info: 'blue',
  warning: 'amber',
  danger: 'rose',
  neutral: 'slate',
  purple: 'purple',
}

const colorClasses: Record<BadgeColor, string> = {
  slate: 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]',
  blue: 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/15 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/20',
  teal: 'bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/15 dark:bg-teal-500/10 dark:text-teal-300 dark:ring-teal-400/20',
  amber: 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20',
  rose: 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/15 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/20',
  emerald: 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/20',
  purple: 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/15 dark:bg-purple-500/10 dark:text-purple-300 dark:ring-purple-400/20',
}

const dotClasses: Record<BadgeColor, string> = {
  slate: 'bg-slate-400 dark:bg-slate-500',
  blue: 'bg-blue-500',
  teal: 'bg-teal-500',
  amber: 'bg-amber-500',
  rose: 'bg-rose-500',
  emerald: 'bg-emerald-500',
  purple: 'bg-purple-500',
}
</script>
