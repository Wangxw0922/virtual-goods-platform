<script setup>
import { ref, reactive, watch, onMounted } from 'vue'
import {
  getBlacklist, createBlacklist, deleteBlacklist, toggleBlacklist,
  getWhitelist, createWhitelist, getBlacklistIntercepts,
} from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { PlusIcon } from '@heroicons/vue/24/outline'

const toast = useToast()
const confirm = useConfirm()

// ---- tabs ----
const activeTab = ref('blacklist') // blacklist | whitelist | intercepts

// ---- 黑名单 ----
const blLoading = ref(false)
const blSubmitting = ref(false)
const blData = ref([])
const blAddVisible = ref(false)
const blSearch = reactive({ type: '', value: '', status: '' })
const blPagi = reactive({ page: 1, page_size: 10, total: 0 })
const blForm = reactive({ type: 1, value: '', expires_at: '', remark: '' })

// ---- 白名单 ----
const wlLoading = ref(false)
const wlSubmitting = ref(false)
const wlData = ref([])
const wlAddVisible = ref(false)
const wlSearch = reactive({ type: '', value: '' })
const wlPagi = reactive({ page: 1, page_size: 10, total: 0 })
const wlForm = reactive({ type: 1, value: '', remark: '' })

// ---- 拦截记录 ----
const itLoading = ref(false)
const itData = ref([])
const itSearch = reactive({ value: '' })
const itPagi = reactive({ page: 1, page_size: 10, total: 0 })

const typeOptions = [
  { label: '全部类型', value: '' },
  { label: '邮箱', value: 1 },
  { label: '手机', value: 2 },
  { label: 'IP', value: 3 },
]
const statusOptions = [
  { label: '全部状态', value: '' },
  { label: '有效', value: 1 },
  { label: '已停用', value: 0 },
]

const blColumns = [
  { prop: 'id', label: 'ID', width: '70' },
  { prop: 'type', label: '类型', width: '90' },
  { prop: 'value', label: '值' },
  { prop: 'remark', label: '备注', width: '160' },
  { prop: 'expires_at', label: '有效期', width: '150' },
  { prop: 'status', label: '状态', width: '90' },
  { prop: 'action', label: '操作', width: '140' },
]
const wlColumns = [
  { prop: 'id', label: 'ID', width: '70' },
  { prop: 'type', label: '类型', width: '90' },
  { prop: 'value', label: '值' },
  { prop: 'remark', label: '备注', width: '160' },
  { prop: 'action', label: '操作', width: '100' },
]
const itColumns = [
  { prop: 'id', label: 'ID', width: '70' },
  { prop: 'type', label: '类型', width: '90' },
  { prop: 'value', label: '值' },
  { prop: 'order_sn', label: '关联订单号', width: '180' },
  { prop: 'intercepted_at', label: '拦截时间', width: '180' },
]

const getTypeName = (type) => ({ 1: '邮箱', 2: '手机', 3: 'IP' }[type] || String(type))
const getTypeTag = (type) => ({ 1: 'info', 2: 'success', 3: 'warning' }[type] || 'default')
const getValuePlaceholder = (type) => ({ 1: '请输入邮箱地址', 2: '请输入手机号', 3: '请输入 IP 地址' }[type] || '请输入值')

// ---- blacklist CRUD ----
const loadBlacklist = async () => {
  blLoading.value = true
  try {
    const params = { page: blPagi.page, page_size: blPagi.page_size }
    if (blSearch.type) params.type = blSearch.type
    if (blSearch.value) params.value = blSearch.value
    if (blSearch.status !== '') params.status = blSearch.status
    const res = await getBlacklist(params)
    if (res.data.code === 0) {
      blData.value = res.data.data || []
      blPagi.total = res.data.pagination?.total || 0
    } else toast.error(res.data.msg || '获取失败')
  } catch { toast.error('获取失败') } finally { blLoading.value = false }
}

const blSubmit = async () => {
  if (!blForm.value) return toast.error('请输入值')
  blSubmitting.value = true
  try {
    const data = { type: blForm.type, value: blForm.value }
    if (blForm.expires_at) data.expires_at = blForm.expires_at
    if (blForm.remark) data.remark = blForm.remark
    const res = await createBlacklist(data)
    if (res.data.code === 0) { toast.success('添加成功'); blAddVisible.value = false; loadBlacklist() }
    else toast.error(res.data.msg || '添加失败')
  } catch { toast.error('添加失败') } finally { blSubmitting.value = false }
}

const handleToggle = async (row) => {
  try {
    const res = await toggleBlacklist(row.id)
    if (res.data.code === 0) { toast.success(row.status === 1 ? '已停用' : '已启用'); loadBlacklist() }
    else toast.error(res.data.msg || '操作失败')
  } catch { toast.error('操作失败') }
}

const handleDelete = async (row) => {
  try { await confirm.show('确定删除该黑名单记录吗？', '删除确认') } catch { return }
  try {
    const res = await deleteBlacklist(row.id)
    if (res.data.code === 0) { toast.success('删除成功'); loadBlacklist() }
    else toast.error(res.data.msg || '删除失败')
  } catch { toast.error('删除失败') }
}

// ---- whitelist CRUD ----
const loadWhitelist = async () => {
  wlLoading.value = true
  try {
    const params = { page: wlPagi.page, page_size: wlPagi.page_size }
    if (wlSearch.type) params.type = wlSearch.type
    if (wlSearch.value) params.value = wlSearch.value
    const res = await getWhitelist(params)
    if (res.data.code === 0) {
      wlData.value = res.data.data || []
      wlPagi.total = res.data.pagination?.total || 0
    } else toast.error(res.data.msg || '获取失败')
  } catch { toast.error('获取失败') } finally { wlLoading.value = false }
}

const wlSubmit = async () => {
  if (!wlForm.value) return toast.error('请输入值')
  wlSubmitting.value = true
  try {
    const res = await createWhitelist({ type: wlForm.type, value: wlForm.value, remark: wlForm.remark })
    if (res.data.code === 0) { toast.success('添加成功'); wlAddVisible.value = false; loadWhitelist() }
    else toast.error(res.data.msg || '添加失败')
  } catch { toast.error('添加失败') } finally { wlSubmitting.value = false }
}

const wlDelete = async (row) => {
  try { await confirm.show('确定移除该白名单记录吗？', '确认') } catch { return }
  try {
    const res = await deleteBlacklist(row.id) // 共用 delete 接口
    if (res.data.code === 0) { toast.success('删除成功'); loadWhitelist() }
    else toast.error(res.data.msg || '删除失败')
  } catch { toast.error('删除失败') }
}

// ---- intercepts ----
const loadIntercepts = async () => {
  itLoading.value = true
  try {
    const params = { page: itPagi.page, page_size: itPagi.page_size }
    if (itSearch.value) params.value = itSearch.value
    const res = await getBlacklistIntercepts(params)
    if (res.data.code === 0) {
      itData.value = res.data.data || []
      itPagi.total = res.data.pagination?.total || 0
    } else toast.error(res.data.msg || '获取失败')
  } catch { toast.error('获取失败') } finally { itLoading.value = false }
}

// ---- tab switch ----
const switchTab = (tab) => {
  activeTab.value = tab
  if (tab === 'whitelist' && wlData.value.length === 0) loadWhitelist()
  if (tab === 'intercepts' && itData.value.length === 0) loadIntercepts()
}

watch(() => blPagi.page, () => loadBlacklist())
watch(() => wlPagi.page, () => loadWhitelist())
watch(() => itPagi.page, () => loadIntercepts())

onMounted(() => { loadBlacklist() })
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">黑白名单管理</h2>

    <!-- Tabs -->
    <div class="flex gap-1 bg-gray-100 rounded-lg p-1 w-fit mb-6">
      <button v-for="t in [{ key: 'blacklist', label: '黑名单' }, { key: 'whitelist', label: '白名单' }, { key: 'intercepts', label: '拦截记录' }]"
        :key="t.key"
        @click="switchTab(t.key)"
        :class="['px-4 py-1.5 rounded-md text-sm font-medium transition-colors',
          activeTab === t.key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700']">
        {{ t.label }}
      </button>
    </div>

    <!-- 黑名单 tab -->
    <div v-show="activeTab === 'blacklist'">
      <div class="flex justify-between items-center mb-4">
        <div class="flex flex-wrap gap-3">
          <UiSelect v-model="blSearch.type" :options="typeOptions" placeholder="类型" class="w-28" />
          <UiInput v-model="blSearch.value" placeholder="搜索值" class="w-44" @keyup.enter="loadBlacklist" />
          <UiSelect v-model="blSearch.status" :options="statusOptions" placeholder="状态" class="w-28" />
          <button @click="() => { blPagi.page = 1; loadBlacklist() }" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">查询</button>
          <button @click="() => { blSearch.type=''; blSearch.value=''; blSearch.status=''; blPagi.page=1; loadBlacklist() }" class="px-4 h-[38px] border rounded-lg hover:bg-gray-50 text-sm">重置</button>
        </div>
        <button @click="blAddVisible = true" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 flex items-center gap-2 text-sm">
          <PlusIcon class="w-4 h-4" /> 添加
        </button>
      </div>

      <UiTable :columns="blColumns" :data="blData" :loading="blLoading">
        <template #type="{ row }"><UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" /></template>
        <template #expires_at="{ row }">{{ row.expires_at || '永久' }}</template>
        <template #status="{ row }"><UiBadge :type="row.status === 1 ? 'success' : 'default'" :text="row.status === 1 ? '有效' : '已停用'" /></template>
        <template #action="{ row }">
          <div class="flex gap-2">
            <button @click="handleToggle(row)" class="text-amber-600 hover:text-amber-800 text-sm">{{ row.status === 1 ? '停用' : '启用' }}</button>
            <button @click="handleDelete(row)" class="text-red-600 hover:text-red-800 text-sm">删除</button>
          </div>
        </template>
      </UiTable>
      <div class="mt-4 flex justify-center">
        <UiPagination v-model:currentPage="blPagi.page" :total="blPagi.total" :page-size="blPagi.page_size" />
      </div>
    </div>

    <!-- 白名单 tab -->
    <div v-show="activeTab === 'whitelist'">
      <div class="flex justify-between items-center mb-4">
        <div class="flex flex-wrap gap-3">
          <UiSelect v-model="wlSearch.type" :options="typeOptions" placeholder="类型" class="w-28" />
          <UiInput v-model="wlSearch.value" placeholder="搜索值" class="w-44" @keyup.enter="loadWhitelist" />
          <button @click="() => { wlPagi.page = 1; loadWhitelist() }" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">查询</button>
          <button @click="() => { wlSearch.type=''; wlSearch.value=''; wlPagi.page=1; loadWhitelist() }" class="px-4 h-[38px] border rounded-lg hover:bg-gray-50 text-sm">重置</button>
        </div>
        <button @click="wlAddVisible = true" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center gap-2 text-sm">
          <PlusIcon class="w-4 h-4" /> 添加白名单
        </button>
      </div>

      <UiTable :columns="wlColumns" :data="wlData" :loading="wlLoading">
        <template #type="{ row }"><UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" /></template>
        <template #action="{ row }">
          <button @click="wlDelete(row)" class="text-red-600 hover:text-red-800 text-sm">移除</button>
        </template>
      </UiTable>
      <div class="mt-4 flex justify-center">
        <UiPagination v-model:currentPage="wlPagi.page" :total="wlPagi.total" :page-size="wlPagi.page_size" />
      </div>
    </div>

    <!-- 拦截记录 tab -->
    <div v-show="activeTab === 'intercepts'">
      <div class="flex flex-wrap gap-3 mb-4">
        <UiInput v-model="itSearch.value" placeholder="搜索邮箱/手机/IP" class="w-52" @keyup.enter="() => { itPagi.page=1; loadIntercepts() }" />
        <button @click="() => { itPagi.page=1; loadIntercepts() }" class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">查询</button>
        <button @click="() => { itSearch.value=''; itPagi.page=1; loadIntercepts() }" class="px-4 h-[38px] border rounded-lg hover:bg-gray-50 text-sm">重置</button>
      </div>

      <UiTable :columns="itColumns" :data="itData" :loading="itLoading">
        <template #type="{ row }"><UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" /></template>
        <template #order_sn="{ row }">{{ row.order_sn || '-' }}</template>
      </UiTable>
      <div class="mt-4 flex justify-center">
        <UiPagination v-model:currentPage="itPagi.page" :total="itPagi.total" :page-size="itPagi.page_size" />
      </div>
    </div>

    <!-- 添加黑名单弹窗 -->
    <UiModal v-model="blAddVisible" title="添加黑名单" @closed="blForm.type=1; blForm.value=''; blForm.expires_at=''; blForm.remark=''">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">类型</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="blForm.type" :value="1" /><span>邮箱</span></label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="blForm.type" :value="2" /><span>手机</span></label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="blForm.type" :value="3" /><span>IP</span></label>
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">值 <span class="text-red-500">*</span></label>
          <UiInput v-model="blForm.value" :placeholder="getValuePlaceholder(blForm.type)" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">有效期（不填则永久）</label>
          <input type="datetime-local" v-model="blForm.expires_at"
            class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 w-full" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">备注</label>
          <UiInput v-model="blForm.remark" placeholder="可选" />
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="blAddVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50 text-sm">取消</button>
          <button @click="blSubmit" :disabled="blSubmitting" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 text-sm">{{ blSubmitting ? '提交中...' : '确定添加' }}</button>
        </div>
      </template>
    </UiModal>

    <!-- 添加白名单弹窗 -->
    <UiModal v-model="wlAddVisible" title="添加白名单" @closed="wlForm.type=1; wlForm.value=''; wlForm.remark=''">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">类型</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="wlForm.type" :value="1" /><span>邮箱</span></label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="wlForm.type" :value="2" /><span>手机</span></label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" v-model="wlForm.type" :value="3" /><span>IP</span></label>
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">值 <span class="text-red-500">*</span></label>
          <UiInput v-model="wlForm.value" :placeholder="getValuePlaceholder(wlForm.type)" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">备注</label>
          <UiInput v-model="wlForm.remark" placeholder="可选" />
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="wlAddVisible = false" class="px-4 py-2 border rounded-lg hover:bg-gray-50 text-sm">取消</button>
          <button @click="wlSubmit" :disabled="wlSubmitting" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 disabled:opacity-50 text-sm">{{ wlSubmitting ? '提交中...' : '确定添加' }}</button>
        </div>
      </template>
    </UiModal>
  </div>
</template>
