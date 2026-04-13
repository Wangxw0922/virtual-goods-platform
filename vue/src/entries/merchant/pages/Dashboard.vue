<script setup>
import { ref, computed, onMounted, onUnmounted, provide, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMerchantStore } from '@/shared/stores/merchant'

import {
  HomeIcon,
  ShoppingBagIcon,
  CreditCardIcon,
  ClipboardDocumentListIcon,
  CurrencyDollarIcon,
  Cog6ToothIcon,
  ArrowLeftOnRectangleIcon,
  Bars3Icon,
  ChevronRightIcon,
  TagIcon,
  ShieldCheckIcon,
  BellIcon,
  EnvelopeIcon,
} from '@heroicons/vue/24/outline'

const route = useRoute()
const router = useRouter()
const merchantStore = useMerchantStore()

// ---- 响应式布局 ----
const isMobile = ref(false)
const sidebarOpen = ref(false)

const checkMobile = () => {
  isMobile.value = window.innerWidth < 768
  if (!isMobile.value) sidebarOpen.value = false
}

onMounted(() => {
  checkMobile()
  window.addEventListener('resize', checkMobile)
  merchantStore.fetchMerchantInfo()
  merchantStore.fetchUsername()
  merchantStore.fetchUnreadCount()
  startPolling()
})
onUnmounted(() => {
  window.removeEventListener('resize', checkMobile)
  clearTimeout(pollingTimer)
})

// ---- 轮询未读消息数 ----
let pollingTimer = null
function startPolling() {
  clearTimeout(pollingTimer)
  pollingTimer = setTimeout(async () => {
    await merchantStore.fetchUnreadCount()
    startPolling()
  }, 30000)
}
function resetPolling() {
  merchantStore.fetchUnreadCount()
  startPolling()
}
provide('resetPolling', resetPolling)

// ---- 菜单数据 ----
const menuItems = [
  { id: 'home',      label: '首页', fullName: '首页',     icon: HomeIcon,                  path: '/dashboard' },
  { id: 'goods',     label: '商品', fullName: '商品管理',  icon: ShoppingBagIcon,
    children: [
      { path: '/goods',            name: '商品列表' },
      { path: '/goods/create',     name: '发布商品' },
      { path: '/goods/categories', name: '商品分类' },
    ],
  },
  { id: 'cards',     label: '卡密', fullName: '卡密管理',  icon: CreditCardIcon,
    children: [
      { path: '/cards', name: '卡密列表' },
    ],
  },
  { id: 'orders',    label: '订单', fullName: '订单管理',  icon: ClipboardDocumentListIcon,
    children: [
      { path: '/orders',      name: '订单列表' },
      { path: '/after-sale',  name: '售后管理' },
    ],
  },
  { id: 'finance',   label: '财务', fullName: '财务管理',  icon: CurrencyDollarIcon,
    children: [
      { path: '/finance',           name: '财务概览' },
      { path: '/withdrawals',       name: '提现管理' },
      { path: '/finance/fund-flow', name: '资金流水' },
    ],
  },
  { id: 'promotion', label: '营销', fullName: '营销管理',  icon: TagIcon,
    children: [
      { path: '/promotion/coupons', name: '优惠券管理' },
      { path: '/promotion/flash-sales', name: '限时折扣' },
    ],
  },
  { id: 'shop',      label: '店铺', fullName: '店铺设置',  icon: Cog6ToothIcon,
    children: [
      { path: '/settings',       name: '基本设置' },
      { path: '/shop/templates', name: '店铺模板' },
    ],
  },
  { id: 'account',  label: '账号', fullName: '账号安全',  icon: ShieldCheckIcon, path: '/account/security' },
  { id: 'messages', label: '消息', fullName: '消息中心',  icon: EnvelopeIcon,    path: '/messages' },
]

// ---- 当前激活的一级菜单 ----
const activeSection = ref(null)

watch(
  () => route.path,
  (path) => {
    const item = menuItems.find(m => m.path === path || m.children?.some(c => c.path === path))
    if (item) activeSection.value = item.id
  },
  { immediate: true }
)

const activeSectionItem = computed(() => menuItems.find(m => m.id === activeSection.value) ?? null)
const showSecondary = computed(() => !isMobile.value && !!activeSectionItem.value?.children?.length)

function clickNavItem(item) {
  if (item.path) {
    activeSection.value = item.id
    router.push(item.path)
  } else {
    // 有子菜单：切换到该 section，并跳转第一个子页
    if (activeSection.value !== item.id) {
      activeSection.value = item.id
      router.push(item.children[0].path)
    }
  }
  if (isMobile.value) sidebarOpen.value = false
}

// ---- 页面标题 ----
const PAGE_TITLES = {
  '/dashboard':           '概览',
  '/goods':               '商品列表',
  '/goods/create':        '发布商品',
  '/goods/categories':    '商品分类',
  '/cards':               '卡密列表',
  '/orders':              '订单列表',
  '/after-sale':          '售后管理',
  '/finance':             '财务概览',
  '/withdrawals':         '提现管理',
  '/finance/fund-flow':   '资金流水',
  '/promotion/coupons':      '优惠券管理',
  '/promotion/flash-sales':  '限时折扣',
  '/settings':            '基本设置',
  '/shop/templates':      '店铺模板',
  '/account/security':    '账号安全',
  '/messages':            '消息中心',
}
const currentPageTitle = computed(() => PAGE_TITLES[route.path] || '首页')

async function handleLogout() {
  await merchantStore.logout()
  router.push('/login')
}

const userDropdownOpen = ref(false)

// ---- 主内容区左边距 ----
const NARROW_W  = 80
const SECOND_W  = 160
const mainLeft = computed(() => {
  if (isMobile.value) return 0
  return showSecondary.value ? NARROW_W + SECOND_W : NARROW_W
})
</script>

<template>
  <div class="merchant-layout min-h-screen bg-[#f5f7fa]">

    <!-- 移动端遮罩 -->
    <transition name="fade">
      <div v-if="isMobile && sidebarOpen" class="fixed inset-0 bg-black/40 z-40" @click="sidebarOpen = false" />
    </transition>

    <!-- ===== 顶部 Header（全宽，固定）===== -->
    <header class="fixed top-0 left-0 right-0 h-14 bg-white border-b border-gray-200 flex items-center justify-between px-4 z-50 shadow-sm">
      <!-- 左侧 -->
      <div class="flex items-center gap-2">
        <button v-if="isMobile" @click="sidebarOpen = true" class="p-1.5 hover:bg-gray-100 rounded text-gray-500">
          <Bars3Icon class="w-5 h-5" />
        </button>
        <span class="text-[15px] font-bold text-blue-600 select-none">🏪 商家后台</span>
        <div class="hidden sm:flex items-center gap-1 ml-1 text-sm text-gray-400">
          <ChevronRightIcon class="w-3.5 h-3.5" />
          <span class="text-gray-700 font-medium">{{ currentPageTitle }}</span>
        </div>
      </div>

      <!-- 右侧 -->
      <div class="flex items-center gap-1">
        <!-- 消息铃铛 -->
        <button @click="$router.push('/messages')" class="relative p-2 hover:bg-gray-100 rounded-lg text-gray-400 hover:text-gray-600 transition-colors">
          <BellIcon class="w-5 h-5" />
          <span v-if="merchantStore.unreadCount > 0"
            class="absolute top-1 right-1 min-w-[14px] h-[14px] px-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center leading-none">
            {{ merchantStore.unreadCount > 99 ? '99+' : merchantStore.unreadCount }}
          </span>
        </button>

        <!-- 用户下拉 -->
        <div class="relative">
          <button @click="userDropdownOpen = !userDropdownOpen"
            class="flex items-center gap-2 hover:bg-gray-100 rounded-lg px-2 py-1.5 transition-colors">
            <div class="w-7 h-7 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-semibold flex-shrink-0">
              {{ (merchantStore.username || '商')[0] }}
            </div>
            <span class="text-sm text-gray-700 hidden sm:block max-w-[100px] truncate">
              {{ merchantStore.username || '商家' }}
            </span>
          </button>
          <div v-if="userDropdownOpen"
            class="absolute right-0 mt-1 w-28 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-50">
            <button @click="handleLogout(); userDropdownOpen = false"
              class="w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-50 transition-colors">
              退出登录
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- ===== 窄图标侧边栏（80px）===== -->
    <aside
      class="fixed top-14 bottom-0 left-0 bg-white border-r border-gray-100 z-40 flex flex-col transition-transform duration-300 overflow-hidden"
      style="width: 80px;"
      :style="{ transform: isMobile && !sidebarOpen ? 'translateX(-100%)' : 'translateX(0)' }"
    >
      <nav class="flex-1 overflow-y-auto overflow-x-hidden py-2 scrollbar-none">
        <button
          v-for="item in menuItems"
          :key="item.id"
          @click="clickNavItem(item)"
          :title="item.fullName"
          class="relative w-full flex flex-col items-center justify-center gap-1 transition-colors duration-150 select-none"
          style="height: 64px; padding: 0 8px;"
        >
          <!-- 激活背景圆角块 -->
          <span
            v-if="activeSection === item.id"
            class="absolute inset-x-2 inset-y-1.5 bg-blue-50 rounded-xl pointer-events-none"
          />
          <!-- 图标 -->
          <component
            :is="item.icon"
            class="w-[22px] h-[22px] relative z-10 flex-shrink-0 transition-colors duration-150"
            :class="activeSection === item.id ? 'text-blue-600' : 'text-gray-400'"
          />
          <!-- 文字 -->
          <span
            class="text-[11px] font-medium relative z-10 leading-none whitespace-nowrap transition-colors duration-150"
            :class="activeSection === item.id ? 'text-blue-600' : 'text-gray-400'"
          >{{ item.label }}</span>
          <!-- 未读消息红点 -->
          <span
            v-if="item.id === 'messages' && merchantStore.unreadCount > 0"
            class="absolute top-2 right-2.5 min-w-[14px] h-[14px] px-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center z-20 leading-none"
          >{{ merchantStore.unreadCount > 99 ? '99+' : merchantStore.unreadCount }}</span>
        </button>
      </nav>

      <!-- 退出登录 -->
      <div class="border-t border-gray-100 flex-shrink-0 py-1">
        <button
          @click="handleLogout"
          title="退出登录"
          class="w-full flex flex-col items-center justify-center gap-1 text-gray-400 hover:text-red-500 transition-colors duration-150"
          style="height: 60px;"
        >
          <ArrowLeftOnRectangleIcon class="w-[22px] h-[22px]" />
          <span class="text-[11px] font-medium leading-none">退出</span>
        </button>
      </div>
    </aside>

    <!-- ===== 二级菜单面板（200px，有子菜单时显示）===== -->
    <transition name="secondary">
      <aside
        v-if="showSecondary"
        class="fixed top-14 bottom-0 bg-white border-r border-gray-100 z-30 overflow-y-auto"
        style="left: 80px; width: 160px;"
      >
        <!-- 面板标题 -->
        <div class="px-5 py-4 border-b border-gray-100">
          <span class="text-[13px] font-semibold text-gray-800">{{ activeSectionItem.fullName }}</span>
        </div>
        <!-- 子菜单列表 -->
        <nav class="py-2">
          <button
            v-for="child in activeSectionItem.children"
            :key="child.path"
            @click="router.push(child.path)"
            class="w-full flex items-center text-[13px] transition-colors duration-150 border-l-2"
            :class="route.path === child.path
              ? 'text-blue-600 bg-blue-50 border-blue-600 font-medium'
              : 'text-gray-500 hover:text-gray-800 hover:bg-gray-50 border-transparent'"
            style="padding: 10px 20px;"
          >
            {{ child.name }}
          </button>
        </nav>
      </aside>
    </transition>

    <!-- ===== 主内容区 ===== -->
    <div
      class="transition-all duration-300 pt-14"
      :style="{ marginLeft: isMobile ? '0px' : mainLeft + 'px' }"
    >
      <main class="p-4 sm:p-6">
        <router-view />
      </main>
    </div>

  </div>
</template>

<style scoped>
/* 遮罩淡入淡出 */
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* 二级面板滑入 */
.secondary-enter-active, .secondary-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}
.secondary-enter-from, .secondary-leave-to {
  opacity: 0;
  transform: translateX(-8px);
}

/* 隐藏滚动条但保留滚动功能 */
.scrollbar-none::-webkit-scrollbar { display: none; }
.scrollbar-none { -ms-overflow-style: none; scrollbar-width: none; }
</style>
