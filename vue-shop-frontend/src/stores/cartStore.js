import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'

const STORAGE_KEY = 'my_shop_cart'

export const useCartStore = defineStore('cart', () => {
  // 1. 初期状態：localStorage に保存されていれば復元する
  const savedCart = localStorage.getItem(STORAGE_KEY)
  const items = ref(savedCart ? JSON.parse(savedCart) : [])

  // ★追加：お届け先情報の一時保持用（画面遷移しても消えないようにする）
  const customer = ref({
    name: '',
    email: '',
    postal_code: '',
    address: ''
  })

  // 2. items が変化するたびに自動で localStorage へ保存（永続化）
  watch(
    items,
    (newItems) => {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(newItems))
    },
    { deep: true } // 配列内の数量（quantity）変更も検知する
  )

  // 3. 計算プロパティ（Getters）
  // カート内の総アイテム数（ヘッダーのバッジ表示用）
  const totalCount = computed(() => {
    return items.value.reduce((sum, item) => sum + item.quantity, 0)
  })

  // 合計金額（税込）
  const totalPrice = computed(() => {
    return items.value.reduce((sum, item) => sum + item.price * item.quantity, 0)
  })

  // 4. 操作メソッド（Actions）
  // カートに商品を追加する
  const addItem = (product, quantity = 1) => {
    const existing = items.value.find((item) => item.id === product.id)

    if (existing) {
      // すでにカートにある場合は数量を加算（在庫数を超えないように制限）
      existing.quantity = Math.min(existing.quantity + quantity, product.stock)
    } else {
      // 新規追加（カート表示に必要な情報だけを保存）
      items.value.push({
        id: product.id,
        name: product.name,
        price: product.price,
        stock: product.stock,
        quantity: Math.min(quantity, product.stock)
      })
    }
  }

  // 数量を変更する
  const updateQuantity = (productId, newQuantity) => {
    const target = items.value.find((item) => item.id === productId)
    if (!target) return

    if (newQuantity <= 0) {
      removeItem(productId)
    } else {
      target.quantity = Math.min(newQuantity, target.stock)
    }
  }

  // 特定の商品を削除する
  const removeItem = (productId) => {
    items.value = items.value.filter((item) => item.id !== productId)
  }

  // ★追加：お届け先情報をストアに保存する
  const setCustomer = (customerData) => {
    customer.value = { ...customerData }
  }

  // カートを空にする（注文完了時などに使用）
  const clearCart = () => {
    items.value = []
    // ★追加：注文完了時に顧客情報もリセット
    customer.value = {
      name: '',
      email: '',
      postal_code: '',
      address: ''
    }
  }

  return {
    items,
    customer,
    totalCount,
    totalPrice,
    addItem,
    updateQuantity,
    removeItem,
    setCustomer,
    clearCart
  }
})
