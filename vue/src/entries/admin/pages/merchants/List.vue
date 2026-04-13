<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { getMerchants, auditMerchant, loginAsMerchant, updateMerchantRemark } from '@/shared/api'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const route = useRoute()
const toast = useToast()
const { show: showConfirm } = useConfirm()

const merchants = ref([])
const loading = ref(false)
const keyword = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const remarkVisible = ref(false)
const remarkContent = ref('')
const remarkTargetRow = ref(null)

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待审核', value: 0 },
  { label: '正常', value: 1 },
  { label: '禁用', value: 2 }
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'shop_name', label: '店铺名称' },
  { prop: 'shop_slug', label: '店铺标识', width: '120' },
  { prop: 'username', label: '账号', width: '150' },
  { prop: 'contact_qq', label: 'QQ', width: '120' },
  { prop: 'balance', label: '余额', width: '100', formatter: (row) => `¥${row.balance}` },
  { prop: 'admin_remark', label: '备注', width: '120' },
  { prop: 'status', label: '状态', width: '90' },
  { prop: 'created_at', label: '入驻时间', width: '180' },
  { prop: 'action', label: '操作', width: '220' }
]

const getStatusType = (status) => ({ 0: 'warning', 1: 'success', 2: 'danger', 3: 'danger' }[status] || 'default')
const getStatusText = (status) => ({ 0: '待审核', 1: '正常', 2: '禁用', 3: '已拒绝' }[status] || '')

const loadMerchants = async () => {
  loading.value = true
  try {
    const res = await getMerchants({
      page: page.value,
      page_size: pageSize.value,
      keyword: keyword.value,
      status: status.value !== '' ? status.value : undefined
    })
    merchants.value = res.data.data || []
    total.value = res.data.pagination?.total || 0
  } catch (error) {
    toast.error('加载失败')
  } finally {
    loading.value = false
  }
}

const handleSearch = () => { page.value = 1; loadMerchants() }

const audit = async (row, auditStatus) => {
  try {
    await auditMerchant(row.id, auditStatus)
    toast.success(auditStatus === 1 ? '审核通过' : '已拒绝')
    loadMerchants()
  } catch (error) {
    toast.error('操作失败')
  }
}

const toggleDisable = async (row) => {
  const isDisable = row.status === 1
  const label = isDisable ? '禁用' : '启用'
  try {
    await showConfirm(`确认${label}商户「${row.shop_name}」？`, '操作确认')
    const newStatus = isDisable ? 2 : 1
    await auditMerchant(row.id, newStatus)
    toast.success(`已${label}`)
    loadMerchants()
  } catch (e) {
    if (e?.message !== 'canceled') toast.error('操作失败')
  }
}

const doLoginAs = async (row) => {
  try {
    await showConfirm(`以商户「${row.shop_name}」身份登录？将在新标签页打开商户后台。`, '身份切换')
    const res = await loginAsMerchant(row.id)
    if (res.data.code === 0) {
      const token = res.data.data.token
      const url = `/merchant#/?token=${encodeURIComponent(token)}`
      window.open(url, '_blank')
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch (e) {
    if (e?.message !== 'canceled') toast.error('操作失败')
  }
}

const openRemarkDialog = (row) => {
  remarkTargetRow.value = row
  remarkContent.value = row.admin_remark || ''
  remarkVisible.value = true
}

const submitRemark = async () => {
  try {
    const res = await updateMerchantRemark(remarkTargetRow.value.id, remarkContent.value)
    if (res.data.code === 0) {
      toast.success('备注已保存')
      remarkVisible.value = false
      loadMerchants()
    } else {
      toast.error(res.data.msg || '保存失败')
    }
  } catch {
    toast.error('操作失败')
  }
}

const handlePageChange = (newPage) => { page.value = newPage; loadMerchants() }
const handlePageSizeChange = (newSize) => { pageSize.value = newSize; page.value = 1; loadMerchants() }

onMounted(() => {
  if (route.query.status !== undefined) status.value = route.query.status
  loadMerchants()
})
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">商户管理</h2>
    <div class="flex flex-wrap gap-3 mb-4">
      <div class="w-48"><UiInput v-model="keyword" placeholder="搜索店铺名称/slug" @keyup.enter="handleSearch">
        <template #prefix><MagnifyingGlassIcon class="w-5 h-5" /></template>
      </UiInput></div>
      <UiSelect v-model="status" :options="statusOptions" placeholder="审核状态" @update:modelValue="loadMerchants" />
      <button @click="loadMerchants" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700">查询</button>
    </div>

    <UiTable :columns="columns" :data="merchants" :loading="loading">
      <template #username="{ row }">
        {{ row.user?.username || row.username || '-' }}
      </template>
      <template #admin_remark="{ row }">
        <span class="text-gray-500 text-xs truncate max-w-[100px] block" :title="row.admin_remark">
          {{ row.admin_remark || '-' }}
        </span>
      </template>
      <template #status="{ row }"><UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" /></template>
      <template #action="{ row }">
        <div class="flex gap-1 flex-wrap">
          <button v-if="row.status === 0" @click="audit(row, 1)" class="px-2 py-1 text-xs font-medium border border-green-500 text-green-600 hover:bg-green-50 rounded transition-colors">通过</button>
          <button v-if="row.status === 0" @click="audit(row, 3)" class="px-2 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors">拒绝</button>
          <button v-if="row.status === 1" @click="toggleDisable(row)" class="px-2 py-1 text-xs font-medium border border-orange-500 text-orange-600 hover:bg-orange-50 rounded transition-colors">禁用</button>
          <button v-if="row.status === 2" @click="toggleDisable(row)" class="px-2 py-1 text-xs font-medium border border-green-500 text-green-600 hover:bg-green-50 rounded transition-colors">启用</button>
          <button v-if="row.status === 1" @click="doLoginAs(row)" class="px-2 py-1 text-xs font-medium border border-purple-500 text-purple-600 hover:bg-purple-50 rounded transition-colors">登入</button>
          <button @click="openRemarkDialog(row)" class="px-2 py-1 text-xs font-medium border border-gray-400 text-gray-600 hover:bg-gray-50 rounded transition-colors">备注</button>
        </div>
      </template>
    </UiTable>

    <UiPagination :total="total" :page-size="pageSize" :current-page="page" @update:current-page="handlePageChange" @update:page-size="handlePageSizeChange" />

    <!-- 备注弹窗 -->
    <UiModal v-model="remarkVisible" title="管理员备注" width="sm:max-w-sm">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">备注内容</label>
        <textarea
          v-model="remarkContent"
          rows="4"
          placeholder="填写对该商户的内部备注..."
          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50" @click="remarkVisible = false">取消</button>
          <button class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700" @click="submitRemark">保存</button>
        </div>
      </template>
    </UiModal>
  </div>
</template>
