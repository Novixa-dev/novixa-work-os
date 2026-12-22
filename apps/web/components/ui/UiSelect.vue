<template>
  <div class="w-full" :class="$attrs.class">
    <label v-if="label" :for="fieldId" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
      {{ label }}
      <span v-if="required" class="text-rose-500">*</span>
    </label>

    <div class="relative">
      <select
        v-bind="controlAttrs"
        :id="fieldId"
        :value="modelValue"
        :disabled="disabled"
        :required="required"
        :aria-invalid="error ? true : undefined"
        :aria-describedby="error ? `${fieldId}-error` : undefined"
        :class="[
          'block w-full text-sm rounded-xl shadow-soft dark:shadow-none transition-[border-color,box-shadow] duration-150 focus:outline-none focus:ring-4 disabled:bg-slate-50 disabled:dark:bg-white/[0.02] disabled:opacity-60 disabled:cursor-not-allowed',
          'ps-3.5 pe-9 py-2.5 appearance-none',
          error
            ? 'border-rose-500 text-rose-900 dark:text-rose-200 focus:ring-rose-500/15 border bg-white dark:bg-white/[0.03]'
            : 'border-slate-200 dark:border-white/[0.08] bg-white dark:bg-[#0F1628] text-slate-900 dark:text-slate-100 hover:border-slate-300 dark:hover:border-white/[0.14] focus:ring-primary-500/15 focus:border-primary-500 border',
        ]"
        @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
      >
        <option v-if="placeholder" value="" disabled selected>{{ placeholder }}</option>
        <option
          v-for="opt in normalizedOptions"
          :key="opt.value"
          :value="opt.value"
        >
          {{ opt.label }}
        </option>
      </select>

      <div class="absolute inset-y-0 end-0 pe-2.5 flex items-center pointer-events-none text-slate-400">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
      </div>
    </div>

    <p v-if="error" :id="`${fieldId}-error`" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
interface Option {
  label: string
  value: string | number
}

interface Props {
  modelValue?: string | number
  label?: string
  id?: string
  options: (Option | string | number)[]
  placeholder?: string
  disabled?: boolean
  required?: boolean
  error?: string
}

const props = withDefaults(defineProps<Props>(), {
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
}>()

const normalizedOptions = computed<Option[]>(() => {
  return props.options.map(opt => {
    if (typeof opt === 'object' && opt !== null) {
      return opt
    }
    return { label: String(opt), value: opt }
  })
})
</script>
