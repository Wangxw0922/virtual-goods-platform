<template>
  <div>
    <!-- 待处理事项面板 -->
    <div class="bg-white rounded-xl shadow-sm p-5 mb-6">
      <h3 class="text-sm font-semibold text-gray-700 mb-4">待处理事项</h3>
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <router-link
          to="/orders?status=0"
          class="flex flex-col items-center justify-center rounded-lg p-4 bg-amber-50 hover:bg-amber-100 transition-colors cursor-pointer"
        >
          <div class="text-2xl font-bold text-amber-600">{{ stats.pending_payment ?? 0 }}</div>
          <div class="text-xs text-amber-700 mt-1">待付款</div>
        </router-link>
        <router-link
          to="/orders?status=1"
          class="flex flex-col items-center justify-center rounded-lg p-4 bg-blue-50 hover:bg-blue-100 transition-colors cursor-pointer"
        >
          <div class="text-2xl font-bold text-blue-600">{{ stats.pending_delivery ?? 0 }}</div>
          <div class="text-xs text-blue-700 mt-1">待发货</div>
        </router-link>
        <router-link
          to="/after-sale"
          class="flex flex-col items-center justify-center rounded-lg p-4 bg-red-50 hover:bg-red-100 transition-colors cursor-pointer"
        >
          <div class="text-2xl font-bold text-red-600">{{ stats.pending_aftersale ?? 0 }}</div>
          <div class="text-xs text-red-700 mt-1">待处理售后</div>
        </router-link>
        <router-link
          to="/goods"
          class="flex flex-col items-center justify-center rounded-lg p-4 bg-orange-50 hover:bg-orange-100 transition-colors cursor-pointer"
        >
          <div class="text-2xl font-bold" :class="(stats.stock_warning_count ?? 0) > 0 ? 'text-orange-600' : 'text-gray-400'">
            {{ stats.stock_warning_count ?? 0 }}
          </div>
          <div class="text-xs mt-1" :class="(stats.stock_warning_count ?? 0) > 0 ? 'text-orange-700' : 'text-gray-500'">库存预警</div>
        </router-link>
      </div>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
      <div
        v-for="card in statCards"
        :key="card.label"
        class="bg-white rounded-xl p-5 shadow-sm hover:-translate-y-1 transition-transform cursor-default"
      >
        <div class="flex items-center gap-4">
          <div class="w-14 h-14 rounded-lg flex items-center justify-center flex-shrink-0" :class="card.bg">
            <component :is="card.icon" class="w-7 h-7 text-white" />
          </div>
          <div>
            <div class="text-xl font-bold text-gray-800">{{ card.value }}</div>
            <div class="text-sm text-gray-500 mt-0.5">{{ card.label }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- 图表区域 -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">订单趋势</h3>
        <div ref="orderChartRef" style="height: 300px"></div>
      </div>
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">收入统计</h3>
        <div ref="incomeChartRef" style="height: 300px"></div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">商品销量排行</h3>
        <div ref="salesChartRef" style="height: 300px"></div>
      </div>
      <div class="bg-white rounded-xl p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-gray-700 mb-3">订单状态分布</h3>
        <div ref="statusChartRef" style="height: 300px"></div>
      </div>
    </div>

    <!-- 最近订单 -->
    <div class="bg-white rounded-xl p-5 shadow-sm">
      <h3 class="text-sm font-semibold text-gray-700 mb-4">最近订单</h3>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">订单号</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">商品</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">金额</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">下单时间</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="recentOrders.length === 0">
              <td colspan="5" class="px-4 py-8 text-center text-gray-400">暂无数据</td>
            </tr>
            <tr v-for="order in recentOrders" :key="order.id" class="hover:bg-gray-50">
              <td class="px-4 py-3 text-sm text-gray-900">{{ order.order_sn }}</td>
              <td class="px-4 py-3 text-sm text-gray-900">{{ order.goods_name }}</td>
              <td class="px-4 py-3 text-sm text-gray-900">¥{{ order.amount }}</td>
              <td class="px-4 py-3 text-sm">
                <span :class="getStatusClass(order.status)" class="px-2 py-0.5 rounded-full text-xs font-medium">
                  {{ getStatusText(order.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-sm text-gray-500">{{ order.created_at }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import {
  BanknotesIcon,
  ClipboardDocumentListIcon,
  CreditCardIcon,
  ChartBarIcon,
} from '@heroicons/vue/24/outline'
import { getMerchantDashboard } from '@/shared/api'
import * as echarts from 'echarts'

const stats = ref({})
const recentOrders = ref([])
const orderChartRef = ref(null)
const incomeChartRef = ref(null)
const salesChartRef = ref(null)
const statusChartRef = ref(null)

const statCards = computed(() => [
  { label: '今日收入', value: '¥' + (stats.value.sales_amount ?? 0), icon: BanknotesIcon, bg: 'bg-blue-500' },
  { label: '今日订单', value: stats.value.order_count ?? 0, icon: ClipboardDocumentListIcon, bg: 'bg-green-500' },
  { label: '商品数量', value: stats.value.goods_count ?? 0, icon: CreditCardIcon, bg: 'bg-amber-500' },
  { label: '待处理订单', value: stats.value.pending_count ?? 0, icon: ChartBarIcon, bg: 'bg-red-500' },
])

const getStatusClass = (status) => {
  const map = {
    0: 'bg-yellow-100 text-yellow-700',
    1: 'bg-blue-100 text-blue-700',
    2: 'bg-green-100 text-green-700',
    3: 'bg-green-100 text-green-700',
    4: 'bg-gray-100 text-gray-700',
    5: 'bg-red-100 text-red-700',
  }
  return map[status] || 'bg-gray-100 text-gray-700'
}

const getStatusText = (status) => {
  const map = {
    0: '待支付',
    1: '待发货',
    2: '已发货',
    3: '已完成',
    4: '已关闭',
    5: '申诉中',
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
      data: ['周一', '周二', '周三', '周四', '周五', '周六', '周日'],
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
            { offset: 1, color: 'rgba(64, 158, 255, 0.05)' },
          ]),
        },
      },
    ],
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
      data: ['1 日', '2 日', '3 日', '4 日', '5 日', '6 日', '7 日'],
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
            { offset: 1, color: '#95d475' },
          ]),
          borderRadius: [4, 4, 0, 0],
        },
      },
    ],
  })
  window.addEventListener('resize', () => chart.resize())
}

const initSalesChart = () => {
  if (!salesChartRef.value) return
  const chart = echarts.init(salesChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '3%', top: '10%', containLabel: true },
    xAxis: { type: 'value' },
    yAxis: {
      type: 'category',
      data: ['商品 A', '商品 B', '商品 C', '商品 D', '商品 E'],
    },
    series: [
      {
        name: '销量',
        type: 'bar',
        data: [150, 230, 224, 218, 135],
        label: { show: true, position: 'right' },
        itemStyle: {
          color: new echarts.graphic.LinearGradient(0, 0, 1, 0, [
            { offset: 0, color: '#f56c6c' },
            { offset: 1, color: '#f89898' },
          ]),
          borderRadius: [0, 4, 4, 0],
        },
      },
    ],
  })
  window.addEventListener('resize', () => chart.resize())
}

const initStatusChart = () => {
  if (!statusChartRef.value) return
  const chart = echarts.init(statusChartRef.value)
  chart.setOption({
    tooltip: { trigger: 'item' },
    legend: { orient: 'vertical', left: 'left' },
    series: [
      {
        name: '订单状态',
        type: 'pie',
        radius: ['40%', '70%'],
        avoidLabelOverlap: false,
        itemStyle: { borderRadius: 10, borderColor: '#fff', borderWidth: 2 },
        label: { show: false, position: 'center' },
        emphasis: { label: { show: true, fontSize: 16, fontWeight: 'bold' } },
        labelLine: { show: false },
        data: [
          { value: 120, name: '已完成' },
          { value: 45, name: '待支付' },
          { value: 30, name: '已关闭' },
          { value: 15, name: '申诉中' },
        ],
      },
    ],
  })
  window.addEventListener('resize', () => chart.resize())
}

const loadDashboard = async () => {
  try {
    const res = await getMerchantDashboard()
    if (res.data.code === 0) {
      stats.value = res.data.data?.stats || {}
      recentOrders.value = res.data.data?.orders || []
    }
  } catch (error) {
    console.error('Failed to load dashboard:', error)
  }
  nextTick(() => {
    initOrderChart()
    initIncomeChart()
    initSalesChart()
    initStatusChart()
  })
}

onMounted(() => {
  loadDashboard()
})
</script>
