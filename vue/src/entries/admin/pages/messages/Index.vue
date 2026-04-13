<script setup>
import { ref, onMounted } from 'vue'
import { getAdminMessages, sendAdminMessage, searchMerchantsForMessage } from '@/shared/api'
import { useToast } from '@/shared/composables/useToast'

const toast = useToast()

// ---- 发送表单 ----
const sendForm = ref({ merchant_id: null, merchant_name: '', title: '', content: '' })
const sending = ref(false)
const merchantOptions = ref([])
const merchantSearchLoading = ref(false)

const searchMerchants = async (keyword) => {
  if (!keyword) { merchantOptions.value = []; return }
  merchantSearchLoading.value = true
  try {
    const res = await searchMerchantsForMessage(keyword)
    if (res.data.code === 0) {
      merchantOptions.value = res.data.data || []
    }
  } catch {}
  finally { merchantSearchLoading.value = false }
}

const selectMerchant = (item) => {
  sendForm.value.merchant_id = item.id
  sendForm.value.merchant_name = item.shop_name
  merchantOptions.value = []
}

const submitSend = async () => {
  if (!sendForm.value.merchant_id) { toast.error('请选择商户'); return }
  if (!sendForm.value.title.trim()) { toast.error('请填写消息标题'); return }
  if (!sendForm.value.content.trim()) { toast.error('请填写消息内容'); return }
  sending.value = true
  try {
    const res = await sendAdminMessage({
      merchant_id: sendForm.value.merchant_id,
      title: sendForm.value.title.trim(),
      content: sendForm.value.content.trim(),
    })
    if (res.data.code === 0) {
      toast.success('发送成功')
      sendForm.value = { merchant_id: null, merchant_name: '', title: '', content: '' }
      loadMessages()
    } else {
      toast.error(res.data.msg || '发送失败')
    }
  } catch {
    toast.error('发送失败')
  } finally {
    sending.value = false
  }
}

// ---- 已发送列表 ----
const msgList = ref([])
const listLoading = ref(false)
const page = ref(1)
const pageSize = ref(20)
const total = ref(0)
const filterType = ref(0)

const typeOptions = [
  { label: '全部类型', value: 0 },
  { label: '商品下架通知', value: 1 },
  { label: '管理员消息', value: 2 },
]

const loadMessages = async () => {
  listLoading.value = true
  try {
    const res = await getAdminMessages({
      page: page.value,
      page_size: pageSize.value,
      type: filterType.value || undefined,
    })
    if (res.data.code === 0) {
      msgList.value = res.data.data.list || []
      total.value = res.data.data.total || 0
    }
  } catch {}
  finally { listLoading.value = false }
}

const handleTypeChange = () => {
  page.value = 1
  loadMessages()
}

const handlePageChange = (p) => {
  page.value = p
  loadMessages()
}

const formatTime = (t) => t ? t.replace('T', ' ').slice(0, 16) : '-'

onMounted(loadMessages)
</script>

<template>
  <div class="space-y-6">
    <!-- 发送表单 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">发送站内信</h2>
      <div class="space-y-4 max-w-xl">
        <!-- 商户选择 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">收件商户 <span class="text-red-500">*</span></label>
          <div class="relative">
            <input
              v-model="sendForm.merchant_name"
              @input="searchMerchants(sendForm.merchant_name)"
              placeholder="输入商户名称搜索"
              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
            <div
              v-if="merchantOptions.length"
              class="absolute z-10 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-48 overflow-y-auto"
            >
              <div
                v-for="m in merchantOptions"
                :key="m.id"
                @click="selectMerchant(m)"
                class="px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 cursor-pointer"
              >{{ m.shop_name }}</div>
            </div>
          </div>
        </div>

        <!-- 标题 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">消息标题 <span class="text-red-500">*</span></label>
          <input
            v-model="sendForm.title"
            placeholder="请输入消息标题"
            maxlength="200"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <!-- 内容 -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">消息内容 <span class="text-red-500">*</span></label>
          <textarea
            v-model="sendForm.content"
            rows="5"
            placeholder="请输入消息内容"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
          />
        </div>

        <button
          @click="submitSend"
          :disabled="sending"
          class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg disabled:opacity-50 transition-colors"
        >{{ sending ? '发送中...' : '发 送' }}</button>
      </div>
    </div>

    <!-- 已发送列表 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-800">已发送记录</h2>
        <select
          v-model="filterType"
          @change="handleTypeChange"
          class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
          <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
      </div>

      <div v-if="listLoading" class="text-center py-10 text-gray-400">加载中...</div>
      <div v-else-if="!msgList.length" class="text-center py-10 text-gray-400">暂无记录</div>
      <div v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-100 text-left text-gray-500">
              <th class="pb-3 pr-4 font-medium">商户</th>
              <th class="pb-3 pr-4 font-medium">标题</th>
              <th class="pb-3 pr-4 font-medium">类型</th>
              <th class="pb-3 pr-4 font-medium">操作管理员</th>
              <th class="pb-3 font-medium">发送时间</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="msg in msgList" :key="msg.id" class="hover:bg-gray-50 transition-colors">
              <td class="py-3 pr-4 text-gray-700">{{ msg.merchant_name || '-' }}</td>
              <td class="py-3 pr-4 text-gray-900 max-w-xs truncate">{{ msg.title }}</td>
              <td class="py-3 pr-4">
                <span :class="['px-2 py-0.5 rounded text-xs', msg.type === 1 ? 'bg-orange-100 text-orange-700' : 'bg-blue-100 text-blue-700']">
                  {{ msg.type_label }}
                </span>
              </td>
              <td class="py-3 pr-4 text-gray-600">{{ msg.admin_name || '-' }}</td>
              <td class="py-3 text-gray-400">{{ formatTime(msg.created_at) }}</td>
            </tr>
          </tbody>
        </table>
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
</template>
