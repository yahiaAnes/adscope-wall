/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        paper: '#F5F3ED',
        card: '#FFFFFF',
        ink: '#20201E',
        muted: '#7a766c',
        line: '#E5E1D7',
        accent: '#FF5938',
        accentDark: '#e04420',
        ok: '#17a35f',
        bad: '#d6453d',
        gold: '#e8a317',
      },
      fontFamily: {
        sans: ['Tajawal', 'Segoe UI', 'Tahoma', 'Arial', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
