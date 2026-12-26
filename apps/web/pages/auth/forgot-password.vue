<script setup lang="ts">
import {
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  KeyRound,
  Loader2,
  Mail,
  Send,
} from 'lucide-vue-next'
import AuthShell from '~/components/auth/AuthShell.vue'

definePageMeta({
  layout: false,
})

const { isRtl } = useI18n()
const api = useApi()

const email = ref('')
const loading = ref(false)
const submitted = ref(false)
const errorMessage = ref('')

async function handleSubmit() {
  loading.value = true
  errorMessage.value = ''

  try {
    await api.post('/auth/forgot-password', { email: email.value.trim() }, { silent: true })
    submitted.value = true
  } catch (err: unknown) {
    const e = err as { data?: { message?: string; errors?: { email?: string[] } } }
    errorMessage.value = pickLocalizedMessage(
      e?.data?.errors?.email?.[0] || e?.data?.message || '',
      isRtl.value,
    ) || (isRtl.value
      ? 'تعذر إرسال الطلب حالياً. يرجى المحاولة بعد قليل.'
      : 'Unable to process your request right now. Please try again shortly.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthShell>
    <div class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/90 dark:border-white/[0.08] rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-900/5 dark:shadow-black/40">
      <!-- Confirmation State -->
      <div v-if="submitted" class="text-center space-y-4">
        <div class="mx-auto h-14 w-14 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-1 ring-inset ring-emerald-500/20 flex items-center justify-center">
          <CheckCircle2 class="w-7 h-7" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white">
            {{ isRtl ? 'تحقّق من بريدك الإلكتروني' : 'Check your inbox' }}
          </h1>
          <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
            {{ isRtl
              ? 'إذا كان البريد الإلكتروني مسجلاً لدينا، فقد أرسلنا رابطاً آمناً ومشفّراً لإعادة تعيين كلمة المرور إلى:'
              : 'If an account exists for this email, we have sent a secure password reset link to:' }}
          </p>
          <p dir="ltr" class="mt-2 inline-block px-3 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">
            {{ email }}
          </p>
        </div>

        <div class="pt-2 space-y-2.5">
          <button
            type="button"
            class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] transition-colors"
            @click="submitted = false"
          >
            {{ isRtl ? 'استخدام بريد إلكتروني آخر' : 'Try a different email' }}
          </button>

          <NuxtLink
            to="/auth/login"
            class="w-full h-11 inline-flex items-center justify-center gap-2 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 transition-colors"
          >
            <component :is="isRtl ? ArrowRight : ArrowLeft" class="w-4 h-4" aria-hidden="true" />
            <span>{{ isRtl ? 'العودة لتسجيل الدخول' : 'Back to Sign In' }}</span>
          </NuxtLink>
        </div>
      </div>

      <!-- Request Form -->
      <template v-else>
        <div class="mb-6">
          <div class="inline-flex items-center justify-center h-11 w-11 rounded-2xl bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 ring-1 ring-inset ring-blue-600/15 dark:ring-blue-400/20 mb-4">
            <KeyRound class="w-5 h-5" aria-hidden="true" />
          </div>
          <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
            {{ isRtl ? 'استعادة كلمة المرور' : 'Forgot your password?' }}
          </h1>
          <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            {{ isRtl
              ? 'أدخل بريدك الإلكتروني وسنرسل لك رابطاً آمناً لتعيين كلمة مرور جديدة.'
              : 'Enter your work email and we will send you a secure link to reset your password.' }}
          </p>
        </div>

        <form class="space-y-4" @submit.prevent="handleSubmit">
          <div
            v-if="errorMessage"
            role="alert"
            class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs flex items-start gap-2.5"
          >
            <AlertCircle class="w-4 h-4 shrink-0 text-rose-500 mt-0.5" aria-hidden="true" />
            <span>{{ errorMessage }}</span>
          </div>

          <div>
            <label for="reset-email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
              {{ isRtl ? 'البريد الإلكتروني' : 'Email Address' }}
            </label>
            <div class="relative">
              <Mail class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
              <input
                id="reset-email"
                v-model="email"
                type="email"
                required
                autofocus
                autocomplete="email"
                inputmode="email"
                dir="ltr"
                class="block w-full h-11 text-sm rounded-xl ps-10 pe-3.5 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition-all"
                placeholder="name@novixa.dev"
              />
            </div>
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full h-11 flex justify-center items-center gap-2 px-4 rounded-xl shadow-md shadow-blue-600/20 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 dark:focus:ring-offset-slate-900 transition-all disabled:opacity-60"
          >
            <Loader2 v-if="loading" class="w-4 h-4 animate-spin" aria-hidden="true" />
            <Send v-else class="w-4 h-4" aria-hidden="true" />
            <span>{{ loading ? (isRtl ? 'جاري الإرسال...' : 'Sending link...') : (isRtl ? 'إرسال رابط إعادة التعيين' : 'Send Reset Link') }}</span>
          </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 dark:border-white/[0.06] text-center">
          <NuxtLink
            to="/auth/login"
            class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
          >
            <component :is="isRtl ? ArrowRight : ArrowLeft" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>{{ isRtl ? 'العودة لتسجيل الدخول' : 'Back to Sign In' }}</span>
          </NuxtLink>
        </div>
      </template>
    </div>
  </AuthShell>
</template>
