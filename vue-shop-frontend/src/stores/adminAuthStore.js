import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useAdminAuthStore = defineStore('adminAuth', () => {
  const admin = ref(null) // ログイン中の管理者情報 { id, username }
  const isChecked = ref(false) // 初回のセッション確認が終わったか

  // ログイン処理
  const login = async (username, password) => {
    const res = await fetch('/shop/api/admin/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password })
    })
    const data = await res.json()
    if (!res.ok) throw new Error(data.error || 'ログインに失敗しました')
    admin.value = data
  }

  // ログアウト処理
  const logout = async () => {
    await fetch('/shop/api/admin/logout', { method: 'POST' })
    admin.value = null
  }

  // サーバーにログイン状態を確認（リロード対策）
  const checkAuth = async () => {
    try {
      const res = await fetch('/shop/api/admin/me')
      admin.value = res.ok ? await res.json() : null
    } catch {
      admin.value = null
    } finally {
      isChecked.value = true
    }
  }

  return { admin, isChecked, login, logout, checkAuth }
})

