<template>
  <div class="bg-white rounded-xl p-6">
    <!-- 标题栏 -->
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-gray-800">提现管理</h2>
      <button
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium"
        @click="showApplyDialog = true"
      >
        申请提现
      </button>
    </div>

    <!-- 表格 -->
    <UiTable :columns="columns" :data="list" :loading="loading">
      <template #amount="{ row }">¥{{ row.amount }}</template>
      <template #fee_amount="{ row }">¥{{ row.fee_amount }}</template>
      <template #actual_amount="{ row }">
        <span class="text-green-600 font-semibold">¥{{ row.actual_amount }}</span>
      </template>
      <template #channel="{ row }">{{ channelText(row.channel) }}</template>
      <template #status="{ row }">
        <UiBadge :type="statusType(row.status)" :text="statusText(row.status)" />
      </template>
    </UiTable>

    <!-- 分页 -->
    <div class="mt-4 flex justify-center">
      <UiPagination
        :total="total"
        :page-size="pageSize"
        :current-page="page"
        @update:currentPage="onPageChange"
        @update:pageSize="onPageSizeChange"
      />
    </div>
  </div>

  <!-- 申请提现弹窗 -->
  <UiModal v-model="showApplyDialog" title="申请提现" width="500px">
    <div class="space-y-4">
      <!-- 提现金额 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">提现金额</label>
        <input
          type="number"
          v-model.number="applyForm.amount"
          :min="10"
          :max="merchantBalance"
          step="100"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
          placeholder="请输入提现金额"
        />
        <div class="text-xs text-gray-400 mt-1">可用余额：¥{{ merchantBalance }}，最低提现 ¥10</div>
      </div>

      <!-- 提现方式 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">提现方式</label>
        <div class="flex gap-4">
          <label class="flex items-center gap-2 cursor-pointer text-sm">
            <input type="radio" v-model="applyForm.channel" value="alipay" />
            支付宝
          </label>
          <label class="flex items-center gap-2 cursor-pointer text-sm">
            <input type="radio" v-model="applyForm.channel" value="bank" />
            银行卡
          </label>
          <label class="flex items-center gap-2 cursor-pointer text-sm">
            <input type="radio" v-model="applyForm.channel" value="usdt" />
            USDT
          </label>
        </div>
      </div>

      <!-- 收款姓名 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">收款姓名</label>
        <input
          type="text"
          v-model="applyForm.account_name"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
          placeholder="真实姓名"
        />
      </div>

      <!-- 收款账号 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">收款账号</label>
        <input
          type="text"
          v-model="applyForm.account_no"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
          placeholder="支付宝账号/卡号/USDT地址"
        />
      </div>

      <!-- 开户银行（银行卡时显示） -->
      <div v-if="applyForm.channel === 'bank'">
        <label class="block text-sm font-medium text-gray-700 mb-1">开户银行</label>
        <input
          type="text"
          v-model="applyForm.bank_name"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
          placeholder="如：中国工商银行"
        />
      </div>

      <!-- 备注 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">备注</label>
        <textarea
          v-model="applyForm.remark"
          rows="2"
          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm resize-none"
        ></textarea>
      </div>
    </div>

    <template #footer>
      <div class="flex justify-end gap-3">
        <button
          class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm"
          @click="showApplyDialog = false"
        >
          取消
        </button>
        <button
          class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium disabled:opacity-50"
          :disabled="submitting"
          @click="submitApply"
        >
          {{ submitting ? '提交中...' : '提交申请' }}
        </button>
      </div>
    </template>
  </UiModal>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { applyWithdrawal, getWithdrawalList, getMerchantInfo } from '@/shared/api/index'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import UiModal from '@/shared/components/ui/UiModal.vue'
import { useToast } from '@/shared/composables/useToast'

const toast = useToast()

const list = ref([])
const loading = ref(false)
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)
const merchantBalance = ref(0)

const showApplyDialog = ref(false)
const submitting = ref(false)
const applyForm = reactive({
  amount: 100,
  channel: 'alipay',
  account_name: '',
  account_no: '',
  bank_name: '',
  remark: '',
})

const columns = [
  { prop: 'id', label: 'ID', width: '80px' },
  { prop: 'amount', label: '申请金额', width: '120px' },
  { prop: 'fee_amount', label: '手续费', width: '100px' },
  { prop: 'actual_amount', label: '实到金额', width: '120px' },
  { prop: 'channel', label: '提现方式', width: '120px' },
  { prop: 'account_no', label: '收款账号' },
  { prop: 'status', label: '状态', width: '100px' },
  { prop: 'created_at', label: '申请时间', width: '180px' },
]

const statusText = (s) => ({ 0: '待审核', 1: '已打款', 2: '已拒绝' }[s] || s)
const statusType = (s) => ({ 0: 'warning', 1: 'success', 2: 'danger' }[s] || 'default')
const channelText = (c) => ({ alipay: '支付宝', bank: '银行卡', usdt: 'USDT' }[c] || c)

const loadList = async () => {
  loading.value = true
  try {
    const res = await getWithdrawalList({ page: page.value, page_size: pageSize.value })
    if (res.data.code === 0) {
      list.value = res.data.data
      total.value = res.data.pagination?.total || 0
    }
  } catch (e) {
    // ignore
  } finally {
    loading.value = false
  }
}

const loadMerchantInfo = async () => {
  try {
    const res = await getMerchantInfo()
    if (res.data.code === 0) {
      merchantBalance.value = res.data.data.balance || 0
    }
  } catch (e) {
    // ignore
  }
}

const onPageChange = (val) => {
  page.value = val
  loadList()
}

const onPageSizeChange = (val) => {
  pageSize.value = val
  page.value = 1
  loadList()
}

const submitApply = async () => {
  if (!applyForm.account_name || !applyForm.account_no) {
    toast.error('请填写收款账户信息')
    return
  }
  submitting.value = true
  try {
    const res = await applyWithdrawal({ ...applyForm })
    if (res.data.code === 0) {
      toast.success(res.data.msg || '申请成功')
      showApplyDialog.value = false
      loadList()
      loadMerchantInfo()
    } else {
      toast.error(res.data.msg)
    }
  } catch (e) {
    toast.error('请求失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  loadList()
  loadMerchantInfo()
})
</script>
