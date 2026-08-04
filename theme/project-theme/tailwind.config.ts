import type { Config } from 'tailwindcss';

export default {
  content: ['./theme/project-theme/**/*.php', './theme/project-theme/assets/src/**/*.{ts,js}'],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
} satisfies Config;
