<template>
  <div class="space-y-4">
    <!-- 筛选栏 -->
    <div class="bg-white rounded-xl shadow-sm p-5">
      <div class="flex flex-wrap gap-3">
        <UiInput
          v-model="keyword"
          placeholder="搜索订单号/邮箱"
          class="w-52"
          @keyup.enter="handleSearch"
        />
        <UiInput
          v-model="cardContent"
          placeholder="卡密反查"
          class="w-40"
          @keyup.enter="handleSearch"
        />
        <UiSelect
          v-model="status"
          :options="statusOptions"
          placeholder="订单状态"
          class="w-36"
        />
        <div class="flex items-center gap-2">
          <input
            type="date"
            v-model="startDate"
            class="border border-gray-300 h-[38px] mb-4 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
            @change="loadOrders"
          />
          <span class="text-gray-400 mb-4">至</span>
          <input
            type="date"
            v-model="endDate"
            class="border border-gray-300 h-[38px] mb-4 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
            @change="loadOrders"
          />
        </div>
        <button
          @click="handleSearch"
          class="px-4 h-[38px] bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors"
        >
          查询
        </button>
        <button
          @click="exportCards"
          class="px-4 h-[38px] bg-green-600 hover:bg-green-700 text-white text-sm rounded-lg transition-colors"
        >
          导出卡密
        </button>
      </div>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div v-for="card in statCards" :key="card.label" class="bg-white rounded-xl p-4 shadow-sm text-center">
        <div class="text-2xl font-bold text-blue-600 mb-1">{{ card.value }}</div>
        <div class="text-sm text-gray-500">{{ card.label }}</div>
      </div>
    </div>

    <!-- 表格 -->
    <div class="bg-white rounded-xl shadow-sm">
      <div class="p-5">
        <UiTable :columns="columns" :data="orders" :loading="loading">
          <template #pay_amount="{ row }">
            <span class="text-red-500 font-bold">¥{{ row.pay_amount }}</span>
          </template>
          <template #status="{ row }">
            <UiBadge :type="getStatusType(row.status, row)" :text="getStatusText(row.status, row)" />
          </template>
          <template #deliver_type="{ row }">
            <UiBadge :type="row.deliver_type === 1 ? 'success' : 'warning'" :text="row.deliver_type === 1 ? '自动' : '手动'" />
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-2">
              <button @click="viewDetail(row)" class="text-blue-600 hover:text-blue-800 text-sm">详情</button>
              <button
                v-if="row.status === 1 && row.deliver_type === 2"
                @click="handleDeliver(row)"
                class="text-green-600 hover:text-green-800 text-sm"
              >
                发货
              </button>
            </div>
          </template>
        </UiTable>

        <div class="mt-6 flex justify-center">
          <UiPagination
            v-model:currentPage="page"
            :total="total"
            :page-size="pageSize"
          />
        </div>
      </div>
    </div>
  </div>

  <!-- 订单详情对话框 -->
  <UiModal v-model="detailDialogVisible" title="订单详情">
    <div v-if="selectedOrder" class="space-y-4">
      <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
        <div>
          <dt class="text-gray-500">订单号</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.order_sn }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">订单状态</dt>
          <dd class="mt-0.5">
            <UiBadge :type="getStatusType(selectedOrder.status, selectedOrder)" :text="getStatusText(selectedOrder.status, selectedOrder)" />
          </dd>
        </div>
        <div class="col-span-2">
          <dt class="text-gray-500">商品名称</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.goods?.name }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">购买数量</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.quantity }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">订单金额</dt>
          <dd class="font-medium text-gray-800 mt-0.5">¥{{ selectedOrder.pay_amount }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">购买邮箱</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.buyer_email }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">支付方式</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.payment_channel || '-' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">发货方式</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.deliver_type === 1 ? '自动发货' : '手动发货' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">下单时间</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.created_at }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">支付时间</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.paid_at || '-' }}</dd>
        </div>
        <div>
          <dt class="text-gray-500">发货时间</dt>
          <dd class="font-medium text-gray-800 mt-0.5">{{ selectedOrder.delivered_at || '-' }}</dd>
        </div>
      </dl>

      <!-- 卡密信息 -->
      <div v-if="selectedOrder.order_cards && selectedOrder.order_cards.length > 0" class="pt-4 border-t border-gray-200">
        <h4 class="text-sm font-semibold text-gray-700 mb-3">已发卡密</h4>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">卡密</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">发放时间</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="card in selectedOrder.order_cards" :key="card.id">
                <td class="px-4 py-2">
                  <span v-if="card.card_item?.card_secret">
                    {{ card.card_item.card_no }} / {{ card.card_item.card_secret }}
                  </span>
                  <span v-else>{{ card.card_item?.card_no }}</span>
                </td>
                <td class="px-4 py-2 text-gray-500">{{ card.created_at }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- 手动发货按钮 -->
      <div v-if="selectedOrder.status === 1 && selectedOrder.deliver_type === 2" class="pt-4 border-t border-gray-200 text-center">
        <button
          @click="openDeliverDialog"
          class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors"
        >
          手动发货
        </button>
      </div>
    </div>
  </UiModal>

  <!-- 手动发货对话框 -->
  <UiModal v-model="deliverDialogVisible" title="手动发货">
    <div class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">卡密</label>
        <UiTextarea
          v-model="deliverForm.cardNo"
          :rows="5"
          placeholder="请输入卡密内容，每行一条"
        />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">备注</label>
        <UiInput v-model="deliverForm.remark" placeholder="可选：发货备注" />
      </div>
    </div>
    <template #footer>
      <div class="flex justify-end gap-3">
        <button @click="deliverDialogVisible = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">取消</button>
        <button @click="submitDeliver" :disabled="delivering" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors">{{ delivering ? '发货中...' : '确认发货' }}</button>
      </div>
    </template>
  </UiModal>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { useToast } from '@/shared/composables/useToast'
import { getMerchantOrders, manualDeliver, exportMerchantCards } from '@/shared/api'

const toast = useToast()

const orders = ref([])
const loading = ref(false)
const keyword = ref('')
const cardContent = ref('')
const status = ref('')
const startDate = ref('')
const endDate = ref('')
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)

const stats = reactive({
  todayAmount: 0,
  todayCount: 0,
  pendingCount: 0,
  totalAmount: 0,
})

const detailDialogVisible = ref(false)
const selectedOrder = ref(null)
const deliverDialogVisible = ref(false)
const delivering = ref(false)
const deliverForm = reactive({ cardNo: '', remark: '' })

const statusOptions = [
  { label: '全部状态', value: '' },
  { label: '待支付', value: 0 },
  { label: '已支付待发货', value: 1 },
  { label: '已发货', value: 2 },
  { label: '已完成', value: 3 },
  { label: '已关闭', value: 4 },
  { label: '申诉中', value: 5 },
  { label: '已退款', value: 4 },
]

const columns = [
  { prop: 'order_sn', label: '订单号', width: '180px' },
  { prop: 'goods.name', label: '商品', formatter: (row) => row.goods?.name || '-' },
  { prop: 'buyer_email', label: '购买邮箱', width: '180px' },
  { prop: 'quantity', label: '数量', width: '80px' },
  { prop: 'pay_amount', label: '金额', width: '100px' },
  { prop: 'status', label: '状态', width: '120px' },
  { prop: 'deliver_type', label: '发货方式', width: '100px' },
  { prop: 'created_at', label: '下单时间', width: '180px' },
  { prop: 'actions', label: '操作', width: '150px' },
]

const statCards = computed(() => [
  { label: '今日订单金额', value: stats.todayAmount },
  { label: '今日订单数', value: stats.todayCount },
  { label: '待发货订单', value: stats.pendingCount },
  { label: '累计订单金额', value: stats.totalAmount },
])

watch([status, startDate, endDate], () => loadOrders())
watch(page, () => loadOrders())

const getStatusType = (s, row) => {
  if (s === 4 && row?.paid_at) return 'danger'
  return { 0: 'warning', 1: 'info', 2: 'success', 3: 'success', 4: 'default', 5: 'danger' }[s] || 'default'
}
const getStatusText = (s, row) => {
  if (s === 4 && row?.paid_at) return '已退款'
  return { 0: '待支付', 1: '待发货', 2: '已发货', 3: '已完成', 4: '已关闭', 5: '申诉中' }[s] || '未知'
}

const loadOrders = async () => {
  loading.value = true
  try {
    const params = { page: page.value, page_size: pageSize.value }
    if (status.value !== '') params.status = status.value
    if (keyword.value) params.keyword = keyword.value
    if (cardContent.value) params.card_content = cardContent.value
    if (startDate.value) params.start_date = startDate.value
    if (endDate.value) params.end_date = endDate.value

    const res = await getMerchantOrders(params)
    if (res.data.code === 0) {
      orders.value = res.data.data || []
      total.value = res.data.pagination?.total || 0
      calculateStats()
    }
  } catch (error) {
    console.error('Failed to load orders:', error)
    toast.error('加载订单失败')
  } finally {
    loading.value = false
  }
}

const calculateStats = () => {
  const today = new Date().toISOString().split('T')[0]
  const todayOrders = orders.value.filter((o) => o.created_at?.startsWith(today))
  stats.todayCount = todayOrders.length
  stats.todayAmount = todayOrders.reduce((sum, o) => sum + parseFloat(o.pay_amount || 0), 0).toFixed(2)
  stats.pendingCount = orders.value.filter((o) => o.status === 1).length
  stats.totalAmount = orders.value.reduce((sum, o) => sum + parseFloat(o.pay_amount || 0), 0).toFixed(2)
}

const handleSearch = () => {
  page.value = 1
  loadOrders()
}

const exportCards = async () => {
  try {
    const res = await exportMerchantCards()
    const blob = new Blob([res.data], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `cards_${Date.now()}.csv`
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    toast.error('导出失败')
  }
}

const viewDetail = (row) => {
  selectedOrder.value = row
  detailDialogVisible.value = true
}

const handleDeliver = (row) => {
  selectedOrder.value = row
  openDeliverDialog()
}

const openDeliverDialog = () => {
  deliverForm.cardNo = ''
  deliverForm.remark = ''
  deliverDialogVisible.value = true
}

const submitDeliver = async () => {
  if (!deliverForm.cardNo.trim()) { toast.warning('请输入卡密'); return }

  delivering.value = true
  try {
    const res = await manualDeliver(selectedOrder.value.id, deliverForm.cardNo, deliverForm.remark)
    if (res.data.code === 0) {
      toast.success('发货成功')
      deliverDialogVisible.value = false
      detailDialogVisible.value = false
      loadOrders()
    } else {
      toast.error(res.data.msg || '发货失败')
    }
  } catch (error) {
    console.error('Deliver failed:', error)
    toast.error(error.message || '发货失败')
  } finally {
    delivering.value = false
  }
}

onMounted(() => {
  loadOrders()
})
</script>
