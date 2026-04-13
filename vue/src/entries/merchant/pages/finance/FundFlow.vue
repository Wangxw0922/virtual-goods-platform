<template>
  <div class="bg-white rounded-xl p-6">
    <!-- 标题栏 -->
    <div class="flex items-center justify-between mb-4">
      <span class="text-lg font-semibold text-gray-800">资金流水</span>
      <button
        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-medium"
        @click="handleExport"
      >
        导出流水
      </button>
    </div>

    <!-- 搜索栏 -->
    <div class="flex flex-wrap gap-3 mb-4">
      <UiSelect
        v-model="searchForm.type"
        :options="typeOptions"
        placeholder="请选择类型"
      />
      <input
        type="date"
        v-model="searchForm.start_date"
        class="px-3 h-[38px] py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
        placeholder="开始日期"
      />
      <input
        type="date"
        v-model="searchForm.end_date"
        class="px-3 h-[38px] py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
        placeholder="结束日期"
      />
      <button
        class="px-4 h-[38px] py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium"
        @click="loadList"
      >
        查询
      </button>
      <button
        class="px-4 h-[38px] py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm"
        @click="handleReset"
      >
        重置
      </button>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
      <div class="rounded-lg p-4 bg-green-50">
        <div class="text-sm text-green-600">总收入</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ stats.totalIncome }}</div>
      </div>
      <div class="rounded-lg p-4 bg-red-50">
        <div class="text-sm text-red-600">总支出</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ stats.totalExpense }}</div>
      </div>
      <div class="rounded-lg p-4 bg-blue-50">
        <div class="text-sm text-blue-600">净收入</div>
        <div class="text-2xl font-bold text-gray-900 mt-1">¥{{ stats.netIncome }}</div>
      </div>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #type="{ row }">
        <UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" />
      </template>
      <template #amount="{ row }">
        <span :class="row.amount >= 0 ? 'text-green-600 font-semibold' : 'text-red-500 font-semibold'">
          {{ row.amount >= 0 ? '+' : '' }}¥{{ row.amount }}
        </span>
      </template>
    </UiTable>

    <!-- 分页 -->
    <div class="mt-4 flex justify-end">
      <UiPagination
        :total="pagination.total"
        :page-size="pagination.page_size"
        :current-page="pagination.page"
        @update:currentPage="onPageChange"
        @update:pageSize="onPageSizeChange"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { getMerchantFundFlows } from '@/shared/api/index'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import { useToast } from '@/shared/composables/useToast'

const toast = useToast()
const loading = ref(false)
const tableData = ref([])

const typeOptions = [
  { label: '销售收入', value: 1 },
  { label: '结算', value: 2 },
  { label: '提现', value: 3 },
  { label: '提现手续费', value: 4 },
  { label: '退款', value: 5 },
]

const searchForm = reactive({
  type: null,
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

const columns = [
  { prop: 'id', label: 'ID', width: '80px' },
  { prop: 'type', label: '类型', width: '120px' },
  { prop: 'amount', label: '金额', width: '120px' },
  { prop: 'balance_before', label: '变动前余额', width: '120px' },
  { prop: 'balance_after', label: '变动后余额', width: '120px' },
  { prop: 'relation_type', label: '关联类型', width: '100px' },
  { prop: 'relation_id', label: '关联ID', width: '100px' },
  { prop: 'remark', label: '备注' },
  { prop: 'created_at', label: '创建时间', width: '180px' },
]

const getTypeName = (type) => {
  const names = {
    1: '销售收入',
    2: '结算',
    3: '提现',
    4: '提现手续费',
    5: '退款',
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
  }
  return tags[type] || 'default'
}

const loadList = async () => {
  loading.value = true
  try {
    const res = await getMerchantFundFlows({
      type: searchForm.type,
      start_date: searchForm.start_date || undefined,
      end_date: searchForm.end_date || undefined,
      page: pagination.page,
      page_size: pagination.page_size,
    })
    if (res.data.code === 0) {
      tableData.value = res.data.data.list
      pagination.total = res.data.data.pagination.total
      stats.totalIncome = res.data.data.stats.total_income
      stats.totalExpense = res.data.data.stats.total_expense
      stats.netIncome = res.data.data.stats.net_income
    } else {
      toast.error(res.data.message || '加载失败')
    }
  } catch (error) {
    console.error('Failed to load fund flows:', error)
    toast.error('加载资金流水失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.type = null
  searchForm.start_date = ''
  searchForm.end_date = ''
  pagination.page = 1
  loadList()
}

const handleExport = () => {
  toast.success('导出功能暂未开放')
}

const onPageChange = (val) => {
  pagination.page = val
  loadList()
}

const onPageSizeChange = (val) => {
  pagination.page_size = val
  pagination.page = 1
  loadList()
}

onMounted(() => {
  loadList()
})
</script>
