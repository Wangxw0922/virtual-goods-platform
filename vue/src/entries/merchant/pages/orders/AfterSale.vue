<template>
  <div class="bg-white rounded-xl shadow-sm">
    <div class="p-6 border-b border-gray-100">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">售后管理</h2>
      <div class="flex flex-wrap gap-3">
        <UiSelect
          v-model="status"
          :options="statusOptions"
          placeholder="状态"
          class="w-36"
        />
        <button
          @click="loadComplaints"
          class="px-4 h-[38px] py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg transition-colors"
        >
          查询
        </button>
      </div>
    </div>

    <div class="p-6">
      <UiTable :columns="columns" :data="complaints" :loading="loading">
        <template #order_sn="{ row }">{{ row.order?.order_sn || '-' }}</template>
        <template #type="{ row }">
          <UiBadge :type="typeTag(row.type)" :text="typeText(row.type)" />
        </template>
        <template #status="{ row }">
          <UiBadge :type="getStatusType(row.status)" :text="getStatusText(row.status)" />
        </template>
        <template #actions="{ row }">
          <div class="flex items-center gap-2">
            <button @click="viewDetail(row)" class="text-blue-600 hover:text-blue-800 text-sm">详情</button>
            <button @click="openChat(row)" class="text-green-600 hover:text-green-800 text-sm">协商</button>
            <button
              v-if="row.status <= 1"
              @click="handleClose(row)"
              class="text-red-600 hover:text-red-800 text-sm"
            >关闭</button>
          </div>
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

  <!-- 详情对话框 -->
  <UiModal v-model="showDetailDialog" title="售后详情">
    <dl v-if="currentComplaint" class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
      <div>
        <dt class="text-gray-500">售后ID</dt>
        <dd class="font-medium text-gray-800 mt-0.5">{{ currentComplaint.id }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">订单号</dt>
        <dd class="font-medium text-gray-800 mt-0.5">{{ currentComplaint.order?.order_sn }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">类型</dt>
        <dd class="mt-0.5">{{ typeText(currentComplaint.type) }}</dd>
      </div>
      <div>
        <dt class="text-gray-500">状态</dt>
        <dd class="mt-0.5">{{ getStatusText(currentComplaint.status) }}</dd>
      </div>
      <div class="col-span-2">
        <dt class="text-gray-500">原因</dt>
        <dd class="font-medium text-gray-800 mt-0.5">{{ currentComplaint.reason }}</dd>
      </div>
      <div class="col-span-2">
        <dt class="text-gray-500">平台备注</dt>
        <dd class="font-medium text-gray-800 mt-0.5">{{ currentComplaint.admin_remark || '-' }}</dd>
      </div>
    </dl>
  </UiModal>

  <!-- 协商消息对话框 -->
  <UiModal v-model="showChatDialog" title="协商历史" width="600px">
    <div class="flex flex-col" style="height: 480px;">
      <!-- 消息列表 -->
      <div ref="msgListRef" class="flex-1 overflow-y-auto space-y-3 pr-1 mb-4">
        <div v-if="messagesLoading" class="text-center text-gray-400 py-8 text-sm">加载中...</div>
        <div v-else-if="messages.length === 0" class="text-center text-gray-400 py-8 text-sm">暂无协商记录</div>
        <div v-else v-for="msg in messages" :key="msg.id"
          :class="['flex gap-3', msg.sender_type === 2 ? 'flex-row-reverse' : '']">
          <!-- 头像 -->
          <div :class="['w-8 h-8 rounded-full flex items-center justify-center text-xs font-medium flex-shrink-0',
            msg.sender_type === 1 ? 'bg-gray-200 text-gray-600' :
            msg.sender_type === 2 ? 'bg-blue-500 text-white' : 'bg-red-100 text-red-600']">
            {{ msg.sender_type === 1 ? '买' : msg.sender_type === 2 ? '商' : '管' }}
          </div>
          <!-- 气泡 -->
          <div :class="['max-w-xs lg:max-w-sm',
            msg.sender_type === 2 ? 'items-end' : 'items-start', 'flex flex-col']">
            <div class="text-xs text-gray-400 mb-1">{{ msg.created_at }}</div>
            <div :class="['px-3 py-2 rounded-lg text-sm leading-relaxed whitespace-pre-wrap',
              msg.sender_type === 2 ? 'bg-blue-500 text-white rounded-tr-none' : 'bg-gray-100 text-gray-800 rounded-tl-none']">
              {{ msg.content }}
            </div>
          </div>
        </div>
      </div>

      <!-- 输入框 -->
      <div v-if="currentComplaint && currentComplaint.status < 3" class="border-t border-gray-100 pt-3">
        <div class="flex gap-2">
          <UiTextarea v-model="newMessage" :rows="2" placeholder="输入回复内容..." class="flex-1" />
          <button @click="submitMessage" :disabled="sendingMsg || !newMessage.trim()"
            class="px-4 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm rounded-lg transition-colors self-stretch">
            {{ sendingMsg ? '发送中' : '发送' }}
          </button>
        </div>
      </div>
      <div v-else class="border-t border-gray-100 pt-3 text-center text-xs text-gray-400">该售后已结束，无法继续协商</div>
    </div>
  </UiModal>
</template>

<script setup>
import { ref, reactive, watch, onMounted, nextTick } from 'vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import {
  getMerchantAfterSaleList, closeAfterSale,
  getAfterSaleMessages, sendAfterSaleMessage,
} from '@/shared/api/index'

const toast = useToast()
const confirm = useConfirm()

const complaints = ref([])
const loading = ref(false)
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const showDetailDialog = ref(false)
const showChatDialog = ref(false)
const currentComplaint = ref(null)

const messages = ref([])
const messagesLoading = ref(false)
const newMessage = ref('')
const sendingMsg = ref(false)
const msgListRef = ref(null)

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待处理', value: 0 },
  { label: '处理中', value: 1 },
  { label: '平台仲裁中', value: 2 },
  { label: '已完成', value: 3 },
  { label: '已拒绝', value: 4 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '70px' },
  { prop: 'order_sn', label: '订单号', width: '180px' },
  { prop: 'type', label: '类型', width: '90px' },
  { prop: 'reason', label: '原因' },
  { prop: 'status', label: '状态', width: '110px' },
  { prop: 'created_at', label: '申请时间', width: '160px' },
  { prop: 'actions', label: '操作', width: '160px' },
]

watch(status, () => loadComplaints())
watch(page, () => loadComplaints())

const getStatusType = (s) => ({ 0: 'warning', 1: 'info', 2: 'danger', 3: 'success', 4: 'default' }[s] || 'default')
const getStatusText = (s) => ({ 0: '待处理', 1: '处理中', 2: '平台仲裁中', 3: '已完成', 4: '已拒绝' }[s] || String(s))
const typeText = (t) => ({ 1: '退款', 2: '换货', 3: '投诉' }[t] || String(t))
const typeTag = (t) => ({ 1: 'warning', 2: 'info', 3: 'danger' }[t] || 'default')

const loadComplaints = async () => {
  loading.value = true
  try {
    const res = await getMerchantAfterSaleList({
      page: page.value,
      page_size: pageSize.value,
      status: status.value,
    })
    if (res.data.code === 0) {
      complaints.value = res.data.data
      total.value = res.data.pagination?.total || 0
    }
  } catch {
    // ignore
  } finally {
    loading.value = false
  }
}

const viewDetail = (row) => {
  currentComplaint.value = row
  showDetailDialog.value = true
}

const openChat = async (row) => {
  currentComplaint.value = row
  messages.value = []
  newMessage.value = ''
  showChatDialog.value = true
  await loadMessages(row.id)
}

const loadMessages = async (id) => {
  messagesLoading.value = true
  try {
    const res = await getAfterSaleMessages(id)
    if (res.data.code === 0) {
      messages.value = res.data.data || []
      await nextTick()
      scrollToBottom()
    }
  } catch {
    // ignore
  } finally {
    messagesLoading.value = false
  }
}

const scrollToBottom = () => {
  if (msgListRef.value) {
    msgListRef.value.scrollTop = msgListRef.value.scrollHeight
  }
}

const submitMessage = async () => {
  if (!newMessage.value.trim() || !currentComplaint.value) return
  sendingMsg.value = true
  try {
    const res = await sendAfterSaleMessage(currentComplaint.value.id, { content: newMessage.value.trim() })
    if (res.data.code === 0) {
      newMessage.value = ''
      await loadMessages(currentComplaint.value.id)
      loadComplaints()
    } else {
      toast.error(res.data.msg || '发送失败')
    }
  } catch {
    toast.error('发送失败')
  } finally {
    sendingMsg.value = false
  }
}

const handleClose = async (row) => {
  try {
    await confirm.show('确定关闭该售后申请？', '提示')
  } catch {
    return
  }
  try {
    const res = await closeAfterSale(row.id)
    if (res.data.code === 0) {
      toast.success('已关闭')
      loadComplaints()
    } else {
      toast.error(res.data.msg)
    }
  } catch {
    // ignore
  }
}

onMounted(() => {
  loadComplaints()
})
</script>
