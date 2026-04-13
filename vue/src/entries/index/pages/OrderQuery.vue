<template>
  <div class="order-query-page">
    <div class="query-card">
      <h2 class="page-title">订单查询</h2>
      <p class="page-desc">输入订单号或邮箱/手机号查询您的订单信息</p>

      <!-- 查询方式 -->
      <div class="form-group">
        <label class="form-label">查询方式</label>
        <div class="radio-group">
          <label class="radio-item">
            <input type="radio" v-model="form.queryType" value="order" />
            <span>订单号 + 邮箱</span>
          </label>
          <label class="radio-item">
            <input type="radio" v-model="form.queryType" value="email" />
            <span>邮箱/手机号</span>
          </label>
        </div>
      </div>

      <div class="form-group" v-if="form.queryType === 'order'">
        <label class="form-label">订单号</label>
        <input v-model="form.orderSn" class="form-input" placeholder="请输入订单号" />
        <p class="form-error" v-if="errors.orderSn">{{ errors.orderSn }}</p>
      </div>

      <div class="form-group">
        <label class="form-label">邮箱/手机号</label>
        <input v-model="form.email" class="form-input" placeholder="请输入购买时使用的邮箱或手机号" />
        <p class="form-error" v-if="errors.email">{{ errors.email }}</p>
      </div>

      <button class="btn-primary" :disabled="loading" @click="handleQuery">
        {{ loading ? '查询中...' : '查询订单' }}
      </button>

      <!-- 查询结果 -->
      <div v-if="orderResult" class="order-result">
        <div class="result-divider">查询结果</div>
        <div class="desc-grid">
          <div class="desc-item">
            <span class="desc-label">订单号</span>
            <span class="desc-value">{{ orderResult.order_sn }}</span>
          </div>
          <div class="desc-item">
            <span class="desc-label">订单状态</span>
            <span class="desc-value">
              <span :class="['status-badge', `status-${getStatusType(orderResult.status)}`]">{{ getStatusText(orderResult.status) }}</span>
            </span>
          </div>
          <div class="desc-item">
            <span class="desc-label">商品名称</span>
            <span class="desc-value">{{ orderResult.goods_name }}</span>
          </div>
          <div class="desc-item">
            <span class="desc-label">订单金额</span>
            <span class="desc-value">¥{{ orderResult.amount }}</span>
          </div>
          <div class="desc-item">
            <span class="desc-label">购买邮箱</span>
            <span class="desc-value">{{ orderResult.email }}</span>
          </div>
          <div class="desc-item">
            <span class="desc-label">下单时间</span>
            <span class="desc-value">{{ orderResult.created_at }}</span>
          </div>
        </div>

        <!-- 卡密列表 -->
        <div v-if="orderResult.cards && orderResult.cards.length > 0" class="card-list">
          <h3>卡密信息</h3>
          <table class="data-table">
            <thead>
              <tr>
                <th>卡密</th>
                <th style="width: 100px">状态</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(card, i) in orderResult.cards" :key="i">
                <td class="mono">{{ card.card }}</td>
                <td>
                  <span :class="['status-badge', card.status === 1 ? 'status-success' : 'status-info']">
                    {{ card.status === 1 ? '可用' : '已使用' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useToast } from '@/shared/composables/useToast'
import { queryOrderBySn, queryOrderByEmail } from '@/shared/api'

const toast = useToast()
const loading = ref(false)
const orderResult = ref(null)

const form = reactive({ queryType: 'email', orderSn: '', email: '' })
const errors = reactive({ orderSn: '', email: '' })

const validate = () => {
  errors.email = form.email ? '' : '请输入邮箱/手机号'
  errors.orderSn = (form.queryType === 'order' && !form.orderSn) ? '请输入订单号' : ''
  return !errors.email && !errors.orderSn
}

const getStatusType = (status) => {
  const map = { pending_payment: 'warning', paid: 'success', completed: 'success', cancelled: 'info', refunding: 'warning', refunded: 'info' }
  return map[status] || 'info'
}

const getStatusText = (status) => {
  const map = { pending_payment: '待支付', paid: '已支付', completed: '已完成', cancelled: '已取消', refunding: '退款中', refunded: '已退款' }
  return map[status] || status
}

const handleQuery = async () => {
  if (!validate()) return
  loading.value = true
  try {
    if (form.queryType === 'order' && form.orderSn) {
      orderResult.value = await queryOrderBySn(form.orderSn, form.email)
    } else {
      orderResult.value = await queryOrderByEmail(form.email)
    }
    toast.success('查询成功')
  } catch (error) {
    console.error('Query failed:', error)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.order-query-page {
  min-height: calc(100vh - 120px);
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f5f7fa;
  padding: 40px 20px;
}

.query-card {
  width: 100%;
  max-width: 600px;
  background: #fff;
  border-radius: 12px;
  padding: 36px 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.page-title {
  text-align: center;
  margin-bottom: 8px;
  font-size: 22px;
  font-weight: 700;
  color: #1a1f3c;
}

.page-desc {
  text-align: center;
  color: #6b7280;
  margin-bottom: 24px;
  font-size: 14px;
}

.form-group {
  margin-bottom: 18px;
}

.form-label {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 8px;
}

.form-input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s;
}

.form-input:focus { border-color: #3b7fef; }

.form-error {
  font-size: 12px;
  color: #ef4444;
  margin-top: 4px;
}

.radio-group {
  display: flex;
  gap: 20px;
}

.radio-item {
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  font-size: 14px;
  color: #374151;
}

.btn-primary {
  width: 100%;
  padding: 11px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
  margin-bottom: 8px;
}

.btn-primary:hover:not(:disabled) { background: #2d6fd9; }
.btn-primary:disabled { opacity: 0.65; cursor: not-allowed; }

.order-result { margin-top: 28px; }

.result-divider {
  text-align: center;
  font-size: 13px;
  color: #9ca3af;
  position: relative;
  margin-bottom: 20px;
}

.result-divider::before,
.result-divider::after {
  content: '';
  position: absolute;
  top: 50%;
  width: 40%;
  height: 1px;
  background: #e5e7eb;
}

.result-divider::before { left: 0; }
.result-divider::after { right: 0; }

.desc-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 20px;
}

.desc-item {
  display: flex;
  flex-direction: column;
  padding: 12px 16px;
  border-bottom: 1px solid #e5e7eb;
  border-right: 1px solid #e5e7eb;
}

.desc-item:nth-child(2n) { border-right: none; }
.desc-item:nth-last-child(-n+2) { border-bottom: none; }

.desc-label {
  font-size: 12px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.desc-value {
  font-size: 14px;
  color: #1a1f3c;
  font-weight: 500;
}

.status-badge {
  font-size: 12px;
  padding: 2px 8px;
  border-radius: 4px;
  font-weight: 500;
}

.status-success { background: #dcfce7; color: #15803d; }
.status-warning { background: #fef9c3; color: #854d0e; }
.status-info { background: #f3f4f6; color: #4b5563; }
.status-danger { background: #fee2e2; color: #dc2626; }

.card-list h3 {
  font-size: 15px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 12px;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.data-table th {
  background: #f9fafb;
  padding: 10px 14px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 1px solid #e5e7eb;
}

.data-table td {
  padding: 10px 14px;
  border-bottom: 1px solid #f3f4f6;
  color: #374151;
}

.data-table tr:last-child td { border-bottom: none; }

.mono { font-family: monospace; }
</style>
