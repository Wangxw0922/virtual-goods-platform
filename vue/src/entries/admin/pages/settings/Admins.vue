<script setup>
import { ref, reactive, onMounted } from 'vue'
import { getAdmins, createAdmin, updateAdmin, deleteAdmin, toggleAdminStatus } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { PlusIcon, PencilIcon, TrashIcon } from '@heroicons/vue/24/outline'

const toast = useToast()
const confirm = useConfirm()

const loading = ref(false)
const tableData = ref([])
const pagination = reactive({ page: 1, page_size: 10, total: 0 })
const dialogVisible = ref(false)
const dialogTitle = ref('新增管理员')
const isEdit = ref(false)
const currentId = ref(null)

const form = reactive({ username: '', password: '', real_name: '', role: 2, status: 1 })
const roleOptions = [
  { label: '普通管理员', value: 2 },
  { label: '超级管理员', value: 1 }
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'username', label: '用户名', width: '150' },
  { prop: 'real_name', label: '真实姓名', width: '120' },
  { prop: 'role', label: '角色', width: '120' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'last_login_at', label: '最后登录时间', width: '180' },
  { prop: 'last_login_ip', label: '最后登录IP', width: '150' },
  { prop: 'action', label: '操作', width: '200' }
]

const loadList = async () => {
  loading.value = true
  try {
    const res = await getAdmins({ page: pagination.page, page_size: pagination.page_size })
    if (res.data.code === 0) {
      tableData.value = res.data.data || []
      pagination.total = res.data.pagination?.total || res.data.data?.length || 0
    } else { toast.error(res.data.msg || '加载失败') }
  } catch (e) { toast.error('请求失败') }
  finally { loading.value = false }
}

const handleAdd = () => { isEdit.value = false; currentId.value = null; Object.assign(form, { username: '', password: '', real_name: '', role: 2, status: 1 }); dialogTitle.value = '新增管理员'; dialogVisible.value = true }
const handleEdit = (row) => { isEdit.value = true; currentId.value = row.id; Object.assign(form, { username: row.username, password: '', real_name: row.real_name, role: row.role, status: row.status }); dialogTitle.value = '编辑管理员'; dialogVisible.value = true }

const handleSubmit = async () => {
  if (!form.username || !form.real_name) { toast.error('请填写完整信息'); return }
  if (!isEdit.value && !form.password) { toast.error('请输入密码'); return }
  try {
    const res = isEdit.value ? await updateAdmin(currentId.value, form) : await createAdmin(form)
    if (res.data.code === 0) { toast.success(isEdit.value ? '更新成功' : '创建成功'); dialogVisible.value = false; loadList() }
    else { toast.error(res.data.msg || '操作失败') }
  } catch (e) { toast.error('操作失败') }
}

const handleToggleStatus = async (row) => {
  try {
    const res = await toggleAdminStatus(row.id)
    if (res.data.code === 0) { toast.success(row.status === 1 ? '已禁用' : '已启用'); loadList() }
    else { toast.error(res.data.msg || '操作失败') }
  } catch (e) { toast.error('操作失败') }
}

const handleDelete = async (row) => {
  if (row.role === 1) { toast.error('超级管理员不能删除'); return }
  try {
    await confirm.show('确定删除该管理员吗？', '删除确认')
  } catch { return }
  try {
    const res = await deleteAdmin(row.id)
    if (res.data.code === 0) { toast.success('删除成功'); loadList() }
    else { toast.error(res.data.msg || '删除失败') }
  } catch { toast.error('删除失败') }
}

const handlePageChange = (p) => { pagination.page = p; loadList() }
const handlePageSizeChange = (s) => { pagination.page_size = s; pagination.page = 1; loadList() }

onMounted(() => { loadList() })
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <div class="flex justify-between items-center mb-4">
      <h2 class="text-xl font-semibold text-gray-900">管理员设置</h2>
      <button @click="handleAdd" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center gap-2"><PlusIcon class="w-4 h-4" /> 新增管理员</button>
    </div>

    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #role="{ row }"><UiBadge :type="row.role === 1 ? 'danger' : 'info'" :text="row.role === 1 ? '超级管理员' : '普通管理员'" /></template>
      <template #status="{ row }"><UiBadge :type="row.status === 1 ? 'success' : 'default'" :text="row.status === 1 ? '正常' : '禁用'" /></template>
      <template #action="{ row }">
        <div class="flex gap-2">
          <button @click="handleEdit(row)" class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors">编辑</button>
          <button @click="handleToggleStatus(row)" :class="row.status === 1 ? 'border-amber-500 text-amber-600 hover:bg-amber-50' : 'border-green-500 text-green-600 hover:bg-green-50'" class="px-3 py-1 text-xs font-medium rounded transition-colors">{{ row.status === 1 ? '禁用' : '启用' }}</button>
          <button @click="handleDelete(row)" :disabled="row.role === 1" :class="row.role === 1 ? 'border-gray-300 text-gray-300 cursor-not-allowed' : 'border-red-500 text-red-600 hover:bg-red-50'" class="px-3 py-1 text-xs font-medium rounded transition-colors">删除</button>
        </div>
      </template>
    </UiTable>
    <UiPagination :total="pagination.total" :page-size="pagination.page_size" :current-page="pagination.page" @update:current-page="handlePageChange" @update:page-size="handlePageSizeChange" />

    <UiModal v-model="dialogVisible" :title="dialogTitle" width="sm:max-w-md">
      <div class="space-y-4">
        <UiInput v-model="form.username" label="用户名" placeholder="请输入用户名" :disabled="isEdit" />
        <UiInput v-model="form.password" :label="isEdit ? '新密码(不修改则留空)' : '密码'" type="password" placeholder="请输入密码" />
        <UiInput v-model="form.real_name" label="真实姓名" placeholder="请输入真实姓名" />
        <UiSelect v-model="form.role" :options="roleOptions" label="角色" />
        <div><label class="block text-sm font-medium text-gray-700 mb-1">状态</label>
          <div class="flex gap-4"><label class="flex items-center gap-2"><input type="radio" v-model="form.status" :value="1" class="text-blue-600" /><span>正常</span></label><label class="flex items-center gap-2"><input type="radio" v-model="form.status" :value="0" class="text-blue-600" /><span>禁用</span></label></div>
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="dialogVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50">取消</button>
          <button @click="handleSubmit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">{{ isEdit ? '保存' : '创建' }}</button>
        </div>
      </template>
    </UiModal>
  </div>
</template>
