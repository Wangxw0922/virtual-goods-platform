<template>
  <div class="max-w-2xl space-y-4">
    <!-- 基本信息 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-6">基本信息</h2>
      <div class="space-y-5">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">店铺名称</label>
          <UiInput v-model="form.shop_name" placeholder="请输入店铺名称" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">店铺 Logo</label>
          <div
            class="w-36 h-36 border-2 border-dashed border-gray-300 rounded-lg overflow-hidden cursor-pointer hover:border-blue-400 transition-colors flex items-center justify-center"
            @click="$refs.logoInput.click()"
          >
            <img v-if="form.shop_logo" :src="form.shop_logo" class="w-full h-full object-contain" />
            <div v-else class="text-center text-gray-400">
              <div class="text-3xl mb-1">+</div>
              <div class="text-xs">点击上传</div>
            </div>
          </div>
          <input ref="logoInput" type="file" accept="image/*" class="hidden" @change="handleLogoChange" />
          <p class="mt-2 text-xs text-gray-500">支持 jpg、png、gif、webp，大小不超过 2MB</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">店铺公告</label>
          <UiTextarea v-model="form.shop_notice" placeholder="请输入店铺公告" :rows="4" />
        </div>
      </div>
    </div>

    <!-- 联系方式 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">联系方式</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">联系 QQ</label>
          <UiInput v-model="form.contact_qq" placeholder="QQ 号码" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">联系微信</label>
          <UiInput v-model="form.contact_wechat" placeholder="微信号" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">联系电话</label>
          <UiInput v-model="form.contact_phone" placeholder="手机号码" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">联系邮箱</label>
          <UiInput v-model="form.contact_email" placeholder="邮箱地址" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">微博链接</label>
          <UiInput v-model="form.social_weibo" placeholder="https://weibo.com/..." />
        </div>
      </div>
      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">自定义按钮文字</label>
          <UiInput v-model="form.custom_btn_text" placeholder="如：进群交流" />
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">自定义按钮链接</label>
          <UiInput v-model="form.custom_btn_url" placeholder="https://..." />
        </div>
      </div>
    </div>

    <!-- 展示设置 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">展示设置</h2>
      <div class="space-y-4">
        <label class="flex items-center justify-between">
          <div>
            <div class="text-sm font-medium text-gray-700">显示分类栏</div>
            <div class="text-xs text-gray-500">关闭后店铺首页不显示商品分类导航</div>
          </div>
          <input type="checkbox" v-model="form.show_category" :true-value="1" :false-value="0" class="w-5 h-5 rounded" />
        </label>
        <label class="flex items-center justify-between">
          <div>
            <div class="text-sm font-medium text-gray-700">显示销量</div>
            <div class="text-xs text-gray-500">关闭后商品不显示销量数字</div>
          </div>
          <input type="checkbox" v-model="form.show_sales" :true-value="1" :false-value="0" class="w-5 h-5 rounded" />
        </label>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">默认手续费承担方</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" v-model="form.fee_bearer_default" :value="0" />
              <span class="text-sm text-gray-700">买家承担</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="radio" v-model="form.fee_bearer_default" :value="1" />
              <span class="text-sm text-gray-700">商户承担</span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- 打烊设置 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-4">打烊设置</h2>
      <div v-if="form.is_closed" class="mb-4 flex items-center gap-3 p-3 bg-red-50 border border-red-200 rounded-lg">
        <span class="text-red-600 text-sm font-medium">⚠️ 店铺当前已打烊</span>
        <span v-if="form.closed_reason" class="text-red-500 text-sm">原因：{{ form.closed_reason }}</span>
      </div>
      <div class="flex items-end gap-3">
        <div class="flex-1">
          <label class="block text-sm font-medium text-gray-700 mb-1">打烊原因（可选）</label>
          <UiInput v-model="closeReason" placeholder="如：今日缺货，明天恢复" :disabled="!!form.is_closed" />
        </div>
        <button
          v-if="!form.is_closed"
          @click="doClose"
          :disabled="closingShop"
          class="h-[38px] px-5 bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-white text-sm rounded-lg transition-colors"
        >{{ closingShop ? '操作中...' : '一键打烊' }}</button>
        <button
          v-else
          @click="doOpen"
          :disabled="closingShop"
          class="h-[38px] px-5 bg-green-600 hover:bg-green-700 disabled:opacity-60 text-white text-sm rounded-lg transition-colors"
        >{{ closingShop ? '操作中...' : '恢复营业' }}</button>
      </div>
    </div>

    <!-- 保存按钮 -->
    <div class="flex justify-end">
      <button
        @click="handleSubmit"
        :disabled="loading || logoUploading"
        class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-medium rounded-lg transition-colors"
      >
        {{ logoUploading ? '上传 Logo 中...' : loading ? '保存中...' : '保存设置' }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { useToast } from '@/shared/composables/useToast'
import { getMerchantInfo, updateMerchant, uploadMerchantImage, closeShop, openShop } from '@/shared/api'

const toast = useToast()
const loading = ref(false)
const logoUploading = ref(false)
const closingShop = ref(false)
const logoInput = ref(null)
const closeReason = ref('')

const form = reactive({
  shop_name: '',
  shop_logo: '',
  shop_notice: '',
  contact_qq: '',
  contact_wechat: '',
  contact_phone: '',
  contact_email: '',
  social_weibo: '',
  custom_btn_text: '',
  custom_btn_url: '',
  show_category: 1,
  show_sales: 1,
  fee_bearer_default: 0,
  is_closed: 0,
  closed_reason: '',
})

const handleLogoChange = (e) => {
  const file = e.target.files[0]
  if (!file) return
  handleLogoUpload(file)
  e.target.value = ''
}

const handleLogoUpload = async (file) => {
  logoUploading.value = true
  try {
    const res = await uploadMerchantImage(file)
    if (res.data.code === 0) {
      form.shop_logo = res.data.data?.path || ''
      toast.success('Logo 上传成功')
    } else {
      toast.error(res.data.msg || 'Logo 上传失败')
    }
  } catch {
    toast.error('Logo 上传失败')
  } finally {
    logoUploading.value = false
  }
}

const handleSubmit = async () => {
  loading.value = true
  try {
    const res = await updateMerchant({
      shop_name: form.shop_name,
      shop_logo: form.shop_logo,
      shop_notice: form.shop_notice,
      contact_qq: form.contact_qq,
      contact_wechat: form.contact_wechat,
      contact_phone: form.contact_phone,
      contact_email: form.contact_email,
      social_weibo: form.social_weibo,
      custom_btn_text: form.custom_btn_text,
      custom_btn_url: form.custom_btn_url,
      show_category: form.show_category,
      show_sales: form.show_sales,
      fee_bearer_default: form.fee_bearer_default,
    })
    if (res.data.code === 0) {
      toast.success('设置已保存')
    } else {
      toast.error(res.data.msg || '保存失败')
    }
  } catch {
    toast.error('保存失败')
  } finally {
    loading.value = false
  }
}

const doClose = async () => {
  closingShop.value = true
  try {
    const res = await closeShop(closeReason.value)
    if (res.data.code === 0) {
      form.is_closed = 1
      form.closed_reason = closeReason.value
      toast.success('已打烊')
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    closingShop.value = false
  }
}

const doOpen = async () => {
  closingShop.value = true
  try {
    const res = await openShop()
    if (res.data.code === 0) {
      form.is_closed = 0
      form.closed_reason = ''
      closeReason.value = ''
      toast.success('已恢复营业')
    } else {
      toast.error(res.data.msg || '操作失败')
    }
  } catch {
    toast.error('操作失败')
  } finally {
    closingShop.value = false
  }
}

onMounted(async () => {
  try {
    const res = await getMerchantInfo()
    if (res.data.code === 0) {
      Object.assign(form, res.data.data || {})
    } else {
      toast.error(res.data.msg || '加载店铺信息失败')
    }
  } catch {
    toast.error('加载店铺信息失败')
  }
})
</script>
