<template>
  <div class="bg-white rounded-xl shadow-sm">
    <div class="p-6 border-b border-gray-100">
      <h2 class="text-lg font-semibold text-gray-800">商品分类管理</h2>
      <p class="text-sm text-gray-500 mt-1">在平台固定大类下创建您店铺的子分类</p>
    </div>

    <!-- 平台大类 tabs -->
    <div class="border-b border-gray-100">
      <div class="flex px-6">
        <button
          v-for="pc in platformCategories"
          :key="pc.id"
          @click="activePlatformId = pc.id"
          :class="[
            'px-5 py-3 text-sm font-medium border-b-2 transition-colors',
            activePlatformId === pc.id
              ? 'border-blue-600 text-blue-600'
              : 'border-transparent text-gray-500 hover:text-gray-700'
          ]"
        >{{ pc.name }}</button>
      </div>
    </div>

    <div class="p-6">
      <div class="flex justify-between items-center mb-4">
        <p class="text-sm text-gray-500">
          当前大类：<span class="font-medium text-gray-700">{{ activePlatformName }}</span>
          下共 {{ subCategories.length }} 个分类
        </p>
        <button
          @click="handleAdd"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors"
        >+ 新增分类</button>
      </div>

      <!-- 加载中 -->
      <div v-if="loading" class="text-center py-12 text-gray-400 text-sm">加载中...</div>

      <!-- 空状态 -->
      <div v-else-if="!subCategories.length" class="text-center py-12 text-gray-400 text-sm">
        暂无分类，点击「新增分类」添加
      </div>

      <!-- 分类列表 -->
      <div v-else class="divide-y divide-gray-100 border border-gray-100 rounded-lg overflow-hidden">
        <div
          v-for="cat in subCategories"
          :key="cat.id"
          class="flex items-center justify-between px-4 py-3 hover:bg-gray-50"
        >
          <div class="flex items-center gap-3">
            <span class="text-sm font-medium text-gray-800">{{ cat.name }}</span>
            <span v-if="cat.status === 0" class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded">禁用</span>
          </div>
          <div class="flex items-center gap-3 text-sm">
            <span class="text-gray-400">排序 {{ cat.sort }}</span>
            <button @click="handleEdit(cat)" class="text-blue-600 hover:text-blue-800">编辑</button>
            <button @click="handleDelete(cat)" class="text-red-500 hover:text-red-700">删除</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- 新增/编辑弹窗 -->
  <div
    v-if="dialogVisible"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
    @click.self="dialogVisible = false"
  >
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm mx-4">
      <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
        <h3 class="text-base font-semibold text-gray-800">{{ dialogTitle }}</h3>
        <button @click="dialogVisible = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
      </div>
      <div class="px-6 py-5 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">所属大类</label>
          <div class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-600">
            {{ activePlatformName }}
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">分类名称 <span class="text-red-500">*</span></label>
          <input
            v-model="formData.name"
            type="text"
            placeholder="请输入分类名称"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <p v-if="nameError" class="mt-1 text-xs text-red-500">{{ nameError }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">排序</label>
          <input
            v-model.number="formData.sort"
            type="number"
            min="0"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
          <p class="mt-1 text-xs text-gray-400">数字越大越靠前</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">状态</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" :value="1" v-model="formData.status" />
              <span class="text-sm">启用</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" :value="0" v-model="formData.status" />
              <span class="text-sm">禁用</span>
            </label>
          </div>
        </div>
      </div>
      <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100">
        <button @click="dialogVisible = false" class="px-4 py-2 text-sm text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50">取消</button>
        <button @click="handleSubmit" :disabled="submitting" class="px-4 py-2 text-sm text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50">
          {{ submitting ? '提交中...' : '确定' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import {
  getPlatformCategories,
  getMerchantCategories,
  createMerchantCategory,
  updateMerchantCategory,
  deleteMerchantCategory,
} from '@/shared/api/index.js'

const toast = useToast()
const confirm = useConfirm()

const platformCategories = ref([])
const activePlatformId = ref(0)
const subCategories = ref([])
const loading = ref(false)
const dialogVisible = ref(false)
const dialogTitle = ref('新增分类')
const submitting = ref(false)
const nameError = ref('')

const formData = reactive({ id: null, name: '', sort: 0, status: 1 })

const activePlatformName = computed(
  () => platformCategories.value.find(p => p.id === activePlatformId.value)?.name || ''
)

const loadPlatformCategories = async () => {
  const res = await getPlatformCategories()
  if (res.data.code === 0) {
    platformCategories.value = res.data.data.list || []
    if (platformCategories.value.length && !activePlatformId.value) {
      activePlatformId.value = platformCategories.value[0].id
    }
  }
}

const loadSubCategories = async () => {
  if (!activePlatformId.value) return
  loading.value = true
  try {
    const res = await getMerchantCategories({ platform_id: activePlatformId.value })
    subCategories.value = res.data.code === 0 ? (res.data.data?.list || []) : []
  } catch {
    subCategories.value = []
  } finally {
    loading.value = false
  }
}

watch(activePlatformId, () => loadSubCategories())

const handleAdd = () => {
  dialogTitle.value = '新增分类'
  formData.id = null
  formData.name = ''
  formData.sort = 0
  formData.status = 1
  nameError.value = ''
  dialogVisible.value = true
}

const handleEdit = (row) => {
  dialogTitle.value = '编辑分类'
  formData.id = row.id
  formData.name = row.name
  formData.sort = row.sort
  formData.status = row.status
  nameError.value = ''
  dialogVisible.value = true
}

const handleDelete = async (row) => {
  try { await confirm.show(`确定删除「${row.name}」吗？`, '提示') } catch { return }
  try {
    const res = await deleteMerchantCategory(row.id)
    if (res.data.code === 0) {
      toast.success('删除成功')
      loadSubCategories()
    } else {
      toast.error(res.data.msg || '删除失败')
    }
  } catch {
    toast.error('删除失败')
  }
}

const handleSubmit = async () => {
  if (!formData.name.trim()) { nameError.value = '请输入分类名称'; return }
  nameError.value = ''
  submitting.value = true
  try {
    let res
    if (formData.id) {
      res = await updateMerchantCategory(formData.id, { name: formData.name, sort: formData.sort, status: formData.status })
    } else {
      res = await createMerchantCategory({ name: formData.name, sort: formData.sort, status: formData.status, platform_id: activePlatformId.value })
    }
    if (res.data.code === 0) {
      toast.success('操作成功')
      dialogVisible.value = false
      loadSubCategories()
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  await loadPlatformCategories()
  await loadSubCategories()
})
</script>
