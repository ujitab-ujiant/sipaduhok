/** @type {import('tailwindcss').Config} */
// Tailwind khusus halaman publik (landing + auth). Dipisah dari tailwind.config.js karena
// warna `primary`/`secondary` di sini akan menimpa kelas Bootstrap bridge di halaman admin.
// Nilai tema disalin dari konfigurasi Tailwind CDN lama agar tampilan tidak berubah.
export default {
  content: [
    './resources/views/*.blade.php',
    './resources/views/auth/**/*.blade.php',
    './resources/views/landing/**/*.blade.php',
    './resources/views/partials/program-*.blade.php',
    './resources/views/layouts/landing.blade.php',
    './resources/views/layouts/auth.blade.php',
    './resources/views/components/navbar.blade.php',
    './resources/views/components/footer.blade.php',
    './resources/views/components/seo-meta.blade.php',
    './resources/views/components/landing/**/*.blade.php',
    './app/Models/Berita.php',
    './resources/views/components/lms/lightbox.blade.php',
    './resources/js/components/media-lightbox.js',
    './resources/js/public-site.js',
    './resources/js/public-site/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        primary: '#165fac',
        secondary: '#287f3b',
        'accent-orange': '#d45930',
        'accent-yellow': '#fac030',
        'accent-bright': '#ffe400',
        cream: '#e8e7e2',
      },
      fontFamily: {
        poppins: ['Poppins', 'sans-serif'],
      },
      keyframes: {
        'float-putar': {
          '0%, 100%': { transform: 'translate3d(0, 0, 0) rotate(0deg)' },
          '25%': { transform: 'translate3d(0, -30px, 0) rotate(90deg)' },
          '50%': { transform: 'translate3d(0, -60px, 0) rotate(180deg)' },
          '75%': { transform: 'translate3d(0, -30px, 0) rotate(270deg)' },
        },
        'geser-gradien': {
          '0%': { backgroundPosition: '0% 50%' },
          '50%': { backgroundPosition: '100% 50%' },
          '100%': { backgroundPosition: '0% 50%' },
        },
        blob: {
          '0%, 100%': { transform: 'translate3d(0, 0, 0) scale(1)' },
          '33%': { transform: 'translate3d(30px, -30px, 0) scale(1.08)' },
          '66%': { transform: 'translate3d(-20px, 20px, 0) scale(0.92)' },
        },
        'scale-in': {
          from: { opacity: '0', transform: 'translate3d(0, 0, 0) scale(0.94)' },
          to: { opacity: '1', transform: 'translate3d(0, 0, 0) scale(1)' },
        },
        'geser-masuk': {
          to: { opacity: '1', transform: 'translate3d(0, 0, 0)' },
        },
        'progres-gulir': {
          from: { transform: 'scaleX(0)' },
          to: { transform: 'scaleX(1)' },
        },
        'fade-in': {
          from: { opacity: '0' },
          to: { opacity: '1' },
        },
        'zoom-in': {
          from: { opacity: '0', transform: 'translate3d(0, 0, 0) scale(0.92)' },
          to: { opacity: '1', transform: 'translate3d(0, 0, 0) scale(1)' },
        },
        'float-kecil': {
          '0%, 100%': { transform: 'translate3d(0, 0, 0)' },
          '50%': { transform: 'translate3d(0, -10px, 0)' },
        },
        'slide-in-left': {
          from: { opacity: '0', transform: 'translate3d(-28px, 0, 0)' },
          to: { opacity: '1', transform: 'translate3d(0, 0, 0)' },
        },
        'slide-in-right': {
          from: { opacity: '0', transform: 'translate3d(28px, 0, 0)' },
          to: { opacity: '1', transform: 'translate3d(0, 0, 0)' },
        },
        'fade-in-up': {
          from: { opacity: '0', transform: 'translate3d(0, 22px, 0)' },
          to: { opacity: '1', transform: 'translate3d(0, 0, 0)' },
        },
        float: {
          '0%, 100%': { transform: 'translate3d(0, 0, 0)' },
          '50%': { transform: 'translate3d(0, -20px, 0)' },
        },
        'float-gentle': {
          '0%, 100%': { transform: 'translate3d(0, 0, 0)' },
          '50%': { transform: 'translate3d(0, 10px, 0)' },
        },
        'scroll-down': {
          '0%': { opacity: '1', transform: 'translate3d(0, 0, 0)' },
          '50%': { opacity: '0.3', transform: 'translate3d(0, 0.75rem, 0)' },
          '100%': { opacity: '0', transform: 'translate3d(0, 0.75rem, 0)' },
        },
      },
      animation: {
        'fade-up': 'fade-in-up 0.65s cubic-bezier(0.22, 1, 0.36, 1) both',
        blob: 'blob 8s ease-in-out infinite',
        'scale-in': 'scale-in 0.55s cubic-bezier(0.22, 1, 0.36, 1) both',
        'fade-in-up-lambat': 'fade-in-up 0.7s cubic-bezier(0.22, 1, 0.36, 1) both',
        'float-cepat': 'float 3s ease-in-out infinite',
        'geser-masuk': 'geser-masuk 0.5s cubic-bezier(0.22, 1, 0.36, 1) forwards',
        'progres-gulir': 'progres-gulir linear both',
        'fade-in': 'fade-in 0.3s cubic-bezier(0.22, 1, 0.36, 1) both',
        'zoom-in': 'zoom-in 0.35s cubic-bezier(0.22, 1, 0.36, 1) both',
        'float-kecil': 'float-kecil 3.5s ease-in-out infinite',
        'slide-in-left': 'slide-in-left 0.55s cubic-bezier(0.22, 1, 0.36, 1) both',
        'slide-in-right': 'slide-in-right 0.55s cubic-bezier(0.22, 1, 0.36, 1) both',
        'fade-in-up': 'fade-in-up 0.55s cubic-bezier(0.22, 1, 0.36, 1) both',
        float: 'float 6s ease-in-out infinite',
        'float-gentle': 'float-gentle 3s ease-in-out infinite',
        'scroll-down': 'scroll-down 2s ease-in-out infinite',
      },
    },
  },
  plugins: [],
}
