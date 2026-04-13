import { createRouter, createWebHashHistory } from 'vue-router'

const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    {
      path: '/login',
      name: 'MerchantLogin',
      component: () => import('@/entries/merchant/pages/Login.vue'),
    },
    {
      path: '/',
      name: 'MerchantDashboard',
      component: () => import('@/entries/merchant/pages/Dashboard.vue'),
      meta: { requiresAuth: true },
      redirect: '/dashboard',
      children: [
        {
          path: 'dashboard',
          name: 'MerchantDashboardHome',
          component: () => import('@/entries/merchant/pages/DashboardHome.vue'),
        },
        {
          path: 'goods',
          name: 'MerchantGoods',
          component: () => import('@/entries/merchant/pages/goods/List.vue'),
        },
        {
          path: 'goods/create',
          name: 'MerchantGoodsCreate',
          component: () => import('@/entries/merchant/pages/goods/Create.vue'),
        },
        {
          path: 'goods/edit/:id',
          name: 'MerchantGoodsEdit',
          component: () => import('@/entries/merchant/pages/goods/Edit.vue'),
        },
        {
          path: 'goods/categories',
          name: 'MerchantGoodsCategories',
          component: () => import('@/entries/merchant/pages/goods/Categories.vue'),
        },
        {
          path: 'promotion/coupons',
          name: 'MerchantCoupons',
          component: () => import('@/entries/merchant/pages/promotion/Coupons.vue'),
        },
        {
          path: 'promotion/flash-sales',
          name: 'MerchantFlashSales',
          component: () => import('@/entries/merchant/pages/promotion/FlashSales.vue'),
        },
        {
          path: 'cards',
          name: 'MerchantCards',
          component: () => import('@/entries/merchant/pages/cards/Index.vue'),
        },
        {
          path: 'orders',
          name: 'MerchantOrders',
          component: () => import('@/entries/merchant/pages/orders/List.vue'),
        },
        {
          path: 'after-sale',
          name: 'MerchantAfterSale',
          component: () => import('@/entries/merchant/pages/orders/AfterSale.vue'),
        },
        {
          path: 'finance',
          name: 'MerchantFinance',
          component: () => import('@/entries/merchant/pages/finance/Index.vue'),
        },
        {
          path: 'withdrawals',
          name: 'MerchantWithdrawals',
          component: () => import('@/entries/merchant/pages/finance/Withdrawals.vue'),
        },
        {
          path: 'finance/fund-flow',
          name: 'MerchantFundFlow',
          component: () => import('@/entries/merchant/pages/finance/FundFlow.vue'),
        },
        {
          path: 'shop/templates',
          name: 'MerchantShopTemplates',
          component: () => import('@/entries/merchant/pages/shop/Templates.vue'),
        },
        {
          path: 'account/security',
          name: 'MerchantAccountSecurity',
          component: () => import('@/entries/merchant/pages/account/Security.vue'),
        },
        {
          path: 'settings',
          name: 'MerchantSettings',
          component: () => import('@/entries/merchant/pages/Settings.vue'),
        },
        {
          path: 'messages',
          name: 'MerchantMessages',
          component: () => import('@/entries/merchant/pages/messages/Index.vue'),
        },
      ],
    },
  ],
})

router.beforeEach((to, from) => {
  const token = localStorage.getItem('merchant_token')

  if (to.meta.requiresAuth && !token) {
    return { name: 'MerchantLogin' }
  }
})

export default router
