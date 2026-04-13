<script setup>
import { ref, onMounted, computed, onBeforeUnmount } from 'vue'
import * as echarts from 'echarts'
import { getDashboard, getTransactionStats, getMerchantStats, getGoodsStats } from '@/shared/api'
import { useToast } from '@/shared/composables/useToast'
import UiTable from '@/shared/components/ui/UiTable.vue'

const toast = useToast()

const activeTab = ref('trend')
const period = ref('7d')
const chartLoading = ref(false)
const dashboardLoading = ref(false)
const amountChartRef = ref(null)
const countChartRef = ref(null)
const amountChart = ref(null)
const countChart = ref(null)

const dashboardStats = ref({ todayOrders: 0, todayIncome: 0, totalOrders: 0, totalIncome: 0 })
const chartData = ref({ labels: [], amounts: [], counts: [] })

// 商户排行
const merchantStats = ref([])
const merchantStatsLoading = ref(false)
const merchantStatsDays = ref('30')

// 商品排行
const goodsStats = ref([])
const goodsStatsLoading = ref(false)
const goodsStatsDays = ref('30')

const periodLabel = computed(() => ({ '7d': '7天', '30d': '30天', '90d': '90天' }[period.value] || '7天'))
const periodDays = computed(() => ({ '7d': 7, '30d': 30, '90d': 90 }[period.value] || 7))

const merchantColumns = [
  { prop: 'rank', label: '排名', width: '60' },
  { prop: 'shop_name', label: '商户名称' },
  { prop: 'order_count', label: '订单数', width: '100' },
  { prop: 'total_amount', label: '交易额', width: '120', formatter: (row) => `¥${Number(row.total_amount).toFixed(2)}` },
]

const goodsColumns = [
  { prop: 'rank', label: '排名', width: '60' },
  { prop: 'goods_name', label: '商品名称' },
  { prop: 'order_count', label: '订单数', width: '100' },
  { prop: 'total_qty', label: '销量', width: '100' },
  { prop: 'total_amount', label: '销售额', width: '120', formatter: (row) => `¥${Number(row.total_amount).toFixed(2)}` },
]

const handlePeriodChange = () => { loadCharts() }

const formatDateLabel = (dateString) => {
  const date = new Date(dateString)
  if (Number.isNaN(date.getTime())) return dateString
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${month}-${day}`
}

const buildTrendData = (items, days) => {
  const dataMap = new Map((items || []).map((item) => [item.date, item]))
  const labels = [], amounts = [], counts = []
  for (let i = days - 1; i >= 0; i -= 1) {
    const current = new Date()
    current.setHours(0, 0, 0, 0)
    current.setDate(current.getDate() - i)
    const year = current.getFullYear()
    const month = String(current.getMonth() + 1).padStart(2, '0')
    const day = String(current.getDate()).padStart(2, '0')
    const key = `${year}-${month}-${day}`
    const item = dataMap.get(key)
    labels.push(formatDateLabel(key))
    amounts.push(Number(item?.amount || 0))
    counts.push(Number(item?.count || 0))
  }
  return { labels, amounts, counts }
}

const ensureCharts = () => {
  if (amountChartRef.value && !amountChart.value) amountChart.value = echarts.init(amountChartRef.value)
  if (countChartRef.value && !countChart.value) countChart.value = echarts.init(countChartRef.value)
}

const initAmountChart = () => {
  ensureCharts()
  if (!amountChart.value) return
  amountChart.value.setOption({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', top: '10%', containLabel: true },
    xAxis: { type: 'category', data: chartData.value.labels },
    yAxis: { type: 'value', axisLabel: { formatter: '¥{value}' } },
    series: [{ name: '交易金额', type: 'line', smooth: true, data: chartData.value.amounts, areaStyle: { color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{ offset: 0, color: 'rgba(16, 185, 129, 0.3)' }, { offset: 1, color: 'rgba(16, 185, 129, 0.05)' }]) }, itemStyle: { color: '#10b981' } }],
  })
}

const initCountChart = () => {
  ensureCharts()
  if (!countChart.value) return
  countChart.value.setOption({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', top: '10%', containLabel: true },
    xAxis: { type: 'category', data: chartData.value.labels },
    yAxis: { type: 'value' },
    series: [{ name: '交易笔数', type: 'line', smooth: true, data: chartData.value.counts, itemStyle: { color: '#6366f1' }, areaStyle: { color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{ offset: 0, color: 'rgba(99, 102, 241, 0.3)' }, { offset: 1, color: 'rgba(99, 102, 241, 0.05)' }]) } }],
  })
}

const loadCharts = async () => {
  chartLoading.value = true
  try {
    const res = await getTransactionStats({ days: periodDays.value })
    const items = res.data?.data || []
    chartData.value = buildTrendData(items, periodDays.value)
    initAmountChart()
    initCountChart()
  } catch (error) {
    toast.error('加载图表数据失败')
  } finally {
    chartLoading.value = false
  }
}

const loadDashboard = async () => {
  dashboardLoading.value = true
  try {
    const res = await getDashboard()
    const data = res.data?.data || {}
    dashboardStats.value = {
      todayOrders: Number(data.today_orders || 0),
      todayIncome: Number(data.today_amount || 0),
      totalOrders: Number(data.total_orders || 0),
      totalIncome: Number(data.total_income || 0),
    }
  } catch (error) {
    toast.error('加载统计概览失败')
  } finally {
    dashboardLoading.value = false
  }
}

const loadMerchantStats = async () => {
  merchantStatsLoading.value = true
  try {
    const res = await getMerchantStats({ days: merchantStatsDays.value, page_size: 20 })
    const list = res.data?.data || []
    merchantStats.value = list.map((item, idx) => ({ ...item, rank: idx + 1 }))
  } catch {
    toast.error('加载商户排行失败')
  } finally {
    merchantStatsLoading.value = false
  }
}

const loadGoodsStats = async () => {
  goodsStatsLoading.value = true
  try {
    const res = await getGoodsStats({ days: goodsStatsDays.value, page_size: 20 })
    const list = res.data?.data || []
    goodsStats.value = list.map((item, idx) => ({ ...item, rank: idx + 1 }))
  } catch {
    toast.error('加载商品排行失败')
  } finally {
    goodsStatsLoading.value = false
  }
}

const switchTab = (tab) => {
  activeTab.value = tab
  if (tab === 'merchant' && merchantStats.value.length === 0) loadMerchantStats()
  if (tab === 'goods' && goodsStats.value.length === 0) loadGoodsStats()
}

const handleResize = () => {
  amountChart.value?.resize()
  countChart.value?.resize()
}

onMounted(() => {
  loadCharts()
  loadDashboard()
  window.addEventListener('resize', handleResize)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize)
  amountChart.value?.dispose()
  countChart.value?.dispose()
})
</script>

<template>
  <div class="space-y-4">
    <!-- 标签页切换 -->
    <div class="bg-white rounded-xl p-1 flex gap-1 w-fit">
      <button
        v-for="tab in [{v:'trend',l:'交易趋势'},{v:'merchant',l:'商户排行'},{v:'goods',l:'商品排行'}]"
        :key="tab.v"
        @click="switchTab(tab.v)"
        :class="['px-4 py-2 rounded-lg text-sm font-medium transition-colors', activeTab===tab.v ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100']"
      >{{ tab.l }}</button>
    </div>

    <!-- 交易趋势 Tab -->
    <template v-if="activeTab === 'trend'">
      <!-- Period filter -->
      <div class="bg-white rounded-xl p-4">
        <div class="flex items-center gap-3">
          <span class="text-gray-700">统计周期：</span>
          <div class="flex gap-2">
            <button v-for="p in [{v:'7d',l:'近 7 天'},{v:'30d',l:'近 30 天'},{v:'90d',l:'近 90 天'}]" :key="p.v" @click="period=p.v;handlePeriodChange()" :class="['px-4 py-2 rounded-lg text-sm',period===p.v?'bg-blue-600 text-white':'border hover:bg-gray-50']">{{ p.l }}</button>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl p-6">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900">交易金额趋势</h3>
            <span class="px-2 py-1 bg-green-100 text-green-700 text-xs rounded">近 {{ periodLabel }}</span>
          </div>
          <div ref="amountChartRef" class="h-72"></div>
        </div>
        <div class="bg-white rounded-xl p-6">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900">交易笔数趋势</h3>
            <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs rounded">近 {{ periodLabel }}</span>
          </div>
          <div ref="countChartRef" class="h-72"></div>
        </div>
      </div>

      <!-- Summary cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-5 shadow-sm">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg></div>
            <div><p class="text-gray-500 text-sm">今日交易数</p><p class="text-2xl font-bold text-gray-900">{{ dashboardStats.todayOrders }}</p></div>
          </div>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-green-600 rounded-lg flex items-center justify-center text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></div>
            <div><p class="text-gray-500 text-sm">今日收入</p><p class="text-2xl font-bold text-gray-900">¥{{ dashboardStats.todayIncome }}</p></div>
          </div>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg></div>
            <div><p class="text-gray-500 text-sm">累计交易数</p><p class="text-2xl font-bold text-gray-900">{{ dashboardStats.totalOrders }}</p></div>
          </div>
        </div>
        <div class="bg-white rounded-xl p-5 shadow-sm">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-amber-600 rounded-lg flex items-center justify-center text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg></div>
            <div><p class="text-gray-500 text-sm">累计收入</p><p class="text-2xl font-bold text-gray-900">¥{{ dashboardStats.totalIncome }}</p></div>
          </div>
        </div>
      </div>
    </template>

    <!-- 商户排行 Tab -->
    <template v-if="activeTab === 'merchant'">
      <div class="bg-white rounded-xl p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-900">商户交易排行</h3>
          <div class="flex gap-2">
            <button
              v-for="d in [{v:'7',l:'近7天'},{v:'30',l:'近30天'},{v:'90',l:'近90天'}]"
              :key="d.v"
              @click="merchantStatsDays=d.v;loadMerchantStats()"
              :class="['px-3 py-1.5 rounded-lg text-sm', merchantStatsDays===d.v ? 'bg-blue-600 text-white' : 'border hover:bg-gray-50']"
            >{{ d.l }}</button>
          </div>
        </div>
        <UiTable :columns="merchantColumns" :data="merchantStats" :loading="merchantStatsLoading">
          <template #rank="{ row }">
            <span :class="['inline-flex w-6 h-6 rounded-full items-center justify-center text-xs font-bold', row.rank<=3?'bg-amber-100 text-amber-700':'bg-gray-100 text-gray-600']">
              {{ row.rank }}
            </span>
          </template>
        </UiTable>
      </div>
    </template>

    <!-- 商品排行 Tab -->
    <template v-if="activeTab === 'goods'">
      <div class="bg-white rounded-xl p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-900">商品销售排行</h3>
          <div class="flex gap-2">
            <button
              v-for="d in [{v:'7',l:'近7天'},{v:'30',l:'近30天'},{v:'90',l:'近90天'}]"
              :key="d.v"
              @click="goodsStatsDays=d.v;loadGoodsStats()"
              :class="['px-3 py-1.5 rounded-lg text-sm', goodsStatsDays===d.v ? 'bg-blue-600 text-white' : 'border hover:bg-gray-50']"
            >{{ d.l }}</button>
          </div>
        </div>
        <UiTable :columns="goodsColumns" :data="goodsStats" :loading="goodsStatsLoading">
          <template #rank="{ row }">
            <span :class="['inline-flex w-6 h-6 rounded-full items-center justify-center text-xs font-bold', row.rank<=3?'bg-amber-100 text-amber-700':'bg-gray-100 text-gray-600']">
              {{ row.rank }}
            </span>
          </template>
        </UiTable>
      </div>
    </template>
  </div>
</template>
