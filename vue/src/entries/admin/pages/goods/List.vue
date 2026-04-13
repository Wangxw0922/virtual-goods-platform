<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { getGoodsListAdmin, getGoodsDetailAdmin, approveGoods, rejectGoods, offlineGoods } from '@/shared/api'
import { useToast } from '@/shared/composables/useToast'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const route = useRoute()
const toast = useToast()

const goodsList = ref([])
const loading = ref(false)
const keyword = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待审核', value: 0 },
  { label: '已上架', value: 1 },
  { label: '已下架', value: 2 },
  { label: '已拒绝', value: 3 }
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'name', label: '商品名称' },
  { prop: 'merchant_name', label: '商家', width: '150' },
  { prop: 'price', label: '价格', width: '100', formatter: (row) => `¥${row.price}` },
  { prop: 'sales_count', label: '销量', width: '100' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'action', label: '操作', width: '160' }
]

const getStatusType = (s) => ({ 0: 'warning', 1: 'success', 2: 'info', 3: 'danger' }[s] || 'default')
const getStatusText = (s) => ({ 0: '待审核', 1: '已上架', 2: '已下架', 3: '已拒绝' }[s] || '')

const loadGoods = async () => {
  loading.value = true
  try {
    const res = await getGoodsListAdmin({
      page: page.value,
      page_size: pageSize.value,
      keyword: keyword.value,
      status: status.value !== '' ? status.value : undefined
    })
    goodsList.value = res.data.data || []
    total.value = res.data.pagination?.total || 0
  } catch (error) {
    console.error('Failed to load goods:', error)
    toast.error('加载失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  page.value = 1
  loadGoods()
}

const handlePageChange = (newPage) => {
  page.value = newPage
  loadGoods()
}

const handlePageSizeChange = (newSize) => {
  pageSize.value = newSize
  page.value = 1
  loadGoods()
}

// ---- 审核弹窗 ----
const reviewDialog = ref({
  visible: false,
  goods: null,
  loading: false,
  rejectMode: false,
  rejectReason: '',
  submitting: false,
})

const openReviewDialog = async (row) => {
  reviewDialog.value = {
    visible: true,
    goods: null,
    loading: true,
    rejectMode: false,
    rejectReason: '',
    submitting: false,
  }
  try {
    const res = await getGoodsDetailAdmin(row.id)
    if (res.data.code === 0) {
      reviewDialog.value.goods = res.data.data
    } else {
      toast.error(res.data.msg || '加载失败')
      reviewDialog.value.visible = false
    }
  } catch {
    toast.error('加载失败')
    reviewDialog.value.visible = false
  } finally {
    reviewDialog.value.loading = false
  }
}

const handleApprove = async () => {
  reviewDialog.value.submitting = true
  try {
    const res = await approveGoods(reviewDialog.value.goods.id)
    if (res.data.code === 0) {
      toast.success('审核通过')
      reviewDialog.value.visible = false
      loadGoods()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    reviewDialog.value.submitting = false
  }
}

const handleReject = async () => {
  if (!reviewDialog.value.rejectReason.trim()) {
    toast.error('请填写拒绝原因')
    return
  }
  reviewDialog.value.submitting = true
  try {
    const res = await rejectGoods(reviewDialog.value.goods.id, reviewDialog.value.rejectReason.trim())
    if (res.data.code === 0) {
      toast.success('已拒绝')
      reviewDialog.value.visible = false
      loadGoods()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    reviewDialog.value.submitting = false
  }
}

// ---- 下架弹窗 ----
const offlineDialogVisible = ref(false)
const offlineReason = ref('')
const offlineTargetRow = ref(null)
const offlineLoading = ref(false)

const openOfflineDialog = (row) => {
  offlineTargetRow.value = row
  offlineReason.value = ''
  offlineDialogVisible.value = true
}

const confirmOffline = async () => {
  if (!offlineReason.value.trim()) {
    toast.error('请填写下架原因')
    return
  }
  offlineLoading.value = true
  try {
    const res = await offlineGoods(offlineTargetRow.value.id, offlineReason.value.trim())
    if (res.data.code === 0) {
      toast.success('已下架')
      offlineDialogVisible.value = false
      loadGoods()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    offlineLoading.value = false
  }
}

onMounted(() => {
  if (route.query.status !== undefined) status.value = route.query.status
  loadGoods()
})
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">商品管理</h2>

    <!-- 筛选栏 -->
    <div class="flex flex-wrap gap-3 mb-4">
      <div class="w-48">
        <UiInput
          v-model="keyword"
          placeholder="搜索商品名称"
          @keyup.enter="handleSearch"
        >
          <template #prefix>
            <MagnifyingGlassIcon class="w-5 h-5" />
          </template>
        </UiInput>
      </div>
      <div class="w-36">
        <UiSelect
          v-model="status"
          :options="statusOptions"
          placeholder="审核状态"
          @update:modelValue="loadGoods"
        />
      </div>
      <button
        @click="handleSearch"
        class="h-[38px] px-4 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
      >
        查询
      </button>
    </div>

    <!-- 列表 -->
    <UiTable :columns="columns" :data="goodsList" :loading="loading">
      <template #merchant_name="{ row }">
        {{ row.merchant?.shop_name || row.merchant_name || '-' }}
      </template>
      <template #status="{ row }">
        <UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" />
      </template>
      <template #action="{ row }">
        <div class="flex gap-2">
          <button
            v-if="row.status === 0"
            @click="openReviewDialog(row)"
            class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors"
          >
            审核
          </button>
          <button
            v-if="row.status === 1"
            @click="openOfflineDialog(row)"
            class="px-3 py-1 text-xs font-medium border border-orange-500 text-orange-600 hover:bg-orange-50 rounded transition-colors"
          >
            下架
          </button>
          <span v-if="row.status === 2" class="px-3 py-1 text-xs text-gray-400">已下架</span>
        </div>
      </template>
    </UiTable>

    <!-- 分页 -->
    <UiPagination
      :total="total"
      :page-size="pageSize"
      :current-page="page"
      @update:current-page="handlePageChange"
      @update:page-size="handlePageSizeChange"
    />

    <!-- 审核弹窗 -->
    <div
      v-if="reviewDialog.visible"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
      @click.self="reviewDialog.visible = false"
    >
      <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 shrink-0">
          <h3 class="text-base font-semibold text-gray-800">商品审核</h3>
          <button @click="reviewDialog.visible = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>

        <div class="overflow-y-auto px-6 py-5 space-y-5 flex-1">
          <!-- 加载中 -->
          <div v-if="reviewDialog.loading" class="flex items-center justify-center py-12 text-gray-400 text-sm">
            加载中...
          </div>

          <template v-else-if="reviewDialog.goods">
            <!-- 商品基本信息 -->
            <div>
              <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">商品信息</h4>
              <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span class="text-gray-500">商品名称：</span><span class="text-gray-800 font-medium">{{ reviewDialog.goods.name }}</span></div>
                <div><span class="text-gray-500">价格：</span><span class="text-gray-800">¥{{ reviewDialog.goods.price }}</span></div>
                <div><span class="text-gray-500">库存：</span><span class="text-gray-800">{{ reviewDialog.goods.stock }}</span></div>
                <div><span class="text-gray-500">销量：</span><span class="text-gray-800">{{ reviewDialog.goods.sales_count }}</span></div>
                <div v-if="reviewDialog.goods.category"><span class="text-gray-500">分类：</span><span class="text-gray-800">{{ reviewDialog.goods.category?.name || '-' }}</span></div>
              </div>
              <div v-if="reviewDialog.goods.description" class="mt-2 text-sm text-gray-600">
                <span class="text-gray-500">描述：</span>{{ reviewDialog.goods.description }}
              </div>
            </div>

            <!-- 商户信息 -->
            <div v-if="reviewDialog.goods.merchant">
              <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">商户信息</h4>
              <div class="grid grid-cols-2 gap-3 text-sm">
                <div><span class="text-gray-500">店铺名称：</span><span class="text-gray-800">{{ reviewDialog.goods.merchant.shop_name }}</span></div>
                <div><span class="text-gray-500">联系人：</span><span class="text-gray-800">{{ reviewDialog.goods.merchant.contact_name || '-' }}</span></div>
                <div><span class="text-gray-500">联系电话：</span><span class="text-gray-800">{{ reviewDialog.goods.merchant.contact_phone || '-' }}</span></div>
              </div>
            </div>

            <!-- 下架原因 -->
            <div v-if="reviewDialog.goods.offline_reason">
              <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">历史下架原因</h4>
              <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 text-sm text-amber-800">
                {{ reviewDialog.goods.offline_reason }}
              </div>
            </div>

            <!-- 商户改动说明 -->
            <div v-if="reviewDialog.goods.relist_note">
              <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">商户改动说明</h4>
              <div class="bg-blue-50 border border-blue-200 rounded-lg px-4 py-3 text-sm text-blue-800">
                {{ reviewDialog.goods.relist_note }}
              </div>
            </div>

            <!-- 拒绝原因输入 -->
            <div v-if="reviewDialog.rejectMode">
              <label class="block text-sm font-medium text-gray-700 mb-1">拒绝原因 <span class="text-red-500">*</span></label>
              <textarea
                v-model="reviewDialog.rejectReason"
                rows="3"
                placeholder="请填写拒绝原因，将通知给商户"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-red-400"
              />
            </div>
          </template>
        </div>

        <!-- 操作按钮 -->
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 shrink-0">
          <button
            @click="reviewDialog.visible = false"
            class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
          >取消</button>
          <template v-if="!reviewDialog.rejectMode">
            <button
              @click="reviewDialog.rejectMode = true"
              :disabled="reviewDialog.submitting || reviewDialog.loading"
              class="px-4 py-2 text-sm text-white bg-red-500 hover:bg-red-600 rounded-lg disabled:opacity-50"
            >拒绝</button>
            <button
              @click="handleApprove"
              :disabled="reviewDialog.submitting || reviewDialog.loading"
              class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-lg disabled:opacity-50"
            >{{ reviewDialog.submitting ? '处理中...' : '审核通过' }}</button>
          </template>
          <template v-else>
            <button
              @click="reviewDialog.rejectMode = false"
              class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
            >返回</button>
            <button
              @click="handleReject"
              :disabled="reviewDialog.submitting"
              class="px-4 py-2 text-sm text-white bg-red-500 hover:bg-red-600 rounded-lg disabled:opacity-50"
            >{{ reviewDialog.submitting ? '处理中...' : '确认拒绝' }}</button>
          </template>
        </div>
      </div>
    </div>

    <!-- 下架原因弹窗 -->
    <div v-if="offlineDialogVisible" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="offlineDialogVisible = false">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">下架商品</h3>
        <p class="text-sm text-gray-600 mb-3">商品：<span class="font-medium text-gray-800">{{ offlineTargetRow?.name }}</span></p>
        <label class="block text-sm font-medium text-gray-700 mb-1">下架原因 <span class="text-red-500">*</span></label>
        <textarea
          v-model="offlineReason"
          rows="4"
          placeholder="请填写下架原因，将通知给商户"
          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
        />
        <div class="flex justify-end gap-3 mt-4">
          <button @click="offlineDialogVisible = false" class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50">取消</button>
          <button @click="confirmOffline" :disabled="offlineLoading" class="px-4 py-2 text-sm text-white bg-orange-500 hover:bg-orange-600 rounded-lg disabled:opacity-50">
            {{ offlineLoading ? '处理中...' : '确认下架' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
