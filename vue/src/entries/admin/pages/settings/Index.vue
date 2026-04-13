<script setup>
import { ref, reactive, onMounted } from 'vue'
import { getAdminSettings, saveAdminSettings } from '@/shared/api/index'
import { useToast } from '@/shared/composables/useToast'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiTextarea from '@/shared/components/ui/UiTextarea.vue'
import { CheckIcon } from '@heroicons/vue/24/outline'

const toast = useToast()
const activeTab = ref('website')
const saving = reactive({})

const forms = reactive({
  website: {
    site_name: '', site_logo: '', site_keywords: '', site_description: '',
    icp_number: '', contact_email: '', kf_qq: '',
  },
  payment: {
    // 支付宝
    alipay_enabled: false,
    alipay_app_id: '', alipay_private_key: '', alipay_public_key: '',
    // 微信支付
    wechat_enabled: false,
    wechat_app_id: '', wechat_mch_id: '', wechat_api_key: '',
    wechat_private_key: '', wechat_cert_serial_no: '',
    // 易支付
    epay_enabled: false,
    epay_api_url: '', epay_pid: '', epay_key: '',
    // USDT
    usdt_enabled: false,
    usdt_api_url: '', usdt_merchant_id: '', usdt_secret_key: '',
  },
  email: {
    smtp_host: '', smtp_port: 465, smtp_username: '', smtp_password: '',
    smtp_encryption: 'ssl', smtp_from_name: '', smtp_from_email: '',
  },
  security: {
    captcha_enabled: true, login_retry_limit: 5, lock_duration: 30, token_expire: 120,
  },
  order: {
    auto_close_minutes: 30, auto_confirm_days: 7,
  },
})

const tabs = [
  { key: 'website',  label: '网站设置' },
  { key: 'payment',  label: '支付设置' },
  { key: 'email',    label: '邮件设置' },
  { key: 'security', label: '安全设置' },
  { key: 'order',    label: '订单设置' },
]

const loadSettings = async () => {
  try {
    const groups = ['basic', 'website', 'payment', 'email', 'security', 'order']
    const results = await Promise.all(groups.map(g => getAdminSettings(g)))
    const [basicRes, webRes, payRes, emailRes, secRes, ordRes] = results

    if (basicRes.data.code === 0) {
      Object.assign(forms.website, {
        site_name: basicRes.data.data?.site_name || '',
        site_logo: basicRes.data.data?.site_logo || '',
      })
    }
    if (webRes.data.code === 0) Object.assign(forms.website, webRes.data.data || {})
    if (payRes.data.code === 0) Object.assign(forms.payment, payRes.data.data || {})
    if (emailRes.data.code === 0) Object.assign(forms.email, emailRes.data.data || {})
    if (secRes.data.code === 0) Object.assign(forms.security, secRes.data.data || {})
    if (ordRes.data.code === 0) Object.assign(forms.order, ordRes.data.data || {})
  } catch {
    toast.error('加载失败')
  }
}

const handleSave = async (tab) => {
  saving[tab] = true
  try {
    if (tab === 'website') {
      await Promise.all([
        saveAdminSettings('basic', { site_name: forms.website.site_name, site_logo: forms.website.site_logo }),
        saveAdminSettings('website', {
          site_keywords: forms.website.site_keywords,
          site_description: forms.website.site_description,
          icp_number: forms.website.icp_number,
          contact_email: forms.website.contact_email,
          kf_qq: forms.website.kf_qq,
        }),
      ])
    } else {
      await saveAdminSettings(tab, forms[tab])
    }
    toast.success('保存成功')
  } catch {
    toast.error('保存失败')
  } finally {
    saving[tab] = false
  }
}

// 密码字段明文/密文切换
const showKeys = reactive({})
const toggleShow = (key) => { showKeys[key] = !showKeys[key] }

onMounted(() => { loadSettings() })
</script>

<template>
  <div class="bg-white rounded-xl p-6">
    <h2 class="text-xl font-semibold text-gray-900 mb-4">系统设置</h2>

    <!-- Tabs -->
    <div class="border-b mb-6">
      <nav class="flex gap-4">
        <button v-for="tab in tabs" :key="tab.key" @click="activeTab = tab.key"
          :class="['pb-3 px-1 text-sm font-medium border-b-2 transition-colors',
            activeTab === tab.key ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700']">
          {{ tab.label }}
        </button>
      </nav>
    </div>

    <!-- 网站设置 -->
    <div v-if="activeTab === 'website'" class="max-w-2xl space-y-4">
      <UiInput v-model="forms.website.site_name" label="网站名称" placeholder="请输入网站名称" />
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Logo URL</label>
        <UiInput v-model="forms.website.site_logo" placeholder="请输入 Logo 图片地址" />
        <img v-if="forms.website.site_logo" :src="forms.website.site_logo" alt="Logo" class="mt-2 h-12 object-contain" />
      </div>
      <UiInput v-model="forms.website.site_keywords" label="关键词" placeholder="多个关键词用逗号分隔" />
      <UiTextarea v-model="forms.website.site_description" label="网站描述" :rows="3" placeholder="请输入网站描述" />
      <UiInput v-model="forms.website.icp_number" label="ICP备案号" placeholder="例：京ICP备12345678号" />
      <UiInput v-model="forms.website.contact_email" label="联系邮箱" placeholder="请输入联系邮箱" />
      <UiInput v-model="forms.website.kf_qq" label="客服QQ" placeholder="请输入客服QQ" />
      <button @click="handleSave('website')" :disabled="saving.website"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
        <CheckIcon class="w-4 h-4" /> {{ saving.website ? '保存中...' : '保存网站设置' }}
      </button>
    </div>

    <!-- 支付设置 -->
    <div v-if="activeTab === 'payment'" class="max-w-2xl space-y-6">

      <!-- 支付宝 -->
      <div class="border border-gray-200 rounded-xl p-4">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-gray-700">支付宝</h3>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="forms.payment.alipay_enabled" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-gray-600">启用</span>
          </label>
        </div>
        <div class="space-y-3" :class="!forms.payment.alipay_enabled && 'opacity-50 pointer-events-none'">
          <UiInput v-model="forms.payment.alipay_app_id" label="App ID" placeholder="支付宝应用 App ID" />
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">应用私钥</label>
            <div class="relative">
              <textarea v-model="forms.payment.alipay_private_key" :type="showKeys.alipay_private ? 'text' : 'password'"
                rows="3" placeholder="RSA 私钥（PKCS8格式）"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono resize-none" />
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">支付宝公钥</label>
            <textarea v-model="forms.payment.alipay_public_key" rows="3" placeholder="支付宝平台公钥"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono resize-none" />
          </div>
        </div>
      </div>

      <!-- 微信支付 -->
      <div class="border border-gray-200 rounded-xl p-4">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-gray-700">微信支付</h3>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="forms.payment.wechat_enabled" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-gray-600">启用</span>
          </label>
        </div>
        <div class="space-y-3" :class="!forms.payment.wechat_enabled && 'opacity-50 pointer-events-none'">
          <UiInput v-model="forms.payment.wechat_app_id" label="App ID" placeholder="微信应用 App ID" />
          <UiInput v-model="forms.payment.wechat_mch_id" label="商户号 Mch ID" placeholder="微信支付商户号" />
          <UiInput v-model="forms.payment.wechat_api_key" label="API v3 密钥" placeholder="微信支付 API v3 密钥（32位）" type="password" />
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">商户私钥</label>
            <textarea v-model="forms.payment.wechat_private_key" rows="3" placeholder="API 证书私钥内容"
              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono resize-none" />
          </div>
          <UiInput v-model="forms.payment.wechat_cert_serial_no" label="证书序列号" placeholder="API 证书序列号" />
        </div>
      </div>

      <!-- 易支付 -->
      <div class="border border-gray-200 rounded-xl p-4">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-gray-700">易支付</h3>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="forms.payment.epay_enabled" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-gray-600">启用</span>
          </label>
        </div>
        <div class="space-y-3" :class="!forms.payment.epay_enabled && 'opacity-50 pointer-events-none'">
          <UiInput v-model="forms.payment.epay_api_url" label="接口地址" placeholder="https://..." />
          <UiInput v-model="forms.payment.epay_pid" label="商户 PID" placeholder="商户 ID" />
          <UiInput v-model="forms.payment.epay_key" label="商户密钥" placeholder="易支付密钥" type="password" />
        </div>
      </div>

      <!-- USDT -->
      <div class="border border-gray-200 rounded-xl p-4">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-gray-700">USDT 支付</h3>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="forms.payment.usdt_enabled" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-gray-600">启用</span>
          </label>
        </div>
        <div class="space-y-3" :class="!forms.payment.usdt_enabled && 'opacity-50 pointer-events-none'">
          <UiInput v-model="forms.payment.usdt_api_url" label="接口地址" placeholder="第三方 USDT 支付接口 URL" />
          <UiInput v-model="forms.payment.usdt_merchant_id" label="商户 ID" placeholder="USDT 平台商户 ID" />
          <UiInput v-model="forms.payment.usdt_secret_key" label="Secret Key" placeholder="USDT 平台密钥" type="password" />
        </div>
      </div>

      <button @click="handleSave('payment')" :disabled="saving.payment"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
        <CheckIcon class="w-4 h-4" /> {{ saving.payment ? '保存中...' : '保存支付设置' }}
      </button>
    </div>

    <!-- 邮件设置 -->
    <div v-if="activeTab === 'email'" class="max-w-2xl space-y-4">
      <p class="text-xs text-gray-500 bg-blue-50 border border-blue-100 rounded-lg px-4 py-3">
        邮件用于发送订单通知、密码重置等。请填写 SMTP 服务器信息。
      </p>
      <div class="grid grid-cols-2 gap-4">
        <UiInput v-model="forms.email.smtp_host" label="SMTP 服务器" placeholder="如：smtp.qq.com" />
        <UiInput v-model="forms.email.smtp_port" label="端口" type="number" placeholder="465 / 587 / 25" />
      </div>
      <div class="grid grid-cols-2 gap-4">
        <UiInput v-model="forms.email.smtp_username" label="账户/用户名" placeholder="邮箱账户" />
        <UiInput v-model="forms.email.smtp_password" label="密码/授权码" type="password" placeholder="SMTP 授权码" />
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">加密方式</label>
        <div class="flex gap-4">
          <label v-for="enc in ['ssl','tls','none']" :key="enc" class="flex items-center gap-2 cursor-pointer">
            <input type="radio" v-model="forms.email.smtp_encryption" :value="enc" />
            <span class="text-sm text-gray-700">{{ enc.toUpperCase() }}</span>
          </label>
        </div>
      </div>
      <UiInput v-model="forms.email.smtp_from_name" label="发件人名称" placeholder="如：发卡平台" />
      <UiInput v-model="forms.email.smtp_from_email" label="发件人邮箱" placeholder="noreply@yourdomain.com" />
      <button @click="handleSave('email')" :disabled="saving.email"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
        <CheckIcon class="w-4 h-4" /> {{ saving.email ? '保存中...' : '保存邮件设置' }}
      </button>
    </div>

    <!-- 安全设置 -->
    <div v-if="activeTab === 'security'" class="max-w-2xl space-y-4">
      <label class="flex items-center gap-3 cursor-pointer">
        <input type="checkbox" v-model="forms.security.captcha_enabled" class="w-4 h-4 text-blue-600 rounded" />
        <span class="text-sm text-gray-700">启用验证码（登录/注册）</span>
      </label>
      <div class="grid grid-cols-2 gap-4">
        <UiInput v-model="forms.security.login_retry_limit" label="登录重试次数上限" type="number" placeholder="5" />
        <UiInput v-model="forms.security.lock_duration" label="锁定时长（分钟）" type="number" placeholder="30" />
      </div>
      <UiInput v-model="forms.security.token_expire" label="Token 有效期（分钟）" type="number" placeholder="120" />
      <button @click="handleSave('security')" :disabled="saving.security"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
        <CheckIcon class="w-4 h-4" /> {{ saving.security ? '保存中...' : '保存安全设置' }}
      </button>
    </div>

    <!-- 订单设置 -->
    <div v-if="activeTab === 'order'" class="max-w-2xl space-y-4">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <UiInput v-model="forms.order.auto_close_minutes" label="订单超时时间（分钟）" type="number" placeholder="30" />
          <p class="mt-1 text-xs text-gray-400">未付款订单超时后自动关闭</p>
        </div>
        <div>
          <UiInput v-model="forms.order.auto_confirm_days" label="自动确认收货（天）" type="number" placeholder="7" />
          <p class="mt-1 text-xs text-gray-400">发货后超时自动确认</p>
        </div>
      </div>
      <button @click="handleSave('order')" :disabled="saving.order"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2">
        <CheckIcon class="w-4 h-4" /> {{ saving.order ? '保存中...' : '保存订单设置' }}
      </button>
    </div>
  </div>
</template>
