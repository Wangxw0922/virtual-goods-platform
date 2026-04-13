<template>
  <div class="page-card">
    <h2 class="page-title">账户充值</h2>

    <div class="info-alert">
      <strong>充值说明：</strong>充值后的余额可用于购买平台商品，余额不支持提现，请理性充值。
    </div>

    <div class="recharge-form">
      <div class="form-row">
        <label class="form-label">充值金额</label>
        <div class="amount-wrap">
          <button class="qty-btn" @click="form.amount = Math.max(1, form.amount - 10)">−</button>
          <input
            type="number"
            class="amount-input"
            v-model.number="form.amount"
            min="1"
            max="10000"
          />
          <button class="qty-btn" @click="form.amount = Math.min(10000, form.amount + 10)">+</button>
          <span class="amount-unit">元</span>
        </div>
      </div>
      <div class="form-row">
        <label class="form-label">支付方式</label>
        <div class="channel-group">
          <label
            v-for="ch in channels"
            :key="ch.value"
            class="channel-item"
            :class="{ active: form.channel === ch.value }"
          >
            <input type="radio" v-model="form.channel" :value="ch.value" class="channel-radio" />
            {{ ch.label }}
          </label>
        </div>
      </div>
      <div class="form-row">
        <label class="form-label"></label>
        <button class="btn-primary btn-full" :disabled="submitting" @click="handleRecharge">
          {{ submitting ? '处理中...' : '立即充值' }}
        </button>
      </div>
    </div>

    <div class="section-divider">
      <span class="divider-label">充值记录</span>
    </div>

    <div v-if="loadingList" class="loading-tip">加载中...</div>

    <table class="data-table" v-else-if="rechargeList.length > 0">
      <thead>
        <tr>
          <th>订单号</th>
          <th style="width:110px">金额（元）</th>
          <th style="width:100px">渠道</th>
          <th style="width:90px">状态</th>
          <th style="width:160px">时间</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rechargeList" :key="row.order_sn">
          <td class="mono text-sm">{{ row.order_sn }}</td>
          <td class="text-danger font-bold">+{{ row.amount }}</td>
          <td class="text-sm text-gray">{{ row.channel }}</td>
          <td>
            <span :class="['status-badge', statusType(row.status)]">
              {{ row.status_text || statusText(row.status) }}
            </span>
          </td>
          <td class="text-sm text-gray">{{ row.created_at }}</td>
        </tr>
      </tbody>
    </table>

    <div v-else-if="!loadingList" class="empty-state">
      <span>💰</span>
      <p>暂无充值记录</p>
    </div>

    <div class="pagination-wrap" v-if="total > pageSize">
      <UiPagination
        v-model:currentPage="page"
        :total="total"
        @update:currentPage="loadList"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useToast } from '@/shared/composables/useToast'
import { createRecharge, getRechargeList } from '@/shared/api/index'
import UiPagination from '@/shared/components/ui/UiPagination.vue'

const toast = useToast()

const channels = [
  { label: '模拟支付（测试）', value: 'mock' },
  { label: '支付宝', value: 'alipay' },
  { label: '微信支付', value: 'wechat' },
  { label: 'USDT', value: 'usdt' },
]

const form = reactive({ amount: 100, channel: 'mock' })
const submitting = ref(false)
const rechargeList = ref([])
const loadingList = ref(false)
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const statusText = (status) => ({ 0: '待支付', 1: '已支付', 2: '已关闭' })[status] ?? String(status)
const statusType = (status) => ({ 0: 'status-warning', 1: 'status-success', 2: 'status-info' })[status] ?? 'status-info'

const handleRecharge = async () => {
  if (!form.amount || form.amount < 1) {
    toast.warning('请输入充值金额')
    return
  }
  submitting.value = true
  try {
    const res = await createRecharge(form.amount, form.channel)
    if (res.data.code === 0) {
      const payInfo = res.data.data.pay_info
      if (payInfo.type === 'redirect') {
        window.open(payInfo.url, '_blank')
        toast.success('已打开支付页面，支付完成后请刷新查看状态')
        setTimeout(() => loadList(), 3000)
      } else {
        toast.warning(payInfo.message || '支付渠道暂未开通，请使用模拟支付')
      }
    } else {
      toast.error(res.data.msg)
    }
  } catch (e) {
    toast.error('请求失败')
  } finally {
    submitting.value = false
  }
}

const loadList = async () => {
  loadingList.value = true
  try {
    const res = await getRechargeList({ page: page.value, page_size: pageSize.value })
    if (res.data.code === 0) {
      rechargeList.value = res.data.data?.list || res.data.data || []
      total.value = res.data.data?.total || res.data.pagination?.total || 0
    }
  } catch (e) {
    // ignore
  } finally {
    loadingList.value = false
  }
}

onMounted(() => loadList())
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

.info-alert {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 6px;
  padding: 12px 14px;
  font-size: 13px;
  color: #1d4ed8;
  margin-bottom: 24px;
}

.recharge-form {
  max-width: 500px;
}

.form-row {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 20px;
}

.form-label {
  flex: 0 0 80px;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  text-align: right;
  padding-top: 8px;
}

.amount-wrap {
  display: flex;
  align-items: center;
  gap: 6px;
}

.qty-btn {
  width: 34px;
  height: 34px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #f9fafb;
  color: #374151;
  font-size: 18px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s;
}

.qty-btn:hover { background: #e5e7eb; }

.amount-input {
  width: 100px;
  padding: 7px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  text-align: center;
  outline: none;
}

.amount-input:focus { border-color: #3b7fef; }
.amount-input::-webkit-outer-spin-button,
.amount-input::-webkit-inner-spin-button { -webkit-appearance: none; }

.amount-unit {
  font-size: 14px;
  color: #6b7280;
}

.channel-group {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.channel-item {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 7px 14px;
  border: 1.5px solid #e4e7ed;
  border-radius: 6px;
  font-size: 13px;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s;
  user-select: none;
}

.channel-item:hover { border-color: #3b7fef; color: #3b7fef; }
.channel-item.active { border-color: #3b7fef; background: #eff6ff; color: #3b7fef; font-weight: 500; }

.channel-radio { display: none; }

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
.btn-full { width: 100%; }

.section-divider {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 24px 0 16px;
}

.section-divider::before,
.section-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: #e5e7eb;
}

.divider-label {
  font-size: 13px;
  color: #6b7280;
  white-space: nowrap;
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
  vertical-align: middle;
}

.data-table tr:last-child td { border-bottom: none; }

.mono { font-family: monospace; }
.text-sm { font-size: 12px; }
.text-gray { color: #6b7280; }
.text-danger { color: #ef4444; }
.font-bold { font-weight: 700; }

.status-badge {
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 4px;
  font-weight: 500;
}

.status-success { background: #dcfce7; color: #15803d; }
.status-warning { background: #fef9c3; color: #854d0e; }
.status-info { background: #f3f4f6; color: #4b5563; }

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
</style>
