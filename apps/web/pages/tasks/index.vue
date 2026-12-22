<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
      <div class="flex items-start gap-3.5">
        <div class="hidden sm:flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500/15 to-brand-teal/10 ring-1 ring-inset ring-primary-500/20 text-primary-600 dark:text-primary-400">
          <ListTodo class="w-6 h-6" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
            {{ t('tasks.title') }}
            <span
              v-if="!loading"
              class="inline-flex items-center h-6 px-2 rounded-full text-xs font-semibold tabular-nums bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-white/[0.05] dark:text-slate-300 dark:ring-white/[0.08]"
            >
              {{ tasksTotal }}
            </span>
          </h1>
          <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">
            {{ isRtl ? 'إدارة وتتبع المهام اليومية، التعيينات، وموانع العمل' : 'Track sprint tasks, assignments, and blocking dependencies' }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <!-- List / Kanban View Switcher -->
        <div
          class="flex items-center h-10 p-1 gap-0.5 rounded-xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.06]"
          role="group"
          :aria-label="isRtl ? 'طريقة العرض' : 'View mode'"
        >
          <button
            v-for="vm in viewModes"
            :key="vm.value"
            type="button"
            :aria-pressed="viewMode === vm.value"
            :class="[
              'h-8 px-3 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5',
              viewMode === vm.value
                ? 'bg-white dark:bg-white/[0.1] text-slate-900 dark:text-white shadow-soft'
                : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200',
            ]"
            @click="viewMode = vm.value"
          >
            <component :is="vm.icon" class="w-4 h-4" aria-hidden="true" />
            <span class="hidden sm:inline">{{ vm.label }}</span>
          </button>
        </div>

        <UiButton v-if="!isGuest" variant="primary" @click="createTaskModalOpen = true">
          <template #prefix>
            <Plus class="w-4 h-4" aria-hidden="true" />
          </template>
          {{ t('tasks.create_task') }}
        </UiButton>
      </div>
    </div>

    <!-- Filters Bar -->
    <div class="surface flex flex-col lg:flex-row lg:items-center gap-2.5 p-2.5">
      <div class="flex-1 min-w-0">
        <UiInput
          v-model="searchQuery"
          :placeholder="isRtl ? 'بحث في المهام بالرمز أو العنوان...' : 'Search tasks by code or title...'"
          @input="loadTasks"
        >
          <template #prefix>
            <Search class="w-4 h-4" aria-hidden="true" />
          </template>
        </UiInput>
      </div>

      <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5">
        <div class="sm:w-44">
          <UiSelect
            v-model="filterStatus"
            :options="statusFilterOptions"
            @change="loadTasks"
          />
        </div>

        <div class="sm:w-44">
          <UiSelect
            v-model="filterPriority"
            :options="priorityFilterOptions"
            @change="loadTasks"
          />
        </div>

        <button
          type="button"
          :aria-pressed="onlyUnassigned"
          class="col-span-2 sm:col-span-1 h-[42px] px-3.5 inline-flex items-center justify-center gap-2 text-xs font-semibold rounded-xl border transition-all whitespace-nowrap"
          :class="onlyUnassigned
            ? 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30'
            : 'bg-white dark:bg-white/[0.03] text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/[0.08] hover:border-slate-300 dark:hover:border-white/[0.14] shadow-soft dark:shadow-none'"
          @click="onlyUnassigned = !onlyUnassigned; loadTasks()"
        >
          <Hand class="w-4 h-4" aria-hidden="true" />
          {{ isRtl ? 'المتاحة للاستلام' : 'Available to take' }}
        </button>
      </div>
    </div>

    <!-- Loading State (skeleton rows) -->
    <div v-if="loading" class="surface overflow-hidden" role="status" aria-live="polite">
      <span class="sr-only">{{ t('app.loading') }}</span>
      <div class="divide-y divide-slate-100 dark:divide-white/[0.05]" aria-hidden="true">
        <div v-for="n in 6" :key="n" class="px-5 py-4 flex items-center gap-4">
          <div class="skeleton h-5 w-5 rounded-full" />
          <div class="flex-1 space-y-2">
            <div class="skeleton h-4 w-2/5" />
            <div class="skeleton h-3 w-1/4" />
          </div>
          <div class="skeleton h-5 w-14 rounded-full" />
          <div class="skeleton h-5 w-16 rounded-full" />
        </div>
      </div>
    </div>

    <!-- View Mode 1: LIST VIEW -->
    <div v-else-if="viewMode === 'list'" class="surface overflow-hidden">
      <div v-if="tasks.length === 0" class="py-16 px-8 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 dark:bg-white/[0.04] ring-1 ring-inset ring-slate-200 dark:ring-white/[0.06]">
          <ListTodo class="w-7 h-7 text-slate-400 dark:text-slate-500" aria-hidden="true" />
        </div>
        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ t('tasks.empty_tasks') }}</p>
      </div>

      <div v-else class="divide-y divide-slate-100 dark:divide-white/[0.05]">
        <div
          v-for="task in tasks"
          :key="task.id"
          class="group relative px-5 py-3.5 hover:bg-slate-50/80 dark:hover:bg-white/[0.025] flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-colors cursor-pointer focus-visible:bg-slate-50 dark:focus-visible:bg-white/[0.03]"
          tabindex="0"
          role="button"
          :aria-label="`${task.code} — ${loc(task, 'title')}`"
          @click="openTaskDrawer(task)"
          @keydown.enter.self.prevent="openTaskDrawer(task)"
          @keydown.space.self.prevent="openTaskDrawer(task)"
        >
          <!-- Priority rail -->
          <span class="absolute inset-y-3 start-0 w-[3px] rounded-full" :class="priorityRail(task.priority)" aria-hidden="true" />

          <div class="flex items-start sm:items-center gap-3 min-w-0">
            <component
              :is="statusIcon(task.status)"
              class="w-[18px] h-[18px] shrink-0 mt-0.5 sm:mt-0"
              :class="statusIconClass(task.status)"
              aria-hidden="true"
            />
            <div class="min-w-0">
              <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate group-hover:text-primary-700 dark:group-hover:text-primary-300 transition-colors">
                {{ loc(task, 'title') }}
              </h3>
              <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                <span class="font-mono font-semibold text-slate-400 dark:text-slate-500" dir="ltr">{{ task.code }}</span>
                <span v-if="task.project" class="inline-flex items-center gap-1 font-medium text-primary-600 dark:text-primary-400 min-w-0">
                  <FolderKanban class="w-3 h-3 shrink-0" aria-hidden="true" />
                  <span class="truncate max-w-[180px]">{{ loc(task.project, 'name') }}</span>
                </span>
                <span v-if="task.assignee" class="inline-flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
                  <span class="h-4 w-4 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-200 text-[9px] font-bold flex items-center justify-center" aria-hidden="true">
                    {{ task.assignee.name?.charAt(0) }}
                  </span>
                  {{ task.assignee.name }}
                  <span v-if="task.is_taken" class="inline-flex items-center h-[18px] px-1.5 rounded bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 ring-1 ring-inset ring-blue-600/15 dark:ring-blue-400/20 font-semibold">
                    {{ isRtl ? 'قيد العمل الآن' : 'In progress' }}
                  </span>
                </span>
                <span v-else class="inline-flex items-center h-[18px] px-1.5 rounded bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/15 dark:ring-emerald-400/20 font-semibold">
                  {{ isRtl ? 'متاحة' : 'Available' }}
                </span>
                <span
                  v-if="task.due_date"
                  class="inline-flex items-center gap-1 tabular-nums"
                  :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-bold' : ''"
                >
                  <CalendarDays class="w-3 h-3" aria-hidden="true" />
                  <span dir="ltr">{{ task.due_date }}</span>
                </span>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-1.5 ms-[30px] sm:ms-0 shrink-0">
            <UiBadge :priority="task.priority">
              {{ t(`priority.${task.priority}`) }}
            </UiBadge>

            <UiBadge :status="task.status" dot>
              {{ t(`status.${task.status}`) }}
            </UiBadge>

            <component :is="isRtl ? ChevronLeft : ChevronRight" class="hidden sm:block w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-slate-500 transition-colors" aria-hidden="true" />
          </div>
        </div>
      </div>
    </div>

    <!-- View Mode 2: KANBAN BOARD -->
    <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <section
        v-for="col in kanbanColumns"
        :key="col.status"
        class="rounded-2xl bg-slate-100/70 dark:bg-white/[0.02] ring-1 ring-inset ring-slate-200/80 dark:ring-white/[0.05] p-2.5 flex flex-col min-h-[520px]"
        :aria-label="col.title"
      >
        <!-- Column Header -->
        <div class="flex items-center justify-between px-2 pt-1 pb-3">
          <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full ring-4" :class="[col.dotClass, col.ringClass]" />
            <h3 class="text-xs font-bold text-slate-700 dark:text-slate-200 uppercase tracking-wider">
              {{ col.title }}
            </h3>
          </div>
          <span class="inline-flex items-center justify-center min-w-[24px] h-5 px-1.5 rounded-full text-[10px] font-bold tabular-nums bg-white dark:bg-white/[0.06] text-slate-600 dark:text-slate-300 ring-1 ring-inset ring-slate-200 dark:ring-white/[0.08]">
            {{ getTasksByStatus(col.status).length }}
          </span>
        </div>

        <!-- Task Cards in Column -->
        <div class="flex-1 space-y-2 overflow-y-auto">
          <div
            v-if="getTasksByStatus(col.status).length === 0"
            class="h-24 rounded-xl border-2 border-dashed border-slate-200 dark:border-white/[0.06] flex items-center justify-center text-[11px] text-slate-400 dark:text-slate-500"
          >
            {{ isRtl ? 'لا توجد مهام' : 'No tasks' }}
          </div>
          <div
            v-for="task in getTasksByStatus(col.status)"
            :key="task.id"
            class="group relative p-3.5 bg-white dark:bg-[#0F1628] border border-slate-200/80 dark:border-white/[0.06] rounded-xl shadow-soft dark:shadow-none hover:shadow-card hover:border-slate-300 dark:hover:border-white/[0.12] hover:-translate-y-px transition-all cursor-pointer"
            tabindex="0"
            role="button"
            :aria-label="`${task.code} — ${loc(task, 'title')}`"
            @click="openTaskDrawer(task)"
            @keydown.enter.self.prevent="openTaskDrawer(task)"
            @keydown.space.self.prevent="openTaskDrawer(task)"
          >
            <div class="flex items-center justify-between gap-2 mb-2">
              <span class="text-[11px] font-mono font-semibold text-slate-400 dark:text-slate-500" dir="ltr">{{ task.code }}</span>
              <UiBadge :priority="task.priority" size="sm">
                {{ t(`priority.${task.priority}`) }}
              </UiBadge>
            </div>

            <h4 class="text-[13px] font-semibold leading-snug text-slate-900 dark:text-slate-100 line-clamp-2">
              {{ loc(task, 'title') }}
            </h4>

            <div v-if="task.project" class="mt-2 inline-flex items-center gap-1 max-w-full text-[11px] font-medium text-primary-600 dark:text-primary-400">
              <FolderKanban class="w-3 h-3 shrink-0" aria-hidden="true" />
              <span class="truncate">{{ loc(task.project, 'name') }}</span>
            </div>
            <div v-else class="mt-2 text-[11px] text-slate-400">{{ isRtl ? 'مستقلة' : 'Standalone' }}</div>

            <div class="mt-3 pt-2.5 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
              <span v-if="task.assignee" class="inline-flex items-center gap-1.5 min-w-0" :title="task.assignee.name">
                <span class="h-5 w-5 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-200 text-[10px] font-bold flex items-center justify-center" aria-hidden="true">
                  {{ task.assignee.name?.charAt(0) }}
                </span>
                <span class="truncate max-w-[90px]">{{ task.assignee.name }}</span>
              </span>
              <span v-else class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
                <Hand class="w-3 h-3" aria-hidden="true" />
                {{ isRtl ? 'متاحة' : 'Available' }}
              </span>
              <span
                v-if="task.due_date"
                class="inline-flex items-center gap-1 tabular-nums shrink-0"
                :class="task.is_overdue ? 'text-rose-600 dark:text-rose-400 font-bold' : ''"
              >
                <CalendarDays class="w-3 h-3" aria-hidden="true" />
                <span dir="ltr">{{ task.due_date }}</span>
              </span>
            </div>
          </div>
        </div>
      </section>
    </div>

    <UiLoadMore :shown="tasks.length" :total="tasksTotal" :loading="loadingMore" @more="loadMoreTasks" />

    <!-- Task Detail Drawer (Slide-over) -->
    <Teleport to="body">
      <div v-if="selectedTask" class="fixed inset-0 z-50 overflow-hidden" @keydown.esc="closeDrawer">
        <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-[6px] transition-opacity" @click="closeDrawer" />

        <div class="fixed inset-y-0 end-0 max-w-full flex ps-10">
          <div
            class="w-screen max-w-xl bg-white dark:bg-[#0B1120] border-s border-slate-200 dark:border-white/[0.08] shadow-2xl dark:shadow-black/60 flex flex-col animate-fade-in"
            role="dialog"
            aria-modal="true"
            aria-labelledby="task-drawer-title"
          >
            <!-- Drawer Header -->
            <div class="px-6 h-16 shrink-0 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-3">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex items-center h-6 px-2 rounded-md text-xs font-mono font-bold bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-600/15 dark:bg-primary-500/10 dark:text-primary-300 dark:ring-primary-400/20" dir="ltr">
                  {{ selectedTask.code }}
                </span>
                <UiBadge :status="selectedTask.status" dot>
                  {{ t(`status.${selectedTask.status}`) }}
                </UiBadge>
              </div>

              <div class="flex items-center gap-1.5">
                <!-- Status changer -->
                <div class="relative">
                  <select
                    :value="selectedTask.status"
                    class="field h-9 ps-3 pe-8 text-xs font-semibold appearance-none cursor-pointer dark:bg-[#0F1628]"
                    :aria-label="isRtl ? 'تغيير الحالة' : 'Change status'"
                    @change="handleStatusChange(($event.target as HTMLSelectElement).value)"
                  >
                    <option value="todo">{{ t('status.todo') }}</option>
                    <option value="in_progress">{{ t('status.in_progress') }}</option>
                    <option value="in_review">{{ t('status.in_review') }}</option>
                    <option value="done">{{ t('status.done') }}</option>
                  </select>
                  <ChevronDown class="w-3.5 h-3.5 text-slate-400 absolute top-1/2 -translate-y-1/2 end-2.5 pointer-events-none" aria-hidden="true" />
                </div>

                <button
                  type="button"
                  class="icon-btn"
                  @click="closeDrawer"
                >
                  <span class="sr-only">{{ isRtl ? 'إغلاق' : 'Close' }}</span>
                  <X class="w-5 h-5" aria-hidden="true" />
                </button>
              </div>
            </div>

            <!-- Drawer Body -->
            <div class="flex-1 overflow-y-auto px-6 py-6 space-y-7">
              <!-- Title & Meta -->
              <div>
                <h2 id="task-drawer-title" class="text-xl font-bold tracking-tight text-slate-900 dark:text-white leading-snug">
                  {{ loc(selectedTask, 'title') }}
                </h2>
                <p v-if="loc(selectedTask, 'description')" class="text-[13px] text-slate-600 dark:text-slate-300 mt-2.5 whitespace-pre-line leading-relaxed">
                  {{ loc(selectedTask, 'description') }}
                </p>
              </div>

              <!-- Metadata Grid -->
              <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-slate-200/70 dark:bg-white/[0.06] ring-1 ring-slate-200/70 dark:ring-white/[0.06] text-xs">
                <div class="bg-slate-50 dark:bg-[#0D1322] p-3.5">
                  <dt class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 mb-1.5">
                    <FolderKanban class="w-3.5 h-3.5" aria-hidden="true" />
                    {{ t('tasks.project') }}
                  </dt>
                  <dd class="font-semibold text-slate-800 dark:text-slate-100">
                    {{ selectedTask.project ? loc(selectedTask.project, 'name') : (isRtl ? 'بدون مشروع' : 'None') }}
                  </dd>
                </div>
                <div class="bg-slate-50 dark:bg-[#0D1322] p-3.5">
                  <dt class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 mb-1.5">
                    <UserRound class="w-3.5 h-3.5" aria-hidden="true" />
                    {{ t('tasks.assignee') }}
                  </dt>
                  <dd>
                    <span class="font-semibold text-slate-800 dark:text-slate-100">
                      {{ selectedTask.assignee ? selectedTask.assignee.name : (isRtl ? 'غير معين' : 'Unassigned') }}
                    </span>
                    <div v-if="!isGuest && !['done', 'cancelled'].includes(selectedTask.status)" class="mt-2">
                      <button
                        v-if="!selectedTask.assignee_id"
                        type="button"
                        class="inline-flex items-center gap-1.5 h-7 px-2.5 text-[11px] font-semibold rounded-lg bg-primary-600 text-white hover:bg-primary-700 shadow-soft disabled:opacity-50 transition-colors"
                        :disabled="claiming"
                        @click="claimTask"
                      >
                        <Hand class="w-3.5 h-3.5" aria-hidden="true" />
                        {{ isRtl ? 'استلام المهمة' : 'Take this task' }}
                      </button>
                      <button
                        v-else-if="selectedTask.assignee_id === currentUser?.id"
                        type="button"
                        class="inline-flex items-center gap-1.5 h-7 px-2.5 text-[11px] font-semibold rounded-lg border border-slate-200 dark:border-white/[0.1] bg-white dark:bg-transparent text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.05] disabled:opacity-50 transition-colors"
                        :disabled="claiming"
                        @click="releaseTask"
                      >
                        <Undo2 class="w-3.5 h-3.5" aria-hidden="true" />
                        {{ isRtl ? 'إعادة للقائمة' : 'Release' }}
                      </button>
                      <span v-else class="block text-[11px] leading-relaxed text-blue-600 dark:text-blue-300">
                        {{ isRtl ? 'قيد العمل بواسطة زميل — لا تكرر الجهد' : 'A teammate is on it — avoid duplicate work' }}
                      </span>
                    </div>
                  </dd>
                </div>
                <div class="bg-slate-50 dark:bg-[#0D1322] p-3.5">
                  <dt class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 mb-1.5">
                    <Flag class="w-3.5 h-3.5" aria-hidden="true" />
                    {{ t('tasks.priority') }}
                  </dt>
                  <dd>
                    <UiBadge :priority="selectedTask.priority">
                      {{ t(`priority.${selectedTask.priority}`) }}
                    </UiBadge>
                  </dd>
                </div>
                <div class="bg-slate-50 dark:bg-[#0D1322] p-3.5">
                  <dt class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 mb-1.5">
                    <CalendarDays class="w-3.5 h-3.5" aria-hidden="true" />
                    {{ t('tasks.due_date') }}
                  </dt>
                  <dd class="font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                    {{ selectedTask.due_date || (isRtl ? 'غير محدد' : 'No date') }}
                  </dd>
                </div>
              </dl>

              <!-- Subtasks Section -->
              <section>
                <div class="flex items-center justify-between mb-3">
                  <h3 class="flex items-center gap-2 text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider">
                    <ListChecks class="w-4 h-4 text-slate-400" aria-hidden="true" />
                    {{ t('tasks.subtasks') }}
                  </h3>
                  <span
                    v-if="selectedTask.subtasks?.length"
                    class="text-[11px] font-semibold tabular-nums text-slate-500 dark:text-slate-400"
                    dir="ltr"
                  >
                    {{ selectedTask.subtasks.filter((s: any) => s.status === 'done').length }}/{{ selectedTask.subtasks.length }}
                  </span>
                </div>

                <ul v-if="selectedTask.subtasks && selectedTask.subtasks.length > 0" class="space-y-1.5 mb-3">
                  <li
                    v-for="sub in selectedTask.subtasks"
                    :key="sub.id"
                    class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.03] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.04] text-xs flex items-center justify-between gap-3"
                  >
                    <span class="flex items-center gap-2 min-w-0">
                      <component :is="statusIcon(sub.status)" class="w-4 h-4 shrink-0" :class="statusIconClass(sub.status)" aria-hidden="true" />
                      <span class="truncate text-slate-800 dark:text-slate-200" :class="sub.status === 'done' ? 'line-through text-slate-400 dark:text-slate-500' : ''">{{ loc(sub, 'title') }}</span>
                    </span>
                    <UiBadge :status="sub.status">{{ t(`status.${sub.status}`) }}</UiBadge>
                  </li>
                </ul>

                <!-- Add subtask input -->
                <form class="flex items-center gap-2" @submit.prevent="addSubtask">
                  <div class="relative flex-1">
                    <Plus class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3 pointer-events-none" aria-hidden="true" />
                    <input
                      v-model="newSubtaskTitle"
                      type="text"
                      :placeholder="isRtl ? 'إضافة مهمة فرعية جديدة...' : 'Add a new subtask...'"
                      :aria-label="isRtl ? 'إضافة مهمة فرعية جديدة' : 'Add a new subtask'"
                      class="field h-9 ps-9 pe-3 text-xs"
                    />
                  </div>
                  <UiButton size="sm" type="submit" class="h-9">{{ isRtl ? 'إضافة' : 'Add' }}</UiButton>
                </form>
              </section>

              <!-- Comments Section -->
              <section>
                <h3 class="flex items-center gap-2 text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-3">
                  <MessageSquare class="w-4 h-4 text-slate-400" aria-hidden="true" />
                  {{ t('tasks.comments') }}
                  <span v-if="selectedTask.comments?.length" class="text-slate-400 font-semibold tabular-nums">({{ selectedTask.comments.length }})</span>
                </h3>

                <ul v-if="selectedTask.comments && selectedTask.comments.length > 0" class="space-y-3 mb-4">
                  <li
                    v-for="comment in selectedTask.comments"
                    :key="comment.id"
                    class="flex items-start gap-3"
                  >
                    <span class="h-8 w-8 shrink-0 rounded-full bg-gradient-to-br from-primary-100 to-slate-100 dark:from-primary-500/20 dark:to-white/[0.04] text-[11px] font-bold text-primary-700 dark:text-primary-200 flex items-center justify-center" aria-hidden="true">
                      {{ comment.user?.name?.charAt(0) }}
                    </span>
                    <div class="flex-1 min-w-0 px-3.5 py-2.5 rounded-2xl rounded-ss-md bg-slate-50 dark:bg-white/[0.03] ring-1 ring-inset ring-slate-100 dark:ring-white/[0.05] text-xs">
                      <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ comment.user.name }}</span>
                        <span class="text-[10px] text-slate-400 dark:text-slate-500 tabular-nums">{{ formatCommentTime(comment.created_at) }}</span>
                      </div>
                      <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                        {{ comment.comment }}
                      </p>
                    </div>
                  </li>
                </ul>

                <!-- Add comment form -->
                <form class="space-y-2" @submit.prevent="postComment">
                  <UiTextarea
                    v-model="newCommentText"
                    :placeholder="t('tasks.add_comment')"
                    :rows="2"
                  />
                  <div class="flex justify-end">
                    <UiButton size="sm" variant="primary" type="submit">
                      <template #prefix>
                        <Send class="w-3.5 h-3.5 rtl:-scale-x-100" aria-hidden="true" />
                      </template>
                      {{ t('tasks.send_comment') }}
                    </UiButton>
                  </div>
                </form>
              </section>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Create Task Modal -->
    <UiModal
      v-model="createTaskModalOpen"
      :title="t('tasks.create_task')"
      @close="createTaskModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="handleCreateTask">
        <UiInput
          v-model="createForm.title_ar"
          :label="t('tasks.task_title')"
          placeholder="مثال: ترقية معمارية قواعد البيانات..."
          required
        />

        <div class="grid grid-cols-2 gap-3">
          <UiSelect
            v-model="createForm.project_id"
            :label="t('tasks.project')"
            :options="projectOptions"
            :placeholder="isRtl ? 'بدون مشروع' : 'No Project'"
          />
          <UiSelect
            v-model="createForm.priority"
            :label="t('tasks.priority')"
            :options="priorityOptions"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <UiSelect
            v-model="createForm.assignee_id"
            :label="t('tasks.assignee')"
            :options="userOptions"
            :placeholder="isRtl ? 'غير معين' : 'Unassigned'"
          />
          <UiInput
            v-model="createForm.due_date"
            type="date"
            :label="t('tasks.due_date')"
          />
        </div>

        <UiTextarea
          v-model="createForm.description_ar"
          :label="t('tasks.description')"
          :rows="3"
        />

        <div class="pt-2 flex justify-end gap-2.5">
          <UiButton variant="outline" type="button" @click="createTaskModalOpen = false">
            {{ isRtl ? 'إلغاء' : 'Cancel' }}
          </UiButton>
          <UiButton variant="primary" type="submit" :loading="creating">
            {{ isRtl ? 'إنشاء المهمة' : 'Create Task' }}
          </UiButton>
        </div>
      </form>
    </UiModal>
  </div>
</template>

<script setup lang="ts">
import type { Component } from 'vue'
import {
  CalendarDays,
  CheckCircle2,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Circle,
  CircleDashed,
  CircleDot,
  Columns3,
  Eye,
  Flag,
  FolderKanban,
  Hand,
  List,
  ListChecks,
  ListTodo,
  MessageSquare,
  Plus,
  Search,
  Send,
  Undo2,
  UserRound,
  X,
  CircleX,
} from 'lucide-vue-next'
import UiBadge from '~/components/ui/UiBadge.vue'
import UiButton from '~/components/ui/UiButton.vue'
import UiInput from '~/components/ui/UiInput.vue'
import UiModal from '~/components/ui/UiModal.vue'
import UiSelect from '~/components/ui/UiSelect.vue'
import UiTextarea from '~/components/ui/UiTextarea.vue'

const { t, isRtl } = useI18n()
const { isGuest, user: currentUser } = useAuth()
const onlyUnassigned = ref(false)
const claiming = ref(false)
const api = useApi()
const route = useRoute()

const viewMode = ref<'list' | 'kanban'>('list')
const loading = ref(true)
const tasks = ref<any[]>([])

const searchQuery = ref('')
const filterStatus = ref('')
const filterPriority = ref('')

const createTaskModalOpen = ref(false)
const creating = ref(false)
const selectedTask = ref<any | null>(null)
const newSubtaskTitle = ref('')
const newCommentText = ref('')

const projectOptions = ref<any[]>([])
const userOptions = ref<any[]>([])

const createForm = ref({
  title_ar: '',
  project_id: '',
  priority: 'medium',
  assignee_id: '',
  due_date: '',
  description_ar: '',
})

const kanbanColumns = computed(() => [
  { status: 'todo', title: t('status.todo'), dotClass: 'bg-teal-500', ringClass: 'ring-teal-500/15' },
  { status: 'in_progress', title: t('status.in_progress'), dotClass: 'bg-blue-500', ringClass: 'ring-blue-500/15' },
  { status: 'in_review', title: t('status.in_review'), dotClass: 'bg-amber-500', ringClass: 'ring-amber-500/15' },
  { status: 'done', title: t('status.done'), dotClass: 'bg-emerald-500', ringClass: 'ring-emerald-500/15' },
])

// --- Presentation helpers -------------------------------------------------

const viewModes = computed<{ value: 'list' | 'kanban'; label: string; icon: Component }[]>(() => [
  { value: 'list', label: t('tasks.list_view'), icon: List },
  { value: 'kanban', label: t('tasks.kanban_view'), icon: Columns3 },
])

/** Bilingual field with fallback, e.g. loc(task, 'title') -> title_ar / title_en. */
function loc(obj: any, base: string): string {
  if (!obj) return ''
  const ar = obj[`${base}_ar`]
  const en = obj[`${base}_en`]
  return (isRtl.value ? (ar || en) : (en || ar)) || ''
}

function priorityRail(priority: string): string {
  switch (priority) {
    case 'urgent': return 'bg-rose-500'
    case 'high': return 'bg-amber-500'
    case 'medium': return 'bg-blue-500/60'
    default: return 'bg-transparent'
  }
}

function statusIcon(status: string): Component {
  switch (status) {
    case 'done': return CheckCircle2
    case 'in_progress': return CircleDot
    case 'in_review': return Eye
    case 'cancelled': return CircleX
    case 'backlog': return CircleDashed
    default: return Circle
  }
}

function statusIconClass(status: string): string {
  switch (status) {
    case 'done': return 'text-emerald-500'
    case 'in_progress': return 'text-blue-500'
    case 'in_review': return 'text-amber-500'
    case 'cancelled': return 'text-rose-500'
    default: return 'text-slate-400 dark:text-slate-500'
  }
}

const statusFilterOptions = computed(() => [
  { label: isRtl.value ? 'كافة الحالات' : 'All Statuses', value: '' },
  { label: t('status.todo'), value: 'todo' },
  { label: t('status.in_progress'), value: 'in_progress' },
  { label: t('status.in_review'), value: 'in_review' },
  { label: t('status.done'), value: 'done' },
])

const priorityFilterOptions = computed(() => [
  { label: isRtl.value ? 'كافة الأولويات' : 'All Priorities', value: '' },
  { label: t('priority.urgent'), value: 'urgent' },
  { label: t('priority.high'), value: 'high' },
  { label: t('priority.medium'), value: 'medium' },
  { label: t('priority.low'), value: 'low' },
])

const priorityOptions = computed(() => [
  { label: t('priority.low'), value: 'low' },
  { label: t('priority.medium'), value: 'medium' },
  { label: t('priority.high'), value: 'high' },
  { label: t('priority.urgent'), value: 'urgent' },
])

onMounted(async () => {
  await Promise.all([loadTasks(), loadLookups()])

  // Check URL query code
  if (route.query.code) {
    const code = route.query.code as string
    const match = tasks.value.find(t => t.code === code)
    if (match) {
      openTaskDrawer(match)
    }
  }
})

const tasksTotal = ref(0)
const tasksPage = ref(1)
const loadingMore = ref(false)

function taskQueryUrl(page: number) {
  let url = `/tasks?page=${page}&per_page=50&`
  if (searchQuery.value) url += `search=${encodeURIComponent(searchQuery.value)}&`
  if (filterStatus.value) url += `status=${filterStatus.value}&`
  if (filterPriority.value) url += `priority=${filterPriority.value}&`
  if (onlyUnassigned.value) url += 'unassigned=1&'
  return url
}

async function loadTasks() {
  loading.value = true
  try {
    const res = await api.get<{ data: any[]; meta?: { total: number } }>(taskQueryUrl(1))
    tasks.value = res.data || []
    tasksTotal.value = res.meta?.total ?? tasks.value.length
    tasksPage.value = 1
  } catch (e) {
  } finally {
    loading.value = false
  }
}

async function loadMoreTasks() {
  loadingMore.value = true
  try {
    const res = await api.get<{ data: any[]; meta?: { total: number } }>(taskQueryUrl(tasksPage.value + 1))
    tasks.value = [...tasks.value, ...(res.data || [])]
    tasksTotal.value = res.meta?.total ?? tasksTotal.value
    tasksPage.value++
  } catch (e) {
  } finally {
    loadingMore.value = false
  }
}

async function loadLookups() {
  try {
    const [projRes, userRes] = await Promise.all([
      api.get<{ data: any[] }>('/projects'),
      api.get<{ data: any[] }>('/users'),
    ])

    projectOptions.value = (projRes.data || []).map(p => ({
      label: `${p.code} - ${p.name_ar}`,
      value: p.id,
    }))

    userOptions.value = (userRes.data || []).map(u => ({
      label: u.name,
      value: u.id,
    }))
  } catch (e) {}
}

function getTasksByStatus(status: string) {
  return tasks.value.filter(t => t.status === status)
}

async function openTaskDrawer(task: any) {
  try {
    const res = await api.get<{ task: any }>(`/tasks/${task.id}`)
    selectedTask.value = res.task
  } catch (e) {
    selectedTask.value = task
  }
}

function closeDrawer() {
  selectedTask.value = null
}

function applyTaskUpdate(updated: any) {
  if (!updated || !selectedTask.value) return
  Object.assign(selectedTask.value, updated)
  const idx = tasks.value.findIndex(x => x.id === updated.id)
  if (idx !== -1) tasks.value[idx] = { ...tasks.value[idx], ...updated }
}

async function claimTask() {
  if (!selectedTask.value || claiming.value) return
  claiming.value = true
  try {
    const res = await api.post<{ task: any }>(`/tasks/${selectedTask.value.id}/claim`)
    applyTaskUpdate(res.task)
  } catch {
    // 409 (taken by a teammate): useApi already toasted the owner's name; refresh to show the truth.
    await openTaskDrawer(selectedTask.value)
    await loadTasks()
  } finally {
    claiming.value = false
  }
}

async function releaseTask() {
  if (!selectedTask.value || claiming.value) return
  claiming.value = true
  try {
    const res = await api.post<{ task: any }>(`/tasks/${selectedTask.value.id}/release`)
    applyTaskUpdate(res.task)
  } catch {
    // error toast shown by useApi
  } finally {
    claiming.value = false
  }
}

async function handleStatusChange(newStatus: string) {
  if (!selectedTask.value) return
  try {
    await api.patch(`/tasks/${selectedTask.value.id}/status`, { status: newStatus })
    selectedTask.value.status = newStatus
    const t = tasks.value.find(x => x.id === selectedTask.value.id)
    if (t) t.status = newStatus
  } catch (e) {}
}

async function addSubtask() {
  if (!newSubtaskTitle.value.trim() || !selectedTask.value) return
  try {
    const res = await api.post<{ task: any }>('/tasks', {
      title_ar: newSubtaskTitle.value.trim(),
      parent_id: selectedTask.value.id,
      project_id: selectedTask.value.project_id,
      status: 'todo',
    })

    if (!selectedTask.value.subtasks) selectedTask.value.subtasks = []
    selectedTask.value.subtasks.push(res.task)
    newSubtaskTitle.value = ''
  } catch (e) {}
}

async function postComment() {
  if (!newCommentText.value.trim() || !selectedTask.value) return
  try {
    const res = await api.post<{ comment: any }>(`/tasks/${selectedTask.value.id}/comments`, {
      comment: newCommentText.value.trim(),
    })

    if (!selectedTask.value.comments) selectedTask.value.comments = []
    selectedTask.value.comments.push(res.comment)
    newCommentText.value = ''
  } catch (e) {}
}

async function handleCreateTask() {
  creating.value = true
  try {
    await api.post('/tasks', {
      title_ar: createForm.value.title_ar,
      project_id: createForm.value.project_id || null,
      priority: createForm.value.priority,
      assignee_id: createForm.value.assignee_id || null,
      due_date: createForm.value.due_date || null,
      description_ar: createForm.value.description_ar || null,
    })

    createTaskModalOpen.value = false
    createForm.value.title_ar = ''
    createForm.value.description_ar = ''
    await loadTasks()
  } catch (e) {
  } finally {
    creating.value = false
  }
}

function formatCommentTime(isoStr: string) {
  if (!isoStr) return ''
  const d = new Date(isoStr)
  return d.toLocaleDateString(isRtl.value ? 'ar-SA' : 'en-US', {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>
