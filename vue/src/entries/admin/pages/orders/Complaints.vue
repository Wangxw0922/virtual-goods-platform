<script setup>
import { ref, onMounted, reactive } from 'vue'
import { useRoute } from 'vue-router'
import { getAdminAfterSales, getAdminAfterSaleDetail, arbitrateAfterSale } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { EyeIcon, ScaleIcon } from '@heroicons/vue/24/outline'

const route = useRoute()
const toast = useToast()

const list = ref([])
const loading = ref(false)
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const detailVisible = ref(false)
const detailData = ref(null)

const arbitrateVisible = ref(false)
const arbitrateLoading = ref(false)
const currentArbitrateId = ref(null)
const arbitrateForm = reactive({ supportBuyer: true, remark: '' })

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待处理', value: 0 },
  { label: '商家处理中', value: 1 },
  { label: '平台仲裁中', value: 2 },
  { label: '已完成', value: 3 },
  { label: '已拒绝', value: 4 }
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'order_sn', label: '订单号', width: '180' },
  { prop: 'merchant_name', label: '商家', width: '140' },
  { prop: 'type', label: '类型', width: '90' },
  { prop: 'reason', label: '原因', showOverflowTooltip: true },
  { prop: 'status', label: '状态', width: '110' },
  { prop: 'created_at', label: '申请时间', width: '180' },
  { prop: 'action', label: '操作', width: '150' }
]

const getTypeText = (type) => {
  const map = { 1: '退款', 2: '换货', 3: '投诉' }
  return map[type] || String(type)
}

const getStatusType = (status) => {
  const map = { 0: 'warning', 1: 'info', 2: 'danger', 3: 'success', 4: 'default' }
  return map[status] || 'default'
}

const getStatusText = (status) => {
  const map = { 0: '待处理', 1: '商家处理中', 2: '平台仲裁中', 3: '已完成', 4: '已拒绝' }
  return map[status] || String(status)
}

const loadAfterSales = async () => {
  loading.value = true
  try {
    const res = await getAdminAfterSales({ page: page.value, page_size: pageSize.value, status: status.value })
    if (res.data.code === 0) {
      list.value = res.data.data
      total.value = res.data.pagination.total
    } else {
      toast.error(res.data.msg || '加载失败')
    }
  } catch (e) {
    toast.error('请求失败')
  } finally {
    loading.value = false
  }
}

const openDetail = async (row) => {
  detailData.value = null
  detailVisible.value = true
  try {
    const res = await getAdminAfterSaleDetail(row.id)
    if (res.data.code === 0) {
      detailData.value = res.data.data
    } else {
      toast.error(res.data.msg || '获取详情失败')
      detailVisible.value = false
    }
  } catch (e) {
    toast.error('请求失败')
    detailVisible.value = false
  }
}

const openArbitrate = (row) => {
  currentArbitrateId.value = row.id
  arbitrateForm.supportBuyer = true
  arbitrateForm.remark = ''
  arbitrateVisible.value = true
}

const submitArbitrate = async () => {
  arbitrateLoading.value = true
  try {
    const res = await arbitrateAfterSale(currentArbitrateId.value, arbitrateForm.supportBuyer, arbitrateForm.remark)
    if (res.data.code === 0) {
      toast.success('仲裁成功')
      arbitrateVisible.value = false
      loadAfterSales()
    } else {
      toast.error(res.data.msg || '仲裁失败')
    }
  } catch (e) {
    toast.error('请求失败')
  } finally {
    arbitrateLoading.value = false
  }
}

const handlePageChange = (newPage) => {
  page.value = newPage
  loadAfterSales()
}

onMounted(() => {
  if (route.query.status !== undefined) status.value = route.query.status
  loadAfterSales()
})
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">投诉管理</h2>

    <div class="flex flex-wrap gap-3 mb-4">
      <UiSelect v-model="status" :options="statusOptions" placeholder="状态" @update:modelValue="loadAfterSales" />
      <button @click="loadAfterSales" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700">查询</button>
    </div>

    <UiTable :columns="columns" :data="list" :loading="loading">
      <template #merchant_name="{ row }">
        {{ row.merchant?.shop_name || row.merchant_name || '-' }}
      </template>
      <template #type="{ row }">
        <span>{{ getTypeText(row.type) }}</span>
      </template>
      <template #status="{ row }">
        <UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" />
      </template>
      <template #action="{ row }">
        <div class="flex gap-2">
          <button @click="openDetail(row)" class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors">详情</button>
          <button v-if="row.status === 2" @click="openArbitrate(row)" class="px-3 py-1 text-xs font-medium border border-amber-500 text-amber-600 hover:bg-amber-50 rounded transition-colors">仲裁</button>
        </div>
      </template>
    </UiTable>

    <UiPagination :total="total" :page-size="pageSize" :current-page="page" @update:current-page="handlePageChange" />

    <!-- Detail Modal -->
    <UiModal v-model="detailVisible" title="投诉详情" width="sm:max-w-lg">
      <div v-if="detailData" class="space-y-3 text-sm">
        <div class="flex justify-between border-b pb-2">
          <span class="text-gray-500">投诉原因</span>
          <span class="text-gray-900">{{ detailData.reason }}</span>
        </div>
        <div class="flex justify-between">
          <span class="text-gray-500">商家回复</span>
          <span class="text-gray-900">{{ detailData.merchant_reply || '暂无回复' }}</span>
        </div>
      </div>
      <div v-else class="py-8 text-center text-gray-500">加载中...</div>
      <template #footer>
        <button @click="detailVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50">关闭</button>
      </template>
    </UiModal>

    <!-- Arbitrate Modal -->
    <UiModal v-model="arbitrateVisible" title="平台仲裁" width="sm:max-w-md">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">仲裁结果</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2">
              <input type="radio" v-model="arbitrateForm.supportBuyer" :value="true" class="text-blue-600" />
              <span>支持买家</span>
            </label>
            <label class="flex items-center gap-2">
              <input type="radio" v-model="arbitrateForm.supportBuyer" :value="false" class="text-blue-600" />
              <span>支持商家</span>
            </label>
          </div>
        </div>
        <UiTextarea v-model="arbitrateForm.remark" label="备注" placeholder="请输入仲裁备注" :rows="3" />
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="arbitrateVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50">取消</button>
          <button @click="submitArbitrate" :disabled="arbitrateLoading" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50">
            {{ arbitrateLoading ? '提交中...' : '提交仲裁' }}
          </button>
        </div>
      </template>
    </UiModal>
  </div>
</template>
