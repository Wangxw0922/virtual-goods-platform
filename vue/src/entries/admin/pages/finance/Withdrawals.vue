<template>
  <div class="space-y-4">
    <!-- 平台余额概览 -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl p-4 shadow-sm text-center">
        <div class="text-xl font-bold text-blue-600">¥{{ balance.total_balance }}</div>
        <div class="text-xs text-gray-500 mt-1">商户总余额</div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm text-center">
        <div class="text-xl font-bold text-amber-600">¥{{ balance.total_frozen }}</div>
        <div class="text-xs text-gray-500 mt-1">冻结中金额</div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm text-center">
        <div class="text-xl font-bold text-red-600">{{ balance.pending_count }}</div>
        <div class="text-xs text-gray-500 mt-1">待处理提现</div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm text-center">
        <div class="text-xl font-bold text-red-600">¥{{ balance.pending_amount }}</div>
        <div class="text-xs text-gray-500 mt-1">待处理金额</div>
      </div>
    </div>

    <!-- 筛选 & 导出 -->
    <div class="bg-white rounded-xl p-5">
      <h2 class="text-lg font-semibold text-gray-900 mb-4">提现管理</h2>
      <div class="flex flex-wrap gap-3 mb-4">
        <UiSelect
          v-model="status"
          :options="statusOptions"
          placeholder="状态"
          clearable
          class="w-36"
          @update:model-value="loadWithdrawals"
        />
        <button class="px-4 h-[38px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm" @click="loadWithdrawals">
          查询
        </button>
        <button class="px-4 h-[38px] bg-teal-600 text-white rounded-lg hover:bg-teal-700 transition-colors text-sm" @click="doExport('alipay')">
          导出支付宝打款文件
        </button>
        <button class="px-4 h-[38px] bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors text-sm" @click="doExport('bank')">
          导出银行卡打款文件
        </button>
      </div>

      <!-- 表格 -->
      <UiTable :columns="columns" :data="withdrawals" :loading="loading">
        <template #merchant="{ row }">{{ row.merchant?.shop_name }}</template>
        <template #amount="{ row }">¥{{ row.amount }}</template>
        <template #actual_amount="{ row }">¥{{ row.actual_amount }}</template>
        <template #channel="{ row }">{{ getMethodText(row.channel) }}</template>
        <template #account_info="{ row }">{{ getWithdrawalAccountText(row) }}</template>
        <template #status="{ row }">
          <UiBadge
            :type="row.status === 1 ? 'success' : row.status === 0 ? 'warning' : 'danger'"
            :text="getStatusText(row.status)"
          />
        </template>
        <template #action="{ row }">
          <div class="flex items-center gap-2">
            <button
              v-if="row.status === 0"
              class="px-3 py-1 text-xs font-medium border border-green-500 text-green-600 hover:bg-green-50 rounded transition-colors"
              @click="audit(row, 'approve')"
            >
              打款
            </button>
            <button
              v-if="row.status === 0"
              class="px-3 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors"
              @click="openRejectDialog(row)"
            >
              驳回
            </button>
            <button
              class="px-3 py-1 text-xs font-medium border border-blue-500 text-blue-600 hover:bg-blue-50 rounded transition-colors"
              @click="viewDetail(row)"
            >
              详情
            </button>
          </div>
        </template>
      </UiTable>

      <!-- 分页 -->
      <UiPagination
        v-model:current-page="page"
        v-model:page-size="pageSize"
        :total="total"
        @update:current-page="loadWithdrawals"
        @update:page-size="loadWithdrawals"
      />
    </div>

    <!-- 详情弹窗 -->
    <UiModal v-model="detailVisible" title="提现详情" width="sm:max-w-md">
      <div class="space-y-3 text-sm">
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">商家</span>
          <span class="text-gray-900">{{ detailRow.merchant?.shop_name || '-' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">账号</span>
          <span class="text-gray-900">{{ detailRow.merchant?.user?.username || '-' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">提现方式</span>
          <span class="text-gray-900">{{ getMethodText(detailRow.channel) }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">收款信息</span>
          <span class="text-gray-900 break-all text-right max-w-[60%]">{{ getWithdrawalAccountText(detailRow) }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">提现金额</span>
          <span class="text-gray-900">¥{{ detailRow.amount || '0.00' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">手续费</span>
          <span class="text-gray-900">¥{{ detailRow.fee_amount || '0.00' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">实际到账</span>
          <span class="text-green-600 font-semibold">¥{{ detailRow.actual_amount || '0.00' }}</span>
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">状态</span>
          <UiBadge :type="detailRow.status === 1 ? 'success' : detailRow.status === 0 ? 'warning' : 'danger'" :text="getStatusText(detailRow.status)" />
        </div>
        <div class="flex justify-between py-2 border-b">
          <span class="text-gray-500">审核时间</span>
          <span class="text-gray-900">{{ detailRow.reviewed_at || '-' }}</span>
        </div>
        <div class="flex justify-between py-2">
          <span class="text-gray-500">备注</span>
          <span class="text-gray-900">{{ detailRow.remark || '-' }}</span>
        </div>
      </div>
      <template #footer>
        <button class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm" @click="detailVisible = false">关闭</button>
      </template>
    </UiModal>

    <!-- 驳回弹窗 -->
    <UiModal v-model="rejectVisible" title="驳回提现" width="sm:max-w-sm">
      <div class="space-y-3">
        <p class="text-sm text-gray-600">驳回后将自动退回余额给商家。</p>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">驳回原因 <span class="text-red-500">*</span></label>
          <textarea
            v-model="rejectRemark"
            rows="3"
            placeholder="请填写驳回原因..."
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>
      </div>
      <template #footer>
        <div class="flex justify-end gap-3">
          <button class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50" @click="rejectVisible = false">取消</button>
          <button class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700" @click="submitReject">确认驳回</button>
        </div>
      </template>
    </UiModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import {
  getAdminWithdrawals,
  auditWithdrawal,
  getWithdrawalPlatformBalance,
  exportWithdrawalAlipay,
  exportWithdrawalBank,
} from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import { useConfirm } from '@/shared/composables/useConfirm'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
const route = useRoute()

const { success, error } = useToast()
const { show: showConfirm } = useConfirm()

const withdrawals = ref([])
const loading = ref(false)
const status = ref('')
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const balance = ref({ total_balance: 0, total_frozen: 0, pending_count: 0, pending_amount: 0 })
const detailVisible = ref(false)
const detailRow = ref({})
const rejectVisible = ref(false)
const rejectRemark = ref('')
const rejectTargetRow = ref(null)

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待处理', value: 0 },
  { label: '已打款', value: 1 },
  { label: '已驳回', value: 2 },
]

const columns = [
  { prop: 'id', label: 'ID', width: '70' },
  { prop: 'merchant', label: '商家', width: '130' },
  { prop: 'amount', label: '提现金额', width: '100' },
  { prop: 'actual_amount', label: '实际到账', width: '100' },
  { prop: 'channel', label: '方式', width: '80' },
  { prop: 'account_info', label: '收款账号', width: '180' },
  { prop: 'status', label: '状态', width: '90' },
  { prop: 'created_at', label: '申请时间', width: '160' },
  { prop: 'action', label: '操作', width: '160' },
]

const getMethodText = (method) => ({ alipay: '支付宝', wechat: '微信', bank: '银行卡', usdt: 'USDT' }[method] || method)
const getStatusText = (s) => ({ 0: '待处理', 1: '已打款', 2: '已驳回' }[s] || '')

const parseAccountInfo = (info) => {
  if (!info) return {}
  if (typeof info === 'object') return info
  try { return JSON.parse(info) } catch { return {} }
}

const getWithdrawalAccountText = (row) => {
  const a = parseAccountInfo(row.account_info)
  if (row.account_no) return row.account_no
  if (a.account_no) return a.account_no
  if (a.alipay_account) return a.alipay_account
  if (a.wechat_account) return a.wechat_account
  if (a.bank_name && a.card_no) return `${a.bank_name} ${a.card_no}`
  if (a.address) return a.address
  return '-'
}

const loadWithdrawals = async () => {
  loading.value = true
  try {
    const res = await getAdminWithdrawals({ page: page.value, page_size: pageSize.value, status: status.value })
    if (res.data.code === 0) {
      withdrawals.value = res.data.data
      total.value = res.data.pagination.total
    } else {
      error(res.data.msg || '加载失败')
    }
  } catch {
    error('请求失败')
  } finally {
    loading.value = false
  }
}

const loadBalance = async () => {
  try {
    const res = await getWithdrawalPlatformBalance()
    if (res.data.code === 0) balance.value = res.data.data
  } catch {}
}

const audit = async (row, action) => {
  try {
    await showConfirm(`确认对"${row.merchant?.shop_name}"执行打款操作？`, '操作确认')
    const res = await auditWithdrawal(row.id, action)
    if (res.data.code === 0) {
      success('打款成功')
      loadWithdrawals()
      loadBalance()
    } else {
      error(res.data.msg || '操作失败')
    }
  } catch (e) {
    if (e?.message !== 'canceled') error('操作失败')
  }
}

const openRejectDialog = (row) => {
  rejectTargetRow.value = row
  rejectRemark.value = ''
  rejectVisible.value = true
}

const submitReject = async () => {
  if (!rejectRemark.value.trim()) { error('请填写驳回原因'); return }
  try {
    const res = await auditWithdrawal(rejectTargetRow.value.id, 'reject', rejectRemark.value)
    if (res.data.code === 0) {
      success('已驳回，余额已退回商家')
      rejectVisible.value = false
      loadWithdrawals()
      loadBalance()
    } else {
      error(res.data.msg || '操作失败')
    }
  } catch {
    error('操作失败')
  }
}

const viewDetail = (row) => {
  detailRow.value = row
  detailVisible.value = true
}

const doExport = async (type) => {
  try {
    const res = type === 'alipay' ? await exportWithdrawalAlipay() : await exportWithdrawalBank()
    const blob = new Blob([res.data], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `${type}_${Date.now()}.csv`
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    error('导出失败')
  }
}

onMounted(() => {
  if (route.query.status !== undefined) status.value = route.query.status
  loadWithdrawals()
  loadBalance()
})
</script>
