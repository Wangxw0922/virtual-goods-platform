<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAdminStore } from '@/shared/stores/admin'
import { useToast } from '@/shared/composables/useToast'
import axios from 'axios'
import UiInput from '@/shared/components/ui/UiInput.vue'
import { UserIcon, LockClosedIcon, ShieldCheckIcon } from '@heroicons/vue/24/outline'

const router = useRouter()
const adminStore = useAdminStore()
const toast = useToast()

const loading = ref(false)
const captchaBlob = ref(null)

const form = reactive({
  username: '',
  password: '',
  captcha: '',
  captchaKey: ''
})

const errors = reactive({
  username: '',
  password: '',
  captcha: ''
})

const refreshCaptcha = async () => {
  try {
    const base = import.meta.env.DEV ? '' : (import.meta.env.VITE_API_BASE_URL || '')
    const response = await axios.get(`${base}/api/captcha`, {
      responseType: 'blob'
    })

    const captchaKey = response.headers['x-captcha-key']
    if (captchaKey) {
      form.captchaKey = captchaKey
    }

    captchaBlob.value = URL.createObjectURL(response.data)
    form.captcha = ''
  } catch (error) {
    console.error('Failed to fetch captcha:', error)
    toast.error('验证码加载失败')
  }
}

const validate = () => {
  let valid = true
  errors.username = ''
  errors.password = ''
  errors.captcha = ''

  if (!form.username) {
    errors.username = '请输入用户名'
    valid = false
  }
  if (!form.password) {
    errors.password = '请输入密码'
    valid = false
  }
  if (!form.captcha) {
    errors.captcha = '请输入验证码'
    valid = false
  }

  return valid
}

const handleSubmit = async () => {
  if (!validate()) return

  if (!form.captchaKey) {
    toast.error('请先获取验证码')
    await refreshCaptcha()
    return
  }

  loading.value = true
  try {
    await adminStore.login(form.username, form.password, form.captcha, form.captchaKey)
    toast.success('登录成功')
    router.push('/dashboard')
  } catch (error) {
    console.error('Login failed:', error)
    await refreshCaptcha()
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  refreshCaptcha()
})
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
      <!-- Logo and Title -->
      <div class="text-center mb-8">
        <div class="text-5xl mb-2">🐳</div>
        <h1 class="text-2xl font-bold text-gray-900">发卡平台</h1>
        <p class="text-gray-500 mt-1">后台管理登录</p>
      </div>

      <!-- Form -->
      <form @submit.prevent="handleSubmit">
        <!-- Username -->
        <UiInput
          v-model="form.username"
          label="用户名"
          placeholder="请输入管理员用户名"
          :error="errors.username"
        >
          <template #prefix>
            <UserIcon class="w-5 h-5" />
          </template>
        </UiInput>

        <!-- Password -->
        <UiInput
          v-model="form.password"
          label="密码"
          type="password"
          placeholder="请输入密码"
          :error="errors.password"
        >
          <template #prefix>
            <LockClosedIcon class="w-5 h-5" />
          </template>
        </UiInput>

        <!-- Captcha -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-700 mb-1">验证码</label>
          <div class="flex gap-3">
            <div class="flex-1">
              <UiInput
                v-model="form.captcha"
                placeholder="请输入验证码"
                :error="errors.captcha"
              >
                <template #prefix>
                  <ShieldCheckIcon class="w-5 h-5" />
                </template>
              </UiInput>
            </div>
            <div
              class="w-28 h-10 border border-gray-300 rounded-lg overflow-hidden cursor-pointer hover:opacity-80 transition-opacity flex-shrink-0"
              @click="refreshCaptcha"
            >
              <img v-if="captchaBlob" :src="captchaBlob" alt="验证码" class="w-full h-full object-cover" />
            </div>
          </div>
        </div>

        <!-- Submit button -->
        <button
          type="submit"
          :disabled="loading"
          :class="[
            'w-full py-3 rounded-lg text-white font-medium transition-colors',
            loading ? 'bg-blue-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'
          ]"
        >
          <svg v-if="loading" class="animate-spin w-5 h-5 mx-auto" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span v-else>登录</span>
        </button>
      </form>
    </div>
  </div>
</template>