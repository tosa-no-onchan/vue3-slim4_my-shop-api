<script setup>
import { ref } from 'vue'
import { useCartStore } from '@/stores/cartStore'
import { orderApi } from '@/api/orderApi'

const cartStore = useCartStore()

const customer = ref({
  name: '',
  email: '',
  postal_code: '',
  address: ''
})

const isSubmitting = ref(false)
const errorMessage = ref('')
const completedOrderId = ref(null) // 注文完了後に発行された注文番号が入る

const handleOrderSubmit = async () => {
  if (cartStore.items.length === 0) return

  isSubmitting.value = true
  errorMessage.value = ''

  try {
    const res = await orderApi.createOrder(customer.value, cartStore.items)
    completedOrderId.value = res.order_id
    // ★注文が完了したらカートの中身（localStorage含む）を空にする
    cartStore.clearCart()
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="checkout-container">
    <!-- ① 注文完了後のサンクス画面 -->
    <div v-if="completedOrderId" class="complete-box">
      <div class="check-icon">✔</div>
      <h1>ご注文ありがとうございました！</h1>
      <p class="order-number">注文番号：<strong>#{{ completedOrderId }}</strong></p>
      <p>ご入力いただいたメールアドレス宛に確認のご連絡をお送りいたします。<br />商品の発送まで今しばらくお待ちください。</p>
      <router-link to="/" class="btn-home">トップページへ戻る</router-link>
    </div>

    <!-- ② カートが空の状態で直接アクセスされた場合 -->
    <div v-else-if="cartStore.items.length === 0" class="empty-box">
      <p>カートに商品が入っていません。</p>
      <router-link to="/" class="btn-home">商品一覧へ戻る</router-link>
    </div>

    <!-- ③ 注文手続きフォーム -->
    <div v-else>
      <h1>ご注文手続き（お届け先入力）</h1>

      <p v-if="errorMessage" class="error-box">{{ errorMessage }}</p>

      <div class="checkout-layout">
        <!-- 左側：お届け先入力フォーム -->
        <form @submit.prevent="handleOrderSubmit" class="customer-form">
          <h2>お客様・お届け先情報</h2>

          <div class="form-group">
            <label>お名前 <span class="req">*</span></label>
            <input v-model="customer.name" type="text" required placeholder="例：土佐 花子" />
          </div>

          <div class="form-group">
            <label>メールアドレス <span class="req">*</span></label>
            <input v-model="customer.email" type="email" required placeholder="例：hanako@example.com" />
          </div>

          <div class="form-group">
            <label>郵便番号 <span class="req">*</span></label>
            <input v-model="customer.postal_code" type="text" required placeholder="例：123-4567" />
          </div>

          <div class="form-group">
            <label>ご住所 <span class="req">*</span></label>
            <input v-model="customer.address" type="text" required placeholder="例：東京都千代田区..." />
          </div>

          <div class="form-actions">
            <router-link to="/cart" class="btn-back">← カートへ戻る</router-link>
            <button type="submit" :disabled="isSubmitting" class="btn-order">
              {{ isSubmitting ? '注文処理中...' : 'この内容で注文を確定する' }}
            </button>
          </div>
        </form>

        <!-- 右側：ご注文内容サマリー -->
        <aside class="order-summary">
          <h2>ご注文内容</h2>
          <ul class="summary-list">
            <li v-for="item in cartStore.items" :key="item.id">
              <span>{{ item.name }} × {{ item.quantity }}点</span>
              <span>¥{{ (item.price * item.quantity).toLocaleString() }}</span>
            </li>
          </ul>
          <div class="summary-total">
            <span>お支払い合計（税込）</span>
            <strong>¥{{ cartStore.totalPrice.toLocaleString() }}</strong>
          </div>
        </aside>
      </div>
    </div>
  </div>
</template>

<style scoped>
.checkout-container { max-width: 960px; margin: 0 auto; padding: 24px 20px; }
.checkout-layout { display: flex; gap: 32px; flex-wrap: wrap; align-items: flex-start; }
.customer-form {
  flex: 1 1 480px; background: #fff; padding: 24px;
  border: 1px solid #ddd; border-radius: 8px;
}
.customer-form h2, .order-summary h2 { margin-top: 0; font-size: 1.2rem; border-bottom: 1px solid #eee; padding-bottom: 10px; }
.form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
label { font-weight: bold; font-size: 0.95rem; }
.req { color: #c5221f; }
input { padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
.form-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 24px; gap: 12px; }
.btn-back { color: #555; text-decoration: none; }
.btn-order {
  background: #137333; color: #fff; border: none; padding: 14px 24px;
  font-size: 1.05rem; font-weight: bold; border-radius: 6px; cursor: pointer;
}
.btn-order:hover { background: #0d5224; }
.btn-order:disabled { background: #95a5a6; cursor: not-allowed; }
.order-summary {
  flex: 1 1 300px; background: #f8f9fa; padding: 20px;
  border: 1px solid #e9ecef; border-radius: 8px;
}
.summary-list { list-style: none; padding: 0; margin: 0 0 16px; }
.summary-list li {
  display: flex; justify-content: space-between; padding: 8px 0;
  border-bottom: 1px dashed #ddd; font-size: 0.95rem;
}
.summary-total {
  display: flex; justify-content: space-between; align-items: center;
  font-size: 1.1rem; padding-top: 8px;
}
.summary-total strong { font-size: 1.4rem; color: #c5221f; }
.error-box { background: #fce8e6; color: #c5221f; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
.complete-box, .empty-box {
  text-align: center; padding: 48px 24px; background: #f8f9fa;
  border-radius: 8px; border: 1px solid #e9ecef;
}
.check-icon {
  width: 60px; height: 60px; background: #137333; color: #fff;
  font-size: 2rem; line-height: 60px; border-radius: 50%; margin: 0 auto 16px;
}
.order-number { font-size: 1.2rem; margin: 16px 0; }
.btn-home {
  display: inline-block; margin-top: 20px; padding: 12px 24px;
  background: #2c3e50; color: #fff; text-decoration: none; border-radius: 6px;
}
</style>

