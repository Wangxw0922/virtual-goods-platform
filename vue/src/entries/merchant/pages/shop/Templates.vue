<template>
  <div class="space-y-4">
    <!-- 提示 -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm text-blue-700">
      选择模板后，您的店铺页面将应用该模板的风格。您仍可自定义主色调、背景色、Banner 图等参数。
    </div>

    <!-- 模板列表 -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div
        v-for="template in templates"
        :key="template.id"
        @click="handleSelect(template.id)"
        :class="[
          'bg-white rounded-xl shadow-sm overflow-hidden cursor-pointer border-2 transition-colors',
          currentTemplateId === template.id ? 'border-green-500' : 'border-transparent hover:border-blue-400',
        ]"
      >
        <!-- 预览区域 -->
        <div class="h-48 p-4" :class="template.preview_class">
          <div class="text-sm font-medium mb-3 px-2 py-1 rounded" :class="template.header_class">
            {{ template.name }} - 预览
          </div>
          <div class="flex gap-2">
            <div v-for="i in 3" :key="i" class="h-20 flex-1 rounded" :class="template.card_class"></div>
          </div>
        </div>
        <!-- 信息 -->
        <div class="p-4">
          <div class="flex items-center justify-between">
            <h3 class="font-semibold text-gray-800">{{ template.name }}</h3>
            <span v-if="currentTemplateId === template.id" class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full font-medium">
              当前使用
            </span>
          </div>
          <p class="text-sm text-gray-500 mt-1">{{ template.description }}</p>
        </div>
      </div>
    </div>

    <!-- 自定义参数 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <div class="flex items-center justify-between mb-5">
        <h3 class="text-base font-semibold text-gray-800">模板自定义参数</h3>
        <button
          @click="handleSaveConfig"
          :disabled="saving || bannerUploading"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-medium rounded-lg transition-colors"
        >
          {{ bannerUploading ? '上传 Banner 中...' : saving ? '保存中...' : '保存配置' }}
        </button>
      </div>

      <div class="space-y-5 max-w-lg">
        <!-- 主色调 -->
        <div class="flex items-center gap-4">
          <label class="w-28 text-sm font-medium text-gray-700 flex-shrink-0">主色调</label>
          <div class="flex items-center gap-3">
            <input type="color" v-model="configForm.primary_color" class="w-10 h-10 rounded cursor-pointer border border-gray-300" />
            <span class="text-sm text-gray-500">用于按钮、链接、高亮等元素</span>
          </div>
        </div>

        <!-- 页面背景色 -->
        <div class="flex items-center gap-4">
          <label class="w-28 text-sm font-medium text-gray-700 flex-shrink-0">页面背景色</label>
          <input type="color" v-model="configForm.bg_color" class="w-10 h-10 rounded cursor-pointer border border-gray-300" />
        </div>

        <!-- Banner 图片 -->
        <div class="flex items-start gap-4">
          <label class="w-28 text-sm font-medium text-gray-700 flex-shrink-0 pt-1">Banner 图片</label>
          <div>
            <div
              class="w-48 h-28 border-2 border-dashed border-gray-300 rounded-lg overflow-hidden cursor-pointer hover:border-blue-400 transition-colors flex items-center justify-center"
              @click="$refs.bannerInput.click()"
            >
              <img v-if="configForm.banner_image" :src="configForm.banner_image" class="w-full h-full object-cover" />
              <div v-else class="text-center text-gray-400">
                <div class="text-3xl mb-1">+</div>
                <div class="text-xs">点击上传</div>
              </div>
            </div>
            <input ref="bannerInput" type="file" accept="image/*" class="hidden" @change="handleBannerChange" />
            <p class="mt-2 text-xs text-gray-500">支持 jpg、png、gif、webp，大小不超过 2MB</p>
          </div>
        </div>

        <!-- Banner 文案 -->
        <div class="flex items-center gap-4">
          <label class="w-28 text-sm font-medium text-gray-700 flex-shrink-0">Banner 文案</label>
          <UiInput v-model="configForm.banner_text" placeholder="欢迎光临 XX 店" class="flex-1" />
        </div>

        <!-- 显示公告栏 -->
        <div class="flex items-center gap-4">
          <label class="w-28 text-sm font-medium text-gray-700 flex-shrink-0">显示公告栏</label>
          <!-- Toggle switch -->
          <button
            type="button"
            @click="configForm.show_notice = !configForm.show_notice"
            :class="[
              'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none',
              configForm.show_notice ? 'bg-blue-600' : 'bg-gray-300',
            ]"
          >
            <span
              :class="[
                'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                configForm.show_notice ? 'translate-x-6' : 'translate-x-1',
              ]"
            />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import UiInput from '@/shared/components/ui/UiInput.vue'
import { useToast } from '@/shared/composables/useToast'
import { getMerchantTemplate, saveMerchantTemplate, uploadMerchantImage } from '@/shared/api/index.js'

const toast = useToast()
const saving = ref(false)
const bannerUploading = ref(false)
const currentTemplateId = ref(1)
const bannerInput = ref(null)

const templates = ref([
  {
    id: 1,
    name: '简约白',
    description: '白底、卡片式商品列表、清爽现代风格',
    preview_class: 'bg-gray-100',
    header_class: 'bg-white text-gray-700',
    card_class: 'bg-white',
  },
  {
    id: 2,
    name: '暗黑风',
    description: '深色背景、高对比文字、科技感',
    preview_class: 'bg-[#1a1a2e]',
    header_class: 'bg-[#16213e] text-white',
    card_class: 'bg-[#16213e]',
  },
])

const configForm = reactive({
  primary_color: '#409EFF',
  bg_color: '#ffffff',
  banner_image: '',
  banner_text: '欢迎光临 XX 店',
  show_notice: true,
})

const loadTemplate = async () => {
  try {
    const res = await getMerchantTemplate()
    if (res.data.code === 0) {
      const data = res.data.data || {}
      if (data.template) currentTemplateId.value = data.template
      if (data.primary_color) configForm.primary_color = data.primary_color
      if (data.bg_color) configForm.bg_color = data.bg_color
      if (data.banner_text !== undefined) configForm.banner_text = data.banner_text
      if (data.banner_image !== undefined) configForm.banner_image = data.banner_image
      if (data.banner_enabled !== undefined) configForm.show_notice = data.banner_enabled
    }
  } catch (error) {
    toast.warning('模板配置加载失败，已使用默认配置')
  }
}

const handleSelect = (templateId) => {
  if (templateId === currentTemplateId.value) return
  currentTemplateId.value = templateId
  toast.success('模板已选择，点击"保存配置"生效')
}

const handleBannerChange = (e) => {
  const file = e.target.files[0]
  if (!file) return

  handleBannerUpload(file)
  e.target.value = ''
}

const handleBannerUpload = async (file) => {
  bannerUploading.value = true
  try {
    const res = await uploadMerchantImage(file)
    if (res.data.code === 0) {
      configForm.banner_image = res.data.data?.path || ''
      toast.success('Banner 上传成功')
    } else {
      toast.error(res.data.msg || 'Banner 上传失败')
    }
  } catch (error) {
    toast.error(error?.response?.data?.msg || 'Banner 上传失败')
  } finally {
    bannerUploading.value = false
  }
}

const handleSaveConfig = async () => {
  saving.value = true
  try {
    const payload = {
      template: currentTemplateId.value,
      primary_color: configForm.primary_color,
      banner_enabled: configForm.show_notice,
      banner_text: configForm.banner_text,
      banner_image: configForm.banner_image,
      bg_color: configForm.bg_color,
    }
    const res = await saveMerchantTemplate(payload)
    if (res.data.code === 0) {
      toast.success('配置保存成功')
    } else {
      toast.error(res.data.msg || '保存失败')
    }
  } catch (error) {
    toast.error(error?.response?.data?.msg || '保存失败')
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  loadTemplate()
})
</script>
