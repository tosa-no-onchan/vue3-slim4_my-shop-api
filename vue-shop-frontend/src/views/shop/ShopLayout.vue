<script setup>
import { useCartStore } from '@/stores/cartStore'
const cartStore = useCartStore()
</script>

<template>
  <header class="shop-header">
    <router-link to="/" class="logo">My Shop</router-link>
    <nav>
      <router-link to="/cart" class="cart-link">
        カート ({{ cartStore.totalCount }})
      </router-link>
    </nav>
  </header>
</template>
