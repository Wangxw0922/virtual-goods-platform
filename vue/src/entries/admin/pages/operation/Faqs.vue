<template>
  <div class="bg-white rounded-xl p-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold text-gray-900">FAQ 管理</h2>
      <button
        @click="handleAdd"
        class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
      >
        <PlusIcon class="w-5 h-5 mr-1" />
        新增 FAQ
      </button>
    </div>

    <!-- 搜索栏 -->
    <div class="flex flex-wrap items-end gap-4 mb-4">
      <UiSelect
        v-model="searchForm.category"
        label=""
        :options="categoryOptions"
        placeholder="选择分类"
        class="w-40 mt-4"
        clearable
      />
      <UiSelect
        v-model="searchForm.status"
        label=""
        :options="statusOptions"
        placeholder="选择状态"
        class="w-32 mt-4"
        clearable
      />
      <button
        @click="loadFaqs"
        class="px-4 mb-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
      >
        查询
      </button>
      <button
        @click="handleReset"
        class="px-4  mb-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        重置
      </button>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="faqs" :loading="loading">
      <template #category="{ row }">
        {{ getCategoryLabel(row.category) }}
      </template>
      <template #status="{ row }">
        <UiBadge :type="row.status === 1 ? 'success' : 'default'" :text="row.status === 1 ? '已发布' : '草稿'" />
      </template>
      <template #actions="{ row }">
        <div class="flex items-center gap-2">
          <button @click="handleEdit(row)" class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors">编辑</button>
          <button @click="handleDelete(row)" class="px-3 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors">删除</button>
        </div>
      </template>
    </UiTable>

    <!-- 分页 -->
    <UiPagination
      v-model:current-page="pagination.page"
      v-model:page-size="pagination.page_size"
      :total="pagination.total"
      @update:current-page="loadFaqs"
      @update:page-size="loadFaqs"
    />
  </div>

  <!-- 新增/编辑弹窗 -->
  <UiModal v-model="showDialog" :title="editMode ? '编辑 FAQ' : '新增 FAQ'" width="sm:max-w-xl">
    <form @submit.prevent="handleSubmit">
      <UiSelect
        v-model="form.category"
        label="分类"
        :options="categoryOptions"
        placeholder="请选择分类"
        :error="errors.category"
      />
      <UiInput v-model="form.question" label="问题" placeholder="请输入问题" :error="errors.question" />
      <UiTextarea v-model="form.answer" label="答案" placeholder="请输入答案" :rows="6" :error="errors.answer" />

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">排序</label>
        <input
          type="number"
          v-model.number="form.sort"
          min="0"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">状态</label>
        <div class="flex gap-4">
          <label class="inline-flex items-center">
            <input type="radio" v-model="form.status" :value="1" class="text-blue-600" />
            <span class="ml-2">已发布</span>
          </label>
          <label class="inline-flex items-center">
            <input type="radio" v-model="form.status" :value="0" class="text-blue-600" />
            <span class="ml-2">草稿</span>
          </label>
        </div>
      </div>
    </form>

    <template #footer>
      <div class="flex justify-end gap-3">
        <button
          @click="showDialog = false"
          class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
        >
          取消
        </button>
        <button
          @click="handleSubmit"
          :disabled="submitting"
          class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50"
        >
          {{ submitting ? '保存中...' : '保存' }}
        </button>
      </div>
    </template>
  </UiModal>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import {
  getAdminFaqs,
  createAdminFaq,
  updateAdminFaq,
  deleteAdminFaq,
} from '@/shared/api/index'

const { success, error } = useToast()
const { show } = useConfirm()

const faqs = ref([])
const loading = ref(false)
const submitting = ref(false)
const showDialog = ref(false)
const editMode = ref(false)
const errors = reactive({
  category: '',
  question: '',
  answer: ''
})

const searchForm = reactive({
  category: '',
  status: null,
})

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const form = reactive({
  id: null,
  category: '',
  question: '',
  answer: '',
  sort: 0,
  status: 1,
})

const categoryOptions = [
  { label: '购买流程', value: 'purchase' },
  { label: '订单售后', value: 'after-sale' },
  { label: '账号安全', value: 'security' },
  { label: '商家入驻', value: 'merchant' },
]

const statusOptions = [
  { label: '已发布', value: 1 },
  { label: '草稿', value: 0 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'category', label: '分类', width: '120' },
  { prop: 'question', label: '问题' },
  { prop: 'sort', label: '排序', width: '80' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'actions', label: '操作', width: '150' }
]

const getCategoryLabel = (value) => {
  const found = categoryOptions.find(opt => opt.value === value)
  return found ? found.label : value
}

const validateForm = () => {
  errors.category = ''
  errors.question = ''
  errors.answer = ''

  if (!form.category) {
    errors.category = '请选择分类'
  }
  if (!form.question.trim()) {
    errors.question = '请输入问题'
  }
  if (!form.answer.trim()) {
    errors.answer = '请输入答案'
  }

  return !errors.category && !errors.question && !errors.answer
}

const loadFaqs = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.page,
      page_size: pagination.page_size,
    }
    if (searchForm.category) params.category = searchForm.category
    if (searchForm.status !== null && searchForm.status !== '') {
      params.status = searchForm.status
    }
    const res = await getAdminFaqs(params)
    if (res.data.code === 0) {
      faqs.value = res.data.data
      pagination.total = res.data.pagination.total
    } else {
      error(res.data.message || '加载失败')
    }
  } catch (err) {
    console.error('Failed to load FAQs:', err)
    error('加载 FAQ 失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.category = ''
  searchForm.status = null
  pagination.page = 1
  loadFaqs()
}

const handleAdd = () => {
  editMode.value = false
  resetForm()
  showDialog.value = true
}

const handleEdit = (row) => {
  editMode.value = true
  form.id = row.id
  form.category = row.category
  form.question = row.question
  form.answer = row.answer
  form.sort = row.sort
  form.status = row.status
  showDialog.value = true
}

const handleDelete = async (row) => {
  try {
    await show('确定要删除该 FAQ 吗？', '提示')
    const res = await deleteAdminFaq(row.id)
    if (res.data.code === 0) {
      success('删除成功')
      loadFaqs()
    } else {
      error(res.data.message || '删除失败')
    }
  } catch (err) {
    if (err.message !== 'canceled') {
      console.error('Failed to delete FAQ:', err)
      error('删除失败')
    }
  }
}

const handleSubmit = async () => {
  if (!validateForm()) return

  submitting.value = true
  try {
    const formData = {
      category: form.category,
      question: form.question,
      answer: form.answer,
      sort: form.sort,
      status: form.status,
    }
    let res
    if (editMode.value) {
      res = await updateAdminFaq(form.id, formData)
    } else {
      res = await createAdminFaq(formData)
    }
    if (res.data.code === 0) {
      success('保存成功')
      showDialog.value = false
      loadFaqs()
    } else {
      error(res.data.message || '保存失败')
    }
  } catch (err) {
    console.error('Failed to submit FAQ:', err)
    error('保存失败')
  } finally {
    submitting.value = false
  }
}

const resetForm = () => {
  form.id = null
  form.category = ''
  form.question = ''
  form.answer = ''
  form.sort = 0
  form.status = 1
  errors.category = ''
  errors.question = ''
  errors.answer = ''
}

onMounted(() => {
  loadFaqs()
})
</script>