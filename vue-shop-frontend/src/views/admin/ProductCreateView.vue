<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { productApi } from '@/api/productApi'

const router = useRouter()

const name = ref('')
const price = ref(0)
const stock = ref(1)
const imageFile = ref(null)
const previewUrl = ref('')

const isSubmitting = ref(false)
const errorMessage = ref('')

// 画像ファイルが選択された時の処理
const handleFileChange = (event) => {
  const file = event.target.files[0]
  if (!file) {
    imageFile.value = null
    previewUrl.value = ''
    return
  }
  imageFile.value = file
  // ブラウザ上でプレビュー画像を表示
  previewUrl.value = URL.createObjectURL(file)
}

// フォーム送信処理
const handleSubmit = async () => {
  isSubmitting.value = true
  errorMessage.value = ''

  try {
    // FormData にテキストと画像を詰める
    const formData = new FormData()
    formData.append('name', name.value)
    formData.append('price', price.value)
    formData.append('stock', stock.value)
    if (imageFile.value) {
      formData.append('image', imageFile.value)
    }

    await productApi.create(formData)
    alert('商品を登録しました！')
    router.push('/admin/products') // 管理画面の商品一覧へ戻る
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="admin-container">
    <h1>新規商品登録</h1>

    <p v-if="errorMessage" class="error-box">{{ errorMessage }}</p>

    <form @submit.prevent="handleSubmit" class="product-form">
      <div class="form-group">
        <label>商品名 <span class="required">*</span></label>
        <input v-model="name" type="text" required placeholder="例：オリジナルマグカップ" />
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>販売価格（税込・円） <span class="required">*</span></label>
          <input v-model.number="price" type="number" min="0" required />
        </div>

        <div class="form-group">
          <label>初期在庫数 <span class="required">*</span></label>
          <input v-model.number="stock" type="number" min="0" required />
        </div>
      </div>

      <div class="form-group">
        <label>商品画像（JPG / PNG / WebP）</label>
        <input type="file" accept="image/jpeg,image/png,image/webp" @change="handleFileChange" />
        
        <!-- プレビュー表示 -->
        <div v-if="previewUrl" class="preview-box">
          <p>プレビュー：</p>
          <img :src="previewUrl" alt="プレビュー" />
        </div>
      </div>

      <div class="form-actions">
        <router-link to="/admin/products" class="btn-cancel">キャンセル</router-link>
        <button type="submit" :disabled="isSubmitting" class="btn-submit">
          {{ isSubmitting ? '登録中...' : '商品を登録する' }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.admin-container { max-width: 600px; margin: 0 auto; padding: 24px; }
.product-form { display: flex; flex-direction: column; gap: 20px; }
.form-row { display: flex; gap: 16px; }
.form-row .form-group { flex: 1; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
label { font-weight: bold; font-size: 0.95rem; }
.required { color: #c5221f; }
input[type="text"], input[type="number"] {
  padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem;
}
.preview-box { margin-top: 10px; }
.preview-box img { max-width: 200px; max-height: 200px; border: 1px solid #ddd; border-radius: 6px; }
.error-box { background: #fce8e6; color: #c5221f; padding: 12px; border-radius: 6px; }
.form-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 12px; }
.btn-cancel {
  padding: 10px 20px; border: 1px solid #ccc; border-radius: 6px;
  text-decoration: none; color: #333;
}
.btn-submit {
  background: #2c3e50; color: white; border: none;
  padding: 10px 24px; font-size: 1rem; border-radius: 6px; cursor: pointer;
}
.btn-submit:disabled { background: #95a5a6; cursor: not-allowed; }
</style>

