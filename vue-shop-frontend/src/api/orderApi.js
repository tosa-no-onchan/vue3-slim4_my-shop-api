export const orderApi = {
  // ★利用者用：注文確定リクエスト送信
  async createOrder(customer, items) {
    const res = await fetch('/shop/api/orders', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ customer, items })
    })
    const result = await res.json()
    if (!res.ok) {
      throw new Error(result.error || '注文処理に失敗しました')
    }
    return result
  },

  // 管理者用：全注文一覧を取得
  async fetchAllAdmin() {
    const res = await fetch('/shop/api/admin/orders')
    if (!res.ok) throw new Error('注文一覧の取得に失敗しました')
    return await res.json()
  },

  // 管理者用：発送ステータスを更新
  async updateStatus(orderId, status) {
    const res = await fetch(`/shop/api/admin/orders/${orderId}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ status })
    })
    const result = await res.json()
    if (!res.ok) throw new Error(result.error || 'ステータスの更新に失敗しました')
    return result
  }
}
