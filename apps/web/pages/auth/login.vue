<script setup lang="ts">
import {
  AlertCircle,
  ArrowLeft,
  ArrowRight,
  Eye,
  EyeOff,
  KeyRound,
  Loader2,
  Lock,
  Mail,
  ShieldCheck,
} from 'lucide-vue-next'
import AuthShell from '~/components/auth/AuthShell.vue'

definePageMeta({
  layout: false,
})

const { isRtl } = useI18n()
const { login } = useAuth()
const router = useRouter()
const route = useRoute()

const isDev = import.meta.dev
const email = ref(isDev ? 'ahmed@novixa.dev' : '')
const password = ref(isDev ? 'password123' : '')
const showPassword = ref(false)
const capsLockOn = ref(false)
const loading = ref(false)
const errorMessage = ref('')

function setCredentials(e: string, p: string) {
  email.value = e
  password.value = p
  errorMessage.value = ''
}

function handlePasswordKey(event: KeyboardEvent) {
  capsLockOn.value = event.getModifierState('CapsLock')
}

async function handleLogin() {
  loading.value = true
  errorMessage.value = ''

  try {
    await login(email.value.trim(), password.value)
    const redirect = route.query.redirect
    await router.push(
      typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//')
        ? redirect
        : '/dashboard',
    )
  } catch (err: unknown) {
    const e = err as { data?: { message?: string; errors?: { email?: string[] } } }
    if (e?.data?.message) {
      errorMessage.value = pickLocalizedMessage(e.data.message, isRtl.value)
    } else if (e?.data?.errors?.email?.[0]) {
      errorMessage.value = pickLocalizedMessage(e.data.errors.email[0], isRtl.value)
    } else {
      errorMessage.value = isRtl.value
        ? 'تعذر تسجيل الدخول. يرجى التحقق من البريد الإلكتروني وكلمة المرور.'
        : 'Failed to sign in. Please verify your email and password.'
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthShell show-brand-panel>
    <div class="bg-white/95 dark:bg-slate-900/90 backdrop-blur-xl border border-slate-200/90 dark:border-white/[0.08] rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-900/5 dark:shadow-black/40">
      <!-- Header -->
      <div class="mb-6">
        <div class="inline-flex items-center justify-center h-11 w-11 rounded-2xl bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 ring-1 ring-inset ring-blue-600/15 dark:ring-blue-400/20 mb-4">
          <KeyRound class="w-5 h-5" aria-hidden="true" />
        </div>
        <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
          {{ isRtl ? 'تسجيل الدخول' : 'Welcome back' }}
        </h2>
        <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
          {{ isRtl ? 'أدخل بيانات حسابك للوصول إلى مساحة العمل' : 'Sign in with your workspace account to continue' }}
        </p>
      </div>

      <form class="space-y-4" @submit.prevent="handleLogin">
        <!-- Error alert -->
        <div
          v-if="errorMessage"
          role="alert"
          class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs flex items-start gap-2.5"
        >
          <AlertCircle class="w-4 h-4 shrink-0 text-rose-500 dark:text-rose-400 mt-0.5" aria-hidden="true" />
          <span class="leading-relaxed">{{ errorMessage }}</span>
        </div>

        <!-- Email field -->
        <div>
          <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
            {{ isRtl ? 'البريد الإلكتروني' : 'Work Email' }}
          </label>
          <div class="relative">
            <Mail class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
            <input
              id="email"
              v-model="email"
              type="email"
              required
              autocomplete="username"
              autofocus
              inputmode="email"
              dir="ltr"
              class="block w-full h-11 text-sm rounded-xl ps-10 pe-3.5 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition-all"
              placeholder="name@novixa.dev"
            />
          </div>
        </div>

        <!-- Password field -->
        <div>
          <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
              {{ isRtl ? 'كلمة المرور' : 'Password' }}
            </label>
            <NuxtLink
              to="/auth/forgot-password"
              class="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 transition-colors"
            >
              {{ isRtl ? 'نسيت كلمة المرور؟' : 'Forgot password?' }}
            </NuxtLink>
          </div>
          <div class="relative">
            <Lock class="w-4 h-4 text-slate-400 absolute top-1/2 -translate-y-1/2 start-3.5 pointer-events-none" aria-hidden="true" />
            <input
              id="password"
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              dir="ltr"
              class="block w-full h-11 text-sm rounded-xl ps-10 pe-11 bg-slate-50 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600/30 focus:border-blue-600 transition-all"
              placeholder="••••••••"
              @keyup="handlePasswordKey"
            />
            <button
              type="button"
              class="absolute inset-y-0 end-0 px-3 inline-flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 rounded-e-xl transition-colors"
              :aria-pressed="showPassword"
              :aria-label="showPassword ? (isRtl ? 'إخفاء كلمة المرور' : 'Hide password') : (isRtl ? 'إظهار كلمة المرور' : 'Show password')"
              @click="showPassword = !showPassword"
            >
              <EyeOff v-if="showPassword" class="w-4 h-4" aria-hidden="true" />
              <Eye v-else class="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
          <p v-if="capsLockOn" class="mt-1.5 text-[11px] font-medium text-amber-600 dark:text-amber-400 flex items-center gap-1">
            <AlertCircle class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
            {{ isRtl ? 'زر الأحرف الكبيرة (Caps Lock) مفعّل' : 'Caps Lock is on' }}
          </p>
        </div>

        <!-- Submit Button -->
        <div class="pt-2">
          <button
            type="submit"
            :disabled="loading"
            class="w-full h-11 flex justify-center items-center gap-2 px-4 rounded-xl shadow-md shadow-blue-600/20 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 dark:focus:ring-offset-slate-900 transition-all disabled:opacity-60 disabled:cursor-not-allowed"
          >
            <Loader2 v-if="loading" class="w-4 h-4 animate-spin" aria-hidden="true" />
            <span>{{ loading ? (isRtl ? 'جاري الدخول...' : 'Signing in...') : (isRtl ? 'تسجيل الدخول' : 'Sign In') }}</span>
            <component :is="isRtl ? ArrowLeft : ArrowRight" v-if="!loading" class="w-4 h-4" aria-hidden="true" />
          </button>
        </div>
      </form>

      <!-- Security reassurance footer -->
      <div class="mt-6 pt-5 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
        <ShieldCheck class="w-3.5 h-3.5 text-teal-500 shrink-0" aria-hidden="true" />
        <span>{{ isRtl ? 'حماية مشفّرة للجلسة والبيانات الداخلية' : 'Protected internal workspace session' }}</span>
      </div>

      <!-- Quick Demo Switcher (development builds only, never shipped to production) -->
      <div v-if="isDev" class="mt-5 pt-5 border-t border-slate-100 dark:border-white/[0.06]">
        <p class="text-[11px] font-semibold text-slate-400 mb-2.5 text-center uppercase tracking-wider">
          {{ isRtl ? 'حسابات التجربة السريعة (للتطوير فقط):' : 'Quick Demo Logins (Dev only):' }}
        </p>
        <div class="grid grid-cols-2 gap-2">
          <button
            type="button"
            class="p-2 rounded-xl bg-slate-50 dark:bg-slate-950/60 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800 text-start transition-colors"
            @click="setCredentials('ahmed@novixa.dev', 'password123')"
          >
            <span class="block text-xs font-semibold text-slate-900 dark:text-white">أحمد الحضرمي</span>
            <span class="block text-[10px] text-blue-600 dark:text-blue-400 font-medium">Owner</span>
          </button>
          <button
            type="button"
            class="p-2 rounded-xl bg-slate-50 dark:bg-slate-950/60 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800 text-start transition-colors"
            @click="setCredentials('tariq@novixa.dev', 'password123')"
          >
            <span class="block text-xs font-semibold text-slate-900 dark:text-white">طارق باوزير</span>
            <span class="block text-[10px] text-teal-600 dark:text-teal-400 font-medium">Manager</span>
          </button>
          <button
            type="button"
            class="p-2 rounded-xl bg-slate-50 dark:bg-slate-950/60 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800 text-start transition-colors"
            @click="setCredentials('omar@novixa.dev', 'password123')"
          >
            <span class="block text-xs font-semibold text-slate-900 dark:text-white">عمر بن محفوظ</span>
            <span class="block text-[10px] text-amber-600 dark:text-amber-400 font-medium">Member</span>
          </button>
          <button
            type="button"
            class="p-2 rounded-xl bg-slate-50 dark:bg-slate-950/60 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800 text-start transition-colors"
            @click="setCredentials('saeed@darhadramout.com', 'password123')"
          >
            <span class="block text-xs font-semibold text-slate-900 dark:text-white">سعيد الكندي</span>
            <span class="block text-[10px] text-purple-600 dark:text-purple-400 font-medium">Guest</span>
          </button>
        </div>
      </div>
    </div>
  </AuthShell>
</template>
