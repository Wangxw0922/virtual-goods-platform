<template>
  <div class="flex flex-col gap-5">
    <!-- 统计卡片 -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div class="rounded-lg p-4 bg-blue-50">
        <div class="text-sm text-blue-600">账户余额</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ dashboard.balance }}</div>
      </div>
      <div class="rounded-lg p-4 bg-green-50">
        <div class="text-sm text-green-600">总收入</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ dashboard.total_income }}</div>
      </div>
      <div class="rounded-lg p-4 bg-yellow-50">
        <div class="text-sm text-yellow-600">已提现</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ dashboard.total_withdraw }}</div>
      </div>
      <div class="rounded-lg p-4 bg-red-50">
        <div class="text-sm text-red-600">待处理订单</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">{{ dashboard.pending_orders }}</div>
      </div>
    </div>

    <!-- 最近资金流水 -->
    <div class="bg-white rounded-xl p-6">
      <div class="text-base font-semibold text-gray-800 mb-4">最近资金流水</div>
      <UiTable :columns="flowColumns" :data="fundFlows" :loading="flowLoading">
        <template #type_name="{ row }">
          <UiBadge
            :type="row.amount > 0 ? 'success' : 'danger'"
            :text="row.type_name || (row.amount > 0 ? '收入' : '支出')"
          />
        </template>
        <template #amount="{ row }">
          <span :class="row.amount > 0 ? 'text-green-600 font-semibold' : 'text-red-500 font-semibold'">
            {{ row.amount > 0 ? '+' : '' }}{{ row.amount }}
          </span>
        </template>
      </UiTable>
    </div>

    <!-- 快捷操作 -->
    <div class="bg-white rounded-xl p-6">
      <div class="text-base font-semibold text-gray-800 mb-4">快捷操作</div>
      <div class="flex flex-wrap gap-3">
        <button
          class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium"
          @click="goWithdrawal"
        >
          申请提现
        </button>
        <button
          class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm"
          @click="goFundFlow"
        >
          查看全部流水
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { getMerchantDashboard, getMerchantFundFlows } from '@/shared/api/index.js'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import { useToast } from '@/shared/composables/useToast'

const router = useRouter()
const toast = useToast()

const dashboardLoading = ref(false)
const flowLoading = ref(false)

const dashboard = ref({
  balance: '0.00',
  total_income: '0.00',
  total_withdraw: '0.00',
  pending_orders: 0,
  total_orders: 0,
})

const fundFlows = ref([])

const flowColumns = [
  { prop: 'created_at', label: '时间', width: '180px' },
  { prop: 'type_name', label: '类型', width: '120px' },
  { prop: 'amount', label: '金额', width: '120px' },
  { prop: 'remark', label: '备注' },
]

const loadDashboard = async () => {
  dashboardLoading.value = true
  try {
    const res = await getMerchantDashboard()
    if (res.data.code === 0) {
      const d = res.data.data
      dashboard.value = {
        ...dashboard.value,
        balance: d.merchant?.balance || '0.00',
        pending_orders: d.stats?.pending_count || 0,
        total_orders: d.stats?.order_count || 0,
      }
    } else {
      toast.error(res.data.msg || '加载财务数据失败')
    }
  } catch (error) {
    console.error('Failed to load dashboard:', error)
    toast.error('加载财务数据失败')
  } finally {
    dashboardLoading.value = false
  }
}

const loadFundFlows = async () => {
  flowLoading.value = true
  try {
    const res = await getMerchantFundFlows({ page: 1, page_size: 5 })
    if (res.data.code === 0) {
      const data = res.data.data || {}
      fundFlows.value = data.list || []
      if (data.stats) {
        dashboard.value = {
          ...dashboard.value,
          total_income: Number(data.stats.total_income || 0).toFixed(2),
          total_withdraw: Number(data.stats.total_expense || 0).toFixed(2),
        }
      }
    } else {
      fundFlows.value = []
    }
  } catch (error) {
    console.error('Failed to load fund flows:', error)
    fundFlows.value = []
  } finally {
    flowLoading.value = false
  }
}

const goWithdrawal = () => {
  router.push('/withdrawals')
}

const goFundFlow = () => {
  router.push('/finance/fund-flow')
}

onMounted(() => {
  loadDashboard()
  loadFundFlows()
})
</script>
