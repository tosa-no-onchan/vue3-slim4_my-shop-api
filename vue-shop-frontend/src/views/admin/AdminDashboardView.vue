<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAdminAuthStore } from '@/stores/adminAuthStore'
import { productApi } from '@/api/productApi'

const router = useRouter()
const authStore = useAdminAuthStore()

const products = ref([])
const isLoading = ref(true)

onMounted(async () => {
  try {
    products.value = await productApi.fetchAll()
  } finally {
    isLoading.value = false
  }
})

// 在庫切れ・残りわずかの商品を抽出
const outOfStockCount = computed(() => products.value.filter(p => p.stock === 0).length)
const lowStockCount = computed(() => products.value.filter(p => p.stock > 0 && p.stock <= 3).length)

const handleLogout = async () => {
  await authStore.logout()
  router.push('/admin/login')
}
</script>

<template>
  <div class="admin-dashboard">
    <!-- ヘッダーバー -->
    <header class="admin-header">
      <div>
        <h1>ショップ管理画面</h1>
        <span class="user-badge">ログイン中: {{ authStore.admin?.username }}</span>
      </div>
      <div class="header-actions">
        <router-link to="/" target="_blank" class="btn-outline">ショップを表示 ↗</router-link>
        <button @click="handleLogout" class="btn-logout">ログアウト</button>
      </div>
    </header>

    <!-- 状況サマリーカード -->
    <section class="summary-grid">
      <div class="summary-card">
        <h3>登録商品数</h3>
        <p class="stat-num">{{ products.length }} <small>点</small></p>
      </div>
      <div class="summary-card alert" v-if="outOfStockCount > 0">
        <h3>在庫切れ商品</h3>
        <p class="stat-num danger">{{ outOfStockCount }} <small>点</small></p>
      </div>
      <div class="summary-card">
        <h3>在庫わずか（3点以下）</h3>
        <p class="stat-num warn">{{ lowStockCount }} <small>点</small></p>
      </div>
    </section>

    <!-- メイン管理メニュー -->
    <section class="menu-grid">
      <router-link to="/admin/products/create" class="menu-card">
        <h2>＋ 新規商品登録</h2>
        <p>新しい商品の登録と画像アップロードを行います</p>
      </router-link>

      <router-link to="/admin/products" class="menu-card">
        <h2>📦 商品・在庫一覧管理</h2>
        <p>登録済み商品の価格変更・在庫補充・削除を行います</p>
      </router-link>

      <router-link to="/admin/orders" class="menu-card">
        <h2>🧾 注文管理</h2>
        <p>受注一覧の確認と発送ステータスの更新を行います</p>
      </router-link>

      <router-link to="/admin/users" class="menu-card">
        <h2>👥 利用者情報管理</h2>
        <p>登録会員の一覧や購入履歴を確認します</p>
      </router-link>
    </section>
  </div>
</template>

<style scoped>
.admin-dashboard { max-width: 1000px; margin: 0 auto; padding: 24px; }
.admin-header {
  display: flex; justify-content: space-between; align-items: center;
  border-bottom: 2px solid #eee; padding-bottom: 16px; margin-bottom: 24px;
}
.user-badge { font-size: 0.9rem; color: #555; }
.header-actions { display: flex; gap: 12px; }
.btn-outline {
  padding: 8px 14px; border: 1px solid #2c3e50; color: #2c3e50;
  border-radius: 6px; text-decoration: none; font-size: 0.9rem;
}
.btn-logout {
  padding: 8px 14px; background: #eee; border: none;
  border-radius: 6px; cursor: pointer; font-size: 0.9rem;
}
.summary-grid {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px; margin-bottom: 32px;
}
.summary-card {
  background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #e9ecef;
}
.summary-card.alert { background: #fce8e6; border-color: #f5c6cb; }
.stat-num { font-size: 2rem; font-weight: bold; margin: 8px 0 0; }
.stat-num.danger { color: #c5221f; }
.stat-num.warn { color: #d97706; }
.menu-grid {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;
}
.menu-card {
  display: block; padding: 24px; border: 1px solid #ddd; border-radius: 8px;
  text-decoration: none; color: inherit; transition: transform 0.15s, box-shadow 0.15s;
}
.menu-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.menu-card h2 { margin: 0 0 8px; font-size: 1.2rem; color: #2c3e50; }
.menu-card p { margin: 0; color: #666; font-size: 0.95rem; }
</style>

