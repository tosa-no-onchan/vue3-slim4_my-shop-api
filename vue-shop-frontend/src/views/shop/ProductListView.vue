<script setup>
import { ref, onMounted } from 'vue'
import { productApi } from '@/api/productApi'

const products = ref([])
const isLoading = ref(true)
const errorMessage = ref('')

// 画面表示時にAPIから商品一覧を取得
onMounted(async () => {
  try {
    products.value = await productApi.fetchAll()
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
})

// 金額のカンマ区切りフォーマット
const formatPrice = (price) => Number(price).toLocaleString()
</script>

<template>
  <div class="shop-container">
    <h1>商品一覧</h1>

    <!-- ローディング・エラー表示 -->
    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-else-if="products.length === 0">現在販売中の商品はありません。</p>

    <!-- 商品グリッド一覧 -->
    <div v-else class="product-grid">
      <div v-for="item in products" :key="item.id" class="product-card">
        <!-- 詳細ページへのリンク -->
        <router-link :to="`/products/${item.id}`" class="card-link">
          <img v-if="item.image_path" :src="item.image_path" :alt="item.name" class="product-img" />
          <div v-else class="image-placeholder">No Image</div>
          <h2 class="product-name">{{ item.name }}</h2>
          <p class="product-price">¥{{ formatPrice(item.price) }} <small>(税込)</small></p>
          <span v-if="item.stock > 0" class="badge in-stock">在庫あり</span>
          <span v-else class="badge sold-out">売り切れ</span>
        </router-link>
      </div>
    </div>
  </div>
</template>

<style scoped>
.shop-container { max-width: 1000px; margin: 0 auto; padding: 20px; }
.product-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 20px;
}
.product-card {
  border: 1px solid #ddd;
  border-radius: 8px;
  padding: 16px;
  transition: box-shadow 0.2s;
}
.product-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.card-link { text-decoration: none; color: inherit; display: block; }
.image-placeholder {
  background: #f4f4f4; height: 150px; display: flex;
  align-items: center; justify-content: center; color: #888; margin-bottom: 12px;
}
.product-name { font-size: 1.1rem; margin: 0 0 8px; }
.product-price { font-weight: bold; font-size: 1.2rem; color: #333; }
.product-img {
  width: 100%;
  height: 150px;
  object-fit: cover; /* 枠のサイズに合わせて綺麗にトリミング表示（全体を見せたい場合は contain に変更） */
  border-radius: 4px;
  margin-bottom: 12px;
  display: block;
}
.badge { font-size: 0.8rem; padding: 2px 8px; border-radius: 4px; }
.in-stock { background: #e6f4ea; color: #137333; }
.sold-out { background: #fce8e6; color: #c5221f; }
.error { color: red; }
</style>
