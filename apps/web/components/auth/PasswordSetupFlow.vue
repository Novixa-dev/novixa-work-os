<script setup lang="ts">
import {
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  Check,
  CheckCircle2,
  Eye,
  EyeOff,
  Loader2,
  Lock,
  ShieldAlert,
  ShieldCheck,
  UserCheck,
} from 'lucide-vue-next'
import AuthShell from '~/components/auth/AuthShell.vue'
import type { AuthUser } from '~/composables/useAuth'

const { isRtl } = useI18n()
const api = useApi()
const auth = useAuth()
const toast = useToast()
const route = useRoute()
const router = useRouter()

interface VerifyResponse {
  valid: boolean
  purpose: 'setup' | 'reset'
  is_first_time: boolean
  user: {
    name: string
    email: string
    role: string
  }
}

const token = computed(() => String(route.query.token ?? '').trim())
const email = computed(() => String(route.query.email ?? '').trim())

const verifying = ref(true)
const tokenValid = ref(false)
const tokenError = ref('')
const isFirstTime = ref(true)
const targetUser = ref<{ name: string; email: string; role: string } | null>(null)

const password = ref('')
const passwordConfirmation = ref('')
const showPassword = ref(false)
const showConfirm = ref(false)
const submitting = ref(false)
const submitError = ref('')

const checks = computed(() => [
  { ok: password.value.length >= 8, label: isRtl.value ? '8 أحرف على الأقل' : 'At least 8 characters' },
  { ok: /[a-zA-Z]/.test(password.value), label: isRtl.value ? 'يحتوي على أحرف' : 'Contains letters' },
  { ok: /\d/.test(password.value), label: isRtl.value ? 'يحتوي على أرقام' : 'Contains numbers' },
  { ok: /[^a-zA-Z0-9]/.test(password.value) || /[A-Z]/.test(password.value), label: isRtl.value ? 'حرف كبير أو رمز (مُفضّل)' : 'Uppercase or symbol (recommended)' },
])

const strengthScore = computed(() => checks.value.filter((c) => c.ok).length)
const passwordsMatch = computed(() => password.value.length > 0 && password.value === passwordConfirmation.value)
const canSubmit = computed(() => password.value.length >= 8 && /[a-zA-Z]/.test(password.value) && /\d/.test(password.value) && passwordsMatch.value && !submitting.value)

const strengthBarColor = computed(() => {
  if (strengthScore.value <= 1) return 'bg-rose-500'
  if (strengthScore.value === 2) return 'bg-amber-500'
  if (strengthScore.value === 3) return 'bg-blue-500'
  return 'bg-emerald-500'
})

async function verifyLink() {
  verifying.value = true
  tokenValid.value = false
  tokenError.value = ''

  if (!token.value || !email.value) {
    tokenError.value = isRtl.value
      ? 'الرابط غير مكتمل أو غير صالح. يرجى فتح الرابط الكامل من بريدك الإلكتروني.'
      : 'This link is incomplete or invalid. Please open the full link from your email.'
    verifying.value = false
    return
  }

  try {
    const res = await api.post<VerifyResponse>('/auth/verify-password-token', {
      email: email.value,
      token: token.value,
    }, { silent: true })

    if (res.valid) {
      tokenValid.value = true
      isFirstTime.value = res.is_first_time
      targetUser.value = res.user
    } else {
      tokenError.value = isRtl.value
        ? 'هذا الرابط غير صالح أو منتهي الصلاحية.'
        : 'This link is invalid or has expired.'
    }
  } catch (err: unknown) {
    const e = err as { data?: { message?: string } }
    tokenError.value = pickLocalizedMessage(e?.data?.message || '', isRtl.value)
      || (isRtl.value
        ? 'انتهت صلاحية هذا الرابط أو تم استخدامه مسبقاً.'
        : 'This link has expired or has already been used.')
  } finally {
    verifying.value = false
  }
}

async function handleSubmit() {
  if (!canSubmit.value) return
  submitting.value = true
  submitError.value = ''

  try {
    const res = await api.post<{ message: string; user: AuthUser; token: string }>('/auth/complete-password', {
      email: email.value,
      token: token.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    }, { silent: true })

    auth.establishSession(res.user, res.token)
    toast.success(pickLocalizedMessage(res.message, isRtl.value))
    await router.replace('/dashboard')
  } catch (err: unknown) {
    const e = err as { data?: { message?: string; errors?: Record<string, string[]> } }
    const firstErr = e?.data?.errors ? Object.values(e.data.errors)[0]?.[0] : undefined
    submitError.value = pickLocalizedMessage(firstErr || e?.data?.message || '', isRtl.value)
      || (isRtl.value
        ? 'تعذر حفظ كلمة المرور. يرجى التحقق من المتطلبات والمحاولة مجدداً.'
        : 'Could not save your password. Please check the requirements and try again.')
  } finally {
    submitting.value = false
  }
}

onMounted(verifyLink)
</script>

<template>
  <AuthShell>
    <div class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/90 dark:border-white/[0.08] rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-900/5 dark:shadow-black/40">
      <!-- State 1: Verifying -->
      <div v-if="verifying" class="py-10 text-center space-y-3" role="status">
        <Loader2 class="w-8 h-8 mx-auto text-blue-600 animate-spin" aria-hidden="true" />
        <p class="text-sm font-semibold text-slate-900 dark:text-white">
          {{ isRtl ? 'جاري التحقق من أمان الرابط...' : 'Verifying your secure link...' }}
        </p>
        <p class="text-xs text-slate-500 dark:text-slate-400">
          {{ isRtl ? 'يرجى الانتظار لحظة' : 'Please wait a moment' }}
        </p>
      </div>

      <!-- State 2: Invalid / Expired / Already Used -->
      <div v-else-if="!tokenValid" class="text-center space-y-4">
        <div class="mx-auto h-14 w-14 rounded-2xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 ring-1 ring-inset ring-rose-500/20 flex items-center justify-center">
          <ShieldAlert class="w-7 h-7" aria-hidden="true" />
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-900 dark:text-white">
            {{ isRtl ? 'الرابط غير صالح أو منتهي الصلاحية' : 'Link invalid or expired' }}
          </h1>
          <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
            {{ tokenError }}
          </p>
        </div>

        <div class="pt-2 space-y-2.5">
          <NuxtLink
            to="/auth/forgot-password"
            class="w-full h-11 inline-flex items-center justify-center gap-2 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 transition-colors"
          >
            <span>{{ isRtl ? 'طلب رابط جديد عبر البريد' : 'Request a New Link' }}</span>
          </NuxtLink>
          <NuxtLink
            to="/auth/login"
            class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] transition-colors"
          >
            <component :is="isRtl ? ArrowRight : ArrowLeft" class="w-3.5 h-3.5" aria-hidden="true" />
            <span>{{ isRtl ? 'العودة لتسجيل الدخول' : 'Back to Sign In' }}</span>
          </NuxtLink>
        </div>
      </div>

      <!-- State 3: Valid Setup / Reset Form -->
      <template v-else>
        <div class="mb-6">
          <div class="inline-flex items-center justify-center h-11 w-11 rounded-2xl bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400 ring-1 ring-inset ring-teal-500/20 mb-4">
            <UserCheck v-if="isFirstTime" class="w-5 h-5" aria-hidden="true" />
            <ShieldCheck v-else class="w-5 h-5" aria-hidden="true" />
          </div>

          <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
            {{ isFirstTime
              ? (isRtl ? `مرحباً ${targetUser?.name || ''}، فعّل حسابك` : `Welcome ${targetUser?.name || ''}, set your password`)
              : (isRtl ? 'تعيين كلمة مرور جديدة' : 'Choose a new password') }}
          </h1>
          <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
            {{ isFirstTime
              ? (isRtl ? 'هذه زيارتك الأولى — أنشئ كلمة مرور قوية خاصة بك للدخول إلى المنصة مباشرة.' : 'First-time setup — create your personal password to enter the workspace.')
              : (isRtl ? 'أدخل كلمة المرور الجديدة وأكّدها لتحديث حسابك والدخول فوراً.' : 'Enter and confirm your new password to secure your account.') }}
          </p>

          <div v-if="targetUser" class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-white/[0.05] border border-slate-200/80 dark:border-white/[0.08] text-xs">
            <CheckCircle2 class="w-3.5 h-3.5 text-emerald-500 shrink-0" aria-hidden="true" />
            <span dir="ltr" class="font-mono font-semibold text-slate-700 dark:text-slate-200">{{ targetUser.email }}</span>
          </div>
        </div>

        <form class="space-y-4" @submit.prevent="handleSubmit">
          <div
            v-if="submitError"
            role="alert"
            class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs flex items-start gap-2.5"
          >
            <AlertCircle class="w-4 h-4 shrink-0 text-rose-500 mt-0.5" aria-hidden="true" />
            <span>{{ submitError }}</span>
          </div>

          <!-- New Password -->
          <div>
            <label for="new-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
              {{ isRtl ? 'كلمة المرور الجديدة' : 'New Password' }}
            </label>
            <div class="relative">
              <Lock class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
              <input
                id="new-password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                autofocus
                autocomplete="new-password"
                dir="ltr"
                class="block w-full h-11 text-sm rounded-xl ps-10 pe-11 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition-all"
                placeholder="••••••••"
              />
              <button
                type="button"
                class="absolute inset-y-0 end-0 px-3 inline-flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-e-xl"
                :aria-label="showPassword ? (isRtl ? 'إخفاء' : 'Hide') : (isRtl ? 'إظهار' : 'Show')"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" class="w-4 h-4" aria-hidden="true" />
                <Eye v-else class="w-4 h-4" aria-hidden="true" />
              </button>
            </div>

            <!-- Strength Meter -->
            <div v-if="password.length > 0" class="mt-2.5 space-y-2">
              <div class="grid grid-cols-4 gap-1.5">
                <span
                  v-for="idx in 4"
                  :key="idx"
                  class="h-1.5 rounded-full transition-colors"
                  :class="idx <= strengthScore ? strengthBarColor : 'bg-slate-200 dark:bg-slate-800'"
                />
              </div>
              <ul class="grid grid-cols-2 gap-1 text-[11px]">
                <li
                  v-for="check in checks"
                  :key="check.label"
                  class="flex items-center gap-1.5"
                  :class="check.ok ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'"
                >
                  <Check class="w-3 h-3 shrink-0" aria-hidden="true" />
                  <span>{{ check.label }}</span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Confirm Password -->
          <div>
            <label for="confirm-password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
              {{ isRtl ? 'تأكيد كلمة المرور' : 'Confirm Password' }}
            </label>
            <div class="relative">
              <Lock class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
              <input
                id="confirm-password"
                v-model="passwordConfirmation"
                :type="showConfirm ? 'text' : 'password'"
                required
                autocomplete="new-password"
                dir="ltr"
                class="block w-full h-11 text-sm rounded-xl ps-10 pe-11 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition-all"
                placeholder="••••••••"
              />
              <button
                type="button"
                class="absolute inset-y-0 end-0 px-3 inline-flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white rounded-e-xl"
                :aria-label="showConfirm ? (isRtl ? 'إخفاء' : 'Hide') : (isRtl ? 'إظهار' : 'Show')"
                @click="showConfirm = !showConfirm"
              >
                <EyeOff v-if="showConfirm" class="w-4 h-4" aria-hidden="true" />
                <Eye v-else class="w-4 h-4" aria-hidden="true" />
              </button>
            </div>
            <p
              v-if="passwordConfirmation.length > 0 && !passwordsMatch"
              class="mt-1.5 text-[11px] font-medium text-rose-600 dark:text-rose-400"
            >
              {{ isRtl ? 'كلمتا المرور غير متطابقتين' : 'Passwords do not match' }}
            </p>
          </div>

          <!-- Submit -->
          <div class="pt-2">
            <button
              type="submit"
              :disabled="!canSubmit"
              class="w-full h-11 flex justify-center items-center gap-2 px-4 rounded-xl shadow-md shadow-blue-600/20 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 dark:focus:ring-offset-slate-900 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <Loader2 v-if="submitting" class="w-4 h-4 animate-spin" aria-hidden="true" />
              <span>
                {{ submitting
                  ? (isRtl ? 'جاري التفعيل...' : 'Saving...')
                  : isFirstTime
                    ? (isRtl ? 'تفعيل الحساب والدخول للمنصة' : 'Activate Account & Sign In')
                    : (isRtl ? 'حفظ كلمة المرور والدخول' : 'Save Password & Sign In') }}
              </span>
              <component :is="isRtl ? ArrowLeft : ArrowRight" v-if="!submitting" class="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
        </form>
      </template>
    </div>
  </AuthShell>
</template>
