<script setup>
import { ref, onMounted } from 'vue'
import { getAdminUsers, updateUserStatus } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { MagnifyingGlassIcon } from '@heroicons/vue/24/outline'

const toast = useToast()

const users = ref([])
const loading = ref(false)
const keyword = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)
const detailVisible = ref(false)
const detailRow = ref({})

const statusOptions = [
  { label: '全部', value: '' },
  { label: '正常', value: 1 },
  { label: '禁用', value: 0 }
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'username', label: '用户名' },
  { prop: 'email', label: '邮箱', width: '180' },
  { prop: 'phone', label: '手机号', width: '120' },
  { prop: 'balance', label: '余额', width: '100', formatter: (row) => `¥${row.balance}` },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'created_at', label: '注册时间', width: '180' },
  { prop: 'action', label: '操作', width: '150' }
]

const loadUsers = async () => {
  loading.value = true
  try {
    const res = await getAdminUsers({ page: page.value, page_size: pageSize.value, keyword: keyword.value, status: status.value })
    if (res.data.code === 0) {
      users.value = res.data.data || []
      total.value = res.data.pagination?.total || 0
    } else { toast.error(res.data.msg || '加载失败') }
  } catch (e) { toast.error('请求失败') }
  finally { loading.value = false }
}

const handleSearch = () => { page.value = 1; loadUsers() }
const viewDetail = (row) => { detailRow.value = row; detailVisible.value = true }
const updateStatus = async (row, newStatus) => {
  try {
    await updateUserStatus(row.id, newStatus)
    toast.success(newStatus === 1 ? '已启用' : '已禁用')
    loadUsers()
  } catch (e) { toast.error('操作失败') }
}
const handlePageChange = (p) => { page.value = p; loadUsers() }

onMounted(() => { loadUsers() })
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">用户管理</h2>
    <div class="flex flex-wrap gap-3 mb-4">
      <div class="w-48"><UiInput v-model="keyword" placeholder="搜索用户名/邮箱" @keyup.enter="handleSearch"><template #prefix><MagnifyingGlassIcon class="w-5 h-5" /></template></UiInput></div>
      <UiSelect v-model="status" :options="statusOptions" placeholder="状态" @update:modelValue="loadUsers" />
      <button @click="loadUsers" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700">查询</button>
    </div>
    <UiTable :columns="columns" :data="users" :loading="loading">
      <template #status="{ row }"><UiBadge :type="row.status === 1 ? 'success' : 'danger'" :text="row.status === 1 ? '正常' : '禁用'" /></template>
      <template #action="{ row }">
        <div class="flex gap-2">
          <button @click="viewDetail(row)" class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors">详情</button>
          <button @click="updateStatus(row, row.status === 1 ? 0 : 1)" :class="row.status === 1 ? 'border-red-500 text-red-600 hover:bg-red-50' : 'border-green-500 text-green-600 hover:bg-green-50'" class="px-3 py-1 text-xs font-medium rounded transition-colors">{{ row.status === 1 ? '禁用' : '启用' }}</button>
        </div>
      </template>
    </UiTable>
    <UiPagination :total="total" :page-size="pageSize" :current-page="page" @update:current-page="handlePageChange" />
    <UiModal v-model="detailVisible" title="用户详情" width="sm:max-w-md">
      <div class="space-y-3 text-sm">
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">ID</span><span>{{ detailRow.id }}</span></div>
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">用户名</span><span>{{ detailRow.username }}</span></div>
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">邮箱</span><span>{{ detailRow.email }}</span></div>
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">手机号</span><span>{{ detailRow.phone }}</span></div>
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">余额</span><span>¥{{ detailRow.balance }}</span></div>
        <div class="flex justify-between border-b pb-2"><span class="text-gray-500">状态</span><UiBadge :type="detailRow.status === 1 ? 'success' : 'danger'" :text="detailRow.status === 1 ? '正常' : '禁用'" /></div>
        <div class="flex justify-between"><span class="text-gray-500">注册时间</span><span>{{ detailRow.created_at }}</span></div>
      </div>
      <template #footer><button @click="detailVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50">关闭</button></template>
    </UiModal>
  </div>
</template>