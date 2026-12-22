<template>
  <div class="w-full" :class="$attrs.class">
    <label v-if="label" :for="fieldId" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
      {{ label }}
      <span v-if="required" class="text-rose-500">*</span>
    </label>

    <div class="relative">
      <div v-if="$slots.prefix" class="absolute inset-y-0 start-0 ps-3 flex items-center pointer-events-none text-slate-400">
        <slot name="prefix" />
      </div>

      <input
        v-bind="controlAttrs"
        :id="fieldId"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :aria-invalid="error ? true : undefined"
        :aria-describedby="error ? `${fieldId}-error` : undefined"
        :class="[
          'block w-full text-sm rounded-xl shadow-soft dark:shadow-none transition-[border-color,box-shadow] duration-150 focus:outline-none focus:ring-4 disabled:bg-slate-50 disabled:dark:bg-white/[0.02] disabled:opacity-60 disabled:cursor-not-allowed',
          $slots.prefix ? 'ps-9' : 'ps-3.5',
          $slots.suffix ? 'pe-9' : 'pe-3.5',
          'py-2.5',
          error
            ? 'border-rose-500 text-rose-900 dark:text-rose-200 placeholder-rose-300 focus:ring-rose-500/15 border bg-white dark:bg-white/[0.03]'
            : 'border-slate-200 dark:border-white/[0.08] bg-white dark:bg-white/[0.03] text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 hover:border-slate-300 dark:hover:border-white/[0.14] focus:ring-primary-500/15 focus:border-primary-500 border',
        ]"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        @blur="$emit('blur', $event)"
      />

      <div v-if="$slots.suffix" class="absolute inset-y-0 end-0 pe-3 flex items-center text-slate-400">
        <slot name="suffix" />
      </div>
    </div>

    <p v-if="error" :id="`${fieldId}-error`" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error }}</p>
    <p v-else-if="hint" class="mt-1 text-xs text-slate-400 dark:text-slate-500">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
interface Props {
  modelValue?: string | number
  label?: string
  id?: string
  type?: string
  placeholder?: string
  disabled?: boolean
  required?: boolean
  error?: string
  hint?: string
}

const props = withDefaults(defineProps<Props>(), {
  type: 'text',
  disabled: false,
  required: false,
})

// Native attributes (dir, min, maxlength, autocomplete...) belong on the control; class stays on the wrapper.
defineOptions({ inheritAttrs: false })
const attrs = useAttrs()
const controlAttrs = computed(() => ({ ...attrs, class: undefined }))

// Without an explicit id the label would not be tied to its control.
const autoId = useId()
const fieldId = computed(() => props.id ?? autoId)

defineEmits<{
  (e: 'update:modelValue', value: string | number): void
  (e: 'blur', event: FocusEvent): void
}>()
</script>
