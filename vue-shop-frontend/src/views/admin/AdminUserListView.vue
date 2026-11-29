<script setup>
import { ref, computed, onMounted } from 'vue'
import { customerApi } from '@/api/customerApi'

const customers = ref([])
const searchQuery = ref('')
const isLoading = ref(true)
const errorMessage = ref('')

onMounted(async () => {
  try {
    customers.value = await customerApi.fetchAllAdmin()
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
})

// 氏名・メール・住所でのリアルタイム絞り込み検索
const filteredCustomers = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return customers.value

  return customers.value.filter(c =>
    (c.customer_name && c.customer_name.toLowerCase().includes(q)) ||
    (c.customer_email && c.customer_email.toLowerCase().includes(q)) ||
    (c.address && c.address.toLowerCase().includes(q))
  )
})
</script>

<template>
  <div class="admin-container">
    <div class="page-header">
      <div>
        <router-link to="/admin" class="back-link">← ダッシュボードへ戻る</router-link>
        <h1>利用者情報管理（顧客一覧）</h1>
      </div>

      <div class="search-box">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="氏名・メール・住所で検索..."
          class="search-input"
        />
      </div>
    </div>

    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error">{{ errorMessage }}</p>
    <p v-else-if="filteredCustomers.length === 0">該当する利用者情報は見つかりませんでした。</p>

    <div v-else class="table-wrapper">
      <table class="admin-table">
        <thead>
          <tr>
            <th>お名前</th>
            <th>メールアドレス</th>
            <th>ご住所</th>
            <th>注文回数</th>
            <th>累計購入金額</th>
            <th>最終注文日時</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in filteredCustomers" :key="user.customer_email">
            <td class="name-cell">{{ user.customer_name }} 様</td>
            <td>
              <a :href="`mailto:${user.customer_email}`" class="email-link">
                {{ user.customer_email }}
              </a>
            </td>
            <td class="address-cell">
              〒{{ user.postal_code }}<br />
              {{ user.address }}
            </td>
            <td class="num-cell">{{ user.order_count }} 回</td>
            <td class="price-cell">¥{{ Number(user.total_spent).toLocaleString() }}</td>
            <td class="date-cell">{{ user.last_order_date }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.admin-container { max-width: 1050px; margin: 0 auto; padding: 24px; }
.page-header {
  display: flex; justify-content: space-between; align-items: flex-end;
  flex-wrap: wrap; gap: 16px; margin-bottom: 24px;
}
.back-link { color: #555; text-decoration: none; font-size: 0.9rem; }
h1 { margin: 8px 0 0; }
.search-input {
  padding: 10px 14px; width: 260px; border: 1px solid #ccc;
  border-radius: 6px; font-size: 0.95rem;
}
.table-wrapper { overflow-x: auto; }
.admin-table { width: 100%; border-collapse: collapse; background: #fff; }
.admin-table th, .admin-table td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
.admin-table th { background: #f4f4f4; white-space: nowrap; }
.name-cell { font-weight: bold; white-space: nowrap; }
.email-link { color: #2c3e50; text-decoration: none; }
.email-link:hover { text-decoration: underline; }
.address-cell { font-size: 0.9rem; color: #444; }
.num-cell { white-space: nowrap; text-align: center; }
.price-cell { font-weight: bold; color: #137333; white-space: nowrap; }
.date-cell { font-size: 0.85rem; color: #666; white-space: nowrap; }
.error { color: #c5221f; }
</style>
