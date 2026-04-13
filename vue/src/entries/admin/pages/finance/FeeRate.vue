<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">佣金比例设置</h2>

    <!-- Alert -->
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
      <div class="text-blue-800 font-medium">平台全局默认费率</div>
      <div class="text-blue-600 text-sm mt-1">以下设置将作为新商家的默认手续费率，也可在商家列表中为单个商家设置个性化费率</div>
    </div>

    <!-- 全局默认费率 -->
    <div class="mb-6 p-6 border border-gray-200 rounded-lg">
      <h3 class="text-lg font-semibold text-gray-900 mb-4">全局默认费率</h3>
      <div class="flex items-center gap-4">
        <div class="flex items-center gap-2">
          <span class="text-gray-700">默认手续费率</span>
          <UiInputNumber v-model="globalRateForm.rate" :min="0" :max="100" :precision="2" :step="0.1" />
          <span class="text-gray-700">%</span>
        </div>
        <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" @click="handleSaveGlobalRate" :disabled="saving">
          {{ saving ? '保存中...' : '保存设置' }}
        </button>
      </div>
    </div>

    <!-- 阶梯费率规则 -->
    <div class="mb-6 p-6 border border-gray-200 rounded-lg">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-900">阶梯费率规则（可选）</h3>
        <button class="px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-1" @click="handleAddRule">
          <PlusIcon class="w-4 h-4" />
          添加规则
        </button>
      </div>

      <UiTable :columns="ruleColumns" :data="rateRules" :loading="loading">
        <template #min_amount="{ row, $index }">
          <UiInputNumber v-model="row.min_amount" :min="0" :precision="2" :step="1000" />
        </template>
        <template #max_amount="{ row, $index }">
          <UiInputNumber v-model="row.max_amount" :min="0" :precision="2" :step="1000" />
        </template>
        <template #rate="{ row, $index }">
          <div class="flex items-center gap-1">
            <UiInputNumber v-model="row.rate" :min="0" :max="100" :precision="2" :step="0.1" />
            <span class="text-gray-700">%</span>
          </div>
        </template>
        <template #action="{ $index }">
          <button class="px-3 py-1 text-xs font-medium border border-red-500 text-red-600 hover:bg-red-50 rounded transition-colors" @click="handleDeleteRule($index)">
            删除
          </button>
        </template>
      </UiTable>

      <button class="mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors" @click="handleSaveRules" :disabled="saving">
        {{ saving ? '保存中...' : '保存阶梯规则' }}
      </button>
    </div>

    <!-- 商家个性化费率列表 -->
    <div class="p-6 border border-gray-200 rounded-lg">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-900">商家个性化费率</h3>
        <UiInput v-model="merchantSearch" placeholder="搜索商家" class="w-48" />
      </div>

      <UiTable :columns="merchantColumns" :data="merchantRates" :loading="loading">
        <template #id="{ row }">{{ row.id }}</template>
        <template #shop_name="{ row }">{{ row.shop_name }}</template>
        <template #shop_slug="{ row }">{{ row.shop_slug }}</template>
        <template #fee_rate="{ row }">
          <div class="flex items-center gap-1">
            <UiInputNumber v-model="row.fee_rate" :min="0" :max="100" :precision="2" :step="0.1" />
            <span class="text-gray-700">%</span>
          </div>
        </template>
        <template #monthly_volume="{ row }">¥{{ row.monthly_volume }}</template>
        <template #action="{ row }">
          <div class="flex items-center gap-2">
            <button class="px-3 py-1 text-xs font-medium border border-gray-500 text-gray-600 hover:bg-gray-50 rounded transition-colors" @click="handleResetRate(row)">
              恢复默认
            </button>
            <button class="px-3 py-1 text-xs font-medium border border-green-500 text-green-600 hover:bg-green-50 rounded transition-colors" @click="handleSaveMerchantRate(row)">
              保存
            </button>
          </div>
        </template>
      </UiTable>

      <!-- 分页 -->
      <UiPagination
        v-model:current-page="pagination.page"
        v-model:page-size="pagination.page_size"
        :total="pagination.total"
        :page-sizes="[10, 20, 50]"
        @update:current-page="loadMerchantRates"
        @update:page-size="loadMerchantRates"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import {
  getGlobalFeeRate,
  saveGlobalFeeRate,
  saveFeeRateRules,
  getMerchantFeeRates,
  saveMerchantFeeRate,
} from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiInputNumber from '@/shared/components/ui/UiInputNumber.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiPagination from '@/shared/components/ui/UiPagination.vue'
import UiInput from '@/shared/components/ui/UiInput.vue'

const { success, error } = useToast()

const loading = ref(false)
const saving = ref(false)
const merchantSearch = ref('')

const globalRateForm = reactive({
  rate: 5.0,
})

const rateRules = ref([])

const merchantRates = ref([])

const pagination = reactive({
  page: 1,
  page_size: 10,
  total: 0,
})

const ruleColumns = [
  { prop: 'min_amount', label: '最低月流水', width: '180' },
  { prop: 'max_amount', label: '最高月流水', width: '180' },
  { prop: 'rate', label: '手续费率', width: '180' },
  { prop: 'action', label: '操作', width: '100' },
]

const merchantColumns = [
  { prop: 'id', label: '商家 ID', width: '100' },
  { prop: 'shop_name', label: '店铺名称', width: '200' },
  { prop: 'shop_slug', label: '商铺标识', width: '150' },
  { prop: 'fee_rate', label: '手续费率', width: '180' },
  { prop: 'monthly_volume', label: '月流水', width: '120' },
  { prop: 'action', label: '操作', width: '150' },
]

const loadGlobalRate = async () => {
  try {
    const res = await getGlobalFeeRate()
    if (res.data.code === 0) {
      globalRateForm.rate = res.data.data.rate || 5.0
      rateRules.value = res.data.data.rules || []
    }
  } catch (e) {
    console.error('Failed to load global rate:', e)
  }
}

const loadMerchantRates = async () => {
  loading.value = true
  try {
    const res = await getMerchantFeeRates({
      search: merchantSearch.value,
      page: pagination.page,
      page_size: pagination.page_size,
    })
    if (res.data.code === 0) {
      merchantRates.value = res.data.data || []
      pagination.total = res.data.pagination?.total || 0
    } else {
      error(res.data.msg || '加载失败')
    }
  } catch (e) {
    error('请求失败')
  } finally {
    loading.value = false
  }
}

const handleSaveGlobalRate = async () => {
  saving.value = true
  try {
    const res = await saveGlobalFeeRate(globalRateForm.rate)
    if (res.data.code === 0) {
      success('保存成功')
    } else {
      error(res.data.msg || '保存失败')
    }
  } catch (e) {
    error('请求失败')
  } finally {
    saving.value = false
  }
}

const handleAddRule = () => {
  rateRules.value.push({ min_amount: 0, max_amount: 0, rate: 5.0 })
}

const handleDeleteRule = (index) => {
  rateRules.value.splice(index, 1)
}

const handleRuleChange = (index) => {
  console.log('Rule changed:', index)
}

const handleSaveRules = async () => {
  saving.value = true
  try {
    const res = await saveFeeRateRules(rateRules.value)
    if (res.data.code === 0) {
      success('保存成功')
    } else {
      error(res.data.msg || '保存失败')
    }
  } catch (e) {
    error('请求失败')
  } finally {
    saving.value = false
  }
}

const handleResetRate = async (row) => {
  row.fee_rate = null
  await handleSaveMerchantRate(row)
}

const handleSaveMerchantRate = async (row) => {
  try {
    const res = await saveMerchantFeeRate(row.id, row.fee_rate)
    if (res.data.code === 0) {
      success('保存成功')
    } else {
      error(res.data.msg || '保存失败')
    }
  } catch (e) {
    error('请求失败')
  }
}

onMounted(() => {
  loadGlobalRate()
  loadMerchantRates()
})
</script>