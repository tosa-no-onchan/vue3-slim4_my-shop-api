const BASE_URL = '/shop/api/products'

export const productApi = {
  // 商品一覧を取得 open サービス
  async fetchAll() {
    const res = await fetch(BASE_URL)
    if (!res.ok) throw new Error('商品一覧の取得に失敗しました')
    return await res.json()
  },
  // 商品詳細を1件取得 open サービス
  async fetchById(id) {
    const res = await fetch(`${BASE_URL}/${id}`)
    if (res.status === 404) return null
    if (!res.ok) throw new Error('商品情報の取得に失敗しました')
    return await res.json()
  },
  // 商品新規登録（画像付き）by admin only
  async create(formData) {
    const res = await fetch('/shop/api/products', {
      method: 'POST',
      body: formData // FormDataオブジェクトをそのまま渡す
    })
    const result = await res.json()
    if (!res.ok) {
      throw new Error(result.error || '商品登録に失敗しました')
    }
    return result
  },
  // 商品更新（画像差し替え対応）by admin only
  async update(id, formData) {
    const res = await fetch(`/shop/api/products/${id}`, {
      method: 'POST',
      body: formData
    })
    const result = await res.json()
    if (!res.ok) throw new Error(result.error || '商品の更新に失敗しました')
    return result
  },
  // 商品削除 by admin only
  async remove(id) {
    const res = await fetch(`/shop/api/products/${id}`, {
      method: 'DELETE'
    })
    const result = await res.json()
    if (!res.ok) throw new Error(result.error || '商品の削除に失敗しました')
    return result
  }  

}
