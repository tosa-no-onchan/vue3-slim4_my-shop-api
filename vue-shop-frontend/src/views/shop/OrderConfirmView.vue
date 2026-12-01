<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useCartStore } from '@/stores/cartStore'
import { orderApi } from '@/api/orderApi'

const router = useRouter()
const cartStore = useCartStore()

const isSubmitting = ref(false)
const errorMessage = ref('')
const completedOrderId = ref(null)

// 直接URLアクセスなどで顧客情報が未入力の場合は入力画面へ戻す
onMounted(() => {
  if (!completedOrderId.value) {
    if (cartStore.items.length === 0) {
      router.replace('/cart')
    } else if (!cartStore.customer.name || !cartStore.customer.email) {
      router.replace('/checkout')
    }
  }
})

// ★ここで初めて注文確定APIを実行する
const handleFinalOrder = async () => {
  if (cartStore.items.length === 0 || isSubmitting.value) return

  isSubmitting.value = true
  errorMessage.value = ''

  try {
    const res = await orderApi.createOrder(cartStore.customer, cartStore.items)
    completedOrderId.value = res.order_id
    // 注文完了後にカートと顧客情報をクリア
    cartStore.clearCart()
  } catch (err) {
    errorMessage.value = err.message || '注文処理中にエラーが発生しました。'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="confirm-container">
    <!-- ① 注文完了後のサンクス画面（ステップ3） -->
    <div v-if="completedOrderId" class="complete-box">
      <div class="step-bar center">
        <span class="step">1. お届け先入力</span>
        <span class="step-arrow">▶</span>
        <span class="step">2. ご注文内容の確認</span>
        <span class="step-arrow">▶</span>
        <span class="step active">3. 注文完了</span>
      </div>

      <div class="check-icon">✔</div>
      <h1>ご注文ありがとうございました！</h1>
      <p class="order-number">注文番号：<strong>#{{ completedOrderId }}</strong></p>
      <p>ご入力いただいたメールアドレス宛に確認のご連絡をお送りいたしました。<br />商品の発送まで今しばらくお待ちください。</p>
      <router-link to="/" class="btn-home">トップページへ戻る</router-link>
    </div>

    <!-- ② 最終確認画面（ステップ2） -->
    <div v-else>
      <div class="step-bar">
        <span class="step">1. お届け先入力</span>
        <span class="step-arrow">▶</span>
        <span class="step active">2. ご注文内容の確認</span>
        <span class="step-arrow">▶</span>
        <span class="step">3. 注文完了</span>
      </div>

      <h1>ご注文内容の最終確認</h1>
      <p class="lead-text">以下の内容でよろしければ「この内容で注文を確定する」ボタンを押してください。</p>

      <p v-if="errorMessage" class="error-box">{{ errorMessage }}</p>

      <!-- お届け先情報の確認テーブル -->
      <section class="confirm-section">
        <div class="section-header">
          <h2>お届け先・お客様情報</h2>
          <router-link to="/checkout" class="btn-edit">修正する</router-link>
        </div>
        <table class="info-table">
          <tbody>
            <tr>
              <th>お名前</th>
              <td>{{ cartStore.customer.name }} 様</td>
            </tr>
            <tr>
              <th>メールアドレス</th>
              <td>{{ cartStore.customer.email }}</td>
            </tr>
            <tr>
              <th>郵便番号</th>
              <td>〒{{ cartStore.customer.postal_code }}</td>
            </tr>
            <tr>
              <th>ご住所</th>
              <td>{{ cartStore.customer.address }}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <!-- ご注文商品の確認テーブル -->
      <section class="confirm-section">
        <div class="section-header">
          <h2>ご注文商品</h2>
          <router-link to="/cart" class="btn-edit">カートを変更</router-link>
        </div>
        <table class="items-table">
          <thead>
            <tr>
              <th>商品名</th>
              <th class="num">単価</th>
              <th class="num">数量</th>
              <th class="num">小計</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in cartStore.items" :key="item.id">
              <td>{{ item.name }}</td>
              <td class="num">¥{{ item.price.toLocaleString() }}</td>
              <td class="num">{{ item.quantity }}点</td>
              <td class="num">¥{{ (item.price * item.quantity).toLocaleString() }}</td>
            </tr>
          </tbody>
        </table>

        <div class="total-row">
          <span>お支払い合計（税込）</span>
          <strong>¥{{ cartStore.totalPrice.toLocaleString() }}</strong>
        </div>
      </section>

      <!-- 操作ボタン -->
      <div class="confirm-actions">
        <router-link to="/checkout" class="btn-back">← 入力画面へ戻る</router-link>
        <button @click="handleFinalOrder" :disabled="isSubmitting" class="btn-order">
          {{ isSubmitting ? '注文を確定しています...' : 'この内容で注文を確定する' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.confirm-container { max-width: 820px; margin: 0 auto; padding: 24px 20px; }
.step-bar {
  display: flex; align-items: center; gap: 10px; margin-bottom: 20px;
  font-size: 0.9rem; background: #f8f9fa; padding: 12px 16px; border-radius: 6px;
}
.step-bar.center { justify-content: center; margin-bottom: 28px; }
.step { color: #888; font-weight: bold; }
.step.active { color: #137333; border-bottom: 2px solid #137333; padding-bottom: 2px; }
.step-arrow { color: #ccc; }
.lead-text { color: #555; margin-bottom: 20px; }
.confirm-section {
  background: #fff; border: 1px solid #ddd; border-radius: 8px;
  padding: 20px; margin-bottom: 24px;
}
.section-header {
  display: flex; justify-content: space-between; align-items: center;
  border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 14px;
}
.section-header h2 { margin: 0; font-size: 1.15rem; }
.btn-edit {
  font-size: 0.85rem; color: #1a73e8; text-decoration: none;
  border: 1px solid #1a73e8; padding: 4px 10px; border-radius: 4px;
}
.info-table, .items-table { width: 100%; border-collapse: collapse; }
.info-table th, .info-table td {
  padding: 10px; border-bottom: 1px solid #f0f0f0; text-align: left;
}
.info-table th { width: 160px; color: #555; background: #fafafa; }
.items-table th, .items-table td {
  padding: 10px; border-bottom: 1px solid #eee; text-align: left;
}
.items-table th { background: #fafafa; color: #555; }
.items-table .num { text-align: right; }
.total-row {
  display: flex; justify-content: flex-end; align-items: center; gap: 20px;
  margin-top: 16px; padding-top: 12px; border-top: 2px solid #eee; font-size: 1.1rem;
}
.total-row strong { font-size: 1.5rem; color: #c5221f; }
.confirm-actions {
  display: flex; justify-content: space-between; align-items: center;
  margin-top: 28px; gap: 16px;
}
.btn-back { color: #555; text-decoration: none; font-weight: bold; }
.btn-order {
  background: #137333; color: #fff; border: none; padding: 16px 32px;
  font-size: 1.1rem; font-weight: bold; border-radius: 6px; cursor: pointer;
}
.btn-order:hover { background: #0d5224; }
.btn-order:disabled { background: #95a5a6; cursor: not-allowed; }
.error-box { background: #fce8e6; color: #c5221f; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
.complete-box {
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
