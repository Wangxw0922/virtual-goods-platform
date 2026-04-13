<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">财务概览</h2>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="bg-gray-50 rounded-lg p-4 text-center">
        <div class="text-2xl font-bold text-gray-900">¥{{ formatNumber(stats.totalIncome) }}</div>
        <div class="text-sm text-gray-500 mt-1">总收入</div>
        <div class="text-xs text-gray-400">累计平台总收入</div>
      </div>
      <div class="bg-gray-50 rounded-lg p-4 text-center">
        <div class="text-2xl font-bold text-gray-900">¥{{ formatNumber(stats.monthIncome) }}</div>
        <div class="text-sm text-gray-500 mt-1">本月收入</div>
        <div class="text-xs text-gray-400">本月累计收入</div>
      </div>
      <div class="bg-gray-50 rounded-lg p-4 text-center">
        <div class="text-2xl font-bold text-gray-900">¥{{ formatNumber(stats.totalWithdrawal) }}</div>
        <div class="text-sm text-gray-500 mt-1">总提现</div>
        <div class="text-xs text-gray-400">累计已提现金额</div>
      </div>
      <div class="bg-amber-50 rounded-lg p-4 text-center">
        <div class="text-2xl font-bold text-amber-600">¥{{ formatNumber(stats.pendingWithdrawal) }}</div>
        <div class="text-sm text-amber-600 mt-1">待处理提现</div>
        <div class="text-xs text-amber-500">待审核提现申请</div>
      </div>
    </div>

    <!-- 最近资金流水 -->
    <div class="bg-white rounded-xl border border-gray-200">
      <div class="flex items-center justify-between px-6 py-4 border-b">
        <h3 class="text-lg font-semibold text-gray-900">最近资金流水</h3>
        <button class="text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center gap-1" @click="goToFundFlow">
          查看更多
          <ArrowRightIcon class="w-4 h-4" />
        </button>
      </div>

      <UiTable :columns="columns" :data="recentFlows" :loading="loading">
        <template #merchant_name="{ row }">
          {{ row.merchant?.shop_name || row.merchant_name || '-' }}
        </template>
        <template #type="{ row }">
          <UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" />
        </template>
        <template #amount="{ row }">
          <span :class="parseFloat(row.amount) >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold'">
            {{ parseFloat(row.amount) >= 0 ? '+' : '' }}¥{{ row.amount }}
          </span>
        </template>
        <template #remark="{ row }">
          <span class="truncate max-w-xs">{{ row.remark || '-' }}</span>
        </template>
      </UiTable>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowRightIcon } from '@heroicons/vue/24/outline'
import { getDashboard, getAdminFundFlows } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'

const router = useRouter()
const { error } = useToast()
const loading = ref(false)

const stats = ref({
  totalIncome: 0,
  monthIncome: 0,
  totalWithdrawal: 0,
  pendingWithdrawal: 0,
})

const recentFlows = ref([])

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'merchant_name', label: '商家名称', width: '150' },
  { prop: 'type', label: '类型', width: '120' },
  { prop: 'amount', label: '金额', width: '130' },
  { prop: 'remark', label: '备注' },
  { prop: 'created_at', label: '时间', width: '180' },
]

const formatNumber = (num) => {
  return Number(num || 0).toFixed(2)
}

const getTypeName = (type) => {
  const names = {
    1: '销售收入',
    2: '结算',
    3: '提现',
    4: '提现手续费',
    5: '退款',
    6: '充值',
  }
  return names[type] || String(type)
}

const getTypeTag = (type) => {
  const tags = {
    1: 'success',
    2: 'info',
    3: 'warning',
    4: 'default',
    5: 'danger',
    6: 'success',
  }
  return tags[type] || 'default'
}

const goToFundFlow = () => {
  router.push({ name: 'AdminFundFlow' })
}

const loadDashboard = async () => {
  try {
    const res = await getDashboard()
    if (res.data.code === 0) {
      const d = res.data.data || {}
      stats.value.totalIncome = parseFloat(d.total_income || d.totalIncome || 0)
      stats.value.monthIncome = parseFloat(d.month_income || d.monthIncome || 0)
      stats.value.totalWithdrawal = parseFloat(d.total_withdrawal || d.totalWithdrawal || 0)
      stats.value.pendingWithdrawal = parseFloat(d.pending_withdrawal || d.pendingWithdrawal || 0)
    }
  } catch (error) {
    console.error('Failed to load dashboard:', error)
  }
}

const loadRecentFlows = async () => {
  loading.value = true
  try {
    const res = await getAdminFundFlows({ page: 1, page_size: 5 })
    if (res.data.code === 0) {
      recentFlows.value = res.data.data || []

      const summary = res.data.stats || {}
      stats.value.totalIncome = parseFloat(summary.total_income || stats.value.totalIncome || 0)
      stats.value.totalWithdrawal = Math.abs(parseFloat(summary.total_expense || 0))
    } else {
      error(res.data.message || '获取流水失败')
    }
  } catch (err) {
    console.error('Failed to load recent flows:', err)
    error('获取流水失败')
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await Promise.all([loadDashboard(), loadRecentFlows()])
})
</script>
