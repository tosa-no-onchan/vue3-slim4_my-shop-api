<script setup>
import { ref, computed, onMounted } from 'vue'
import { orderApi } from '@/api/orderApi'

const orders = ref([])
const isLoading = ref(true)
const errorMessage = ref('')
const filterStatus = ref('all') // 'all' | 'pending' | 'shipped' | 'cancelled'

const loadOrders = async () => {
  isLoading.value = true
  try {
    orders.value = await orderApi.fetchAllAdmin()
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
}

onMounted(loadOrders)

// ステータスで絞り込んだ注文一覧
const filteredOrders = computed(() => {
  if (filterStatus.value === 'all') return orders.value
  return orders.value.filter(o => o.status === filterStatus.value)
})

// 未発送の件数
const pendingCount = computed(() => orders.value.filter(o => o.status === 'pending').length)

// ステータス変更処理
const handleStatusChange = async (order, newStatus) => {
  try {
    await orderApi.updateStatus(order.id, newStatus)
    order.status = newStatus
  } catch (err) {
    alert(err.message)
  }
}

const statusLabel = (status) => {
  const map = { pending: '未発送', shipped: '発送済', cancelled: 'キャンセル' }
  return map[status] || status
}
</script>

<template>
  <div class="admin-container">
    <div class="page-header">
      <div>
        <router-link to="/admin" class="back-link">← ダッシュボードへ戻る</router-link>
        <h1>注文管理（受注一覧）</h1>
      </div>
      <div class="filter-tabs">
        <button :class="{ active: filterStatus === 'all' }" @click="filterStatus = 'all'">
          すべて ({{ orders.length }})
        </button>
        <button :class="{ active: filterStatus === 'pending' }" @click="filterStatus = 'pending'">
          未発送 ({{ pendingCount }})
        </button>
        <button :class="{ active: filterStatus === 'shipped' }" @click="filterStatus = 'shipped'">
          発送済
        </button>
        <button :class="{ active: filterStatus === 'cancelled' }" @click="filterStatus = 'cancelled'">
          キャンセル
        </button>
      </div>
    </div>

    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-else-if="filteredOrders.length === 0">該当する注文はありません。</p>

    <div v-else class="order-list">
      <div v-for="order in filteredOrders" :key="order.id" class="order-card">
        <!-- 注文ヘッダ -->
        <div class="order-card-header">
          <div class="order-meta">
            <span class="order-id">注文番号: #{{ order.id }}</span>
            <span class="order-date">注文日時: {{ order.created_at }}</span>
          </div>

          <div class="status-control">
            <span :class="['status-badge', order.status]">{{ statusLabel(order.status) }}</span>
            <select
              :value="order.status"
              @change="handleStatusChange(order, $event.target.value)"
              class="status-select"
            >
              <option value="pending">未発送にする</option>
              <option value="shipped">発送済にする</option>
              <option value="cancelled">キャンセルにする</option>
            </select>
          </div>
        </div>

        <!-- お客様情報 ＆ 注文明細 -->
        <div class="order-card-body">
          <div class="customer-info">
            <h4>お届け先情報</h4>
            <p><strong>{{ order.customer_name }}</strong> 様</p>
            <p>〒{{ order.postal_code }} {{ order.address }}</p>
            <p>Email: {{ order.customer_email }}</p>
          </div>

          <div class="items-info">
            <h4>注文商品明細</h4>
            <ul class="item-ul">
              <li v-for="item in order.items" :key="item.id">
                <span>{{ item.product_name }} × {{ item.quantity }}点</span>
                <span>¥{{ (item.price * item.quantity).toLocaleString() }}</span>
              </li>
            </ul>
            <div class="order-total">
              合計金額（税込）：<strong>¥{{ Number(order.total_price).toLocaleString() }}</strong>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.admin-container { max-width: 1000px; margin: 0 auto; padding: 24px; }
.page-header {
  display: flex; justify-content: space-between; align-items: flex-end;
  flex-wrap: wrap; gap: 16px; margin-bottom: 24px;
}
.back-link { color: #555; text-decoration: none; font-size: 0.9rem; }
h1 { margin: 8px 0 0; }
.filter-tabs { display: flex; gap: 8px; }
.filter-tabs button {
  padding: 8px 14px; border: 1px solid #ccc; background: #fff;
  border-radius: 20px; cursor: pointer; font-size: 0.9rem;
}
.filter-tabs button.active {
  background: #2c3e50; color: #fff; border-color: #2c3e50; font-weight: bold;
}
.order-list { display: flex; flex-direction: column; gap: 20px; }
.order-card { border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: #fff; }
.order-card-header {
  background: #f8f9fa; padding: 12px 20px; border-bottom: 1px solid #ddd;
  display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
}
.order-meta { display: flex; gap: 16px; align-items: center; }
.order-id { font-weight: bold; font-size: 1.05rem; }
.order-date { color: #666; font-size: 0.9rem; }
.status-control { display: flex; align-items: center; gap: 10px; }
.status-badge { padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; }
.status-badge.pending { background: #fef3c7; color: #d97706; }
.status-badge.shipped { background: #e6f4ea; color: #137333; }
.status-badge.cancelled { background: #f1f3f4; color: #5f6368; }
.status-select { padding: 6px 10px; border-radius: 4px; border: 1px solid #ccc; }
.order-card-body { display: flex; flex-wrap: wrap; padding: 20px; gap: 24px; }
.customer-info { flex: 1 1 280px; border-right: 1px solid #eee; padding-right: 16px; }
.customer-info h4, .items-info h4 { margin: 0 0 10px; color: #555; font-size: 0.95rem; }
.customer-info p { margin: 4px 0; font-size: 0.95rem; }
.items-info { flex: 2 1 350px; }
.item-ul { list-style: none; padding: 0; margin: 0 0 12px; }
.item-ul li {
  display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #eee;
}
.order-total { text-align: right; font-size: 1.15rem; margin-top: 8px; }
.order-total strong { color: #c5221f; }
.error { color: #c5221f; }
</style>
