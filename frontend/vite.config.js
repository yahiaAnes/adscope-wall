import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';


// الافتراضي = الباك إند المحلي. لا توجّه /api إلى الإنتاج افتراضيًا وإلا فسدت
// الجلسة محليًا (كوكي الجلسة يُحفظ على localhost والـ callback يعود إلى نطاق آخر).
// للتطوير على قاعدة بيانات الإنتاج: VITE_BACKEND=https://adscope-panel.souqify.app
const backend = process.env.VITE_BACKEND || 'http://127.0.0.1:8000';

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: {
      '/api': { target: backend, changeOrigin: true },
      '/sanctum': { target: backend, changeOrigin: true },
    },
  },
});
