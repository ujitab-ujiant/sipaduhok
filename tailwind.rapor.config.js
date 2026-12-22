/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/views/**/rapor/**/*.blade.php',
    './resources/views/wali-kelas/rapor/**/*.blade.php',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
}
