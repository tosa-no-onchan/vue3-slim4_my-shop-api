<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { productApi } from '@/api/productApi'

const props = defineProps({
  id: { type: String, required: true }
})

const router = useRouter()

const name = ref('')
const price = ref(0)
const stock = ref(0)
const currentImagePath = ref('')
const newImageFile = ref(null)
const previewUrl = ref('')

const isLoading = ref(true)
const isSubmitting = ref(false)
const errorMessage = ref('')

// 既存データを取得してフォームにセット
onMounted(async () => {
  try {
    const product = await productApi.fetchById(props.id)
    if (!product) {
      errorMessage.value = '商品が見つかりません'
      return
    }
    name.value = product.name
    price.value = product.price
    stock.value = product.stock
    currentImagePath.value = product.image_path || ''
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isLoading.value = false
  }
})

const handleFileChange = (event) => {
  //const file = event.target.files
  const file = event.target.files[0]
  if (!file) {
    newImageFile.value = null
    previewUrl.value = ''
    return
  }
  newImageFile.value = file
  previewUrl.value = URL.createObjectURL(file)
}

const handleSubmit = async () => {
  isSubmitting.value = true
  errorMessage.value = ''

  try {
    const formData = new FormData()
    formData.append('name', name.value)
    formData.append('price', price.value)
    formData.append('stock', stock.value)
    if (newImageFile.value) {
      formData.append('image', newImageFile.value)
    }

    await productApi.update(props.id, formData)
    alert('商品情報を更新しました！')
    router.push('/admin/products')
  } catch (err) {
    errorMessage.value = err.message
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="admin-container">
    <h1>商品・在庫の編集 (ID: {{ props.id }})</h1>

    <p v-if="isLoading">読み込み中...</p>
    <p v-else-if="errorMessage" class="error-box">{{ errorMessage }}</p>

    <form v-else @submit.prevent="handleSubmit" class="product-form">
      <div class="form-group">
        <label>商品名 <span class="required">*</span></label>
        <input v-model="name" type="text" required />
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>販売価格（税込・円） <span class="required">*</span></label>
          <input v-model.number="price" type="number" min="0" required />
        </div>

        <div class="form-group">
          <label>在庫数 <span class="required">*</span></label>
          <input v-model.number="stock" type="number" min="0" required />
        </div>
      </div>

      <div class="form-group">
        <label>商品画像（変更する場合のみ選択）</label>
        
        <!-- 現在の画像または新しいプレビューを表示 -->
        <div v-if="previewUrl || currentImagePath" class="preview-box">
          <p>{{ previewUrl ? '新しい画像プレビュー：' : '現在の登録画像：' }}</p>
          <img :src="previewUrl || currentImagePath" alt="商品画像" />
        </div>

        <input type="file" accept="image/jpeg,image/png,image/webp" @change="handleFileChange" />
      </div>

      <div class="form-actions">
        <router-link to="/admin/products" class="btn-cancel">キャンセル</router-link>
        <button type="submit" :disabled="isSubmitting" class="btn-submit">
          {{ isSubmitting ? '更新中...' : '変更を保存する' }}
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
.preview-box { margin-bottom: 8px; }
.preview-box img { max-width: 200px; max-height: 200px; border: 1px solid #ddd; border-radius: 6px; }
.error-box { background: #fce8e6; color: #c5221f; padding: 12px; border-radius: 6px; }
.form-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 12px; }
.btn-cancel {
  padding: 10px 20px; border: 1px solid #ccc; border-radius: 6px;
  text-decoration: none; color: #333;
}
.btn-submit {
  background: #137333; color: white; border: none;
  padding: 10px 24px; font-size: 1rem; border-radius: 6px; cursor: pointer;
}
.btn-submit:disabled { background: #95a5a6; cursor: not-allowed; }
</style>

