import { createRouter, createWebHistory } from 'vue-router'
import CommonLayout from '@/entries/index/layouts/CommonLayout.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      component: CommonLayout,
      children: [
        {
          path: '',
          name: 'Home',
          component: () => import('@/entries/index/pages/Home.vue'),
        },
        {
          path: 'orders',
          name: 'OrderQuery',
          component: () => import('@/entries/index/pages/OrderQuery.vue'),
        },
        {
          path: 'banned',
          name: 'Banned',
          component: () => import('@/entries/index/pages/Banned.vue'),
        },
        {
          path: 'faq',
          name: 'Faq',
          component: () => import('@/entries/index/pages/Faq.vue'),
        },
        {
          path: 'login',
          name: 'Login',
          component: () => import('@/entries/index/pages/Login.vue'),
        },
        {
          path: 'register',
          name: 'Register',
          component: () => import('@/entries/index/pages/Register.vue'),
        },
        {
          path: 'shop/:slug',
          name: 'Shop',
          component: () => import('@/entries/index/pages/Shop.vue'),
        },
        {
          path: 'goods/:id',
          name: 'GoodsDetail',
          component: () => import('@/entries/index/pages/GoodsDetail.vue'),
        },
        {
          path: 'pay',
          name: 'Pay',
          component: () => import('@/entries/index/pages/Pay.vue'),
        },
      ],
    },
    {
      path: '/user',
      component: CommonLayout,
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          redirect: '/user/dashboard',
        },
        {
          path: 'dashboard',
          name: 'UserDashboard',
          component: () => import('@/entries/index/pages/user/Dashboard.vue'),
          children: [
            {
              path: '',
              name: 'UserDashboardHome',
              component: () => import('@/entries/index/pages/user/DashboardHome.vue'),
            },
            {
              path: 'orders',
              name: 'UserOrders',
              component: () => import('@/entries/index/pages/user/Orders.vue'),
            },
            {
              path: 'recharge',
              name: 'UserRecharge',
              component: () => import('@/entries/index/pages/user/Recharge.vue'),
            },
            {
              path: 'reviews',
              name: 'UserReviews',
              component: () => import('@/entries/index/pages/user/Reviews.vue'),
            },
            {
              path: 'settings',
              name: 'UserSettings',
              component: () => import('@/entries/index/pages/user/Settings.vue'),
            },
          ],
        },
        {
          path: 'orders',
          redirect: '/user/dashboard/orders',
        },
        {
          path: 'recharge',
          redirect: '/user/dashboard/recharge',
        },
        {
          path: 'reviews',
          redirect: '/user/dashboard/reviews',
        },
        {
          path: 'settings',
          redirect: '/user/dashboard/settings',
        },
      ],
    },
  ],
})

// 使用返回值方式而非 next() 回调（Vue Router 4.2+ 推荐方式）
router.beforeEach((to, from) => {
  const token = localStorage.getItem('token')

  if (to.meta.requiresAuth && !token) {
    return { name: 'Login', query: { redirect: to.fullPath } }
  }
  if (to.meta.requiresMerchant && !token) {
    return { name: 'Login', query: { redirect: to.fullPath } }
  }
})

export default router
