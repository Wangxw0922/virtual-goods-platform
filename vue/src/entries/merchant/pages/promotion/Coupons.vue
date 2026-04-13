<template>
  <div>

    <div class="bg-white rounded-xl shadow-sm">
      <div class="p-6 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-gray-800">优惠券管理</h2>
        <button @click="handleGenerate"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-1">
          <span class="text-lg leading-none">+</span> 生成优惠券
        </button>
      </div>

      <!-- 搜索栏 -->
      <div class="px-6 pt-5 flex flex-wrap gap-3">
        <UiInput v-model="searchForm.code" placeholder="请输入优惠码" class="w-48" />
        <UiSelect v-model="searchForm.status" :options="[{ label: '有效', value: 1 }, { label: '已停用', value: 0 }]"
          placeholder="请选择状态" class="w-36" />
        <button @click="loadList"
          class="px-4 h-[38px] py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors">
          查询
        </button>
        <button @click="handleReset"
          class="px-4 h-[38px] py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">
          重置
        </button>
      </div>

      <div class="p-6">
        <UiTable :columns="columns" :data="tableData" :loading="loading">
          <template #type="{ row }">
            <UiBadge :type="getTypeTag(row.type)" :text="getTypeName(row.type)" />
          </template>
          <template #value="{ row }">
            {{ row.type === 2 ? row.value + '折' : '¥' + row.value }}
          </template>
          <template #scope="{ row }">
            <span class="text-xs text-gray-600">{{ row.scope === 2 ? '指定商品' : '全店通用' }}</span>
          </template>
          <template #status="{ row }">
            <UiBadge :type="row.status === 1 ? 'success' : 'default'" :text="row.status === 1 ? '有效' : '已停用'" />
          </template>
          <template #code="{ row }">
            <div class="flex items-center gap-1">
              <span class="font-mono text-xs">{{ row.code }}</span>
              <button @click="copyCode(row.code)" class="text-gray-400 hover:text-blue-600 transition-colors" title="复制">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
              </button>
            </div>
          </template>
          <template #actions="{ row }">
            <div class="flex items-center gap-2">
              <button @click="handleView(row)" class="text-blue-600 hover:text-blue-800 text-sm">查看</button>
              <button @click="handleToggleStatus(row)" class="text-amber-600 hover:text-amber-800 text-sm">
                {{ row.status === 1 ? '停用' : '启用' }}
              </button>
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

    <!-- 生成优惠券弹窗 -->
    <UiModal v-model="generateVisible" title="生成优惠券">
      <div class="space-y-4">
        <!-- 优惠类型 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">优惠类型 <span class="text-red-500">*</span></label>
          <div class="flex gap-4">
            <label v-for="opt in typeOptions" :key="opt.value" class="flex items-center gap-2 cursor-pointer">
              <input type="radio" :value="opt.value" v-model="generateForm.type" class="text-blue-600" />
              <span class="text-sm text-gray-700">{{ opt.label }}</span>
            </label>
          </div>
        </div>

        <!-- 优惠值 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            优惠值 <span class="text-red-500">*</span>
            <span class="text-gray-400 text-xs ml-1">{{ generateForm.type === 2 ? '（如 85 表示 85 折）' : '元' }}</span>
          </label>
          <UiInputNumber v-model="generateForm.value" :min="0" :precision="2" :step="1" class="w-40" />
        </div>

        <!-- 最低消费 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            最低消费 <span class="text-gray-400 text-xs ml-1">（0 表示无门槛）</span>
          </label>
          <UiInputNumber v-model="generateForm.min_amount" :min="0" :precision="2" :step="10" class="w-40" />
        </div>

        <!-- 发放数量 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            发放数量 <span class="text-red-500">*</span>
            <span class="text-gray-400 text-xs ml-1">（-1 表示不限）</span>
          </label>
          <UiInputNumber v-model="generateForm.total_count" :min="-1" :step="10" class="w-40" />
        </div>

        <!-- 适用范围 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">适用范围</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" :value="1" v-model="generateForm.scope" />
              <span class="text-sm text-gray-700">全店通用</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" :value="2" v-model="generateForm.scope" />
              <span class="text-sm text-gray-700">指定商品</span>
            </label>
          </div>
        </div>

        <!-- 有效期 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">有效期</label>
          <div class="flex items-center gap-2">
            <input type="date" v-model="generateForm.start_at"
              class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500" />
            <span class="text-gray-400">至</span>
            <input type="date" v-model="generateForm.end_at"
              class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button @click="generateVisible = false"
            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">取消</button>
          <button @click="handleGenerateSubmit" :disabled="generating"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors">{{
              generating ? '生成中...' : '生成' }}</button>
        </div>
      </template>
    </UiModal>

    <!-- 优惠券详情弹窗 -->
    <UiModal v-model="detailVisible" title="优惠券详情">
      <dl v-if="detailData" class="space-y-3 text-sm">
        <div v-for="item in detailItems" :key="item.label" class="flex">
          <dt class="w-24 text-gray-500 flex-shrink-0">{{ item.label }}</dt>
          <dd class="font-medium text-gray-800">{{ item.value }}</dd>
        </div>
      </dl>
    </UiModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiInputNumber from '@/shared/components/ui/UiInputNumber.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import { getCouponList, createCoupon, toggleCouponStatus, deleteCoupon } from '@/shared/api/index'

const toast = useToast()
const confirm = useConfirm()

const loading = ref(false)
const generating = ref(false)
const tableData = ref([])
const generateVisible = ref(false)
const detailVisible = ref(false)
const detailData = ref(null)

const searchForm = reactive({ code: '', status: null })
const pagination = reactive({ page: 1, page_size: 10, total: 0 })

const generateForm = reactive({
  type: 1,
  scope: 1,
  value: 10,
  min_amount: 0,
  total_count: 100,
  start_at: '',
  end_at: '',
})

const typeOptions = [
  { label: '满减', value: 1 },
  { label: '折扣', value: 2 },
  { label: '固定减免', value: 3 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '60px' },
  { prop: 'code', label: '优惠码', width: '180px' },
  { prop: 'type', label: '类型', width: '90px' },
  { prop: 'value', label: '优惠值', width: '90px' },
  { prop: 'scope', label: '范围', width: '90px' },
  { prop: 'min_amount', label: '最低消费', width: '90px' },
  { prop: 'total_count', label: '发放总数', width: '90px' },
  { prop: 'used_count', label: '已使用', width: '80px' },
  { prop: 'status', label: '状态', width: '80px' },
  { prop: 'end_at', label: '有效期', width: '120px' },
  { prop: 'actions', label: '操作', width: '160px' },
]

watch(() => pagination.page, () => loadList())

const getTypeName = (type) => ({ 1: '满减', 2: '折扣', 3: '固定减免' }[type] || type)
const getTypeTag = (type) => ({ 1: 'info', 2: 'success', 3: 'warning' }[type] || 'default')

const detailItems = computed(() => {
  if (!detailData.value) return []
  const d = detailData.value
  return [
    { label: '优惠码', value: d.code },
    { label: '类型', value: getTypeName(d.type) },
    { label: '适用范围', value: d.scope === 2 ? '指定商品' : '全店通用' },
    { label: '优惠值', value: d.type === 2 ? d.value + '折' : '¥' + d.value },
    { label: '最低消费', value: '¥' + d.min_amount },
    { label: '发放总数', value: d.total_count },
    { label: '已使用', value: d.used_count },
    { label: '剩余', value: d.total_count - d.used_count },
    { label: '状态', value: d.status === 1 ? '有效' : '已停用' },
    { label: '有效期', value: `${d.start_at} 至 ${d.end_at}` },
  ]
})

const loadList = async () => {
  loading.value = true
  try {
    const res = await getCouponList({
      ...searchForm,
      page: pagination.page,
      page_size: pagination.page_size,
    })
    if (res.data.code === 0) {
      tableData.value = res.data.data
      pagination.total = res.data.pagination.total
    } else {
      toast.error(res.data.message || '加载失败')
    }
  } catch (error) {
    console.error('Failed to load coupons:', error)
    toast.error('加载优惠券列表失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.code = ''
  searchForm.status = null
  loadList()
}

const handleGenerate = () => {
  generateForm.type = 1
  generateForm.scope = 1
  generateForm.value = 10
  generateForm.min_amount = 0
  generateForm.total_count = 100
  generateForm.start_at = ''
  generateForm.end_at = ''
  generateVisible.value = true
}

const handleGenerateSubmit = async () => {
  generating.value = true
  const payload = {
    type: generateForm.type,
    scope: generateForm.scope,
    value: generateForm.value,
    min_amount: generateForm.min_amount,
    total_count: generateForm.total_count,
    start_at: generateForm.start_at || null,
    end_at: generateForm.end_at || null,
  }
  try {
    const res = await createCoupon(payload)
    if (res.data.code === 0) {
      toast.success('生成成功')
      generateVisible.value = false
      loadList()
    } else {
      toast.error(res.data.message || '生成失败')
    }
  } catch (error) {
    console.error('Failed to generate:', error)
    toast.error('生成优惠券失败')
  } finally {
    generating.value = false
  }
}

const copyCode = async (code) => {
  try {
    await navigator.clipboard.writeText(code)
    toast.success('已复制到剪贴板')
  } catch {
    toast.error('复制失败')
  }
}

const handleView = (row) => {
  detailData.value = { ...row }
  detailVisible.value = true
}

const handleToggleStatus = async (row) => {
  const action = row.status === 1 ? '停用' : '启用'
  try {
    await confirm.show(`确定要${action}该优惠券吗？`, '提示')
  } catch {
    return
  }
  try {
    const res = await toggleCouponStatus(row.id)
    if (res.data.code === 0) {
      toast.success(`${action}成功`)
      loadList()
    } else {
      toast.error(res.data.message || `${action}失败`)
    }
  } catch (error) {
    console.error('Failed to toggle status:', error)
    toast.error(`${action}失败`)
  }
}

const handleDelete = async (row) => {
  try {
    await confirm.show('确定要删除该优惠券吗？', '警告')
  } catch {
    return
  }
  try {
    const res = await deleteCoupon(row.id)
    if (res.data.code === 0) {
      toast.success('删除成功')
      loadList()
    } else {
      toast.error(res.data.message || '删除失败')
    }
  } catch (error) {
    console.error('Failed to delete:', error)
    toast.error('删除失败')
  }
}

onMounted(() => {
  loadList()
})
</script>
