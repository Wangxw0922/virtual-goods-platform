<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAdminStore } from '@/shared/stores/admin'

import {
  HomeIcon,
  ShoppingBagIcon,
  ClipboardDocumentListIcon,
  UserGroupIcon,
  UserIcon,
  ChartBarIcon,
  CurrencyDollarIcon,
  Cog6ToothIcon,
  MegaphoneIcon,
  ArrowLeftOnRectangleIcon,
  Bars3Icon,
  BellIcon,
  XMarkIcon,
  ChevronRightIcon,
} from '@heroicons/vue/24/outline'

const route = useRoute()
const router = useRouter()
const adminStore = useAdminStore()

// ---- 响应式布局 ----
const isMobile = ref(false)
const sidebarOpen = ref(false)

const checkMobile = () => {
  isMobile.value = window.innerWidth < 768
  if (!isMobile.value) sidebarOpen.value = false
}

let pollingTimer = null
function startPolling() {
  clearTimeout(pollingTimer)
  pollingTimer = setTimeout(async () => {
    await adminStore.fetchUnreadCount()
    startPolling()
  }, 30000)
}

onMounted(() => {
  checkMobile()
  window.addEventListener('resize', checkMobile)
  adminStore.fetchAdminInfo()
  adminStore.fetchUnreadCount()
  startPolling()
})
onUnmounted(() => {
  window.removeEventListener('resize', checkMobile)
  clearTimeout(pollingTimer)
})

// ---- 菜单数据 ----
const menuItems = [
  { id: 'home',      label: '首页', fullName: '首页',     icon: HomeIcon,                  path: '/dashboard' },
  { id: 'goods',     label: '商品', fullName: '商品管理',  icon: ShoppingBagIcon,
    children: [
      { path: '/goods', name: '商品列表' },
    ],
  },
  { id: 'orders',    label: '订单', fullName: '订单管理',  icon: ClipboardDocumentListIcon,
    children: [
      { path: '/orders',     name: '订单列表' },
      { path: '/complaints', name: '投诉管理' },
      { path: '/blacklist',  name: '买家黑名单' },
    ],
  },
  { id: 'merchants', label: '商户', fullName: '商户管理',  icon: UserGroupIcon,
    children: [
      { path: '/merchants', name: '商户列表' },
    ],
  },
  { id: 'users',     label: '用户', fullName: '用户管理',  icon: UserIcon,
    children: [
      { path: '/users', name: '用户列表' },
    ],
  },
  { id: 'stats',     label: '统计', fullName: '统计报表',  icon: ChartBarIcon,
    children: [
      { path: '/stats', name: '统计报表' },
    ],
  },
  { id: 'finance',   label: '财务', fullName: '财务管理',  icon: CurrencyDollarIcon,
    children: [
      { path: '/finance',     name: '财务概览' },
      { path: '/settlements', name: '结算管理' },
      { path: '/withdrawals', name: '提现管理' },
      { path: '/recharge',    name: '充值记录' },
      { path: '/fund-flow',   name: '资金流水' },
      { path: '/fee-rate',    name: '费率分组' },
    ],
  },
  { id: 'operation', label: '运营', fullName: '运营管理',  icon: MegaphoneIcon,
    children: [
      { path: '/notices',             name: '公告管理' },
      { path: '/faqs',                name: 'FAQ管理' },
      { path: '/news',                name: '新闻管理' },
      { path: '/settlement-notices',  name: '结算公告' },
      { path: '/merchant-notices',    name: '商户公告' },
      { path: '/messages',            name: '站内信管理' },
      { path: '/admin-notices',       name: '上架申请' },
    ],
  },
  { id: 'settings',  label: '设置', fullName: '系统设置',  icon: Cog6ToothIcon,
    children: [
      { path: '/settings', name: '基础设置' },
      { path: '/admins',   name: '管理员管理' },
    ],
  },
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
    if (activeSection.value !== item.id) {
      activeSection.value = item.id
      router.push(item.children[0].path)
    }
  }
  if (isMobile.value) sidebarOpen.value = false
}

// ---- 页面标题 ----
const PAGE_TITLES = {
  '/dashboard':          '仪表盘',
  '/goods':              '商品列表',
  '/orders':             '订单列表',
  '/complaints':         '投诉管理',
  '/blacklist':          '买家黑名单',
  '/merchants':          '商户列表',
  '/users':              '用户列表',
  '/stats':              '统计报表',
  '/finance':            '财务概览',
  '/settlements':        '结算管理',
  '/withdrawals':        '提现管理',
  '/recharge':           '充值记录',
  '/fund-flow':          '资金流水',
  '/fee-rate':           '费率分组',
  '/notices':            '公告管理',
  '/faqs':               'FAQ管理',
  '/news':               '新闻管理',
  '/settlement-notices': '结算公告',
  '/merchant-notices':   '商户公告',
  '/messages':           '站内信管理',
  '/admin-notices':      '上架申请通知',
  '/settings':           '基础设置',
  '/admins':             '管理员管理',
}
const currentPageTitle = computed(() => PAGE_TITLES[route.path] || '首页')

// ---- 标签页 ----
const tabs = ref([{ path: '/dashboard', title: '仪表盘' }])
const activeTab = ref('/dashboard')

watch(
  () => route.path,
  (path) => {
    if (path === '/login') return
    const title = PAGE_TITLES[path]
    if (!title) return
    if (!tabs.value.find(t => t.path === path)) {
      tabs.value.push({ path, title })
    }
    activeTab.value = path
  },
  { immediate: true }
)

function navigateTo(path) {
  router.push(path)
  if (isMobile.value) sidebarOpen.value = false
}

function closeTab(tab, index) {
  if (tab.path === '/dashboard') return
  tabs.value.splice(index, 1)
  if (activeTab.value === tab.path) {
    const newIndex = Math.max(0, index - 1)
    activeTab.value = tabs.value[newIndex].path
    router.push(activeTab.value)
  }
}

async function handleLogout() {
  await adminStore.logout()
  router.push('/login')
}

const userDropdownOpen = ref(false)
const bellDropdownOpen = ref(false)
let bellLeaveTimer = null

function onBellEnter() {
  clearTimeout(bellLeaveTimer)
  bellDropdownOpen.value = true
}
function onBellLeave() {
  bellLeaveTimer = setTimeout(() => { bellDropdownOpen.value = false }, 150)
}

const bellItems = computed(() => [
  { label: '订单投诉', count: adminStore.pendingCounts.after_sale,      path: '/complaints', query: { status: '0' } },
  { label: '提现申请', count: adminStore.pendingCounts.withdrawal,       path: '/withdrawals', query: { status: '0' } },
  { label: '商品审核', count: adminStore.pendingCounts.goods_review,     path: '/goods',       query: { status: '0' } },
  { label: '商户审核', count: adminStore.pendingCounts.merchant_review,  path: '/merchants',   query: { status: '0' } },
])

function goFromBell(item) {
  bellDropdownOpen.value = false
  router.push({ path: item.path, query: item.query })
}

// ---- 主内容区左边距 ----
const NARROW_W = 80
const SECOND_W = 160
const mainLeft = computed(() => {
  if (isMobile.value) return 0
  return showSecondary.value ? NARROW_W + SECOND_W : NARROW_W
})
</script>

<template>
  <div class="admin-layout min-h-screen bg-[#f5f7fa]">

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
        <span class="text-[15px] font-bold text-blue-600 select-none">🐳 发卡平台</span>
        <div class="hidden sm:flex items-center gap-1 ml-1 text-sm text-gray-400">
          <ChevronRightIcon class="w-3.5 h-3.5" />
          <span class="text-gray-700 font-medium">{{ currentPageTitle }}</span>
        </div>
      </div>

      <!-- 右侧 -->
      <div class="flex items-center gap-1">
        <!-- 铃铛 + 悬浮下拉 -->
        <div class="relative" @mouseenter="onBellEnter" @mouseleave="onBellLeave">
          <button class="relative p-2 hover:bg-gray-100 rounded-lg text-gray-400 hover:text-gray-600 transition-colors">
            <BellIcon class="w-5 h-5" />
            <span v-if="adminStore.unreadCount > 0"
              class="absolute top-1 right-1 min-w-[14px] h-[14px] px-0.5 bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center leading-none">
              {{ adminStore.unreadCount > 99 ? '99+' : adminStore.unreadCount }}
            </span>
          </button>
          <!-- 下拉面板 -->
          <div
            v-if="bellDropdownOpen"
            class="absolute right-0 top-full mt-1 w-52 bg-white rounded-xl shadow-lg border border-gray-100 py-1.5 z-50"
          >
            <div class="px-3 pb-1.5 pt-0.5 text-[11px] font-semibold text-gray-400 uppercase tracking-wide border-b border-gray-100 mb-1">
              待处理事项
            </div>
            <button
              v-for="item in bellItems"
              :key="item.label"
              @click="goFromBell(item)"
              class="w-full flex items-center justify-between px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors"
            >
              <span>{{ item.label }}</span>
              <span
                :class="item.count > 0 ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-400'"
                class="min-w-[20px] h-5 px-1.5 rounded-full text-[11px] font-bold flex items-center justify-center leading-none"
              >{{ item.count }}</span>
            </button>
          </div>
        </div>

        <div class="relative">
          <button @click="userDropdownOpen = !userDropdownOpen"
            class="flex items-center gap-2 hover:bg-gray-100 rounded-lg px-2 py-1.5 transition-colors">
            <div class="w-7 h-7 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-semibold flex-shrink-0">
              {{ (adminStore.adminInfo?.real_name || '管')[0] }}
            </div>
            <span class="text-sm text-gray-700 hidden sm:block max-w-[100px] truncate">
              {{ adminStore.adminInfo?.real_name || '管理员' }}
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
            @click="navigateTo(child.path)"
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
      <!-- 标签页（仅桌面端） -->
      <div
        v-if="!isMobile"
        class="h-10 bg-white border-b border-gray-200 flex items-center overflow-x-auto flex-shrink-0"
      >
        <button
          v-for="(tab, index) in tabs"
          :key="tab.path"
          @click="navigateTo(tab.path)"
          :class="[
            'h-full px-4 flex items-center gap-1.5 text-sm border-r border-gray-100 whitespace-nowrap relative flex-shrink-0',
            activeTab === tab.path
              ? 'text-blue-600 bg-blue-50/60 after:absolute after:bottom-0 after:left-0 after:right-0 after:h-0.5 after:bg-blue-600'
              : 'text-gray-500 hover:bg-gray-50 hover:text-gray-700',
          ]"
        >
          {{ tab.title }}
          <button
            v-if="tab.path !== '/dashboard'"
            @click.stop="closeTab(tab, index)"
            class="w-4 h-4 flex items-center justify-center rounded hover:bg-red-100 hover:text-red-500 text-gray-300"
          >
            <XMarkIcon class="w-3 h-3" />
          </button>
        </button>
      </div>

      <!-- 页面内容 -->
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
