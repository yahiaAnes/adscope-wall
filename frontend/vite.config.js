import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';


const backend = process.env.VITE_BACKEND || 'https://adscope-panel.souqify.app';

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: {
      '/api': { target: backend, changeOrigin: false },
      '/sanctum': { target: backend, changeOrigin: false },
    },
  },
});
