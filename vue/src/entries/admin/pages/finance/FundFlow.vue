<template>
  <div class="bg-white rounded-xl p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold text-gray-900">资金流水管理</h2>
      <button class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2" @click="handleExport">
        <ArrowDownTrayIcon class="w-4 h-4" />
        导出流水
      </button>
    </div>

    <!-- 搜索栏 -->
    <div class="flex flex-wrap gap-4 mb-6">
      <UiSelect
        v-model="searchForm.type"
        :options="typeOptions"
        placeholder="流水类型"
        clearable
        class="w-32"
      />
      <UiSelect
        v-model="searchForm.relation_type"
        :options="relationOptions"
        placeholder="关联对象"
        clearable
        class="w-32"
      />
      <UiInput v-model="searchForm.start_date" type="date" placeholder="开始日期" class="w-36" />
      <UiInput v-model="searchForm.end_date" type="date" placeholder="结束日期" class="w-36" />
      <button class="px-4 h-[42px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" @click="loadList">
        查询
      </button>
      <button class="px-4 h-[42px] bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors" @click="handleReset">
        重置
      </button>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">¥{{ formatNumber(stats.totalIncome) }}</div>
        <div class="text-sm text-gray-500 mt-1">总收入</div>
      </div>
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">¥{{ formatNumber(stats.totalExpense) }}</div>
        <div class="text-sm text-gray-500 mt-1">总支出</div>
      </div>
      <div class="text-center">
        <div class="text-xl font-bold text-green-600">¥{{ formatNumber(stats.netIncome) }}</div>
        <div class="text-sm text-gray-500 mt-1">净收入</div>
      </div>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #merchant_id="{ row }">{{ row.merchant_id }}</template>
      <template #merchant_name="{ row }">{{ row.merchant?.shop_name || row.merchant_name || '-' }}</template>
      <template #type="{ row }">
        <UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" />
      </template>
      <template #amount="{ row }">
        <span :class="row.amount >= 0 ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold'">
          {{ row.amount >= 0 ? '+' : '' }}¥{{ row.amount }}
        </span>
      </template>
      <template #balance_before="{ row }">¥{{ row.balance_before }}</template>
      <template #balance_after="{ row }">¥{{ row.balance_after }}</template>
      <template #relation_type="{ row }">{{ row.relation_type || '-' }}</template>
      <template #relation_id="{ row }">{{ row.relation_id || '-' }}</template>
      <template #remark="{ row }">
        <span class="truncate max-w-xs">{{ row.remark || '-' }}</span>
      </template>
    </UiTable>

    <!-- 分页 -->
    <UiPagination
      v-model:current-page="pagination.page"
      v-model:page-size="pagination.page_size"
      :total="pagination.total"
      :page-sizes="[10, 20, 50, 100]"
      @update:current-page="loadList"
      @update:page-size="loadList"
    />
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ArrowDownTrayIcon } from '@heroicons/vue/24/outline'
import { getAdminFundFlows } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'

const { info, error } = useToast()

const loading = ref(false)
const tableData = ref([])

const searchForm = reactive({
  type: null,
  relation_type: '',
  start_date: '',
  end_date: '',
})

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const stats = reactive({
  totalIncome: 0,
  totalExpense: 0,
  netIncome: 0,
})

const typeOptions = [
  { label: '销售收入', value: 1 },
  { label: '结算', value: 2 },
  { label: '提现', value: 3 },
  { label: '提现手续费', value: 4 },
  { label: '退款', value: 5 },
  { label: '充值', value: 6 },
]

const relationOptions = [
  { label: '订单', value: 'order' },
  { label: '结算', value: 'settlement' },
  { label: '提现', value: 'withdrawal' },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'merchant_id', label: '商家 ID', width: '100' },
  { prop: 'merchant_name', label: '商家名称', width: '150' },
  { prop: 'type', label: '类型', width: '120' },
  { prop: 'amount', label: '金额', width: '120' },
  { prop: 'balance_before', label: '变动前余额', width: '120' },
  { prop: 'balance_after', label: '变动后余额', width: '120' },
  { prop: 'relation_type', label: '关联类型', width: '100' },
  { prop: 'relation_id', label: '关联 ID', width: '100' },
  { prop: 'remark', label: '备注' },
  { prop: 'created_at', label: '创建时间', width: '180' },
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
  return names[type] || type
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

const loadList = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size,
    }
    if (searchForm.type) params.type = searchForm.type
    if (searchForm.relation_type) params.relation_type = searchForm.relation_type
    if (searchForm.start_date) params.start_date = searchForm.start_date
    if (searchForm.end_date) params.end_date = searchForm.end_date

    const res = await getAdminFundFlows(params)
    if (res.data.code === 0) {
      tableData.value = res.data.data || []
      pagination.total = res.data.pagination?.total || 0
      const s = res.data.stats || {}
      stats.totalIncome = parseFloat(s.total_income || 0)
      stats.totalExpense = parseFloat(s.total_expense || 0)
      stats.netIncome = parseFloat(s.net_income || 0)
    } else {
      error(res.data.message || '获取流水失败')
    }
  } catch (err) {
    console.error('Failed to load fund flows:', err)
    error('获取流水失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.type = null
  searchForm.relation_type = ''
  searchForm.start_date = ''
  searchForm.end_date = ''
  pagination.page = 1
  loadList()
}

const handleExport = () => {
  info('导出功能暂未开放')
}

onMounted(() => {
  loadList()
})
</script>