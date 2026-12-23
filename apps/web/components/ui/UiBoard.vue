<script setup lang="ts" generic="T extends { id: number }">
import Sortable, { type SortableEvent } from 'sortablejs'

/** Columns of cards that can be dragged between and within columns, by mouse or by a long press. */
export interface BoardColumn<Item> {
  key: string
  title: string
  dot?: string
  note?: string
  items: Item[]
}

const props = defineProps<{
  columns: BoardColumn<T>[]
  label: string
  empty: string
  canMove: (item: T) => boolean
}>()
const emit = defineEmits<{ move: [drop: { item: T; column: string; orderedIds: number[] }] }>()
defineSlots<{ card(props: { item: T }): unknown; footer?(props: { column: BoardColumn<T> }): unknown }>()

const group = `board-${useId()}`
const lists = new Map<string, Sortable>()
let anchor: ChildNode | null = null

function idsOf(list: HTMLElement): number[] {
  return [...list.querySelectorAll<HTMLElement>(':scope > [data-id]')].map((el) => Number(el.dataset.id))
}

function dropped(event: SortableEvent) {
  const column = event.to.dataset.column ?? ''
  const id = Number(event.item.dataset.id)
  const orderedIds = idsOf(event.to)
  const unchanged = event.from === event.to && event.oldIndex === event.newIndex

  // Vue owns the DOM: put the card back and let the new data move it.
  event.from.insertBefore(event.item, anchor)
  const item = props.columns.flatMap((c) => c.items).find((candidate) => candidate.id === id)
  if (!unchanged && item) emit('move', { item: item as T, column, orderedIds })
}

function attach(key: string, el: Element | null) {
  const current = lists.get(key)
  if (current?.el === el) return
  current?.destroy()
  lists.delete(key)
  if (!(el instanceof HTMLElement)) return
  lists.set(key, Sortable.create(el, {
    group,
    draggable: '[data-movable="true"]',
    animation: 150,
    delay: 180,
    delayOnTouchOnly: true,
    ghostClass: 'opacity-40',
    onStart: (event) => { anchor = event.item.nextSibling },
    onEnd: dropped,
  }))
}

onBeforeUnmount(() => lists.forEach((list) => list.destroy()))
</script>

<template>
  <div class="flex gap-3 overflow-x-auto pb-3 items-stretch" tabindex="0" role="group" :aria-label="label">
    <section
      v-for="column in columns"
      :key="column.key"
      class="w-[17.5rem] shrink-0 xl:flex-1 xl:min-w-[12rem] rounded-2xl bg-slate-100/70 dark:bg-white/[0.02] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.05] p-2.5 flex flex-col"
      :aria-label="column.title"
    >
      <header class="flex items-center justify-between gap-2 px-1.5 pt-1 pb-2.5">
        <h3 class="flex items-center gap-2 min-w-0 text-xs font-bold text-slate-700 dark:text-slate-200">
          <span v-if="column.dot" class="h-2 w-2 rounded-full shrink-0" :class="column.dot" aria-hidden="true" />
          <span class="truncate">{{ column.title }}</span>
          <span class="font-semibold tabular-nums text-slate-500 dark:text-slate-400">{{ column.items.length }}</span>
        </h3>
        <span v-if="column.note" class="shrink-0 text-xs tabular-nums text-slate-500 dark:text-slate-400">{{ column.note }}</span>
      </header>

      <div class="relative flex-1 min-h-24">
        <p v-if="!column.items.length" class="absolute inset-0 h-24 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/[0.06] flex items-center justify-center text-xs text-slate-500 dark:text-slate-400" aria-hidden="true">{{ empty }}</p>
        <ul :ref="(el) => attach(column.key, el as Element | null)" :data-column="column.key" class="relative h-full min-h-24 space-y-2">
          <li v-for="item in column.items" :key="item.id" :data-id="item.id" :data-movable="canMove(item)" :class="canMove(item) ? 'cursor-grab active:cursor-grabbing' : ''">
            <slot name="card" :item="item" />
          </li>
        </ul>
      </div>
      <slot name="footer" :column="column" />
    </section>
  </div>
</template>
