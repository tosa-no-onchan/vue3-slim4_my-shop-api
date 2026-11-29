<script setup>
import { ref, onMounted } from 'vue'
import { productApi } from '@/api/productApi'

const products = ref([])
const isLoading = ref(true)
const errorMessage = ref('')

const loadProducts = async () => {
  isLoading.value = true
  try {
    products.value = await productApi.fetchAll()
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
}

onMounted(loadProducts)

// 商品削除処理
const handleDelete = async (product) => {
  if (!confirm(`「${product.name}」を本当に削除しますか？\n（この操作は取り消せません）`)) {
    return
  }
  try {
    await productApi.remove(product.id)
    // 画面のリストからも即座に消す
    products.value = products.value.filter(p => p.id !== product.id)
  } catch (err) {
    alert(err.message)
  }
}
</script>

<template>
  <div class="admin-container">
    <div class="page-header">
      <div>
        <router-link to="/admin" class="back-link">← ダッシュボードへ戻る</router-link>
        <h1>商品・在庫一覧管理</h1>
      </div>
      <router-link to="/admin/products/create" class="btn-primary">＋ 新規商品登録</router-link>
    </div>

    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-else-if="products.length === 0">商品が登録されていません。</p>

    <table v-else class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>画像</th>
          <th>商品名</th>
          <th>販売価格</th>
          <th>在庫数</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in products" :key="item.id">
          <td>{{ item.id }}</td>
          <td>
            <img v-if="item.image_path" :src="item.image_path" class="thumb" />
            <span v-else class="no-img">なし</span>
          </td>
          <td class="name-cell">{{ item.name }}</td>
          <td>¥{{ Number(item.price).toLocaleString() }}</td>
          <td>
            <span :class="['stock-badge', item.stock === 0 ? 'zero' : item.stock <= 3 ? 'low' : 'ok']">
              {{ item.stock }} 点
            </span>
          </td>
          <td class="action-cell">
            <router-link :to="`/admin/products/${item.id}/edit`" class="btn-edit">編集</router-link>
            <button @click="handleDelete(item)" class="btn-delete">削除</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.admin-container { max-width: 1000px; margin: 0 auto; padding: 24px; }
.page-header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; }
.back-link { color: #555; text-decoration: none; font-size: 0.9rem; }
h1 { margin: 8px 0 0; }
.btn-primary {
  background: #2c3e50; color: #fff; padding: 10px 18px;
  border-radius: 6px; text-decoration: none; font-weight: bold;
}
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th, .admin-table td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
.admin-table th { background: #f4f4f4; }
.thumb { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
.no-img { font-size: 0.8rem; color: #999; }
.name-cell { font-weight: bold; }
.stock-badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.9rem; }
.stock-badge.ok { background: #e6f4ea; color: #137333; }
.stock-badge.low { background: #fef3c7; color: #d97706; }
.stock-badge.zero { background: #fce8e6; color: #c5221f; }
.action-cell { display: flex; gap: 8px; }
.btn-edit {
  padding: 6px 12px; background: #fff; border: 1px solid #2c3e50;
  color: #2c3e50; border-radius: 4px; text-decoration: none; font-size: 0.9rem;
}
.btn-delete {
  padding: 6px 12px; background: #fff; border: 1px solid #c5221f;
  color: #c5221f; border-radius: 4px; cursor: pointer; font-size: 0.9rem;
}
.btn-delete:hover { background: #fce8e6; }
</style>
