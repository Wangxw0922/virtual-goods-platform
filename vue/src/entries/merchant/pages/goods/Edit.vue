<template>
  <div class="bg-white rounded-xl shadow-sm p-6 max-w-2xl">
    <h2 class="text-lg font-semibold text-gray-800 mb-6">编辑商品</h2>

    <div class="space-y-5">
      <!-- 商品分类（两级） -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">商品分类 <span class="text-red-500">*</span></label>
        <div class="flex gap-2">
          <UiSelect
            v-model="selectedPlatformId"
            :options="platformOptions"
            placeholder="选择大类"
            class="w-36 shrink-0"
            @update:modelValue="onPlatformChange"
          />
          <UiSelect
            v-model="form.category_id"
            :options="subCategoryOptions"
            placeholder="选择子分类"
            class="flex-1"
            :disabled="!selectedPlatformId"
          />
        </div>
        <p v-if="errors.category_id" class="mt-1 text-xs text-red-500">{{ errors.category_id }}</p>
      </div>

      <!-- 商品名称 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">商品名称 <span class="text-red-500">*</span></label>
        <UiInput v-model="form.name" placeholder="请输入商品名称" />
        <p v-if="errors.name" class="mt-1 text-xs text-red-500">{{ errors.name }}</p>
      </div>

      <!-- 商品描述 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">商品描述</label>
        <RichEditor v-model="form.description" placeholder="请输入商品描述" />
      </div>

      <!-- 使用说明 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">使用说明</label>
        <RichEditor v-model="form.usage_guide" placeholder="买家购买后展示的使用说明（支持图文）" />
      </div>

      <!-- 封面图片 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">封面图片</label>
        <div
          class="w-36 h-36 border-2 border-dashed border-gray-300 rounded-lg overflow-hidden cursor-pointer hover:border-blue-400 transition-colors flex items-center justify-center"
          @click="$refs.coverInput.click()"
        >
          <img v-if="form.cover_image" :src="form.cover_image" class="w-full h-full object-cover" />
          <div v-else class="text-center text-gray-400">
            <div class="text-3xl mb-1">+</div>
            <div class="text-xs">点击上传</div>
          </div>
        </div>
        <input ref="coverInput" type="file" accept="image/*" class="hidden" @change="handleCoverChange" />
        <p class="mt-2 text-xs text-gray-500">支持 jpg、png、gif、webp，大小不超过 2MB</p>
      </div>

      <!-- 商品价格 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">商品价格 <span class="text-red-500">*</span></label>
        <UiInputNumber v-model="form.price" :min="0" :precision="2" class="w-full" />
        <p v-if="errors.price" class="mt-1 text-xs text-red-500">{{ errors.price }}</p>
      </div>

      <!-- 原价 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">原价</label>
        <UiInputNumber v-model="form.original_price" :min="0" :precision="2" class="w-full" />
      </div>

      <!-- 商品类型 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">商品类型</label>
        <div class="flex gap-4">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" :value="1" v-model="form.type" class="text-blue-600" />
            <span class="text-sm text-gray-700">一次性卡密</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" :value="2" v-model="form.type" class="text-blue-600" />
            <span class="text-sm text-gray-700">重复性商品</span>
          </label>
        </div>
      </div>

      <!-- 发货方式 -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">发货方式</label>
        <div class="flex gap-4">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" :value="1" v-model="form.delivery_type" class="text-blue-600" />
            <span class="text-sm text-gray-700">自动发货</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="radio" :value="2" v-model="form.delivery_type" class="text-blue-600" />
            <span class="text-sm text-gray-700">手动发货</span>
          </label>
        </div>
      </div>

      <!-- 高级设置（折叠面板） -->
      <div class="border border-gray-200 rounded-lg overflow-hidden">
        <button
          type="button"
          @click="showAdvanced = !showAdvanced"
          class="w-full flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 text-sm font-medium text-gray-700 transition-colors"
        >
          <span>高级设置</span>
          <span class="text-gray-400 text-xs">{{ showAdvanced ? '收起 ▲' : '展开 ▼' }}</span>
        </button>

        <div v-show="showAdvanced" class="p-4 space-y-4">
          <!-- 发卡顺序 -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">发卡顺序</label>
            <div class="flex gap-4">
              <label v-for="opt in [{ v:1, l:'顺序发卡' }, { v:2, l:'随机发卡' }]" :key="opt.v" class="flex items-center gap-2 cursor-pointer">
                <input type="radio" :value="opt.v" v-model="form.card_send_order" />
                <span class="text-sm text-gray-700">{{ opt.l }}</span>
              </label>
            </div>
          </div>

          <!-- 减库存时机 -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">减库存时机</label>
            <div class="flex gap-4">
              <label v-for="opt in [{ v:1, l:'付款后减库存' }, { v:2, l:'拍下时减库存' }]" :key="opt.v" class="flex items-center gap-2 cursor-pointer">
                <input type="radio" :value="opt.v" v-model="form.stock_deduct_type" />
                <span class="text-sm text-gray-700">{{ opt.l }}</span>
              </label>
            </div>
          </div>

          <!-- 库存显示 -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">库存显示方式</label>
            <div class="flex gap-4">
              <label v-for="opt in [{ v:1, l:'显示实际数量' }, { v:2, l:'显示范围（充足/少量等）' }]" :key="opt.v" class="flex items-center gap-2 cursor-pointer">
                <input type="radio" :value="opt.v" v-model="form.stock_display_type" />
                <span class="text-sm text-gray-700">{{ opt.l }}</span>
              </label>
            </div>
          </div>

          <!-- 起购/限购 -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">起购数量</label>
              <UiInputNumber v-model="form.min_buy_qty" :min="1" :precision="0" class="w-full" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">每人限购（0=不限）</label>
              <UiInputNumber v-model="form.limit_buy_qty" :min="0" :precision="0" class="w-full" />
            </div>
          </div>

          <!-- 成本价/库存预警 -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">成本价</label>
              <UiInputNumber v-model="form.cost_price" :min="0" :precision="2" class="w-full" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">库存预警阈值（0=不预警）</label>
              <UiInputNumber v-model="form.stock_warning" :min="0" :precision="0" class="w-full" />
            </div>
          </div>

          <!-- 排序权重/查单密码 -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">显示权重（数值越大越靠前）</label>
              <UiInputNumber v-model="form.sort_weight" :min="0" :precision="0" class="w-full" />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">查单密码（空=不设置）</label>
              <UiInput v-model="form.query_password" placeholder="买家查单时需要输入" />
            </div>
          </div>

          <!-- 手续费承担方 -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">支付手续费承担方</label>
            <div class="flex gap-4">
              <label v-for="opt in [{ v:0, l:'商家承担' }, { v:1, l:'买家承担' }]" :key="opt.v" class="flex items-center gap-2 cursor-pointer">
                <input type="radio" :value="opt.v" v-model="form.fee_bear" />
                <span class="text-sm text-gray-700">{{ opt.l }}</span>
              </label>
            </div>
          </div>

          <!-- 开关项 -->
          <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" :true-value="1" :false-value="0" v-model="form.is_hidden" class="rounded" />
              <span class="text-sm text-gray-700">隐藏商品（不在店铺列表显示，可通过链接访问）</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" :true-value="1" :false-value="0" v-model="form.coupon_disabled" class="rounded" />
              <span class="text-sm text-gray-700">禁止使用优惠券</span>
            </label>
          </div>
        </div>
      </div>

      <!-- 操作按钮 -->
      <div class="flex gap-3 pt-2">
        <button
          @click="handleSubmit"
          :disabled="loading || coverUploading"
          class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-medium rounded-lg transition-colors"
        >
          {{ coverUploading ? '上传封面中...' : loading ? '保存中...' : '保存修改' }}
        </button>
        <button
          @click="$router.back()"
          class="px-6 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors"
        >
          取消
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiSelect from '@/shared/components/ui/UiSelect.vue'
import RichEditor from '@/shared/components/ui/RichEditor.vue'
import UiInputNumber from '@/shared/components/ui/UiInputNumber.vue'
import { useToast } from '@/shared/composables/useToast'
import { getPlatformCategories, getMerchantCategories, getGoodsManageDetail, updateGoods, uploadMerchantImage } from '@/shared/api'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const loading = ref(false)
const coverUploading = ref(false)
const platformCategories = ref([])
const subCategories = ref([])
const selectedPlatformId = ref('')
const coverInput = ref(null)
const showAdvanced = ref(false)

const form = reactive({
  category_id: '',
  name: '',
  description: '',
  cover_image: '',
  price: 0,
  original_price: 0,
  type: 1,
  delivery_type: 1,
  // Phase 1-A 高级字段（API 返回整数，Object.assign 会正确回填）
  card_send_order: 1,
  stock_deduct_type: 1,
  stock_display_type: 1,
  min_buy_qty: 1,
  limit_buy_qty: 0,
  is_hidden: 0,
  stock_warning: 0,
  cost_price: 0,
  fee_bear: 0,
  coupon_disabled: 0,
  sort_weight: 0,
  query_password: '',
  // Phase 1-B
  usage_guide: '',
})

const errors = reactive({
  category_id: '',
  name: '',
  price: '',
})

const platformOptions = computed(() =>
  platformCategories.value.map(p => ({ label: p.name, value: p.id }))
)
const subCategoryOptions = computed(() =>
  subCategories.value.map(c => ({ label: c.name, value: c.id }))
)

const onPlatformChange = async (platformId) => {
  form.category_id = ''
  subCategories.value = []
  if (!platformId) return
  try {
    const res = await getMerchantCategories({ platform_id: platformId })
    subCategories.value = res.data.code === 0 ? (res.data.data?.list || []) : []
  } catch {}
}

const validate = () => {
  errors.category_id = form.category_id ? '' : '请选择商品分类'
  errors.name = form.name ? '' : '请输入商品名称'
  errors.price = form.price > 0 ? '' : '请输入商品价格'
  return !errors.category_id && !errors.name && !errors.price
}

const handleCoverChange = (e) => {
  const file = e.target.files[0]
  if (!file) return

  handleCoverUpload(file)
  e.target.value = ''
}

const handleCoverUpload = async (file) => {
  coverUploading.value = true
  try {
    const res = await uploadMerchantImage(file)
    if (res.data.code === 0) {
      form.cover_image = res.data.data?.path || ''
      toast.success('封面上传成功')
    } else {
      toast.error(res.data.msg || '封面上传失败')
    }
  } catch (error) {
    toast.error(error?.response?.data?.msg || '封面上传失败')
  } finally {
    coverUploading.value = false
  }
}

const handleSubmit = async () => {
  if (!validate()) return

  loading.value = true
  try {
    const res = await updateGoods(route.params.id, { ...form })
    if (res.data.code === 0) {
      toast.success('商品已更新')
      router.push('/goods')
    } else {
      toast.error(res.data.msg || '保存失败')
    }
  } catch (error) {
    toast.error(error?.response?.data?.msg || '保存失败')
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  try {
    const [catRes, goodsRes] = await Promise.all([
      getPlatformCategories(),
      getGoodsManageDetail(route.params.id),
    ])
    platformCategories.value = catRes.data?.data?.list || []
    if (goodsRes.data?.code === 0) {
      const data = goodsRes.data.data
      Object.assign(form, data)
      // 如果商品已有子分类，找出对应平台大类并加载子分类
      if (data.category_id && data.category?.parent_id) {
        selectedPlatformId.value = data.category.parent_id
        const subRes = await getMerchantCategories({ platform_id: data.category.parent_id })
        subCategories.value = subRes.data?.data?.list || []
      }
    }
  } catch {
    toast.error('加载商品信息失败')
  }
})
</script>
