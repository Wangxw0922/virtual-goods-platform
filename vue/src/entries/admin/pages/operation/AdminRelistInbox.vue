<script setup>
import { ref, onMounted } from 'vue'
import { getAdminRelistNotices, getAdminNoticeUnreadCount, markAdminNoticesRead } from '@/shared/api'
import { useAdminStore } from '@/shared/stores/admin'
import { useToast } from '@/shared/composables/useToast'
import { useRouter } from 'vue-router'

const toast = useToast()
const adminStore = useAdminStore()
const router = useRouter()

const list = ref([])
const loading = ref(false)
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)
const filterRead = ref(-1) // -1=全部, 0=未读, 1=已读

const filterOptions = [
  { label: '全部', value: -1 },
  { label: '未读', value: 0 },
  { label: '已读', value: 1 },
]

const loadList = async () => {
  loading.value = true
  try {
    const params = { page: page.value, page_size: pageSize.value }
    if (filterRead.value >= 0) params.is_read = filterRead.value
    const res = await getAdminRelistNotices(params)
    if (res.data.code === 0) {
      list.value = res.data.data.list || []
      total.value = res.data.data.total || 0
    }
  } catch {
    toast.error('加载失败')
  } finally {
    loading.value = false
  }
}

const handleFilterChange = () => {
  page.value = 1
  loadList()
}

const markAllRead = async () => {
  try {
    await markAdminNoticesRead([])
    toast.success('已全部标记为已读')
    await loadList()
    await adminStore.fetchUnreadCount()
  } catch {
    toast.error('操作失败')
  }
}

const markOneRead = async (item) => {
  if (item.is_read) return
  try {
    await markAdminNoticesRead([item.id])
    item.is_read = 1
    await adminStore.fetchUnreadCount()
  } catch {}
}

const goToGoods = (goodsId) => {
  router.push({ path: '/goods', query: { status: 0 } })
}

const formatTime = (t) => t ? String(t).replace('T', ' ').slice(0, 16) : '-'
const totalPages = () => Math.ceil(total.value / pageSize.value)

onMounted(loadList)
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <!-- 标题栏 -->
    <div class="flex items-center justify-between mb-4">
      <div class="flex items-center gap-3">
        <h2 class="text-xl font-semibold text-gray-900">上架申请通知</h2>
        <span v-if="adminStore.unreadCount > 0"
          class="inline-flex items-center px-2 py-0.5 bg-red-100 text-red-600 text-xs font-medium rounded-full">
          {{ adminStore.unreadCount }} 条未读
        </span>
      </div>
      <div class="flex items-center gap-3">
        <!-- 筛选 -->
        <select
          v-model="filterRead"
          @change="handleFilterChange"
          class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
          <option v-for="opt in filterOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
        <!-- 全部已读 -->
        <button
          @click="markAllRead"
          class="px-4 py-1.5 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition-colors"
        >
          全部已读
        </button>
      </div>
    </div>

    <!-- 加载中 -->
    <div v-if="loading" class="text-center py-16 text-gray-400">加载中...</div>

    <!-- 空状态 -->
    <div v-else-if="!list.length" class="text-center py-16 text-gray-400">
      <svg class="mx-auto w-12 h-12 mb-3 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
      </svg>
      暂无通知
    </div>

    <!-- 通知列表 -->
    <div v-else class="divide-y divide-gray-50">
      <div
        v-for="item in list"
        :key="item.id"
        @click="markOneRead(item)"
        class="flex items-start gap-4 py-4 px-3 rounded-lg transition-colors cursor-pointer"
        :class="item.is_read ? 'hover:bg-gray-50' : 'bg-blue-50/60 hover:bg-blue-50'"
      >
        <!-- 未读圆点 -->
        <div class="flex-shrink-0 mt-1.5">
          <span
            class="block w-2 h-2 rounded-full"
            :class="item.is_read ? 'bg-gray-200' : 'bg-blue-500'"
          />
        </div>

        <!-- 内容 -->
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-gray-900 truncate">{{ item.title }}</p>
          <p class="mt-0.5 text-xs text-gray-500">{{ item.content }}</p>
          <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-400">
            <span v-if="item.shop_name">商家：<span class="text-gray-600">{{ item.shop_name }}</span></span>
            <span v-if="item.goods_name">商品：<span class="text-gray-600">{{ item.goods_name }}</span></span>
            <span>{{ formatTime(item.created_at) }}</span>
          </div>
        </div>

        <!-- 操作按钮 -->
        <div class="flex-shrink-0">
          <button
            @click.stop="goToGoods(item.goods_id)"
            class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors"
          >
            去审核
          </button>
        </div>
      </div>
    </div>

    <!-- 分页 -->
    <div v-if="totalPages() > 1" class="mt-4 flex justify-center gap-2">
      <button
        v-for="p in totalPages()"
        :key="p"
        @click="page = p; loadList()"
        :class="['w-8 h-8 text-sm rounded', p === page ? 'bg-blue-600 text-white' : 'border border-gray-300 text-gray-600 hover:bg-gray-50']"
      >{{ p }}</button>
    </div>
  </div>
</template>
