<template>
  <div class="page-card">
    <h2 class="page-title">我的订单</h2>

    <div class="filter-bar">
      <select v-model="status" class="form-select" @change="loadOrders">
        <option value="">全部状态</option>
        <option :value="0">待支付</option>
        <option :value="1">已支付待发货</option>
        <option :value="2">已发货</option>
        <option :value="3">已完成</option>
        <option :value="4">已关闭</option>
        <option :value="5">申诉中</option>
      </select>
    </div>

    <div v-if="loading" class="loading-tip">加载中...</div>

    <table class="data-table" v-else-if="orders.length > 0">
      <thead>
        <tr>
          <th>订单号</th>
          <th>商品</th>
          <th style="width:60px">数量</th>
          <th style="width:90px">金额</th>
          <th style="width:90px">状态</th>
          <th style="width:150px">下单时间</th>
          <th style="width:160px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in orders" :key="row.id">
          <td class="mono text-sm">{{ row.order_sn }}</td>
          <td>{{ row.goods_name }}</td>
          <td>{{ row.quantity }}</td>
          <td>¥{{ row.amount }}</td>
          <td>
            <span :class="['status-badge', `status-${getStatusType(row.status)}`]">{{ getStatusText(row.status) }}</span>
          </td>
          <td class="text-gray text-sm">{{ row.created_at }}</td>
          <td>
            <div class="action-group">
              <button class="btn-link" @click="viewDetail(row)">详情</button>
              <button class="btn-link text-warning" v-if="row.status === 0" @click="pay(row)">去支付</button>
              <button class="btn-link text-danger" v-if="row.status === 0" @click="cancel(row)">取消</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-else class="empty-state">
      <span>📋</span>
      <p>暂无订单</p>
    </div>

    <div class="pagination-wrap" v-if="total > pageSize">
      <UiPagination
        v-model:currentPage="page"
        v-model:pageSize="pageSize"
        :total="total"
        @update:currentPage="loadOrders"
      />
    </div>

    <!-- 支付方式弹窗 -->
    <div v-if="payDialogVisible" class="modal-overlay" @click.self="payDialogVisible = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">选择支付方式</span>
          <button class="modal-close" @click="payDialogVisible = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="pay-order-info" v-if="currentPayOrder">
            <p>订单号：<strong>{{ currentPayOrder.order_sn }}</strong></p>
            <p>商品：{{ currentPayOrder.goods_name }}</p>
            <p>金额：<strong class="text-danger">¥{{ currentPayOrder.amount }}</strong></p>
          </div>
          <div class="pay-channels">
            <div
              v-for="ch in payChannels"
              :key="ch.value"
              class="pay-channel-item"
              :class="{ active: selectedChannel === ch.value }"
              @click="selectedChannel = ch.value"
            >
              <span class="channel-icon">{{ ch.icon }}</span>
              <span class="channel-label">{{ ch.label }}</span>
              <span class="check-icon" v-if="selectedChannel === ch.value">✓</span>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-secondary" @click="payDialogVisible = false">取消</button>
          <button class="btn-primary" :disabled="payLoading" @click="confirmPay">
            {{ payLoading ? '处理中...' : '确认支付' }}
          </button>
        </div>
      </div>
    </div>

    <!-- 微信二维码弹窗 -->
    <div v-if="wechatQrDialogVisible" class="modal-overlay" @click.self="wechatQrDialogVisible = false">
      <div class="modal-box" style="max-width: 320px">
        <div class="modal-header">
          <span class="modal-title">微信扫码支付</span>
          <button class="modal-close" @click="wechatQrDialogVisible = false">✕</button>
        </div>
        <div class="modal-body" style="text-align: center">
          <img :src="wechatQrUrl" alt="微信支付二维码" style="width: 200px; height: 200px; border: 1px solid #eee; border-radius: 4px" />
          <p style="margin-top: 12px; color: #666; font-size: 14px">请使用微信扫描二维码完成支付</p>
        </div>
        <div class="modal-footer">
          <button class="btn-primary" @click="() => { wechatQrDialogVisible = false; loadOrders() }">我已完成支付</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { getMyOrders, cancelOrder, createPayment } from '@/shared/api'
import UiPagination from '@/shared/components/ui/UiPagination.vue'

const router = useRouter()
const toast = useToast()
const orders = ref([])
const loading = ref(false)
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const payDialogVisible = ref(false)
const payLoading = ref(false)
const currentPayOrder = ref(null)
const selectedChannel = ref('alipay')
const wechatQrUrl = ref('')
const wechatQrDialogVisible = ref(false)

const payChannels = [
  { label: '支付宝', value: 'alipay', icon: '💳' },
  { label: '微信支付', value: 'wechat', icon: '💚' },
  { label: '余额支付', value: 'balance', icon: '💰' },
]

const getStatusType = (s) => ({ 0: 'warning', 1: 'primary', 2: 'primary', 3: 'success', 4: 'info', 5: 'danger' })[s] ?? 'info'
const getStatusText = (s) => ({ 0: '待支付', 1: '已支付待发货', 2: '已发货', 3: '已完成', 4: '已关闭', 5: '申诉中' })[s] ?? String(s)

const loadOrders = async () => {
  loading.value = true
  try {
    const data = await getMyOrders({ page: page.value, page_size: pageSize.value, status: status.value || undefined })
    orders.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    console.error('Failed to load orders:', error)
  } finally {
    loading.value = false
  }
}

const viewDetail = (row) => router.push(`/orders?sn=${row.order_sn}`)

const pay = (row) => {
  currentPayOrder.value = row
  selectedChannel.value = 'alipay'
  wechatQrUrl.value = ''
  payDialogVisible.value = true
}

const confirmPay = async () => {
  if (!currentPayOrder.value) return
  payLoading.value = true
  try {
    const data = await createPayment(currentPayOrder.value.id, selectedChannel.value)
    payDialogVisible.value = false
    if (selectedChannel.value === 'alipay') {
      const payUrl = data?.pay_url || data?.url
      if (payUrl) { window.open(payUrl, '_blank'); toast.success('已跳转支付宝，请完成支付') }
      else toast.error('获取支付链接失败，请重试')
    } else if (selectedChannel.value === 'wechat') {
      const qrUrl = data?.qr_url || data?.code_url || data?.qrcode
      if (qrUrl) { wechatQrUrl.value = qrUrl; wechatQrDialogVisible.value = true }
      else toast.error('获取微信二维码失败，请重试')
    } else if (selectedChannel.value === 'balance') {
      toast.success('余额支付成功！')
      loadOrders()
    }
  } catch (error) {
    console.error('Payment failed:', error)
    toast.error('发起支付失败，请稍后重试')
  } finally {
    payLoading.value = false
  }
}

const cancel = async (row) => {
  try {
    await cancelOrder(row.id)
    toast.success('订单已取消')
    loadOrders()
  } catch (error) {
    console.error('Cancel failed:', error)
  }
}

onMounted(() => loadOrders())
</script>

<style scoped>
.page-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.page-title {
  font-size: 18px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 20px;
}

.filter-bar {
  margin-bottom: 20px;
}

.form-select {
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  color: #374151;
  background: #fff;
  outline: none;
  cursor: pointer;
  width: 160px;
}

.loading-tip {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.data-table th {
  background: #f9fafb;
  padding: 10px 12px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 1px solid #e5e7eb;
}

.data-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #f3f4f6;
  color: #374151;
}

.data-table tr:last-child td { border-bottom: none; }

.mono { font-family: monospace; }
.text-sm { font-size: 12px; }
.text-gray { color: #6b7280; }

.status-badge {
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 4px;
  font-weight: 500;
}

.status-success { background: #dcfce7; color: #15803d; }
.status-warning { background: #fef9c3; color: #854d0e; }
.status-info { background: #f3f4f6; color: #4b5563; }
.status-primary { background: #dbeafe; color: #1d4ed8; }
.status-danger { background: #fee2e2; color: #dc2626; }

.action-group {
  display: flex;
  gap: 8px;
  align-items: center;
}

.btn-link {
  background: none;
  border: none;
  color: #3b7fef;
  cursor: pointer;
  font-size: 12px;
  padding: 0;
}

.text-warning { color: #d97706; }
.text-danger { color: #ef4444; }

.empty-state {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
  font-size: 32px;
}

.empty-state p { font-size: 14px; margin-top: 8px; }

.pagination-wrap {
  margin-top: 20px;
  display: flex;
  justify-content: center;
}

/* Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-box {
  background: #fff;
  border-radius: 10px;
  width: 420px;
  max-width: calc(100vw - 32px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-title { font-size: 15px; font-weight: 600; color: #1a1f3c; }

.modal-close {
  background: none;
  border: none;
  cursor: pointer;
  font-size: 15px;
  color: #9ca3af;
}

.modal-body { padding: 20px; }

.modal-footer {
  padding: 14px 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.pay-order-info {
  background: #f9f9f9;
  border-radius: 6px;
  padding: 12px 14px;
  margin-bottom: 14px;
  font-size: 14px;
  line-height: 1.8;
  color: #555;
}

.pay-order-info p { margin: 0; }

.pay-channels {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.pay-channel-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 14px;
  border: 1.5px solid #e4e7ed;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
  position: relative;
}

.pay-channel-item:hover { border-color: #3b7fef; background: #f0f7ff; }
.pay-channel-item.active { border-color: #3b7fef; background: #eff6ff; }

.channel-icon { font-size: 20px; }
.channel-label { font-size: 14px; font-weight: 500; color: #374151; }

.check-icon {
  margin-left: auto;
  color: #3b7fef;
  font-size: 16px;
  font-weight: 700;
}

.btn-primary {
  padding: 9px 20px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-primary:hover:not(:disabled) { background: #2d6fd9; }
.btn-primary:disabled { opacity: 0.65; cursor: not-allowed; }

.btn-secondary {
  padding: 9px 20px;
  background: #fff;
  color: #374151;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
}

.btn-secondary:hover { background: #f9fafb; }
</style>
