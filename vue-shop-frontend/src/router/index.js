import { createRouter, createWebHistory } from 'vue-router'
import { useAdminAuthStore } from '@/stores/adminAuthStore'

const routes = [
  // --- 利用者側 ---
  { path: '/', name: 'ProductList', component: () => import('@/views/shop/ProductListView.vue') },
  { path: '/products/:id', name: 'ProductDetail', component: () => import('@/views/shop/ProductDetailView.vue'),
    props: true // URLの :id をコンポーネントの props.id として渡す
  },
  { path: '/cart', name: 'Cart', component: () => import('@/views/shop/CartView.vue') },
  // 利用者 注文処理
  {
    path: '/checkout',
    name: 'Checkout',
    component: () => import('@/views/shop/CheckoutView.vue')
  },
  // 利用者 注文最終確認
  {
    path: '/confirm',
    name: 'confirm',
    component: () => import('@/views/shop/OrderConfirmView.vue')
  },

  // --- 管理者側 ---
  {
    path: '/admin/login',
    name: 'AdminLogin',
    component: () => import('@/views/admin/AdminLoginView.vue')
  },
  {
    path: '/admin',
    name: 'AdminDashboard',
    component: () => import('@/views/admin/AdminDashboardView.vue'),
    meta: { requiresAdmin: true }
  },
  {
    path: '/admin/products/create',
    name: 'AdminProductCreate',
    component: () => import('@/views/admin/ProductCreateView.vue'),
    meta: { requiresAdmin: true }
  },
  {
    path: '/admin/products',
    name: 'AdminProductList',
    component: () => import('@/views/admin/AdminProductListView.vue'),
    meta: { requiresAdmin: true }
  },
  {
    path: '/admin/products/:id/edit',
    name: 'AdminProductEdit',
    component: () => import('@/views/admin/AdminProductEditView.vue'),
    props: true,
    meta: { requiresAdmin: true }
  },
  // 管理者 注文情報一覧
  {
    path: '/admin/orders',
    name: 'AdminOrderList',
    component: () => import('@/views/admin/AdminOrderListView.vue'),
    meta: { requiresAdmin: true }
  },
  // 管理者 利用者情報一覧
  {
    path: '/admin/users',
    name: 'AdminUserList',
    component: () => import('@/views/admin/AdminUserListView.vue'),
    meta: { requiresAdmin: true }
  },
  
]

//export default createRouter({
//  history: createWebHistory(),
//  routes
//})

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes
})

// ★ナビゲーションガード（画面遷移のたびにチェック）
router.beforeEach(async (to) => {
  if (to.meta.requiresAdmin) {
    const authStore = useAdminAuthStore()
    if (!authStore.isChecked) {
      await authStore.checkAuth()
    }
    if (!authStore.admin) {
      return '/admin/login' // 未ログインならログイン画面へ強制移動
    }
  }
})

export default router