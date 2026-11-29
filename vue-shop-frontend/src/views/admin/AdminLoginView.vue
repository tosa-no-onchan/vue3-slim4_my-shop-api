<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAdminAuthStore } from '@/stores/adminAuthStore'

const router = useRouter()
const authStore = useAdminAuthStore()

const username = ref('')
const password = ref('')
const errorMessage = ref('')
const isLoading = ref(false)

const handleLogin = async () => {
  isLoading.value = true
  errorMessage.value = ''
  try {
    await authStore.login(username.value, password.value)
    router.push('/admin') // ログイン成功で管理者トップへ
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="login-wrapper">
    <div class="login-card">
      <h1>管理者ログイン</h1>
      <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label>管理者ID</label>
          <input v-model="username" type="text" required autocomplete="username" />
        </div>
        <div class="form-group">
          <label>パスワード</label>
          <input v-model="password" type="password" required autocomplete="current-password" />
        </div>
        <button type="submit" :disabled="isLoading" class="btn-login">
          {{ isLoading ? '認証中...' : 'ログイン' }}
        </button>
      </form>
    </div>
  </div>
</template>

<style scoped>
.login-wrapper {
  min-height: 80vh; display: flex; align-items: center; justify-content: center;
}
.login-card {
  width: 100%; max-width: 380px; padding: 32px;
  border: 1px solid #ddd; border-radius: 8px; background: #fff;
}
.form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
input { padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
.btn-login {
  width: 100%; padding: 12px; background: #2c3e50; color: #fff;
  border: none; border-radius: 6px; font-size: 1rem; cursor: pointer;
}
.error { color: #c5221f; background: #fce8e6; padding: 10px; border-radius: 4px; margin-bottom: 16px; }
</style>
