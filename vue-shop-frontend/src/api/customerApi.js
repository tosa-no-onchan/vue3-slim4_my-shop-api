export const customerApi = {
  async fetchAllAdmin() {
    const res = await fetch('/shop/api/admin/users')
    if (!res.ok) throw new Error('利用者情報の取得に失敗しました')
    return await res.json()
  }
}

