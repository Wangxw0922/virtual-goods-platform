<template>
  <div>
    <div class="bg-white rounded-xl shadow-sm">
      <div class="p-6 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-gray-800">限时折扣</h2>
        <button @click="handleCreate"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-1">
          <span class="text-lg leading-none">+</span> 新建活动
        </button>
      </div>

      <div class="p-6">
        <UiTable :columns="columns" :data="tableData" :loading="loading">
          <template #goods_name="{ row }">
            <span class="text-sm text-gray-800">{{ row.goods?.name || '-' }}</span>
          </template>
          <template #price="{ row }">
            <span class="text-gray-400 line-through text-xs mr-1">¥{{ row.original_price }}</span>
            <span class="text-red-600 font-medium">¥{{ row.flash_price }}</span>
          </template>
          <template #stock="{ row }">
            {{ row.total_stock === 0 ? '不限' : `${row.sold_count}/${row.total_stock}` }}
          </template>
          <template #status="{ row }">
            <UiBadge :type="getStatusTag(row)" :text="getStatusText(row)" />
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-2">
              <button v-if="isActive(row)" @click="handleStop(row)"
                class="text-amber-600 hover:text-amber-800 text-sm">停止</button>
              <button @click="handleDelete(row)" class="text-red-600 hover:text-red-800 text-sm">删除</button>
            </div>
          </template>
        </UiTable>

        <div class="mt-6 flex justify-center">
          <UiPagination v-model:currentPage="pagination.page" :total="pagination.total"
            :page-size="pagination.page_size" />
        </div>
      </div>
    </div>

    <!-- 新建活动弹窗 -->
    <UiModal v-model="createVisible" title="新建限时折扣">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">选择商品 <span class="text-red-500">*</span></label>
          <UiSelect v-model="form.goods_id" :options="goodsOptions" placeholder="请选择商品" class="w-full" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            折扣价格（元）<span class="text-red-500">*</span>
          </label>
          <UiInputNumber v-model="form.flash_price" :min="0.01" :precision="2" :step="1" class="w-40" />
          <p class="mt-1 text-xs text-gray-400">活动期间商品将以此价格出售</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            限购数量
            <span class="text-gray-400 text-xs ml-1">（0 = 不限量）</span>
          </label>
          <UiInputNumber v-model="form.total_stock" :min="0" :step="10" class="w-40" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">活动时间 <span class="text-red-500">*</span></label>
          <div class="flex items-center gap-2">
            <input type="datetime-local" v-model="form.start_at"
              class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500" />
            <span class="text-gray-400">至</span>
            <input type="datetime-local" v-model="form.end_at"
              class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="createVisible = false"
            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">取消</button>
          <button @click="handleSubmit" :disabled="submitting"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors">
            {{ submitting ? '创建中...' : '创建' }}
          </button>
        </div>
      </template>
    </UiModal>
  </div>
</template>

<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiInputNumber from '@/shared/components/ui/UiInputNumber.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import { getFlashSales, createFlashSale, stopFlashSale, deleteFlashSale, getGoodsList } from '@/shared/api/index'

const toast = useToast()
const confirm = useConfirm()

const loading = ref(false)
const submitting = ref(false)
const tableData = ref([])
const createVisible = ref(false)
const goodsOptions = ref([])

const pagination = reactive({ page: 1, page_size: 10, total: 0 })

const form = reactive({
  goods_id: null,
  flash_price: 0,
  total_stock: 0,
  start_at: '',
  end_at: '',
})

const columns = [
  { prop: 'id', label: 'ID', width: '60px' },
  { prop: 'goods_name', label: '商品', width: '180px' },
  { prop: 'price', label: '原价/折扣价', width: '150px' },
  { prop: 'stock', label: '库存/已售', width: '110px' },
  { prop: 'start_at', label: '开始时间', width: '155px' },
  { prop: 'end_at', label: '结束时间', width: '155px' },
  { prop: 'status', label: '状态', width: '90px' },
  { prop: 'actions', label: '操作', width: '100px' },
]

const now = () => new Date()

const isActive = (row) => {
  if (row.status === 0) return false
  const start = new Date(row.start_at)
  const end = new Date(row.end_at)
  const n = now()
  return n >= start && n <= end
}

const getStatusText = (row) => {
  if (row.status === 0) return '已停止'
  const n = now()
  if (new Date(row.start_at) > n) return '未开始'
  if (new Date(row.end_at) < n) return '已结束'
  return '进行中'
}

const getStatusTag = (row) => {
  const t = getStatusText(row)
  return { '进行中': 'success', '未开始': 'info', '已结束': 'default', '已停止': 'default' }[t] || 'default'
}

watch(() => pagination.page, () => loadList())

const loadList = async () => {
  loading.value = true
  try {
    const res = await getFlashSales({ page: pagination.page, page_size: pagination.page_size })
    if (res.data.code === 0) {
      tableData.value = res.data.data
      pagination.total = res.data.pagination?.total || 0
    } else {
      toast.error(res.data.msg || '加载失败')
    }
  } catch {
    toast.error('加载失败')
  } finally {
    loading.value = false
  }
}

const loadGoods = async () => {
  try {
    const res = await getGoodsList({ page: 1, page_size: 200 })
    if (res.data.code === 0) {
      goodsOptions.value = (res.data.data || []).map(g => ({ label: g.name, value: g.id }))
    }
  } catch {}
}

const handleCreate = () => {
  form.goods_id = null
  form.flash_price = 0
  form.total_stock = 0
  form.start_at = ''
  form.end_at = ''
  createVisible.value = true
}

const handleSubmit = async () => {
  if (!form.goods_id) return toast.error('请选择商品')
  if (!form.flash_price || form.flash_price <= 0) return toast.error('请填写折扣价格')
  if (!form.start_at || !form.end_at) return toast.error('请选择活动时间')

  submitting.value = true
  try {
    const res = await createFlashSale({
      goods_id: form.goods_id,
      flash_price: form.flash_price,
      total_stock: form.total_stock,
      start_at: form.start_at,
      end_at: form.end_at,
    })
    if (res.data.code === 0) {
      toast.success('创建成功')
      createVisible.value = false
      loadList()
    } else {
      toast.error(res.data.msg || '创建失败')
    }
  } catch {
    toast.error('创建失败')
  } finally {
    submitting.value = false
  }
}

const handleStop = async (row) => {
  try {
    await confirm.show('确定停止该限时折扣活动吗？', '提示')
  } catch {
    return
  }
  try {
    const res = await stopFlashSale(row.id)
    if (res.data.code === 0) {
      toast.success('已停止')
      loadList()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  }
}

const handleDelete = async (row) => {
  try {
    await confirm.show('确定删除该活动记录吗？', '警告')
  } catch {
    return
  }
  try {
    const res = await deleteFlashSale(row.id)
    if (res.data.code === 0) {
      toast.success('删除成功')
      loadList()
    } else {
      toast.error(res.data.msg || '删除失败')
    }
  } catch {
    toast.error('删除失败')
  }
}

onMounted(() => {
  loadList()
  loadGoods()
})
</script>
