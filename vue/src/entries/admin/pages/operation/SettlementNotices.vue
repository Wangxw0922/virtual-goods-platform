<template>
  <div class="bg-white rounded-xl p-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-xl font-semibold text-gray-900">结算公告管理</h2>
      <button
        @click="handleAdd"
        class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
      >
        <PlusIcon class="w-5 h-5 mr-1" />
        新增公告
      </button>
    </div>

    <!-- 搜索栏 -->
    <div class="flex flex-wrap items-end gap-4 mb-4">
      <UiInput
        v-model="searchForm.title"
        placeholder="请输入公告标题"
        class="w-64"
      />
      <UiSelect
        v-model="searchForm.status"
        label=""
        :options="statusOptions"
        placeholder="选择状态"
        class="w-32"
        clearable
      />
      <button
        @click="loadList"
        class="px-4 mb-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700"
      >
        查询
      </button>
      <button
        @click="handleReset"
        class="px-4 mb-4 h-[38px] border border-gray-300 rounded-lg hover:bg-gray-50"
      >
        重置
      </button>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="tableData" :loading="loading">
      <template #publish_time="{ row }">
        {{ row.published_at || row.publish_time || row.created_at || '-' }}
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
      @update:current-page="loadList"
      @update:page-size="loadList"
    />
  </div>

  <!-- 新增/编辑弹窗 -->
  <UiModal v-model="dialogVisible" :title="dialogTitle" width="sm:max-w-xl">
    <form @submit.prevent="handleSubmit">
      <UiInput v-model="formData.title" label="公告标题" placeholder="请输入公告标题" :error="errors.title" />
      <UiTextarea v-model="formData.content" label="公告内容" placeholder="请输入公告内容" :rows="6" :error="errors.content" />

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">状态</label>
        <div class="flex gap-4">
          <label class="inline-flex items-center">
            <input type="radio" v-model="formData.status" :value="0" class="text-blue-600" />
            <span class="ml-2">草稿</span>
          </label>
          <label class="inline-flex items-center">
            <input type="radio" v-model="formData.status" :value="1" class="text-blue-600" />
            <span class="ml-2">已发布</span>
          </label>
        </div>
      </div>
    </form>

    <template #footer>
      <div class="flex justify-end gap-3">
        <button
          @click="dialogVisible = false"
          class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
        >
          取消
        </button>
        <button
          @click="handleSubmit"
          :disabled="submitting"
          class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50"
        >
          {{ submitting ? '保存中...' : '确定' }}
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
  getAdminNotices,
  createAdminNotice,
  updateAdminNotice,
  deleteAdminNotice,
} from '@/shared/api/index'

const { success, error } = useToast()
const { show } = useConfirm()

const loading = ref(false)
const submitting = ref(false)
const tableData = ref([])
const dialogVisible = ref(false)
const dialogTitle = ref('新增公告')
const errors = reactive({
  title: '',
  content: ''
})

const searchForm = reactive({
  title: '',
  status: null,
})

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const formData = reactive({
  id: null,
  title: '',
  content: '',
  status: 0,
})

const statusOptions = [
  { label: '已发布', value: 1 },
  { label: '草稿', value: 0 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '80' },
  { prop: 'title', label: '公告标题' },
  { prop: 'content', label: '公告内容' },
  { prop: 'status', label: '状态', width: '100' },
  { prop: 'publish_time', label: '发布时间', width: '180' },
  { prop: 'created_at', label: '创建时间', width: '180' },
  { prop: 'actions', label: '操作', width: '150' }
]

const validateForm = () => {
  errors.title = ''
  errors.content = ''

  if (!formData.title.trim()) {
    errors.title = '请输入公告标题'
    return false
  }
  if (!formData.content.trim()) {
    errors.content = '请输入公告内容'
    return false
  }
  return true
}

const loadList = async () => {
  loading.value = true
  try {
    const params = {
      type: 2,
      page: pagination.page,
      page_size: pagination.page_size,
    }
    if (searchForm.title) params.title = searchForm.title
    if (searchForm.status !== null && searchForm.status !== '') {
      params.status = searchForm.status
    }
    const res = await getAdminNotices(params)
    if (res.data.code === 0) {
      tableData.value = res.data.data
      pagination.total = res.data.pagination.total
    } else {
      error(res.data.message || '加载失败')
    }
  } catch (err) {
    console.error('Failed to load settlement notices:', err)
    error('加载公告失败')
  } finally {
    loading.value = false
  }
}

const handleReset = () => {
  searchForm.title = ''
  searchForm.status = null
  pagination.page = 1
  loadList()
}

const handleAdd = () => {
  dialogTitle.value = '新增公告'
  resetForm()
  dialogVisible.value = true
}

const handleEdit = (row) => {
  dialogTitle.value = '编辑公告'
  formData.id = row.id
  formData.title = row.title
  formData.content = row.content
  formData.status = row.status
  dialogVisible.value = true
}

const handleDelete = async (row) => {
  try {
    await show('确定要删除该公告吗？', '提示')
    const res = await deleteAdminNotice(row.id)
    if (res.data.code === 0) {
      success('删除成功')
      loadList()
    } else {
      error(res.data.message || '删除失败')
    }
  } catch (err) {
    if (err.message !== 'canceled') {
      console.error('Failed to delete:', err)
      error('删除失败')
    }
  }
}

const handleSubmit = async () => {
  if (!validateForm()) return

  submitting.value = true
  try {
    let res
    if (formData.id) {
      res = await updateAdminNotice(formData.id, {
        title: formData.title,
        content: formData.content,
        status: formData.status,
      })
    } else {
      res = await createAdminNotice({
        title: formData.title,
        content: formData.content,
        status: formData.status,
        type: 2,
      })
    }
    if (res.data.code === 0) {
      success('操作成功')
      dialogVisible.value = false
      loadList()
    } else {
      error(res.data.message || '操作失败')
    }
  } catch (err) {
    console.error('Failed to submit:', err)
    error('操作失败')
  } finally {
    submitting.value = false
  }
}

const resetForm = () => {
  formData.id = null
  formData.title = ''
  formData.content = ''
  formData.status = 0
  errors.title = ''
  errors.content = ''
}

onMounted(() => {
  loadList()
})
</script>
