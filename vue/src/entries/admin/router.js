import { createRouter, createWebHashHistory } from 'vue-router'

const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    {
      path: '/login',
      name: 'AdminLogin',
      component: () => import('@/entries/admin/pages/Login.vue'),
    },
    {
      path: '/',
      name: 'AdminDashboard',
      component: () => import('@/entries/admin/pages/Dashboard.vue'),
      meta: { requiresAuth: true },
      redirect: '/dashboard',
      children: [
        {
          path: 'dashboard',
          name: 'AdminDashboardHome',
          component: () => import('@/entries/admin/pages/DashboardHome.vue'),
        },
        {
          path: 'big-screen',
          name: 'AdminBigScreen',
          component: () => import('@/entries/admin/pages/BigScreen.vue'),
        },
        {
          path: 'goods',
          name: 'AdminGoods',
          component: () => import('@/entries/admin/pages/goods/List.vue'),
        },
        {
          path: 'orders',
          name: 'AdminOrders',
          component: () => import('@/entries/admin/pages/orders/List.vue'),
        },
        {
          path: 'complaints',
          name: 'AdminComplaints',
          component: () => import('@/entries/admin/pages/orders/Complaints.vue'),
        },
        {
          path: 'blacklist',
          name: 'AdminBlacklist',
          component: () => import('@/entries/admin/pages/orders/Blacklist.vue'),
        },
        {
          path: 'merchants',
          name: 'AdminMerchants',
          component: () => import('@/entries/admin/pages/merchants/List.vue'),
        },
        {
          path: 'users',
          name: 'AdminUsers',
          component: () => import('@/entries/admin/pages/users/List.vue'),
        },
        {
          path: 'finance',
          name: 'AdminFinance',
          component: () => import('@/entries/admin/pages/finance/Index.vue'),
        },
        {
          path: 'settlements',
          name: 'AdminSettlements',
          component: () => import('@/entries/admin/pages/finance/Settlements.vue'),
        },
        {
          path: 'withdrawals',
          name: 'AdminWithdrawals',
          component: () => import('@/entries/admin/pages/finance/Withdrawals.vue'),
        },
        {
          path: 'operation',
          name: 'AdminOperation',
          component: () => import('@/entries/admin/pages/operation/Index.vue'),
        },
        {
          path: 'notices',
          name: 'AdminNotices',
          component: () => import('@/entries/admin/pages/operation/Notices.vue'),
        },
        {
          path: 'faqs',
          name: 'AdminFaqs',
          component: () => import('@/entries/admin/pages/operation/Faqs.vue'),
        },
        {
          path: 'news',
          name: 'AdminNews',
          component: () => import('@/entries/admin/pages/operation/News.vue'),
        },
        {
          path: 'settlement-notices',
          name: 'AdminSettlementNotices',
          component: () => import('@/entries/admin/pages/operation/SettlementNotices.vue'),
        },
        {
          path: 'merchant-notices',
          name: 'AdminMerchantNotices',
          component: () => import('@/entries/admin/pages/operation/MerchantNotices.vue'),
        },
        {
          path: 'recharge',
          name: 'AdminRecharge',
          component: () => import('@/entries/admin/pages/finance/Recharge.vue'),
        },
        {
          path: 'fund-flow',
          name: 'AdminFundFlow',
          component: () => import('@/entries/admin/pages/finance/FundFlow.vue'),
        },
        {
          path: 'fee-rate',
          name: 'AdminFeeRate',
          component: () => import('@/entries/admin/pages/finance/FeeRate.vue'),
        },
        {
          path: 'admins',
          name: 'AdminAdmins',
          component: () => import('@/entries/admin/pages/settings/Admins.vue'),
        },
        {
          path: 'stats',
          name: 'AdminStats',
          component: () => import('@/entries/admin/pages/stats/Index.vue'),
        },
        {
          path: 'settings',
          name: 'AdminSettings',
          component: () => import('@/entries/admin/pages/settings/Index.vue'),
        },
        {
          path: 'messages',
          name: 'AdminMessages',
          component: () => import('@/entries/admin/pages/messages/Index.vue'),
        },
        {
          path: 'admin-notices',
          name: 'AdminInbox',
          component: () => import('@/entries/admin/pages/operation/AdminRelistInbox.vue'),
        },
      ],
    },
  ],
})

router.beforeEach((to, from) => {
  const token = localStorage.getItem('admin_token')

  if (to.meta.requiresAuth && !token) {
    return { name: 'AdminLogin' }
  }
})

export default router
