<template>
  <div class="bg-white rounded-xl shadow-sm">
    <div class="p-6 border-b border-gray-100">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">商品管理</h2>

      <!-- 筛选栏 -->
      <div class="flex flex-wrap gap-3">
        <UiInput
          v-model="keyword"
          placeholder="搜索商品名称"
          class="w-48"
          @input="handleSearch"
        />
        <UiSelect
          v-model="categoryId"
          :options="[{ label: '全部分类', value: '' }]"
          placeholder="全部分类"
          class="w-36"
        />
        <UiSelect
          v-model="status"
          :options="statusOptions"
          placeholder="状态"
          class="w-28"
        />
        <button
          @click="loadGoods"
          class="px-4 h-[38px] py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors"
        >
          查询
        </button>
        <button
          @click="$router.push('/goods/create')"
          class="px-4 h-[38px] py-2 bg-green-600 hover:bg-green-700 text-white text-sm rounded-lg transition-colors"
        >
          发布商品
        </button>
      </div>
    </div>

    <div class="p-6">
      <UiTable :columns="columns" :data="goodsList" :loading="loading">
        <template #price="{ row }">¥{{ row.price }}</template>
        <template #status="{ row }">
          <UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" />
        </template>
        <template #actions="{ row }">
          <div class="flex items-center gap-2">
            <button
              @click="$router.push(`/goods/edit/${row.id}`)"
              class="text-blue-600 hover:text-blue-800 text-sm"
            >编辑</button>
            <button
              @click="copyGoodsLink(row)"
              class="text-gray-500 hover:text-gray-700 text-sm"
            >复制链接</button>
            <button
              v-if="row.status === 4"
              @click="updateStatus(row, 0)"
              class="text-blue-600 hover:text-blue-800 text-sm"
            >提交审核</button>
            <button
              v-if="row.status === 2"
              @click="openRelistDialog(row)"
              class="text-green-600 hover:text-green-800 text-sm"
            >申请上架</button>
            <button
              v-if="row.status === 1"
              @click="updateStatus(row, 2)"
              class="text-amber-600 hover:text-amber-800 text-sm"
            >下架</button>
            <button
              @click="handleDelete(row)"
              class="text-red-600 hover:text-red-800 text-sm"
            >删除</button>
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

    <!-- 申请重新上架弹窗 -->
    <div
      v-if="relistDialog.visible"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
      @click.self="relistDialog.visible = false"
    >
      <div class="bg-white rounded-xl shadow-xl w-full max-w-lg mx-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
          <h3 class="text-base font-semibold text-gray-800">申请重新上架</h3>
          <button @click="relistDialog.visible = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>
        <div class="px-6 py-5 space-y-4">
          <div>
            <p class="text-sm font-medium text-gray-600 mb-1">商品名称</p>
            <p class="text-sm text-gray-800">{{ relistDialog.goods?.name }}</p>
          </div>

          <!-- 下架原因 -->
          <div v-if="relistDialog.goods?.offline_reason">
            <p class="text-sm font-medium text-gray-600 mb-1">管理员下架原因</p>
            <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 text-sm text-amber-800">
              {{ relistDialog.goods.offline_reason }}
            </div>
          </div>

          <!-- 改动说明 -->
          <div>
            <label class="text-sm font-medium text-gray-700 mb-1 block">
              针对下架原因的改动说明 <span class="text-red-500">*</span>
            </label>
            <textarea
              v-model="relistDialog.relistNote"
              rows="4"
              placeholder="请说明您针对下架原因做了哪些改动..."
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100">
          <button
            @click="relistDialog.visible = false"
            class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50"
          >取消</button>
          <button
            @click="submitRelist"
            :disabled="relistDialog.loading"
            class="px-4 py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-lg disabled:opacity-50"
          >提交申请</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import { getGoodsManageList, updateGoodsStatus, deleteGoods } from '@/shared/api'

const toast = useToast()
const confirm = useConfirm()

const goodsList = ref([])
const loading = ref(false)
const keyword = ref('')
const categoryId = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const relistDialog = ref({
  visible: false,
  goods: null,
  relistNote: '',
  loading: false,
})

const statusOptions = [
  { label: '全部', value: '' },
  { label: '仓库中', value: 4 },
  { label: '待审核', value: 0 },
  { label: '已上架', value: 1 },
  { label: '已下架', value: 2 },
  { label: '已拒绝', value: 3 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80px' },
  { prop: 'name', label: '商品名称' },
  { prop: 'category_name', label: '分类', width: '120px' },
  { prop: 'price', label: '价格', width: '100px' },
  { prop: 'stock', label: '库存', width: '80px' },
  { prop: 'sales_count', label: '销量', width: '80px' },
  { prop: 'status', label: '状态', width: '100px' },
  { prop: 'actions', label: '操作', width: '260px' },
]

watch([categoryId, status], () => { page.value = 1; loadGoods() })
watch(page, () => loadGoods())

const getStatusType = (s) => ({ 0: 'warning', 1: 'success', 2: 'default', 3: 'danger', 4: 'info' }[s] || 'default')
const getStatusText = (s) => ({ 0: '待审核', 1: '已上架', 2: '已下架', 3: '已拒绝', 4: '仓库中' }[s] || '')

const loadGoods = async () => {
  loading.value = true
  try {
    const res = await getGoodsManageList({
      page: page.value,
      page_size: pageSize.value,
      keyword: keyword.value,
      category_id: categoryId.value || undefined,
      status: status.value !== '' ? status.value : undefined,
    })
    if (res.data.code === 0) {
      goodsList.value = res.data.data || []
      total.value = res.data.pagination?.total || 0
    }
  } catch (error) {
    console.error('Failed to load goods:', error)
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  page.value = 1
  loadGoods()
}

const updateStatus = async (row, newStatus) => {
  try {
    const res = await updateGoodsStatus(row.id, newStatus)
    if (res.data.code === 0) {
      const msgMap = { 0: '已提交审核', 1: '已上架', 2: '已下架' }
      toast.success(msgMap[newStatus] ?? '操作成功')
      loadGoods()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch (error) {
    console.error('Update failed:', error)
    toast.error('操作失败')
  }
}

const openRelistDialog = (row) => {
  relistDialog.value = {
    visible: true,
    goods: row,
    relistNote: '',
    loading: false,
  }
}

const submitRelist = async () => {
  const note = relistDialog.value.relistNote.trim()
  if (!note) {
    toast.error('请填写针对下架原因的改动说明')
    return
  }
  relistDialog.value.loading = true
  try {
    const res = await updateGoodsStatus(relistDialog.value.goods.id, 0, { relist_note: note })
    if (res.data.code === 0) {
      toast.success('已提交申请，等待管理员审核')
      relistDialog.value.visible = false
      loadGoods()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    relistDialog.value.loading = false
  }
}

const copyGoodsLink = async (row) => {
  const url = `${window.location.origin}/goods/${row.id}`
  try {
    await navigator.clipboard.writeText(url)
    toast.success('链接已复制')
  } catch {
    toast.error('复制失败，请手动复制：' + url)
  }
}

const handleDelete = async (row) => {
  try {
    await confirm.show('确定要删除该商品吗？', '提示')
  } catch {
    return
  }
  try {
    const res = await deleteGoods(row.id)
    if (res.data.code === 0) {
      toast.success('已删除')
      loadGoods()
    } else {
      toast.error(res.data.msg || '删除失败')
    }
  } catch (error) {
    console.error('Delete failed:', error)
    toast.error('删除失败')
  }
}

onMounted(() => {
  loadGoods()
})
</script>
