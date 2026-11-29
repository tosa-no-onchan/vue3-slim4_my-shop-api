<script setup>
import { useCartStore } from '@/stores/cartStore'
import { useRouter } from 'vue-router'

const cartStore = useCartStore()
const router = useRouter()

const formatPrice = (price) => Number(price).toLocaleString()

// レジへ進む処理
const proceedToCheckout = () => {
  router.push('/checkout') // 注文情報入力（住所・氏名など）ページへ遷移
}
</script>

<template>
  <div class="cart-container">
    <h1>ショッピングカート</h1>

    <!-- カートが空の場合 -->
    <div v-if="cartStore.items.length === 0" class="empty-cart">
      <p>現在カートに商品は入っていません。</p>
      <router-link to="/" class="btn-secondary">買い物を続ける</router-link>
    </div>

    <!-- カートに商品がある場合 -->
    <div v-else>
      <table class="cart-table">
        <thead>
          <tr>
            <th>商品名</th>
            <th>単価</th>
            <th>数量</th>
            <th>小計</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in cartStore.items" :key="item.id">
            <td>
              <router-link :to="`/products/${item.id}`" class="product-link">
                {{ item.name }}
              </router-link>
            </td>
            <td>¥{{ formatPrice(item.price) }}</td>
            <td>
              <select
                :value="item.quantity"
                @change="cartStore.updateQuantity(item.id, Number($event.target.value))"
              >
                <option v-for="n in Math.min(item.stock, 10)" :key="n" :value="n">
                  {{ n }}
                </option>
              </select>
            </td>
            <td class="subtotal">¥{{ formatPrice(item.price * item.quantity) }}</td>
            <td>
              <button @click="cartStore.removeItem(item.id)" class="btn-remove">
                削除
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- 合計金額とレジボタン -->
      <div class="cart-summary">
        <div class="summary-row">
          <span>商品合計（{{ cartStore.totalCount }} 点）：</span>
          <span class="total-amount">¥{{ formatPrice(cartStore.totalPrice) }} <small>(税込)</small></span>
        </div>

        <div class="cart-actions">
          <router-link to="/" class="btn-secondary">買い物を続ける</router-link>
          <button @click="proceedToCheckout" class="btn-checkout">
            レジへ進む（注文手続き）
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.cart-container { max-width: 900px; margin: 0 auto; padding: 20px; }
.empty-cart { text-align: center; padding: 40px; background: #f9f9f9; border-radius: 8px; }
.cart-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
.cart-table th, .cart-table td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
.cart-table th { background: #f4f4f4; }
.product-link { color: #2c3e50; font-weight: bold; text-decoration: none; }
.product-link:hover { text-decoration: underline; }
.subtotal { font-weight: bold; }
select { padding: 6px; font-size: 1rem; }
.btn-remove {
  background: #fff; border: 1px solid #c5221f; color: #c5221f;
  padding: 4px 10px; border-radius: 4px; cursor: pointer;
}
.btn-remove:hover { background: #fce8e6; }
.cart-summary {
  background: #f9f9f9; padding: 20px; border-radius: 8px;
  display: flex; flex-direction: column; align-items: flex-end; gap: 16px;
}
.total-amount { font-size: 1.5rem; font-weight: bold; color: #c5221f; }
.cart-actions { display: flex; gap: 16px; align-items: center; }
.btn-secondary {
  padding: 10px 20px; border: 1px solid #ccc; border-radius: 6px;
  text-decoration: none; color: #333; background: #fff;
}
.btn-checkout {
  background: #137333; color: white; border: none;
  padding: 12px 28px; font-size: 1.1rem; font-weight: bold;
  border-radius: 6px; cursor: pointer;
}
.btn-checkout:hover { background: #0d5224; }
</style>
