<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">结算记录</h2>

    <!-- 筛选栏 -->
    <div class="flex flex-wrap gap-4 mb-6">
      <UiInput v-model="searchForm.merchant_id" placeholder="请输入商家 ID" class="w-40" />
      <UiSelect
        v-model="searchForm.status"
        :options="statusOptions"
        placeholder="全部状态"
        clearable
        class="w-36"
      />
      <UiInput v-model="searchForm.period_date" type="month" placeholder="选择月份" class="w-40" />
      <button class="px-4 h-[42px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" @click="handleSearch">
        查询
      </button>
      <button class="px-4 h-[42px] bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors" @click="handleReset">
        重置
      </button>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #merchant_name="{ row }">
        {{ row.merchant?.shop_name || row.merchant_name || '-' }}
      </template>
      <template #total_amount="{ row }">¥{{ row.total_amount }}</template>
      <template #fee_amount="{ row }">¥{{ row.fee_amount }}</template>
      <template #actual_amount="{ row }">
        <span class="text-green-600 font-semibold">¥{{ row.settle_amount || row.actual_amount || '0.00' }}</span>
      </template>
      <template #status="{ row }">
        <UiBadge :type="getStatusTag(row.status)" :text="getStatusName(row.status)" />
      </template>
      <template #action="{ row }">
        <button class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors" @click="handleDetail(row)">
          详情
        </button>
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

    <!-- 详情弹窗 -->
    <UiModal v-model="detailVisible" title="结算详情" width="sm:max-w-xl">
      <div v-if="currentDetail" class="space-y-3">
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">结算 ID</span>
          <span class="text-gray-900">{{ currentDetail.id }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">商家名称</span>
          <span class="text-gray-900">{{ currentDetail.merchant?.shop_name || currentDetail.merchant_name || '-' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">结算周期</span>
          <span class="text-gray-900">{{ currentDetail.period_date }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">订单数</span>
          <span class="text-gray-900">{{ currentDetail.order_count }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">总金额</span>
          <span class="text-gray-900">¥{{ currentDetail.total_amount }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">手续费</span>
          <span class="text-gray-900">¥{{ currentDetail.fee_amount }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">实结金额</span>
          <span class="text-green-600 font-semibold">¥{{ currentDetail.settle_amount || currentDetail.actual_amount || '0.00' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">状态</span>
          <UiBadge :type="getStatusTag(currentDetail.status)" :text="getStatusName(currentDetail.status)" />
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">结算时间</span>
          <span class="text-gray-900">{{ currentDetail.settled_at || '-' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">备注</span>
          <span class="text-gray-900">{{ currentDetail.remark || '-' }}</span>
        </div>
        <div class="flex justify-between py-2">
          <span class="text-gray-500">创建时间</span>
          <span class="text-gray-900">{{ currentDetail.created_at }}</span>
        </div>
      </div>
      <div v-else class="animate-pulse space-y-3">
        <div class="h-4 bg-gray-200 rounded w-3/4"></div>
        <div class="h-4 bg-gray-200 rounded w-1/2"></div>
        <div class="h-4 bg-gray-200 rounded w-2/3"></div>
      </div>
      <template #footer>
        <button class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200" @click="detailVisible = false">
          关闭
        </button>
      </template>
    </UiModal>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { getAdminSettlements, getAdminSettlementDetail } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'

const { error } = useToast()

const loading = ref(false)
const tableData = ref([])
const detailVisible = ref(false)
const currentDetail = ref(null)

const searchForm = reactive({
  merchant_id: '',
  status: null,
  period_date: '',
})

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const statusOptions = [
  { label: '待结算', value: 0 },
  { label: '结算中', value: 1 },
  { label: '已结算', value: 2 },
  { label: '异常', value: 3 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'merchant_name', label: '商家名称', width: '150' },
  { prop: 'period_date', label: '结算周期', width: '120' },
  { prop: 'total_amount', label: '总金额', width: '120' },
  { prop: 'fee_amount', label: '手续费', width: '110' },
  { prop: 'actual_amount', label: '实结金额', width: '120' },
  { prop: 'order_count', label: '订单数', width: '90' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'action', label: '操作', width: '100' },
]

const getStatusName = (status) => {
  const names = { 0: '待结算', 1: '结算中', 2: '已结算', 3: '异常' }
  return names[status] ?? String(status)
}

const getStatusTag = (status) => {
  const tags = { 0: 'warning', 1: 'info', 2: 'success', 3: 'danger' }
  return tags[status] ?? 'default'
}

const loadList = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size,
    }
    if (searchForm.merchant_id) params.merchant_id = searchForm.merchant_id
    if (searchForm.status !== null && searchForm.status !== '') params.status = searchForm.status
    if (searchForm.period_date) params.period_date = searchForm.period_date

    const res = await getAdminSettlements(params)
    if (res.data.code === 0) {
      tableData.value = res.data.data || []
      pagination.total = res.data.pagination?.total || 0
    } else {
      error(res.data.message || '获取结算列表失败')
    }
  } catch (err) {
    console.error('Failed to load settlements:', err)
    error('获取结算列表失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  loadList()
}

const handleReset = () => {
  searchForm.merchant_id = ''
  searchForm.status = null
  searchForm.period_date = ''
  pagination.page = 1
  loadList()
}

const handleDetail = async (row) => {
  detailVisible.value = true
  currentDetail.value = null
  try {
    const res = await getAdminSettlementDetail(row.id)
    if (res.data.code === 0) {
      currentDetail.value = res.data.data
    } else {
      error(res.data.message || '获取详情失败')
      detailVisible.value = false
    }
  } catch (err) {
    console.error('Failed to load settlement detail:', err)
    error('获取详情失败')
    detailVisible.value = false
  }
}

onMounted(() => {
  loadList()
})
</script>
