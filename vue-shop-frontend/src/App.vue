<script setup>
import { useCartStore } from '@/stores/cartStore'

const cartStore = useCartStore()
</script>

<template>
  <header class="global-header">
    <div class="header-inner">
      <router-link to="/" class="site-title">My Shop</router-link>
      <nav>
        <router-link to="/cart" class="cart-btn">
          🛒 カート <span class="badge">{{ cartStore.totalCount }}</span>
        </router-link>
      </nav>
    </div>
  </header>

  <main>
    <router-view />
  </main>
</template>

<style>
/* 全体のリセット・基本フォント */
body {
  margin: 0;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  color: #333;
}
.global-header {
  background: #2c3e50;
  color: white;
  padding: 12px 20px;
}
.header-inner {
  max-width: 1000px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.site-title {
  color: white;
  text-decoration: none;
  font-size: 1.3rem;
  font-weight: bold;
}
.cart-btn {
  color: white;
  text-decoration: none;
  background: rgba(255, 255, 255, 0.15);
  padding: 8px 16px;
  border-radius: 20px;
  font-weight: bold;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.cart-btn:hover {
  background: rgba(255, 255, 255, 0.25);
}
.badge {
  background: #e74c3c;
  color: white;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 0.85rem;
}
</style>
