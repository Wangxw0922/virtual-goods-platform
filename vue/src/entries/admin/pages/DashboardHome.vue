<script setup>
import { ref, onMounted, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { useAdminStore } from '@/shared/stores/admin'
import { getDashboard } from '@/shared/api'
import * as echarts from 'echarts'
import {
  CurrencyDollarIcon,
  ShoppingCartIcon,
  UsersIcon,
  BuildingStorefrontIcon,
  DocumentTextIcon,
  ChatBubbleLeftIcon,
  CogIcon,
  CreditCardIcon,
  WalletIcon,
  ChartPieIcon
} from '@heroicons/vue/24/outline'

const router = useRouter()
const adminStore = useAdminStore()

const stats = ref({
  today_income: 0,
  today_orders: 0,
  total_users: 0,
  total_merchants: 0
})
const recentOrders = ref([])
const orderChartRef = ref(null)
const incomeChartRef = ref(null)
const categoryChartRef = ref(null)
const paymentChartRef = ref(null)

const getStatusType = (status) => {
  const map = {
    0: 'warning',
    1: 'info',
    2: 'info',
    3: 'success',
    4: 'default',
    5: 'danger'
  }
  return map[status] || 'default'
}

const getStatusText = (status) => {
  const map = {
    0: '待支付',
    1: '待发货',
    2: '已发货',
    3: '已完成',
    4: '已关闭',
    5: '退款中'
  }
  return map[status] || status
}

const initOrderChart = () => {
  if (!orderChartRef.value) return
  const chart = echarts.init(orderChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', top: '10%', containLabel: true },
    xAxis: {
      type: 'category',
      boundaryGap: false,
      data: ['周一', '周二', '周三', '周四', '周五', '周六', '周日']
    },
    yAxis: { type: 'value' },
    series: [
      {
        name: '订单数',
        type: 'line',
        smooth: true,
        data: [120, 132, 101, 134, 90, 230, 210],
        itemStyle: { color: '#409eff' },
        areaStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: 'rgba(64, 158, 255, 0.5)' },
            { offset: 1, color: 'rgba(64, 158, 255, 0.05)' }
          ])
        }
      }
    ]
  })
  window.addEventListener('resize', () => chart.resize())
}

const initIncomeChart = () => {
  if (!incomeChartRef.value) return
  const chart = echarts.init(incomeChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', top: '10%', containLabel: true },
    xAxis: {
      type: 'category',
      data: ['1日', '2日', '3日', '4日', '5日', '6日', '7日']
    },
    yAxis: { type: 'value', axisLabel: { formatter: '¥{value}' } },
    series: [
      {
        name: '收入',
        type: 'bar',
        barWidth: '40%',
        data: [820, 932, 901, 934, 1290, 1330, 1320],
        itemStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color: '#67c23a' },
            { offset: 1, color: '#95d475' }
          ]),
          borderRadius: [4, 4, 0, 0]
        }
      }
    ]
  })
  window.addEventListener('resize', () => chart.resize())
}

const initCategoryChart = () => {
  if (!categoryChartRef.value) return
  const chart = echarts.init(categoryChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'item' },
    legend: { orient: 'vertical', left: 'left' },
    series: [
      {
        name: '商品分类',
        type: 'pie',
        radius: ['40%', '70%'],
        avoidLabelOverlap: false,
        itemStyle: {
          borderRadius: 10,
          borderColor: '#fff',
          borderWidth: 2
        },
        label: { show: false, position: 'center' },
        emphasis: {
          label: { show: true, fontSize: 18, fontWeight: 'bold' }
        },
        labelLine: { show: false },
        data: [
          { value: 1048, name: '游戏点卡' },
          { value: 735, name: '软件激活码' },
          { value: 580, name: '会员账号' },
          { value: 484, name: '教程资料' },
          { value: 300, name: '其他' }
        ]
      }
    ]
  })
  window.addEventListener('resize', () => chart.resize())
}

const initPaymentChart = () => {
  if (!paymentChartRef.value) return
  const chart = echarts.init(paymentChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'item' },
    legend: { orient: 'vertical', left: 'left' },
    series: [
      {
        name: '支付方式',
        type: 'pie',
        radius: '50%',
        data: [
          { value: 1048, name: '支付宝' },
          { value: 735, name: '微信支付' },
          { value: 580, name: '易支付' },
          { value: 484, name: 'USDT' }
        ],
        emphasis: {
          itemStyle: {
            shadowBlur: 10,
            shadowOffsetX: 0,
            shadowColor: 'rgba(0, 0, 0, 0.5)'
          }
        }
      }
    ]
  })
  window.addEventListener('resize', () => chart.resize())
}

const loadDashboard = async () => {
  try {
    const data = await getDashboard()
    stats.value = data.stats || {}
    recentOrders.value = data.orders || []
  } catch (error) {
    console.error('Failed to load dashboard:', error)
  }
  nextTick(() => {
    initOrderChart()
    initIncomeChart()
    initCategoryChart()
    initPaymentChart()
  })
}

const quickLinks = [
  { icon: CreditCardIcon, title: '支付配置', path: '/settings', color: 'bg-blue-500' },
  { icon: ChartPieIcon, title: '费率分组', path: '/fee-rate', color: 'bg-green-500' },
  { icon: DocumentTextIcon, title: '公告管理', path: '/notices', color: 'bg-orange-500' },
  { icon: ChatBubbleLeftIcon, title: 'FAQ管理', path: '/faqs', color: 'bg-purple-500' },
  { icon: WalletIcon, title: '提现管理', path: '/withdrawals', color: 'bg-red-500' },
  { icon: BuildingStorefrontIcon, title: '商户审核', path: '/merchants', color: 'bg-cyan-500' },
  { icon: UsersIcon, title: '用户管理', path: '/users', color: 'bg-indigo-500' },
  { icon: CogIcon, title: '系统设置', path: '/settings', color: 'bg-gray-500' }
]

onMounted(() => {
  loadDashboard()
})
</script>

<template>
  <div class="space-y-6">
    <!-- Welcome bar -->
    <div class="bg-white rounded-xl p-6 flex items-center gap-4">
      <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-700 rounded-full flex items-center justify-center text-white text-xl font-bold">
        {{ (adminStore.adminInfo?.username || '管理员')[0] }}
      </div>
      <div>
        <h2 class="text-xl font-semibold text-gray-900">欢迎回来，{{ adminStore.adminInfo?.username || '管理员' }}</h2>
        <p class="text-gray-500 text-sm">祝您今天工作顺利！</p>
      </div>
    </div>

    <!-- Stats cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <!-- Main card - Today Income -->
      <div class="bg-gradient-to-br from-blue-500 to-blue-700 rounded-xl p-5 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-blue-100 text-sm">今日收入</p>
            <p class="text-2xl font-bold mt-1">¥{{ stats.today_income || 0 }}</p>
          </div>
          <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
            <CurrencyDollarIcon class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Today Orders -->
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm">今日订单</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ stats.today_orders || 0 }}</p>
          </div>
          <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
            <ShoppingCartIcon class="w-6 h-6 text-green-600" />
          </div>
        </div>
      </div>

      <!-- Total Users -->
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm">累计用户</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ stats.total_users || 0 }}</p>
          </div>
          <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
            <UsersIcon class="w-6 h-6 text-orange-600" />
          </div>
        </div>
      </div>

      <!-- Total Merchants -->
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm">商家数量</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ stats.total_merchants || 0 }}</p>
          </div>
          <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
            <StorefrontIcon class="w-6 h-6 text-purple-600" />
          </div>
        </div>
      </div>
    </div>

    <!-- Pending tasks -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div
        @click="router.push('/settlements')"
        class="bg-white rounded-xl p-5 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
      >
        <div class="flex items-center gap-4">
          <div class="w-12 h-12 bg-amber-100 rounded-full flex items-center justify-center">
            <WalletIcon class="w-6 h-6 text-amber-600" />
          </div>
          <div>
            <p class="text-gray-500 text-sm">待处理结算</p>
            <p class="text-lg font-semibold text-gray-900">3笔待审核</p>
          </div>
        </div>
      </div>

      <div
        @click="router.push('/complaints')"
        class="bg-white rounded-xl p-5 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
      >
        <div class="flex items-center gap-4">
          <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
            <ChatBubbleLeftIcon class="w-6 h-6 text-red-600" />
          </div>
          <div>
            <p class="text-gray-500 text-sm">待处理售后</p>
            <p class="text-lg font-semibold text-gray-900">2条投诉</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick links -->
    <div class="bg-white rounded-xl p-6 shadow-sm">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">常用功能</h3>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div
          v-for="link in quickLinks"
          :key="link.path"
          @click="router.push(link.path)"
          class="flex flex-col items-center gap-2 p-4 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors"
        >
          <div :class="[link.color, 'w-12 h-12 rounded-full flex items-center justify-center']">
            <component :is="link.icon" class="w-6 h-6 text-white" />
          </div>
          <span class="text-sm text-gray-700">{{ link.title }}</span>
        </div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-xl p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">订单趋势</h3>
        <div ref="orderChartRef" class="h-72"></div>
      </div>

      <div class="bg-white rounded-xl p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">收入统计</h3>
        <div ref="incomeChartRef" class="h-72"></div>
      </div>

      <div class="bg-white rounded-xl p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">商品分类占比</h3>
        <div ref="categoryChartRef" class="h-72"></div>
      </div>

      <div class="bg-white rounded-xl p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">支付方式分布</h3>
        <div ref="paymentChartRef" class="h-72"></div>
      </div>
    </div>

    <!-- System info -->
    <div class="bg-white rounded-xl p-6 shadow-sm">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">系统信息</h3>
      <table class="w-full text-sm">
        <tbody>
          <tr class="border-b">
            <td class="py-2 text-gray-500 w-32">系统版本</td>
            <td class="py-2 text-gray-900">发卡平台 v1.0.0</td>
          </tr>
          <tr class="border-b">
            <td class="py-2 text-gray-500">PHP版本</td>
            <td class="py-2 text-gray-900">8.0+</td>
          </tr>
          <tr class="border-b">
            <td class="py-2 text-gray-500">数据库</td>
            <td class="py-2 text-gray-900">MySQL 8.0</td>
          </tr>
          <tr>
            <td class="py-2 text-gray-500">授权状态</td>
            <td class="py-2 text-green-600">已授权</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Recent orders -->
    <div class="bg-white rounded-xl p-6 shadow-sm">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">最近订单</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b">
              <th class="text-left py-3 text-gray-500 font-medium">订单号</th>
              <th class="text-left py-3 text-gray-500 font-medium">商品</th>
              <th class="text-left py-3 text-gray-500 font-medium">金额</th>
              <th class="text-left py-3 text-gray-500 font-medium">状态</th>
              <th class="text-left py-3 text-gray-500 font-medium">下单时间</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in recentOrders" :key="order.id" class="border-b hover:bg-gray-50">
              <td class="py-3 text-gray-900">{{ order.order_sn }}</td>
              <td class="py-3 text-gray-900">{{ order.goods_name }}</td>
              <td class="py-3 text-gray-900">¥{{ order.amount }}</td>
              <td class="py-3">
                <span :class="[
                  'inline-flex px-2 py-0.5 rounded-full text-xs font-medium',
                  order.status === 3 ? 'bg-green-100 text-green-700' :
                  order.status === 0 ? 'bg-amber-100 text-amber-700' :
                  order.status === 1 ? 'bg-blue-100 text-blue-700' :
                  'bg-gray-100 text-gray-700'
                ]">
                  {{ getStatusText(order.status) }}
                </span>
              </td>
              <td class="py-3 text-gray-500">{{ order.created_at }}</td>
            </tr>
            <tr v-if="!recentOrders.length">
              <td colspan="5" class="py-8 text-center text-gray-500">暂无订单</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>