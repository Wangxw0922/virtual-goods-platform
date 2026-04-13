<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">充值记录管理</h2>

    <!-- 搜索栏 -->
    <div class="flex flex-wrap gap-4 mb-6">
      <UiInput v-model="searchForm.user_id" placeholder="用户 ID" class="w-32" />
      <UiInput v-model="searchForm.order_sn" placeholder="订单号" class="w-48" />
      <UiSelect
        v-model="searchForm.status"
        :options="statusOptions"
        placeholder="支付状态"
        clearable
        class="w-32"
      />
      <UiSelect
        v-model="searchForm.payment_channel"
        :options="channelOptions"
        placeholder="支付渠道"
        clearable
        class="w-32"
      />
      <button class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" @click="loadList">
        查询
      </button>
      <button class="px-4 h-[38px] bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors" @click="handleReset">
        重置
      </button>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">¥{{ formatNumber(stats.todayAmount) }}</div>
        <div class="text-sm text-gray-500 mt-1">今日充值金额</div>
      </div>
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">{{ stats.todayCount }}</div>
        <div class="text-sm text-gray-500 mt-1">今日充值笔数</div>
      </div>
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">¥{{ formatNumber(stats.monthAmount) }}</div>
        <div class="text-sm text-gray-500 mt-1">本月充值金额</div>
      </div>
      <div class="text-center">
        <div class="text-xl font-bold text-gray-900">{{ stats.monthCount }}</div>
        <div class="text-sm text-gray-500 mt-1">本月充值笔数</div>
      </div>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #order_sn="{ row }">
        <span class="text-xs font-mono">{{ row.order_sn }}</span>
      </template>
      <template #amount="{ row }">
        <span class="text-red-600 font-semibold">¥{{ row.amount }}</span>
      </template>
      <template #payment_channel="{ row }">
        <UiBadge :type="getChannelType(row.payment_channel)" :text="getChannelName(row.payment_channel)" />
      </template>
      <template #status="{ row }">
        <UiBadge :type="getStatusType(row.status)" :text="getStatusName(row.status)" />
      </template>
      <template #action="{ row }">
        <button class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors" @click="handleView(row)">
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
    <UiModal v-model="detailVisible" title="充值订单详情" width="sm:max-w-lg">
      <div v-if="detailData" class="space-y-3">
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">订单号</span>
          <span class="text-gray-900 font-mono text-sm">{{ detailData.order_sn }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">用户 ID</span>
          <span class="text-gray-900">{{ detailData.user_id }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">用户名</span>
          <span class="text-gray-900">{{ detailData.username }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">充值金额</span>
          <span class="text-red-600 font-semibold">¥{{ detailData.amount }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">支付渠道</span>
          <UiBadge :type="getChannelType(detailData.payment_channel)" :text="getChannelName(detailData.payment_channel)" />
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">状态</span>
          <UiBadge :type="getStatusType(detailData.status)" :text="getStatusName(detailData.status)" />
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">支付时间</span>
          <span class="text-gray-900">{{ detailData.paid_at || '-' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">创建时间</span>
          <span class="text-gray-900">{{ detailData.created_at }}</span>
        </div>
        <div class="flex justify-between py-2">
          <span class="text-gray-500">备注</span>
          <span class="text-gray-900">{{ detailData.remark || '-' }}</span>
        </div>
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
import { getAdminRechargeOrders } from '@/shared/api/index'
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
const detailData = ref(null)

const searchForm = reactive({
  user_id: '',
  order_sn: '',
  status: null,
  payment_channel: '',
})

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const stats = reactive({
  todayAmount: 0,
  todayCount: 0,
  monthAmount: 0,
  monthCount: 0,
})

const statusOptions = [
  { label: '待支付', value: 0 },
  { label: '已支付', value: 1 },
  { label: '已关闭', value: 2 },
]

const channelOptions = [
  { label: '支付宝', value: 'alipay' },
  { label: '微信支付', value: 'wechat' },
  { label: '易支付', value: 'epay' },
  { label: 'USDT', value: 'usdt' },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'order_sn', label: '订单号', width: '200' },
  { prop: 'user_id', label: '用户 ID', width: '100' },
  { prop: 'username', label: '用户名', width: '120' },
  { prop: 'amount', label: '充值金额', width: '100' },
  { prop: 'payment_channel', label: '支付渠道', width: '100' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'paid_at', label: '支付时间', width: '180' },
  { prop: 'created_at', label: '创建时间', width: '180' },
  { prop: 'action', label: '操作', width: '100' },
]

const formatNumber = (num) => {
  return Number(num || 0).toFixed(2)
}

const getChannelType = (channel) => {
  const types = { alipay: 'warning', wechat: 'success', epay: 'info', usdt: 'danger' }
  return types[channel] || 'default'
}

const getChannelName = (channel) => {
  const names = { alipay: '支付宝', wechat: '微信', epay: '易支付', usdt: 'USDT' }
  return names[channel] || channel
}

const getStatusType = (status) => {
  const types = { 0: 'warning', 1: 'success', 2: 'info' }
  return types[status] || 'default'
}

const getStatusName = (status) => {
  const names = { 0: '待支付', 1: '已支付', 2: '已关闭' }
  return names[status] || status
}

const loadList = async () => {
  loading.value = true
  try {
    const res = await getAdminRechargeOrders({
      ...searchForm,
      page: pagination.page,
      page_size: pagination.page_size,
    })
    if (res.data.code === 0) {
      const d = res.data.data || {}
      tableData.value = d.list || []
      pagination.total = res.data.pagination?.total || 0
      const s = d.stats || {}
      stats.todayAmount = s.today_amount || 0
      stats.todayCount = s.today_count || 0
      stats.monthAmount = s.month_amount || 0
      stats.monthCount = s.month_count || 0
    } else {
      error(res.data.msg || '加载失败')
    }
  } catch (e) {
    error('请求失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.user_id = ''
  searchForm.order_sn = ''
  searchForm.status = null
  searchForm.payment_channel = ''
  loadList()
}

const handleView = (row) => {
  detailData.value = { ...row }
  detailVisible.value = true
}

onMounted(() => {
  loadList()
})
</script>