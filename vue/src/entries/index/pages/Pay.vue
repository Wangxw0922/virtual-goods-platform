<template>
  <div class="pay-page">
    <div class="pay-container" v-if="order">
      <!-- 订单信息 -->
      <div class="pay-card order-info-card">
        <div class="order-header">
          <span class="success-icon">✅</span>
          <h2>订单创建成功</h2>
          <p class="order-sn">订单号：{{ order.order_sn }}</p>
        </div>
        <div class="divider"></div>
        <div class="order-detail">
          <div class="detail-row">
            <span class="label">商品名称</span>
            <span class="value">{{ order.goods_name }}</span>
          </div>
          <div class="detail-row">
            <span class="label">支付金额</span>
            <span class="value amount">¥{{ order.pay_amount }}</span>
          </div>
        </div>
      </div>

      <!-- 选择支付方式 -->
      <div class="pay-card payment-method-card" v-if="!paying && !paySuccess">
        <h3>选择支付方式</h3>
        <div class="payment-methods">
          <div
            v-for="method in paymentMethods"
            :key="method.channel"
            class="payment-method"
            :class="{ active: selectedChannel === method.channel }"
            @click="selectedChannel = method.channel"
          >
            <span class="method-icon">{{ method.emoji }}</span>
            <span class="method-name">{{ method.name }}</span>
            <span class="method-tag" v-if="method.channel === 'mock'">测试</span>
          </div>
        </div>
        <button class="btn-pay" :disabled="submitting" @click="handlePay">
          {{ submitting ? '处理中...' : `立即支付 ¥${order.pay_amount}` }}
        </button>
      </div>

      <!-- 支付中 -->
      <div class="pay-card paying-card" v-if="paying">
        <div class="paying-content">
          <span class="loading-spin">⏳</span>
          <h3>正在等待支付完成...</h3>
          <p>请在新打开的页面完成支付</p>
          <p class="tips">如果已完成支付，系统会自动检测</p>
          <div class="pay-actions">
            <button class="btn-primary" @click="checkPayStatus">我已支付</button>
            <button class="btn-secondary" @click="showCancelConfirm = true">取消支付</button>
          </div>
        </div>
      </div>

      <!-- 支付成功 -->
      <div class="pay-card success-card" v-if="paySuccess">
        <div class="success-content">
          <span class="success-big-icon">🎉</span>
          <h2>支付成功！</h2>
          <p v-if="orderInfo?.deliver_type === 1">卡密已自动发放，请查看下方</p>
          <p v-else>商家将尽快为您发货</p>

          <div class="cards-section" v-if="cards && cards.length > 0">
            <h3>您的卡密</h3>
            <div class="cards-list">
              <div v-for="(card, index) in cards" :key="index" class="card-item">
                <div class="card-header">
                  <span>卡密 #{{ index + 1 }}</span>
                  <button class="btn-copy-sm" @click="copyCard(card)">复制</button>
                </div>
                <div class="card-content">
                  <div class="card-row">
                    <span class="card-label">卡号：</span>
                    <span class="card-value">{{ card.card_no }}</span>
                  </div>
                  <div class="card-row" v-if="card.card_secret">
                    <span class="card-label">密码：</span>
                    <span class="card-value">{{ card.card_secret }}</span>
                  </div>
                </div>
              </div>
            </div>
            <button class="btn-primary" style="margin-top: 16px" @click="copyAllCards">复制全部卡密</button>
          </div>

          <div class="success-actions">
            <button class="btn-primary" @click="$router.push('/')">继续购物</button>
            <button class="btn-secondary" @click="$router.push('/orders')">查看订单</button>
          </div>
        </div>
      </div>
    </div>

    <!-- 加载中 -->
    <div v-else class="empty-state">
      <span>⏳</span>
      <p>加载订单信息...</p>
    </div>

    <!-- 取消确认弹窗 -->
    <div v-if="showCancelConfirm" class="modal-overlay" @click.self="showCancelConfirm = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">提示</span>
          <button class="modal-close" @click="showCancelConfirm = false">✕</button>
        </div>
        <div class="modal-body">确定要取消支付吗？</div>
        <div class="modal-footer">
          <button class="btn-secondary" @click="showCancelConfirm = false">继续支付</button>
          <button class="btn-danger" @click="cancelPay">确定取消</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { createPayment, checkPaymentStatus } from '@/shared/api'

const route = useRoute()
const router = useRouter()
const toast = useToast()

const order = ref(null)
const orderId = ref(null)
const selectedChannel = ref('mock')
const submitting = ref(false)
const paying = ref(false)
const paySuccess = ref(false)
const orderInfo = ref(null)
const cards = ref([])
const showCancelConfirm = ref(false)

let checkTimer = null

const paymentMethods = [
  { channel: 'mock', name: '模拟支付（测试）', emoji: '🪙' },
  { channel: 'alipay', name: '支付宝', emoji: '💳' },
  { channel: 'wechat', name: '微信支付', emoji: '💚' },
  { channel: 'epay', name: '易支付', emoji: '💰' },
  { channel: 'usdt', name: 'USDT', emoji: '₿' },
]

onMounted(() => {
  const { order_sn, order_id, amount, goods_name } = route.query
  if (!order_sn || !order_id) {
    toast.error('订单信息不完整')
    router.push('/')
    return
  }
  order.value = { order_sn, order_id, pay_amount: amount, goods_name: goods_name || '商品' }
  orderId.value = order_id
  startPolling()
})

onUnmounted(() => stopPolling())

const startPolling = () => {
  checkTimer = setInterval(() => {
    if (paying.value && !paySuccess.value) checkPayStatus()
  }, 3000)
}

const stopPolling = () => {
  if (checkTimer) { clearInterval(checkTimer); checkTimer = null }
}

const handlePay = async () => {
  if (!selectedChannel.value) { toast.warning('请选择支付方式'); return }
  submitting.value = true
  try {
    const result = await createPayment(orderId.value, selectedChannel.value)
    if (result.pay_type === 'redirect') {
      paying.value = true
      window.open(result.pay_url, '_blank')
    } else if (result.pay_type === 'qrcode') {
      toast.info('请使用微信/支付宝扫描二维码')
    }
  } catch (error) {
    console.error('Create payment failed:', error)
    toast.error('发起支付失败')
  } finally {
    submitting.value = false
  }
}

const checkPayStatus = async () => {
  try {
    const result = await checkPaymentStatus(order.value.order_sn)
    orderInfo.value = result
    if (result.is_paid) {
      paySuccess.value = true
      paying.value = false
      stopPolling()
      if (result.cards) cards.value = result.cards
      toast.success('支付成功！')
    }
  } catch (error) {
    console.error('Check payment status failed:', error)
  }
}

const cancelPay = () => {
  paying.value = false
  stopPolling()
  showCancelConfirm.value = false
}

const copyCard = (card) => {
  const text = card.card_secret ? `卡号：${card.card_no}\n密码：${card.card_secret}` : card.card_no
  navigator.clipboard.writeText(text).then(() => toast.success('已复制到剪贴板')).catch(() => toast.error('复制失败，请手动复制'))
}

const copyAllCards = () => {
  const text = cards.value.map((card, index) => {
    return card.card_secret
      ? `卡密 #${index + 1}\n卡号：${card.card_no}\n密码：${card.card_secret}`
      : `卡密 #${index + 1}\n卡号：${card.card_no}`
  }).join('\n\n')
  navigator.clipboard.writeText(text).then(() => toast.success('全部卡密已复制')).catch(() => toast.error('复制失败'))
}
</script>

<style scoped>
.pay-page {
  max-width: 600px;
  margin: 0 auto;
  padding: 40px 20px;
  min-height: calc(100vh - 200px);
}

.pay-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.pay-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}

.order-info-card { text-align: center; }

.order-header {
  padding: 12px 0 20px;
}

.success-icon {
  font-size: 44px;
  display: block;
  margin-bottom: 12px;
}

.order-header h2 {
  font-size: 20px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 8px;
}

.order-sn {
  color: #9ca3af;
  font-size: 13px;
}

.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 16px 0;
}

.order-detail { padding: 4px 0; }

.detail-row {
  display: flex;
  justify-content: space-between;
  padding: 10px 0;
  border-bottom: 1px solid #f3f4f6;
}

.detail-row:last-child { border-bottom: none; }

.label { color: #6b7280; font-size: 14px; }

.value { color: #1a1f3c; font-weight: 500; font-size: 14px; }

.amount { color: #ef4444; font-size: 18px; font-weight: 700; }

.payment-method-card h3 {
  margin-bottom: 18px;
  font-size: 16px;
  font-weight: 700;
  color: #1a1f3c;
}

.payment-methods {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}

.payment-method {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 18px 12px;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
  position: relative;
}

.payment-method:hover { border-color: #3b7fef; }

.payment-method.active {
  border-color: #3b7fef;
  background: #eff6ff;
}

.method-icon { font-size: 28px; margin-bottom: 6px; }

.method-name { font-size: 13px; color: #374151; }

.method-tag {
  position: absolute;
  top: 4px;
  right: 4px;
  background: #3b7fef;
  color: #fff;
  font-size: 10px;
  padding: 2px 5px;
  border-radius: 3px;
}

.btn-pay {
  width: 100%;
  padding: 12px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-pay:hover:not(:disabled) { background: #2d6fd9; }
.btn-pay:disabled { opacity: 0.65; cursor: not-allowed; }

.paying-card { text-align: center; padding: 40px; }

.loading-spin {
  font-size: 48px;
  display: block;
  margin-bottom: 16px;
  animation: pulse 1.5s ease-in-out infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.paying-content h3 { font-size: 18px; font-weight: 700; color: #1a1f3c; margin-bottom: 8px; }
.paying-content p { color: #6b7280; font-size: 14px; }
.tips { color: #9ca3af; font-size: 13px; margin-top: 4px; }

.pay-actions {
  margin-top: 24px;
  display: flex;
  gap: 12px;
  justify-content: center;
}

.success-card { text-align: center; padding: 36px; }
.success-big-icon { font-size: 56px; display: block; margin-bottom: 12px; }
.success-content h2 { font-size: 22px; font-weight: 700; color: #15803d; margin-bottom: 8px; }
.success-content > p { color: #6b7280; font-size: 14px; margin-bottom: 20px; }

.cards-section {
  background: #f5f7fa;
  border-radius: 8px;
  padding: 20px;
  margin: 20px 0;
  text-align: left;
}

.cards-section h3 { font-size: 15px; font-weight: 700; color: #1a1f3c; margin-bottom: 14px; }

.cards-list { display: flex; flex-direction: column; gap: 10px; }

.card-item {
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid #e5e7eb;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 14px;
  background: #f9fafb;
  border-bottom: 1px solid #e5e7eb;
  font-size: 13px;
  font-weight: 500;
  color: #374151;
}

.btn-copy-sm {
  padding: 3px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  font-size: 12px;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-copy-sm:hover { background: #f3f4f6; }

.card-content { padding: 12px 14px; }

.card-row {
  display: flex;
  margin-bottom: 6px;
  font-size: 13px;
}

.card-row:last-child { margin-bottom: 0; }

.card-label { color: #6b7280; width: 46px; flex-shrink: 0; }

.card-value { color: #1a1f3c; font-weight: 500; font-family: monospace; }

.success-actions {
  margin-top: 20px;
  display: flex;
  gap: 12px;
  justify-content: center;
}

.btn-primary {
  padding: 9px 24px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-primary:hover { background: #2d6fd9; }

.btn-secondary {
  padding: 9px 24px;
  background: #fff;
  color: #374151;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-secondary:hover { background: #f9fafb; }

.btn-danger {
  padding: 9px 24px;
  background: #ef4444;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-danger:hover { background: #dc2626; }

.empty-state {
  text-align: center;
  padding: 80px 0;
  color: #9ca3af;
  font-size: 32px;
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
  width: 360px;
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

.modal-body {
  padding: 20px;
  font-size: 14px;
  color: #374151;
}

.modal-footer {
  padding: 14px 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

@media screen and (max-width: 768px) {
  .pay-page { padding: 20px 16px; }
  .payment-methods { grid-template-columns: repeat(2, 1fr); gap: 8px; }
  .payment-method { padding: 14px 10px; }
}
</style>
