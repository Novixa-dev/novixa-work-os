import type { Config } from 'tailwindcss'

export default {
  darkMode: 'class',
  content: [
    './components/**/*.{vue,js,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './composables/**/*.{js,ts}',
    './utils/**/*.ts',
    './plugins/**/*.{js,ts}',
    './app.vue',
  ],
  theme: {
    extend: {
      colors: {
        // `primary` aliases the brand blue scale (used widely as bg-primary-600 etc.).
        primary: {
          50: '#EFF6FF', 100: '#DBEAFE', 200: '#BFDBFE', 300: '#93C5FD', 400: '#60A5FA',
          500: '#3B82F6', 600: '#2563EB', 700: '#1D4ED8', 800: '#1E40AF', 900: '#1E3A8A', 950: '#172554',
        },
        brand: {
          blue: '#2563EB',
          'blue-dark': '#1D4ED8',
          navy: '#0F172A',
          darker: '#020617',
          teal: '#14B8A6',
          'teal-dark': '#0D9488',
        },
      },
      boxShadow: {
        // Layered, low-contrast elevation scale used by cards, popovers and modals.
        soft: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
        card: '0 1px 2px 0 rgb(15 23 42 / 0.05), 0 4px 12px -2px rgb(15 23 42 / 0.06)',
        lift: '0 2px 4px -1px rgb(15 23 42 / 0.06), 0 12px 28px -6px rgb(15 23 42 / 0.14)',
        glow: '0 0 0 1px rgb(37 99 235 / 0.25), 0 8px 24px -6px rgb(37 99 235 / 0.45)',
      },
      keyframes: {
        'fade-in': {
          from: { opacity: '0', transform: 'translateY(4px)' },
          to: { opacity: '1', transform: 'translateY(0)' },
        },
      },
      animation: {
        // No fill-mode: the transform is dropped after the animation so it never becomes a containing block for fixed children.
        'fade-in': 'fade-in 0.25s ease-out',
      },
      fontFamily: {
        sans: ['Inter', 'IBM Plex Sans Arabic', 'Cairo', 'sans-serif'],
        arabic: ['IBM Plex Sans Arabic', 'Cairo', 'sans-serif'],
        mono: ['JetBrains Mono', 'ui-monospace', 'monospace'],
      },
    },
  },
  plugins: [],
} satisfies Config
