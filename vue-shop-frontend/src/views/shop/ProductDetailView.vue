<script setup>
import { ref, onMounted, watch } from 'vue'
import { productApi } from '@/api/productApi'
// ※Piniaでカートストアを作る場合のイメージ
import { useCartStore } from '@/stores/cartStore'

// ルーターから渡される商品ID
const props = defineProps({
  id: { type: String, required: true }
})

const cartStore = useCartStore()

const product = ref(null)
const quantity = ref(1)
const isLoading = ref(true)
const notFound = ref(false)
const errorMessage = ref('')
const addedMessage = ref('')

// 商品データを取得する関数
const loadProduct = async (productId) => {
  isLoading.value = true
  notFound.value = false
  errorMessage.value = ''
  try {
    const data = await productApi.fetchById(productId)
    if (!data) {
      notFound.value = true
    } else {
      product.value = data
      quantity.value = 1
    }
  } catch (err) {
    console.error(err)
    errorMessage.value = err.message || '商品の読み込みに失敗しました'
  } finally {
    isLoading.value = false
  }
}

onMounted(() => loadProduct(props.id))

// 詳細ページから別の商品詳細ページへ直接遷移した際も再取得する
watch(() => props.id, (newId) => loadProduct(newId))

// カートに入れる処理
const handleAddToCart = () => {
  // ★Piniaストアの addItem を呼び出す（自動で localStorage にも保存される）
  cartStore.addItem(product.value, quantity.value)
  addedMessage.value = `「${product.value.name}」を ${quantity.value}個 カートに追加しました！`
  setTimeout(() => { addedMessage.value = '' }, 3000)
}
</script>

<template>
  <div class="detail-container">
    <router-link to="/" class="back-link">← 商品一覧へ戻る</router-link>

    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
    <div v-else-if="notFound" class="not-found">
      <h2>お探しの商品は見つかりませんでした</h2>
      <p>削除されたか、URLが間違っている可能性があります。</p>
    </div>

    <div v-else-if="product" class="product-detail">
      <!-- ★商品画像（登録されていれば表示、なければプレースホルダー） -->
      <div class="detail-image-box">
        <img v-if="product.image_path" :src="product.image_path" :alt="product.name" class="detail-img" />
        <div v-else class="detail-image-placeholder">No Image</div>
      </div>

      <div class="detail-info">
        <h1>{{ product.name }}</h1>
        <p class="price">¥{{ Number(product.price).toLocaleString() }} <small>(税込)</small></p>

        <div class="stock-status">
          <span v-if="product.stock > 0">在庫あり（残り {{ product.stock }} 点）</span>
          <span v-else class="sold-out">現在在庫切れです</span>
        </div>

        <!-- 在庫がある場合のみ購入フォームを表示 -->
        <div v-if="product.stock > 0" class="purchase-box">
          <label>
            数量：
            <select v-model.number="quantity">
              <!-- 在庫数を上限に選択肢を生成（最大10個まで） -->
              <option v-for="n in Math.min(product.stock, 10)" :key="n" :value="n">
                {{ n }}
              </option>
            </select>
          </label>

          <button @click="handleAddToCart" class="btn-cart">
            カートに入れる
          </button>
        </div>

        <p v-if="addedMessage" class="success-msg">{{ addedMessage }}</p>
      </div>
    </div>
  </div>
</template>

<style scoped>
.detail-container { max-width: 800px; margin: 0 auto; padding: 20px; }
.back-link { display: inline-block; margin-bottom: 20px; color: #555; text-decoration: none; }
.product-detail { display: flex; gap: 32px; flex-wrap: wrap; }
.detail-image-box { flex: 1 1 300px; }
.detail-img {
  width: 100%;
  max-height: 360px;
  object-fit: contain;
  border: 1px solid #eee;
  border-radius: 8px;
  background: #fafafa;
}
.detail-image-placeholder {
  height: 300px; background: #f4f4f4; border-radius: 8px;
  display: flex; align-items: center; justify-content: center; color: #888;
}
.detail-info { flex: 1 1 300px; }
.price { font-size: 1.6rem; font-weight: bold; margin: 12px 0; }
.sold-out { color: #c5221f; font-weight: bold; }
.purchase-box { margin-top: 24px; display: flex; gap: 12px; align-items: center; }
select { padding: 8px; font-size: 1rem; }
.btn-cart {
  background: #2c3e50; color: white; border: none;
  padding: 12px 24px; font-size: 1rem; border-radius: 6px; cursor: pointer;
}
.btn-cart:hover { background: #1a252f; }
.success-msg { margin-top: 16px; color: #137333; font-weight: bold; }
</style>

