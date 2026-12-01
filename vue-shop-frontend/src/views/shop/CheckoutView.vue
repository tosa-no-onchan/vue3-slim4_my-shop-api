<script setup>
import { ref } from 'vue'
import { useCartStore } from '@/stores/cartStore'
import { orderApi } from '@/api/orderApi'

const router = useRouter()
const cartStore = useCartStore()

// ★ストアに保存されている値（確認画面から戻った時用）を初期値にセット
const customer = ref({
  name: cartStore.customer.name || '',
  email: cartStore.customer.email || '',
  postal_code: cartStore.customer.postal_code || '',
  address: cartStore.customer.address || ''
})

// ★ここではAPI送信せず、ストアに保存して最終確認画面（/confirm）へ進む
const handleToConfirm = () => {
  if (cartStore.items.length === 0) return

  cartStore.setCustomer(customer.value)
  router.push('/confirm')
}

</script>

<template>
  <div class="checkout-container">
    <!-- カートが空の状態で直接アクセスされた場合 -->
    <div v-if="cartStore.items.length === 0" class="empty-box">
      <p>カートに商品が入っていません。</p>
      <router-link to="/" class="btn-home">商品一覧へ戻る</router-link>
    </div>

    <!-- 注文手続きフォーム -->
    <div v-else>
      <!-- ステップ表示 -->
      <div class="step-bar">
        <span class="step active">1. お届け先入力</span>
        <span class="step-arrow">▶</span>
        <span class="step">2. ご注文内容の確認</span>
        <span class="step-arrow">▶</span>
        <span class="step">3. 注文完了</span>
      </div>

      <h1>ご注文手続き（お届け先入力）</h1>

      <div class="checkout-layout">
        <!-- 左側：お届け先入力フォーム -->
        <form @submit.prevent="handleToConfirm" class="customer-form">
          <h2>お客様・お届け先情報</h2>

          <div class="form-group">
            <label>お名前 <span class="req">*</span></label>
            <input v-model.trim="customer.name" type="text" required placeholder="例：土佐 花子" />
          </div>

          <div class="form-group">
            <label>メールアドレス <span class="req">*</span></label>
            <input v-model.trim="customer.email" type="email" required placeholder="例：hanako@example.com" />
          </div>

          <div class="form-group">
            <label>郵便番号 <span class="req">*</span></label>
            <input v-model.trim="customer.postal_code" type="text" required placeholder="例：781-1101" />
          </div>

          <div class="form-group">
            <label>ご住所 <span class="req">*</span></label>
            <input v-model.trim="customer.address" type="text" required placeholder="例：高知県土佐市..." />
          </div>

          <div class="form-actions">
            <router-link to="/cart" class="btn-back">← カートへ戻る</router-link>
            <button type="submit" class="btn-next">
              入力内容の確認へ進む →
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
.step-bar {
  display: flex; align-items: center; gap: 10px; margin-bottom: 20px;
  font-size: 0.9rem; background: #f8f9fa; padding: 12px 16px; border-radius: 6px;
}
.step { color: #888; font-weight: bold; }
.step.active { color: #137333; border-bottom: 2px solid #137333; padding-bottom: 2px; }
.step-arrow { color: #ccc; }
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
.btn-next {
  background: #1a73e8; color: #fff; border: none; padding: 14px 24px;
  font-size: 1.05rem; font-weight: bold; border-radius: 6px; cursor: pointer;
}
.btn-next:hover { background: #1557b0; }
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
.empty-box {
  text-align: center; padding: 48px 24px; background: #f8f9fa;
  border-radius: 8px; border: 1px solid #e9ecef;
}
.btn-home {
  display: inline-block; margin-top: 20px; padding: 12px 24px;
  background: #2c3e50; color: #fff; text-decoration: none; border-radius: 6px;
}
</style>

