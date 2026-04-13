<template>
  <div class="bg-white rounded-xl shadow-sm">
    <div class="p-6 border-b border-gray-100">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">卡密管理</h2>

      <!-- 工具栏 -->
      <div class="flex flex-wrap gap-3 mb-4">
        <button
          @click="openImportDialog"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors"
        >
          批量导入卡密
        </button>
        <button
          @click="openAddDialog"
          class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors"
        >
          单个添加
        </button>
      </div>

      <!-- 筛选栏 -->
      <div class="flex flex-wrap gap-3">
        <UiSelect
          v-model="goodsId"
          :options="goodsOptions"
          placeholder="选择商品"
          class="w-48"
        />
        <UiSelect
          v-model="status"
          :options="[{ label: '全部', value: '' }, { label: '未售出', value: 0 }, { label: '已售出', value: 1 }]"
          placeholder="状态"
          class="w-28"
        />
        <button
          @click="loadCards"
          class="px-4 h-[38px] py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors"
        >
          查询
        </button>
      </div>
    </div>

    <div class="p-6">
      <UiTable :columns="columns" :data="cards" :loading="loading">
        <template #card_content="{ row }">
          <span v-if="row.card_secret">{{ row.card_no }} / {{ row.card_secret }}</span>
          <span v-else>{{ row.card_no }}</span>
        </template>
        <template #status="{ row }">
          <UiBadge :type="row.status === 0 ? 'success' : 'default'" :text="row.status === 0 ? '未售出' : '已售出'" />
        </template>
        <template #sold_at="{ row }">{{ row.sold_at || '-' }}</template>
        <template #actions="{ row }">
          <button @click="handleDelete(row)" class="text-red-600 hover:text-red-800 text-sm">删除</button>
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
  </div>

  <!-- 批量导入卡密对话框 -->
  <UiModal v-model="showImportDialog" title="批量导入卡密">
    <div class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">选择商品 <span class="text-red-500">*</span></label>
        <UiSelect v-model="importForm.goodsId" :options="goodsOptions.slice(1)" placeholder="请选择商品" class="w-full" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">卡密格式</label>
        <div class="flex gap-4">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" value="single" v-model="importForm.format" />
            <span class="text-sm text-gray-700">单行卡密</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" value="double" v-model="importForm.format" />
            <span class="text-sm text-gray-700">双行格式（卡号,密码）</span>
          </label>
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">卡密列表 <span class="text-red-500">*</span></label>
        <UiTextarea
          v-model="importForm.cardsText"
          :placeholder="importPlaceholder"
          :rows="10"
        />
      </div>
      <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm text-blue-700">
        每行一条卡密，系统会自动加密存储。重复的卡密会被跳过。
      </div>
    </div>
    <template #footer>
      <div class="flex justify-end gap-3">
        <button @click="showImportDialog = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">取消</button>
        <button @click="handleImport" :disabled="importing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors">{{ importing ? '导入中...' : '导入' }}</button>
      </div>
    </template>
  </UiModal>

  <!-- 单个添加卡密对话框 -->
  <UiModal v-model="showAddDialog" title="单个添加卡密">
    <div class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">选择商品 <span class="text-red-500">*</span></label>
        <UiSelect v-model="addForm.goodsId" :options="goodsOptions.slice(1)" placeholder="请选择商品" class="w-full" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">卡密 <span class="text-red-500">*</span></label>
        <UiInput v-model="addForm.cardNo" placeholder="请输入卡密" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">密码（可选）</label>
        <UiInput v-model="addForm.cardSecret" placeholder="如：激活密码、提取密码等" />
      </div>
    </div>
    <template #footer>
      <div class="flex justify-end gap-3">
        <button @click="showAddDialog = false" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm rounded-lg transition-colors">取消</button>
        <button @click="handleAdd" :disabled="adding" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors">{{ adding ? '添加中...' : '添加' }}</button>
      </div>
    </template>
  </UiModal>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import { getGoodsManageList, importCards, getCardList, deleteCard } from '@/shared/api'

const toast = useToast()
const confirm = useConfirm()

const cards = ref([])
const goodsList = ref([])
const loading = ref(false)
const goodsId = ref('')
const status = ref('')
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)

const showImportDialog = ref(false)
const showAddDialog = ref(false)
const importing = ref(false)
const adding = ref(false)

const importForm = reactive({
  goodsId: '',
  cardsText: '',
  format: 'single',
})

const addForm = reactive({
  goodsId: '',
  cardNo: '',
  cardSecret: '',
})

watch([goodsId, status], () => loadCards())
watch(page, () => loadCards())

const goodsOptions = computed(() => [
  { label: '全部商品', value: '' },
  ...goodsList.value.map((g) => ({ label: g.name, value: g.id })),
])

const importPlaceholder = computed(() => {
  if (importForm.format === 'single') {
    return '每行一条卡密，例如：\nAAAA-BBBB-CCCC-DDDD\nEEEE-FFFF-GGGG-HHHH'
  }
  return '每行一条，格式：卡号,密码\n例如：\nAAAA-BBBB,password123\nCCCC-DDDD,password456'
})

const columns = [
  { prop: 'id', label: 'ID', width: '80px' },
  { prop: 'goods.name', label: '商品', width: '200px', formatter: (row) => row.goods?.name || '-' },
  { prop: 'card_content', label: '卡密内容' },
  { prop: 'status', label: '状态', width: '100px' },
  { prop: 'sold_at', label: '售出时间', width: '180px' },
  { prop: 'actions', label: '操作', width: '120px' },
]

const loadGoodsList = async () => {
  try {
    const res = await getGoodsManageList()
    if (res.data.code === 0) {
      goodsList.value = res.data.data || []
    }
  } catch (error) {
    console.error('Failed to load goods:', error)
  }
}

const loadCards = async () => {
  loading.value = true
  try {
    const res = await getCardList({
      goods_id: goodsId.value,
      status: status.value,
      page: page.value,
      page_size: pageSize.value,
    })
    if (res.data.code === 0) {
      cards.value = res.data.data || []
      total.value = res.data.pagination?.total || 0
    }
  } catch (error) {
    console.error('Failed to load cards:', error)
    toast.error('加载卡密失败')
  } finally {
    loading.value = false
  }
}

const openImportDialog = () => {
  importForm.goodsId = ''
  importForm.cardsText = ''
  importForm.format = 'single'
  showImportDialog.value = true
}

const openAddDialog = () => {
  addForm.goodsId = ''
  addForm.cardNo = ''
  addForm.cardSecret = ''
  showAddDialog.value = true
}

const handleImport = async () => {
  if (!importForm.goodsId) { toast.warning('请选择商品'); return }
  if (!importForm.cardsText.trim()) { toast.warning('请输入卡密内容'); return }

  importing.value = true
  try {
    const res = await importCards(importForm.goodsId, importForm.cardsText)
    if (res.data.code === 0) {
      const result = res.data.data || {}
      toast.success(`导入成功：${result.success || 0} 条，跳过：${result.skipped || 0} 条`)
      showImportDialog.value = false
      loadGoodsList()
      if (goodsId.value === importForm.goodsId) loadCards()
    } else {
      toast.error(res.data.msg || '导入失败')
    }
  } catch (error) {
    console.error('Import failed:', error)
    toast.error(error.message || '导入失败')
  } finally {
    importing.value = false
  }
}

const handleAdd = async () => {
  if (!addForm.goodsId) { toast.warning('请选择商品'); return }
  if (!addForm.cardNo.trim()) { toast.warning('请输入卡密'); return }

  adding.value = true
  try {
    const cardText = addForm.cardSecret
      ? `${addForm.cardNo},${addForm.cardSecret}`
      : addForm.cardNo
    const res = await importCards(addForm.goodsId, cardText)
    if (res.data.code === 0) {
      toast.success('添加成功')
      showAddDialog.value = false
      loadGoodsList()
      if (goodsId.value === addForm.goodsId) loadCards()
    } else {
      toast.error(res.data.msg || '添加失败')
    }
  } catch (error) {
    console.error('Add failed:', error)
    toast.error(error.message || '添加失败')
  } finally {
    adding.value = false
  }
}

const handleDelete = async (row) => {
  try {
    await confirm.show('确定要删除该卡密吗？删除后无法恢复', '提示')
  } catch {
    return
  }
  try {
    const res = await deleteCard(row.id)
    if (res.data.code === 0) {
      toast.success('删除成功')
      loadCards()
    } else {
      toast.error(res.data.msg || '删除失败')
    }
  } catch (error) {
    console.error('Delete failed:', error)
    toast.error('删除失败')
  }
}

onMounted(() => {
  loadGoodsList()
  loadCards()
})
</script>
