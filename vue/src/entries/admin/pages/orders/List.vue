<script setup>
import { ref, onMounted } from 'vue'
import { getAdminOrders, adminReDeliver, adminRefundOrder } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const toast = useToast()
const { show: showConfirm } = useConfirm()

const orders = ref([])
const loading = ref(false)
const keyword = ref('')
const merchantId = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const detailVisible = ref(false)
const detailRow = ref({})

const refundVisible = ref(false)
const refundRemark = ref('')
const refundTargetRow = ref(null)

const statusOptions = [
  { label: '全部状态', value: '' },
  { label: '待支付', value: 0 },
  { label: '已支付待发货', value: 1 },
  { label: '已发货', value: 2 },
  { label: '已完成', value: 3 },
  { label: '已关闭', value: 4 },
  { label: '申诉中', value: 5 }
]

const columns = [
  { prop: 'order_sn', label: '订单号', width: '180' },
  { prop: 'goods_name', label: '商品' },
  { prop: 'merchant_name', label: '商家', width: '120' },
  { prop: 'buyer_contact', label: '买家联系方式', width: '180' },
  { prop: 'payment_channel', label: '支付方式', width: '100' },
  { prop: 'pay_amount', label: '金额', width: '100', formatter: (row) => `¥${row.pay_amount}` },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'created_at', label: '下单时间', width: '180' },
  { prop: 'action', label: '操作', width: '180' }
]

const getStatusType = (status) => {
  const map = { 0: 'warning', 1: 'info', 2: 'info', 3: 'success', 4: 'default', 5: 'danger' }
  return map[status] || 'default'
}

const getStatusText = (status) => {
  const map = { 0: '待支付', 1: '已支付待发货', 2: '已发货', 3: '已完成', 4: '已关闭', 5: '申诉中' }
  return map[status] || String(status)
}

const loadOrders = async () => {
  loading.value = true
  try {
    const res = await getAdminOrders({
      page: page.value,
      page_size: pageSize.value,
      keyword: keyword.value,
      merchant_id: merchantId.value,
      status: status.value
    })
    if (res.data.code === 0) {
      orders.value = res.data.data || []
      total.value = res.data.pagination?.total || 0
    } else {
      toast.error(res.data.msg || '加载失败')
    }
  } catch (e) {
    toast.error('请求失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  page.value = 1
  loadOrders()
}

const viewDetail = (row) => {
  detailRow.value = row
  detailVisible.value = true
}

const reDeliver = async (row) => {
  try {
    await showConfirm(`确认对订单 ${row.order_sn} 执行补单操作？`, '补单确认')
    const res = await adminReDeliver(row.id)
    if (res.data.code === 0) {
      toast.success('补单成功')
      loadOrders()
    } else {
      toast.error(res.data.msg || '补单失败')
    }
  } catch (e) {
    if (e?.message !== 'canceled') toast.error('操作失败')
  }
}

const openRefundDialog = (row) => {
  refundTargetRow.value = row
  refundRemark.value = ''
  refundVisible.value = true
}

const submitRefund = async () => {
  if (!refundRemark.value.trim()) { toast.error('请填写退款原因'); return }
  try {
    const res = await adminRefundOrder(refundTargetRow.value.id, refundRemark.value)
    if (res.data.code === 0) {
      toast.success('退款成功')
      refundVisible.value = false
      loadOrders()
    } else {
      toast.error(res.data.msg || '退款失败')
    }
  } catch {
    toast.error('操作失败')
  }
}

const handlePageChange = (newPage) => {
  page.value = newPage
  loadOrders()
}

const handlePageSizeChange = (newSize) => {
  pageSize.value = newSize
  page.value = 1
  loadOrders()
}

onMounted(() => {
  loadOrders()
})
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">订单管理</h2>

    <!-- Filter bar -->
    <div class="flex flex-wrap gap-3 mb-4">
      <div class="w-48">
        <UiInput v-model="keyword" placeholder="搜索订单号/商品名" @keyup.enter="handleSearch">
          <template #prefix>
            <MagnifyingGlassIcon class="w-5 h-5" />
          </template>
        </UiInput>
      </div>
      <div class="w-36">
        <UiSelect v-model="status" :options="statusOptions" placeholder="订单状态" @update:modelValue="loadOrders" />
      </div>
      <button @click="loadOrders" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700">
        查询
      </button>
    </div>

    <!-- Table -->
    <UiTable :columns="columns" :data="orders" :loading="loading">
      <template #goods_name="{ row }">
        {{ row.goods?.name || row.goods_name || '-' }}
      </template>
      <template #merchant_name="{ row }">
        {{ row.merchant?.shop_name || row.merchant_name || '-' }}
      </template>
      <template #buyer_contact="{ row }">
        <div class="text-sm">
          <div>{{ row.buyer_email }}</div>
          <div v-if="row.buyer_phone" class="text-gray-400">{{ row.buyer_phone }}</div>
        </div>
      </template>
      <template #payment_channel="{ row }">
        <span v-if="row.payment_channel" class="capitalize">{{ row.payment_channel }}</span>
        <span v-else class="text-gray-400">-</span>
      </template>
      <template #status="{ row }">
        <UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" />
      </template>
      <template #action="{ row }">
        <div class="flex items-center gap-1 flex-wrap">
          <button
            v-if="row.status === 1"
            @click="reDeliver(row)"
            class="px-2 py-1 text-xs font-medium border border-amber-500 text-amber-600 hover:bg-amber-50 rounded transition-colors"
          >补单</button>
          <button
            v-if="row.status >= 1 && row.status !== 4"
            @click="openRefundDialog(row)"
            class="px-2 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors"
          >退款</button>
          <button
            @click="viewDetail(row)"
            class="px-2 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors"
          >详情</button>
        </div>
      </template>
    </UiTable>

    <!-- Pagination -->
    <UiPagination :total="total" :page-size="pageSize" :current-page="page"
      @update:current-page="handlePageChange" @update:page-size="handlePageSizeChange" />

    <!-- Detail Modal -->
    <UiModal v-model="detailVisible" title="订单详情" width="sm:max-w-lg">
      <div class="space-y-3 text-sm">
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">订单号</span>
          <span class="text-gray-900">{{ detailRow.order_sn }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">商品</span>
          <span class="text-gray-900">{{ detailRow.goods?.name }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">商家</span>
          <span class="text-gray-900">{{ detailRow.merchant?.shop_name }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">购买邮箱</span>
          <span class="text-gray-900">{{ detailRow.buyer_email }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">买家手机</span>
          <span class="text-gray-900">{{ detailRow.buyer_phone || '-' }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">支付方式</span>
          <span class="text-gray-900 capitalize">{{ detailRow.payment_channel || '-' }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">支付金额</span>
          <span class="text-gray-900">¥{{ detailRow.pay_amount }}</span>
        </div>
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">状态</span>
          <UiBadge :type="getStatusType(detailRow.status)" :text="getStatusText(detailRow.status)" />
        </div>
        <div class="flex justify-between">
          <span class="text-gray-500">下单时间</span>
          <span class="text-gray-900">{{ detailRow.created_at }}</span>
        </div>
      </div>
      <template #footer>
        <button @click="detailVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50">
          关闭
        </button>
      </template>
    </UiModal>

    <!-- 退款弹窗 -->
    <UiModal v-model="refundVisible" title="订单退款" width="sm:max-w-sm">
      <div class="space-y-3">
        <p class="text-sm text-gray-600">退款后订单将关闭，商户余额中已结算部分将被扣除。</p>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">退款原因 <span class="text-red-500">*</span></label>
          <textarea
            v-model="refundRemark"
            rows="3"
            placeholder="请填写退款原因..."
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50" @click="refundVisible = false">取消</button>
          <button class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700" @click="submitRefund">确认退款</button>
        </div>
      </template>
    </UiModal>
  </div>
</template>
