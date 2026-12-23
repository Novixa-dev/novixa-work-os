<script setup lang="ts">
import { Lock } from 'lucide-vue-next'

const auth = useAuth()
const { t } = useI18n()
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl sm:text-[28px] font-bold tracking-tight text-slate-900 dark:text-white">{{ t('work.effort.page_title') }}</h1>
      <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5">{{ t('work.effort.page_hint') }}</p>
    </div>
    <TeamEffort v-if="auth.isManager.value" url="/team/effort" :title="t('work.effort.all_projects')" />
    <ProjectEmpty v-else :icon="Lock" :title="t('work.no_access')" />
  </div>
</template>
