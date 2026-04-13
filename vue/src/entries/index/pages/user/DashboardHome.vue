<template>
  <div class="dashboard-home">
    <div class="page-card">
      <h2 class="page-title">欢迎回来，{{ userStore.userInfo?.username || '用户' }}</h2>

      <div class="stat-grid">
        <div class="stat-card">
          <p class="stat-label">账户余额</p>
          <p class="stat-value">¥{{ userStore.userInfo?.balance || '0.00' }}</p>
        </div>
        <div class="stat-card">
          <p class="stat-label">订单总数</p>
          <p class="stat-value">{{ stats.orderCount }}</p>
        </div>
        <div class="stat-card">
          <p class="stat-label">待评价</p>
          <p class="stat-value">{{ stats.reviewCount }}</p>
        </div>
      </div>

      <div class="divider"></div>

      <h3 class="section-title">最近订单</h3>
      <table class="data-table" v-if="recentOrders.length > 0">
        <thead>
          <tr>
            <th>订单号</th>
            <th>商品</th>
            <th style="width:100px">金额</th>
            <th style="width:100px">状态</th>
            <th style="width:180px">下单时间</th>
            <th style="width:100px">操作</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in recentOrders" :key="row.order_sn">
            <td class="mono text-sm">{{ row.order_sn }}</td>
            <td>{{ row.goods_name }}</td>
            <td>¥{{ row.amount }}</td>
            <td>
              <span :class="['status-badge', `status-${getStatusType(row.status)}`]">{{ getStatusText(row.status) }}</span>
            </td>
            <td class="text-gray">{{ row.created_at }}</td>
            <td>
              <button class="btn-link" @click="$router.push(`/orders?sn=${row.order_sn}`)">查看详情</button>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-else class="empty-state">
        <span>📋</span>
        <p>暂无订单</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useUserStore } from '@/shared/stores/user'
import { getMyOrders } from '@/shared/api'

const userStore = useUserStore()
const recentOrders = ref([])
const stats = ref({ orderCount: 0, reviewCount: 0 })

const getStatusType = (status) => {
  const map = { pending_payment: 'warning', paid: 'success', completed: 'success', cancelled: 'info', refunding: 'warning', refunded: 'info' }
  return map[status] || 'info'
}

const getStatusText = (status) => {
  const map = { pending_payment: '待支付', paid: '已支付', completed: '已完成', cancelled: '已取消', refunding: '退款中', refunded: '已退款' }
  return map[status] || status
}

const loadRecentOrders = async () => {
  try {
    const data = await getMyOrders({ page: 1, page_size: 5 })
    recentOrders.value = data.list || []
    stats.value.orderCount = data.total || 0
  } catch (error) {
    console.error('Failed to load orders:', error)
  }
}

onMounted(() => loadRecentOrders())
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

.stat-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}

.stat-card {
  background: #f8faff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 18px 20px;
}

.stat-label {
  font-size: 13px;
  color: #6b7280;
  margin-bottom: 8px;
}

.stat-value {
  font-size: 24px;
  font-weight: 700;
  color: #1a1f3c;
}

.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 24px 0;
}

.section-title {
  font-size: 15px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 14px;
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

.btn-link {
  background: none;
  border: none;
  color: #3b7fef;
  cursor: pointer;
  font-size: 13px;
  padding: 0;
  text-decoration: underline;
}

.empty-state {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
  font-size: 32px;
}

.empty-state p {
  font-size: 14px;
  margin-top: 8px;
}

@media screen and (max-width: 768px) {
  .stat-grid { grid-template-columns: 1fr; }
  .data-table { font-size: 12px; }
}
</style>
