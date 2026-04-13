<script setup>
import { ref, onMounted, inject } from 'vue'
import { useRouter } from 'vue-router'
import { getMerchantMessages, markMessagesRead, deleteMerchantMessages } from '@/shared/api'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'

const toast = useToast()
const confirm = useConfirm()
const router = useRouter()
const resetPolling = inject('resetPolling', () => {})

const messages = ref([])
const loading = ref(false)
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)
const selectedIds = ref([])
const activeMsg = ref(null)
const drawerVisible = ref(false)

const typeLabel = (type) => ({ 1: '商品下架通知', 2: '管理员消息', 3: '商品上架通知', 4: '重新上架拒绝' }[type] || '系统消息')

const loadMessages = async () => {
  loading.value = true
  try {
    const res = await getMerchantMessages({ page: page.value, page_size: pageSize.value })
    if (res.data.code === 0) {
      messages.value = res.data.data.list || []
      total.value = res.data.data.total || 0
    }
  } catch {}
  finally { loading.value = false }
}

const openMessage = async (msg) => {
  activeMsg.value = msg
  drawerVisible.value = true
  if (!msg.is_read) {
    try {
      await markMessagesRead([msg.id])
      msg.is_read = 1
      resetPolling()
    } catch {}
  }
}

const markAllRead = async () => {
  try {
    await markMessagesRead([])
    messages.value.forEach(m => m.is_read = 1)
    resetPolling()
    toast.success('已全部标记已读')
  } catch {
    toast.error('操作失败')
  }
}

const batchDelete = async () => {
  if (!selectedIds.value.length) return
  try {
    await confirm.show(`确定删除选中的 ${selectedIds.value.length} 条消息？`, '确认删除')
  } catch { return }
  try {
    const res = await deleteMerchantMessages(selectedIds.value)
    if (res.data.code === 0) {
      toast.success('已删除')
      selectedIds.value = []
      loadMessages()
      resetPolling()
    } else {
      toast.error(res.data.msg || '删除失败')
    }
  } catch {
    toast.error('操作失败')
  }
}

const toggleSelect = (id) => {
  const idx = selectedIds.value.indexOf(id)
  if (idx >= 0) selectedIds.value.splice(idx, 1)
  else selectedIds.value.push(id)
}

const toggleSelectAll = () => {
  if (selectedIds.value.length === messages.value.length) {
    selectedIds.value = []
  } else {
    selectedIds.value = messages.value.map(m => m.id)
  }
}

const goToEdit = (msg) => {
  drawerVisible.value = false
  router.push(`/goods/edit/${msg.goods_id}`)
}

const handlePageChange = (p) => {
  page.value = p
  loadMessages()
}

const formatTime = (t) => t ? t.replace('T', ' ').slice(0, 16) : '-'

onMounted(loadMessages)
</script>

<template>
  <div class="bg-white rounded-xl shadow-sm">
    <div class="p-6 border-b border-gray-100 flex items-center justify-between">
      <h2 class="text-lg font-semibold text-gray-800">消息中心</h2>
      <div class="flex gap-2">
        <button
          @click="markAllRead"
          class="px-3 py-1.5 text-sm text-blue-600 border border-blue-300 hover:bg-blue-50 rounded-lg transition-colors"
        >全部标记已读</button>
        <button
          @click="batchDelete"
          :disabled="!selectedIds.length"
          class="px-3 py-1.5 text-sm text-red-600 border border-red-300 hover:bg-red-50 rounded-lg transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
        >批量删除 {{ selectedIds.length ? `(${selectedIds.length})` : '' }}</button>
      </div>
    </div>

    <div class="p-6">
      <!-- 加载中 -->
      <div v-if="loading" class="text-center py-12 text-gray-400">加载中...</div>

      <!-- 空状态 -->
      <div v-else-if="!messages.length" class="text-center py-12 text-gray-400">暂无消息</div>

      <!-- 消息列表 -->
      <div v-else class="divide-y divide-gray-100">
        <!-- 全选行 -->
        <div class="flex items-center gap-3 pb-2 mb-1">
          <input
            type="checkbox"
            :checked="selectedIds.length === messages.length && messages.length > 0"
            @change="toggleSelectAll"
            class="w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer"
          />
          <span class="text-xs text-gray-500">全选</span>
        </div>

        <div
          v-for="msg in messages"
          :key="msg.id"
          class="flex items-start gap-3 py-3 hover:bg-gray-50 cursor-pointer rounded-lg px-2 transition-colors"
        >
          <input
            type="checkbox"
            :checked="selectedIds.includes(msg.id)"
            @change.stop="toggleSelect(msg.id)"
            @click.stop
            class="mt-1 w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer flex-shrink-0"
          />
          <div class="flex-1 min-w-0" @click="openMessage(msg)">
            <div class="flex items-center gap-2 mb-0.5">
              <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ typeLabel(msg.type) }}</span>
              <span
                v-if="!msg.is_read"
                class="w-2 h-2 rounded-full bg-red-500 flex-shrink-0"
              />
            </div>
            <p :class="['text-sm truncate', msg.is_read ? 'text-gray-600' : 'font-semibold text-gray-900']">
              {{ msg.title }}
            </p>
            <p class="text-xs text-gray-400 mt-0.5">{{ formatTime(msg.created_at) }}</p>
          </div>
        </div>
      </div>

      <!-- 分页 -->
      <div v-if="total > pageSize" class="mt-4 flex justify-center gap-2">
        <button
          v-for="p in Math.ceil(total / pageSize)"
          :key="p"
          @click="handlePageChange(p)"
          :class="['w-8 h-8 text-sm rounded', p === page ? 'bg-blue-600 text-white' : 'border border-gray-300 text-gray-600 hover:bg-gray-50']"
        >{{ p }}</button>
      </div>
    </div>
  </div>

  <!-- 消息详情抽屉 -->
  <div v-if="drawerVisible" class="fixed inset-0 z-50 flex justify-end">
    <div class="absolute inset-0 bg-black/40" @click="drawerVisible = false" />
    <div class="relative w-full max-w-lg bg-white h-full shadow-2xl flex flex-col">
      <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
        <h3 class="text-base font-semibold text-gray-900">消息详情</h3>
        <button @click="drawerVisible = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
      </div>
      <div v-if="activeMsg" class="flex-1 overflow-y-auto p-6 space-y-4">
        <div>
          <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">{{ typeLabel(activeMsg.type) }}</span>
          <h4 class="mt-2 text-lg font-semibold text-gray-900">{{ activeMsg.title }}</h4>
          <p class="text-xs text-gray-400 mt-1">{{ formatTime(activeMsg.created_at) }}</p>
        </div>

        <div class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">{{ activeMsg.content }}</div>

        <!-- 下架原因 -->
        <div v-if="activeMsg.reason" class="bg-orange-50 border border-orange-200 rounded-lg p-4">
          <p class="text-xs font-semibold text-orange-700 mb-1">下架原因</p>
          <p class="text-sm text-orange-800">{{ activeMsg.reason }}</p>
        </div>

        <!-- 关联商品 -->
        <div v-if="activeMsg.goods_id" class="bg-gray-50 border border-gray-200 rounded-lg p-4">
          <p class="text-xs font-semibold text-gray-600 mb-1">关联商品</p>
          <p v-if="activeMsg.goods_name" class="text-sm text-gray-800">{{ activeMsg.goods_name }}</p>
          <p v-else class="text-sm text-gray-400">商品已删除</p>
        </div>

        <!-- 去修改商品并申请重新上架 -->
        <div v-if="activeMsg.type === 1 && activeMsg.goods_id && activeMsg.goods_name">
          <button
            @click="goToEdit(activeMsg)"
            class="w-full py-2 text-sm text-white bg-green-600 hover:bg-green-700 rounded-lg transition-colors"
          >
            去修改商品并申请上架
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
