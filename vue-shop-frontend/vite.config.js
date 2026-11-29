

import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

export default defineConfig({
  base: '/shop/', // ★ベースURLを /shop/ に固定
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  },
  // ★ビルド成果物を直接 shop-backend/public/shop/ に出力（uploads と api は消さない設定）
  build: {
    outDir: '../shop-backend/public/shop',
    emptyOutDir: false 
  },
  server: {
    proxy: {
      '/shop/api': {
        target: 'http://192.168.1.170:8000', // C++サーバーのポートに合わせてください
        changeOrigin: true,
        //rewrite: (path) => path.replace(/^\/api/, '')
      },
      '/shop/uploads': { target: 'http://192.168.1.170:8000', changeOrigin: true }
    }
  }
})