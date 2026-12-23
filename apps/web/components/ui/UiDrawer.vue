<script setup lang="ts">
import { X } from 'lucide-vue-next'

/** Side panel. Keeps focus inside, closes on Escape and gives focus back when it closes. */
defineProps<{ label: string }>()
const open = defineModel<boolean>({ required: true })
const { t } = useI18n()

const panel = ref<HTMLElement | null>(null)
let previous: HTMLElement | null = null

const FOCUSABLE = 'a[href],button:not([disabled]),textarea:not([disabled]),input:not([disabled]),select:not([disabled])'

function onKey(event: KeyboardEvent) {
  // A dialog on top of the panel handles its own keys. Focus falls back to the body when the focused control is
  // disabled or removed, for example while a comment is being sent.
  const focusLost = event.target === document.body && document.querySelectorAll('[role="dialog"],[role="alertdialog"]').length === 1
  if (!panel.value || (!focusLost && !panel.value.contains(event.target as Node))) return
  if (event.key === 'Escape') {
    open.value = false
  } else if (event.key === 'Tab') {
    const nodes = [...panel.value.querySelectorAll<HTMLElement>(FOCUSABLE)]
    const [first, last] = [nodes[0], nodes[nodes.length - 1]]
    if (event.shiftKey && (document.activeElement === first || document.activeElement === panel.value)) {
      event.preventDefault()
      last?.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault()
      first?.focus()
    }
  }
}

function release() {
  document.removeEventListener('keydown', onKey)
  document.body.style.overflow = ''
}

watch(open, async (isOpen) => {
  if (!isOpen) {
    release()
    previous?.focus?.()
    return
  }
  previous = document.activeElement as HTMLElement | null
  document.body.style.overflow = 'hidden'
  document.addEventListener('keydown', onKey)
  await nextTick()
  panel.value?.focus()
}, { immediate: true })

onBeforeUnmount(release)
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-40">
      <div class="absolute inset-0 bg-slate-950/50" @click="open = false" />
      <div
        ref="panel"
        role="dialog"
        aria-modal="true"
        :aria-label="label"
        tabindex="-1"
        class="absolute inset-y-0 end-0 w-full max-w-2xl bg-white dark:bg-[#0B1120] border-s border-slate-200 dark:border-white/[0.08] shadow-2xl flex flex-col focus:outline-none animate-fade-in"
      >
        <div class="px-4 sm:px-6 h-16 shrink-0 border-b border-slate-100 dark:border-white/[0.06] flex items-center gap-3">
          <div class="flex-1 min-w-0 flex items-center gap-2"><slot name="header" /></div>
          <button type="button" class="icon-btn" :aria-label="t('work.close')" @click="open = false"><X class="w-5 h-5" aria-hidden="true" /></button>
        </div>
        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-5"><slot /></div>
      </div>
    </div>
  </Teleport>
</template>
