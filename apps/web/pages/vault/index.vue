<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
          <KeyRound class="w-7 h-7 text-primary-600 dark:text-primary-400" aria-hidden="true" />
          {{ t('vault.title') }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
          {{ t('vault.subtitle') }}
        </p>
      </div>

      <div class="flex items-center gap-2">
        <UiButton
          v-if="canManage"
          variant="primary"
          size="md"
          @click="openCreateModal()"
        >
          <Plus class="w-4 h-4" aria-hidden="true" />
          {{ t('vault.add_account') }}
        </UiButton>
      </div>
    </div>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <UiCard padding="sm" class="flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('vault.summary_total') }}</p>
          <p class="text-xl font-bold tabular-nums text-slate-900 dark:text-white mt-0.5">{{ summary.total }}</p>
        </div>
        <div class="h-9 w-9 rounded-xl bg-primary-500/10 text-primary-600 dark:text-primary-400 flex items-center justify-center">
          <ShieldCheck class="w-5 h-5" aria-hidden="true" />
        </div>
      </UiCard>

      <UiCard padding="sm" class="flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('vault.summary_expiring') }}</p>
          <p class="text-xl font-bold tabular-nums text-amber-600 dark:text-amber-400 mt-0.5">{{ summary.expiring_soon }}</p>
        </div>
        <div class="h-9 w-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
          <Clock class="w-5 h-5" aria-hidden="true" />
        </div>
      </UiCard>

      <UiCard padding="sm" class="flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('vault.summary_expired') }}</p>
          <p class="text-xl font-bold tabular-nums text-rose-600 dark:text-rose-400 mt-0.5">{{ summary.expired }}</p>
        </div>
        <div class="h-9 w-9 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
          <AlertTriangle class="w-5 h-5" aria-hidden="true" />
        </div>
      </UiCard>

      <UiCard padding="sm" class="flex items-center justify-between">
        <div>
          <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('vault.summary_reminders') }}</p>
          <p class="text-xl font-bold tabular-nums text-teal-600 dark:text-teal-400 mt-0.5">{{ summary.reminders_due }}</p>
        </div>
        <div class="h-9 w-9 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 flex items-center justify-center">
          <BellRing class="w-5 h-5" aria-hidden="true" />
        </div>
      </UiCard>
    </div>

    <!-- Category Tabs & Filters -->
    <UiCard padding="sm" class="space-y-3">
      <div class="flex flex-wrap items-center gap-1.5">
        <button
          v-for="cat in categoryTabs"
          :key="cat.value"
          type="button"
          :class="[
            'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors',
            selectedCategory === cat.value
              ? 'bg-primary-600 text-white shadow-sm'
              : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700',
          ]"
          @click="selectedCategory = cat.value; fetchAccounts()"
        >
          <component :is="cat.icon" class="w-3.5 h-3.5" aria-hidden="true" />
          {{ t(`vault.categories.${cat.value}`) }}
        </button>
      </div>

      <div class="flex flex-col sm:flex-row gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
        <div class="flex-1">
          <UiInput
            v-model="searchQuery"
            :placeholder="t('vault.search_placeholder')"
            :aria-label="t('vault.search_placeholder')"
            @input="debouncedFetch"
          />
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer select-none px-2">
          <input
            v-model="expiringOnly"
            type="checkbox"
            class="rounded border-slate-300 dark:border-slate-700 text-primary-600 focus:ring-primary-500"
            @change="fetchAccounts"
          >
          {{ t('vault.filter_expiring_only') }}
        </label>
      </div>
    </UiCard>

    <!-- Loading Skeleton -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div v-for="i in 6" :key="i" class="h-56 rounded-2xl bg-slate-200/70 dark:bg-slate-800/60 animate-pulse" />
    </div>

    <!-- Error State -->
    <UiCard v-else-if="loadError" class="text-center py-10">
      <AlertTriangle class="w-10 h-10 text-rose-500 mx-auto mb-3" aria-hidden="true" />
      <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ loadError }}</p>
      <UiButton variant="secondary" size="sm" class="mt-4" @click="fetchAccounts">
        {{ t('app.retry') }}
      </UiButton>
    </UiCard>

    <!-- Empty State -->
    <UiCard v-else-if="accounts.length === 0" class="text-center py-12">
      <KeyRound class="w-12 h-12 text-slate-400 mx-auto mb-3" aria-hidden="true" />
      <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('vault.empty_title') }}</h3>
      <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">{{ t('vault.empty_hint') }}</p>
      <UiButton v-if="canManage" variant="primary" size="sm" class="mt-4" @click="openCreateModal()">
        <Plus class="w-4 h-4" aria-hidden="true" />
        {{ t('vault.add_account') }}
      </UiButton>
    </UiCard>

    <!-- Accounts Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <UiCard
        v-for="item in accounts"
        :key="item.id"
        class="flex flex-col justify-between gap-4 relative"
      >
        <div class="space-y-3">
          <!-- Top Row -->
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-start gap-2.5 min-w-0">
              <div class="h-10 w-10 rounded-xl bg-primary-500/10 text-primary-600 dark:text-primary-400 flex items-center justify-center shrink-0">
                <component :is="categoryIcon(item.category)" class="w-5 h-5" aria-hidden="true" />
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                  <h3 class="font-bold text-slate-900 dark:text-white truncate">{{ item.title }}</h3>
                  <Pin v-if="item.is_pinned" class="w-3.5 h-3.5 text-amber-500 shrink-0" aria-hidden="true" />
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                  {{ t(`vault.categories.${item.category}`) }}
                  <span v-if="item.platform"> • {{ item.platform }}</span>
                </p>
              </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
              <UiBadge :variant="visibilityBadge(item.visibility)" size="sm">
                {{ t(`vault.visibility.${item.visibility}`) }}
              </UiBadge>
            </div>
          </div>

          <!-- URL / Handle / Login -->
          <div class="space-y-1.5 text-xs">
            <div v-if="item.url" class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 dark:bg-slate-800/60">
              <a
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                class="text-primary-600 dark:text-primary-400 hover:underline truncate flex items-center gap-1.5"
                dir="ltr"
              >
                <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span class="truncate">{{ item.url }}</span>
              </a>
              <button
                type="button"
                class="text-slate-400 hover:text-slate-700 dark:hover:text-white p-1"
                :title="t('vault.copy')"
                @click="copyText(item.url)"
              >
                <Copy class="w-3.5 h-3.5" aria-hidden="true" />
              </button>
            </div>

            <div v-if="item.handle" class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800/60">
              <span class="text-slate-500 dark:text-slate-400">{{ t('vault.handle') }}:</span>
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="font-mono text-slate-800 dark:text-slate-200 truncate" dir="ltr">{{ item.handle }}</span>
                <button type="button" class="text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="copyText(item.handle)">
                  <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>

            <div v-if="item.login_identifier" class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-800/60">
              <span class="text-slate-500 dark:text-slate-400">{{ t('vault.login_id') }}:</span>
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="font-mono text-slate-800 dark:text-slate-200 truncate" dir="ltr">{{ item.login_identifier }}</span>
                <button type="button" class="text-slate-400 hover:text-slate-700 dark:hover:text-white" @click="copyText(item.login_identifier)">
                  <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
              </div>
            </div>
          </div>

          <!-- Secrets Reveal Box -->
          <div v-if="item.has_password || item.has_ssh_key || item.has_recovery_codes" class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-900/50 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 flex items-center gap-1.5">
                <Lock class="w-3.5 h-3.5 text-amber-500" aria-hidden="true" />
                {{ t('vault.encrypted_secrets') }}
              </span>
              <button
                type="button"
                class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline flex items-center gap-1"
                @click="toggleReveal(item)"
              >
                <component :is="revealedSecrets[item.id] ? EyeOff : Eye" class="w-3.5 h-3.5" aria-hidden="true" />
                {{ revealedSecrets[item.id] ? t('vault.hide_secrets') : t('vault.reveal_secrets') }}
              </button>
            </div>

            <div v-if="revealedSecrets[item.id]" class="space-y-2 pt-1 text-xs">
              <div v-if="revealedSecrets[item.id]?.password" class="flex items-center justify-between gap-2 bg-white dark:bg-slate-800 px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700">
                <span class="text-slate-500 shrink-0">{{ t('vault.password') }}:</span>
                <code class="font-mono text-slate-900 dark:text-white truncate" dir="ltr">{{ revealedSecrets[item.id]?.password }}</code>
                <button type="button" class="text-slate-400 hover:text-primary-500 shrink-0" @click="copyText(revealedSecrets[item.id]?.password || '')">
                  <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
              </div>

              <div v-if="revealedSecrets[item.id]?.ssh_key" class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                <div class="flex items-center justify-between">
                  <span class="text-slate-500 font-medium">{{ t('vault.ssh_key') }}</span>
                  <button type="button" class="text-slate-400 hover:text-primary-500" @click="copyText(revealedSecrets[item.id]?.ssh_key || '')">
                    <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                  </button>
                </div>
                <pre class="font-mono text-[11px] text-slate-800 dark:text-slate-200 whitespace-pre-wrap break-all max-h-24 overflow-y-auto" dir="ltr">{{ revealedSecrets[item.id]?.ssh_key }}</pre>
              </div>

              <div v-if="revealedSecrets[item.id]?.recovery_codes" class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                <div class="flex items-center justify-between">
                  <span class="text-slate-500 font-medium">{{ t('vault.recovery_codes') }}</span>
                  <button type="button" class="text-slate-400 hover:text-primary-500" @click="copyText(revealedSecrets[item.id]?.recovery_codes || '')">
                    <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                  </button>
                </div>
                <pre class="font-mono text-[11px] text-slate-800 dark:text-slate-200 whitespace-pre-wrap break-all max-h-20 overflow-y-auto" dir="ltr">{{ revealedSecrets[item.id]?.recovery_codes }}</pre>
              </div>
            </div>
          </div>

          <!-- Plans & Notes -->
          <div v-if="item.plans" class="text-xs text-slate-600 dark:text-slate-300 bg-primary-50/50 dark:bg-primary-950/20 p-2.5 rounded-lg border border-primary-100 dark:border-primary-900/40">
            <span class="font-semibold text-primary-700 dark:text-primary-300 block mb-0.5">{{ t('vault.plans_ideas') }}:</span>
            <p class="whitespace-pre-line line-clamp-3">{{ item.plans }}</p>
          </div>

          <div v-if="item.notes" class="text-xs text-slate-600 dark:text-slate-300">
            <p class="whitespace-pre-line line-clamp-3">{{ item.notes }}</p>
          </div>

          <!-- Expiry & Reminder Info -->
          <div v-if="item.expires_at || item.remind_at || item.reminder_note" class="flex flex-wrap items-center gap-2 pt-1">
            <UiBadge v-if="item.expires_at" :variant="expiryBadgeVariant(item.days_until_expiry)" size="sm">
              <Clock class="w-3 h-3 me-1" aria-hidden="true" />
              {{ expiryLabel(item) }}
            </UiBadge>
            <UiBadge v-if="item.remind_at" variant="info" size="sm">
              <BellRing class="w-3 h-3 me-1" aria-hidden="true" />
              {{ item.remind_at }}
            </UiBadge>
            <UiBadge v-if="item.cost_amount !== null" variant="neutral" size="sm">
              {{ item.cost_amount }} {{ item.cost_currency }}
              <span v-if="item.billing_cycle"> / {{ t(`vault.billing.${item.billing_cycle}`) }}</span>
            </UiBadge>
          </div>
          <p v-if="item.reminder_note" class="text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 px-2.5 py-1.5 rounded-lg">
            {{ item.reminder_note }}
          </p>
        </div>

        <!-- Card Footer Actions -->
        <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500">
          <span class="truncate">{{ item.owner?.name || '—' }}</span>
          <div v-if="canEditItem(item)" class="flex items-center gap-1">
            <button
              type="button"
              class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-amber-500"
              :title="t('vault.toggle_pin')"
              @click="togglePin(item)"
            >
              <Pin class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-primary-600"
              :title="t('vault.edit')"
              @click="openEditModal(item)"
            >
              <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
            <button
              type="button"
              class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 hover:text-rose-600"
              :title="t('vault.delete')"
              @click="deleteItem(item)"
            >
              <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
          </div>
        </div>
      </UiCard>
    </div>

    <!-- Create / Edit Modal -->
    <UiModal
      v-model="showModal"
      :title="editingId ? t('vault.edit_account') : t('vault.add_account')"
      max-width="2xl"
    >
      <form class="space-y-4" @submit.prevent="saveAccount">
        <div v-if="formError" class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-xs">
          {{ formError }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput v-model="form.title" :label="t('vault.field_title')" required />
          <UiSelect
            v-model="form.category"
            :label="t('vault.field_category')"
            :options="categoryOptions"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <UiInput v-model="form.platform" :label="t('vault.field_platform')" placeholder="Contabo, Instagram, Mailcow..." />
          <UiInput v-model="form.handle" :label="t('vault.handle')" placeholder="@novixadev / 161.97.75.64" />
          <UiSelect
            v-model="form.visibility"
            :label="t('vault.field_visibility')"
            :options="visibilityOptions"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput v-model="form.url" :label="t('vault.field_url')" type="url" placeholder="https://..." />
          <UiInput v-model="form.login_identifier" :label="t('vault.login_id')" placeholder="root / admin@novixa.dev" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <UiInput
            v-model="form.password"
            :label="editingId ? t('vault.password_optional_edit') : t('vault.password')"
            type="password"
          />
          <UiSelect
            v-model="form.status"
            :label="t('vault.field_status')"
            :options="statusOptions"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ t('vault.ssh_key') }}</label>
            <textarea
              v-model="form.ssh_key"
              rows="3"
              dir="ltr"
              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white focus:ring-2 focus:ring-primary-500 outline-none"
              :placeholder="editingId ? t('vault.secret_leave_blank') : 'ssh-ed25519 ...'"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ t('vault.recovery_codes') }}</label>
            <textarea
              v-model="form.recovery_codes"
              rows="3"
              dir="ltr"
              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-white focus:ring-2 focus:ring-primary-500 outline-none"
              :placeholder="editingId ? t('vault.secret_leave_blank') : '2FA / API keys...'"
            />
          </div>
        </div>

        <!-- Billing & Reminders -->
        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/70 space-y-3">
          <p class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ t('vault.billing_reminders_section') }}</p>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <UiSelect v-model="form.billing_cycle" :label="t('vault.billing_cycle')" :options="billingOptions" />
            <UiInput v-model="form.cost_amount" :label="t('vault.cost_amount')" type="number" step="0.01" />
            <UiInput v-model="form.cost_currency" :label="t('vault.cost_currency')" maxlength="3" />
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <UiInput v-model="form.expires_at" :label="t('vault.expires_at')" type="date" />
            <UiInput v-model="form.remind_at" :label="t('vault.remind_at')" type="date" />
            <UiInput v-model="form.remind_days_before" :label="t('vault.remind_days_before')" type="number" min="0" max="365" />
          </div>
          <UiInput v-model="form.reminder_note" :label="t('vault.reminder_note')" :placeholder="t('vault.reminder_note_placeholder')" />
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
            <input v-model="form.auto_renew" type="checkbox" class="rounded border-slate-300 text-primary-600">
            {{ t('vault.auto_renew') }}
          </label>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ t('vault.plans_ideas') }}</label>
            <textarea
              v-model="form.plans"
              rows="3"
              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-primary-500 outline-none"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ t('vault.notes') }}</label>
            <textarea
              v-model="form.notes"
              rows="3"
              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-primary-500 outline-none"
            />
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
          <UiButton type="button" variant="secondary" @click="showModal = false">
            {{ t('common.cancel') }}
          </UiButton>
          <UiButton type="submit" variant="primary" :disabled="submitting">
            {{ submitting ? t('app.loading') : t('common.save') }}
          </UiButton>
        </div>
      </form>
    </UiModal>
  </div>
</template>

<script setup lang="ts">
import type { Component } from 'vue'
import {
  AlertTriangle,
  BellRing,
  Clock,
  Copy,
  CreditCard,
  ExternalLink,
  Eye,
  EyeOff,
  Globe,
  KeyRound,
  Layers,
  Lightbulb,
  Lock,
  Mail,
  Pencil,
  Pin,
  Plus,
  Server,
  Share2,
  ShieldCheck,
  StickyNote,
  Trash2,
} from 'lucide-vue-next'
import UiBadge from '~/components/ui/UiBadge.vue'
import UiButton from '~/components/ui/UiButton.vue'
import UiCard from '~/components/ui/UiCard.vue'
import UiInput from '~/components/ui/UiInput.vue'
import UiModal from '~/components/ui/UiModal.vue'
import UiSelect from '~/components/ui/UiSelect.vue'

interface CompanyAccountItem {
  id: number
  title: string
  category: string
  platform: string | null
  url: string | null
  handle: string | null
  login_identifier: string | null
  has_password: boolean
  has_ssh_key: boolean
  has_recovery_codes: boolean
  notes: string | null
  plans: string | null
  visibility: 'admins_only' | 'managers' | 'team'
  status: string
  billing_cycle: string | null
  cost_amount: number | null
  cost_currency: string
  expires_at: string | null
  days_until_expiry: number | null
  remind_at: string | null
  remind_days_before: number
  reminder_note: string | null
  auto_renew: boolean
  is_pinned: boolean
  owner: { id: number; name: string; email: string } | null
}

interface RevealedSecret {
  password: string | null
  ssh_key: string | null
  recovery_codes: string | null
}

const { t } = useI18n()
const api = useApi()
const auth = useAuth()
const toast = useToast()
const { confirm } = useConfirm()

const canManage = computed(() => auth.isManager.value)

const loading = ref(true)
const loadError = ref('')
const accounts = ref<CompanyAccountItem[]>([])
const summary = ref({ total: 0, expiring_soon: 0, expired: 0, reminders_due: 0 })
const selectedCategory = ref('all')
const searchQuery = ref('')
const expiringOnly = ref(false)

const revealedSecrets = ref<Record<number, RevealedSecret | undefined>>({})

const showModal = ref(false)
const submitting = ref(false)
const editingId = ref<number | null>(null)
const formError = ref('')

const form = ref({
  title: '',
  category: 'social_media',
  platform: '',
  url: '',
  handle: '',
  login_identifier: '',
  password: '',
  ssh_key: '',
  recovery_codes: '',
  notes: '',
  plans: '',
  visibility: 'admins_only',
  status: 'active',
  billing_cycle: '',
  cost_amount: '',
  cost_currency: 'USD',
  expires_at: '',
  remind_at: '',
  remind_days_before: '7',
  reminder_note: '',
  auto_renew: false,
})

const categoryTabs: Array<{ value: string; icon: Component }> = [
  { value: 'all', icon: Layers },
  { value: 'social_media', icon: Share2 },
  { value: 'server_vps', icon: Server },
  { value: 'email', icon: Mail },
  { value: 'domain_hosting', icon: Globe },
  { value: 'subscription', icon: CreditCard },
  { value: 'plan_idea', icon: Lightbulb },
  { value: 'note', icon: StickyNote },
  { value: 'other', icon: KeyRound },
]

const categoryOptions = computed(() =>
  categoryTabs
    .filter(c => c.value !== 'all')
    .map(c => ({ value: c.value, label: t(`vault.categories.${c.value}`) })),
)

const visibilityOptions = computed(() => {
  const opts = [
    { value: 'managers', label: t('vault.visibility.managers') },
    { value: 'team', label: t('vault.visibility.team') },
  ]
  if (auth.isAdmin.value) {
    opts.unshift({ value: 'admins_only', label: t('vault.visibility.admins_only') })
  }
  return opts
})

const statusOptions = computed(() => [
  { value: 'active', label: t('vault.status.active') },
  { value: 'expiring_soon', label: t('vault.status.expiring_soon') },
  { value: 'expired', label: t('vault.status.expired') },
  { value: 'paused', label: t('vault.status.paused') },
  { value: 'archived', label: t('vault.status.archived') },
])

const billingOptions = computed(() => [
  { value: '', label: '—' },
  { value: 'monthly', label: t('vault.billing.monthly') },
  { value: 'quarterly', label: t('vault.billing.quarterly') },
  { value: 'yearly', label: t('vault.billing.yearly') },
  { value: 'one_time', label: t('vault.billing.one_time') },
  { value: 'free', label: t('vault.billing.free') },
  { value: 'custom', label: t('vault.billing.custom') },
])

function categoryIcon(cat: string): Component {
  return categoryTabs.find(c => c.value === cat)?.icon ?? KeyRound
}

function visibilityBadge(vis: string): 'danger' | 'warning' | 'info' {
  if (vis === 'admins_only') return 'danger'
  if (vis === 'managers') return 'warning'
  return 'info'
}

function expiryBadgeVariant(days: number | null): 'danger' | 'warning' | 'neutral' {
  if (days === null) return 'neutral'
  if (days <= 0) return 'danger'
  if (days <= 14) return 'warning'
  return 'neutral'
}

function expiryLabel(item: CompanyAccountItem): string {
  if (item.days_until_expiry === null) return item.expires_at || ''
  if (item.days_until_expiry < 0) return t('vault.expired_days', { days: Math.abs(item.days_until_expiry) })
  if (item.days_until_expiry === 0) return t('vault.expires_today')
  return t('vault.expires_in', { days: item.days_until_expiry })
}

function canEditItem(item: CompanyAccountItem): boolean {
  if (auth.isAdmin.value) return true
  return auth.isManager.value && item.visibility !== 'admins_only'
}

let searchTimer: ReturnType<typeof setTimeout> | null = null
function debouncedFetch() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => fetchAccounts(), 300)
}

async function fetchAccounts() {
  loading.value = true
  loadError.value = ''
  try {
    const params = new URLSearchParams()
    if (selectedCategory.value !== 'all') params.set('category', selectedCategory.value)
    if (searchQuery.value.trim()) params.set('search', searchQuery.value.trim())
    if (expiringOnly.value) params.set('expiring_soon', '1')

    const res = await api.get<{
      data: CompanyAccountItem[]
      summary: { total: number; expiring_soon: number; expired: number; reminders_due: number }
    }>(`/company-accounts?${params.toString()}`)

    accounts.value = res.data
    summary.value = res.summary
  } catch {
    loadError.value = t('app.error')
  } finally {
    loading.value = false
  }
}

async function toggleReveal(item: CompanyAccountItem) {
  if (revealedSecrets.value[item.id]) {
    revealedSecrets.value[item.id] = undefined
    return
  }
  try {
    const res = await api.post<RevealedSecret>(`/company-accounts/${item.id}/reveal`, {})
    revealedSecrets.value[item.id] = res
  } catch {
    toast.error(t('app.error'))
  }
}

async function copyText(text: string | null) {
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    toast.success(t('vault.copied'))
  } catch {
    toast.error(t('app.error'))
  }
}

function openCreateModal() {
  editingId.value = null
  formError.value = ''
  form.value = {
    title: '',
    category: selectedCategory.value === 'all' ? 'social_media' : selectedCategory.value,
    platform: '',
    url: '',
    handle: '',
    login_identifier: '',
    password: '',
    ssh_key: '',
    recovery_codes: '',
    notes: '',
    plans: '',
    visibility: auth.isAdmin.value ? 'admins_only' : 'managers',
    status: 'active',
    billing_cycle: '',
    cost_amount: '',
    cost_currency: 'USD',
    expires_at: '',
    remind_at: '',
    remind_days_before: '7',
    reminder_note: '',
    auto_renew: false,
  }
  showModal.value = true
}

function openEditModal(item: CompanyAccountItem) {
  editingId.value = item.id
  formError.value = ''
  form.value = {
    title: item.title,
    category: item.category,
    platform: item.platform || '',
    url: item.url || '',
    handle: item.handle || '',
    login_identifier: item.login_identifier || '',
    password: '',
    ssh_key: '',
    recovery_codes: '',
    notes: item.notes || '',
    plans: item.plans || '',
    visibility: item.visibility,
    status: item.status,
    billing_cycle: item.billing_cycle || '',
    cost_amount: item.cost_amount !== null ? String(item.cost_amount) : '',
    cost_currency: item.cost_currency || 'USD',
    expires_at: item.expires_at || '',
    remind_at: item.remind_at || '',
    remind_days_before: String(item.remind_days_before ?? 7),
    reminder_note: item.reminder_note || '',
    auto_renew: item.auto_renew,
  }
  showModal.value = true
}

async function saveAccount() {
  submitting.value = true
  formError.value = ''
  try {
    const payload: Record<string, unknown> = {
      title: form.value.title,
      category: form.value.category,
      platform: form.value.platform || null,
      url: form.value.url || null,
      handle: form.value.handle || null,
      login_identifier: form.value.login_identifier || null,
      notes: form.value.notes || null,
      plans: form.value.plans || null,
      visibility: form.value.visibility,
      status: form.value.status,
      billing_cycle: form.value.billing_cycle || null,
      cost_amount: form.value.cost_amount !== '' ? Number(form.value.cost_amount) : null,
      cost_currency: form.value.cost_currency || 'USD',
      expires_at: form.value.expires_at || null,
      remind_at: form.value.remind_at || null,
      remind_days_before: Number(form.value.remind_days_before || 7),
      reminder_note: form.value.reminder_note || null,
      auto_renew: form.value.auto_renew,
    }

    if (form.value.password) payload.password = form.value.password
    if (form.value.ssh_key) payload.ssh_key = form.value.ssh_key
    if (form.value.recovery_codes) payload.recovery_codes = form.value.recovery_codes

    if (editingId.value) {
      await api.patch(`/company-accounts/${editingId.value}`, payload)
      delete revealedSecrets.value[editingId.value]
    } else {
      await api.post('/company-accounts', payload)
    }

    showModal.value = false
    toast.success(t('vault.saved_success'))
    await fetchAccounts()
  } catch (err: unknown) {
    const apiErr = err as { data?: { message?: string } }
    formError.value = apiErr?.data?.message || t('app.error')
  } finally {
    submitting.value = false
  }
}

async function togglePin(item: CompanyAccountItem) {
  try {
    await api.patch(`/company-accounts/${item.id}/pin`, {})
    await fetchAccounts()
  } catch {
    toast.error(t('app.error'))
  }
}

async function deleteItem(item: CompanyAccountItem) {
  const ok = await confirm({
    title: t('vault.delete'),
    message: t('vault.delete_confirm', { title: item.title }),
    danger: true,
  })
  if (!ok) return

  try {
    await api.delete(`/company-accounts/${item.id}`)
    toast.success(t('vault.deleted_success'))
    await fetchAccounts()
  } catch {
    toast.error(t('app.error'))
  }
}

useLiveSync('vault', fetchAccounts, { pollMs: 60_000 })
onMounted(fetchAccounts)
</script>
