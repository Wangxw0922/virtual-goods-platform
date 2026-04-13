<template>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-pink-400 to-red-400 p-5">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
      <h2 class="text-2xl font-bold text-center text-gray-800 mb-8">商家后台登录</h2>

      <div class="space-y-5">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">账号</label>
          <UiInput
            v-model="form.username"
            placeholder="请输入用户名/邮箱"
            @keyup.enter="handleSubmit"
          />
          <p v-if="errors.username" class="mt-1 text-xs text-red-500">{{ errors.username }}</p>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">密码</label>
          <UiInput
            v-model="form.password"
            type="password"
            placeholder="请输入密码"
            @keyup.enter="handleSubmit"
          />
          <p v-if="errors.password" class="mt-1 text-xs text-red-500">{{ errors.password }}</p>
        </div>

        <button
          @click="handleSubmit"
          :disabled="loading"
          class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white font-medium rounded-lg transition-colors"
        >
          {{ loading ? '登录中...' : '登录' }}
        </button>

        <div class="text-center text-sm text-gray-500 space-x-2">
          <router-link to="/register" class="text-blue-500 hover:underline">申请成为商家</router-link>
          <span>|</span>
          <router-link to="/" class="text-blue-500 hover:underline">返回平台首页</router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import UiInput from '@/shared/components/ui/UiInput.vue'
import { useToast } from '@/shared/composables/useToast'
import { login as apiLogin } from '@/shared/api'
import { useMerchantStore } from '@/shared/stores/merchant'

const router = useRouter()
const toast = useToast()
const merchantStore = useMerchantStore()
const loading = ref(false)

const form = reactive({
  username: '',
  password: '',
})

const errors = reactive({
  username: '',
  password: '',
})

const validate = () => {
  errors.username = form.username ? '' : '请输入账号'
  errors.password = form.password ? '' : '请输入密码'
  return !errors.username && !errors.password
}

const handleSubmit = async () => {
  if (!validate()) return

  loading.value = true
  try {
    const res = await apiLogin(form.username, form.password)
    const data = res?.data?.data || {}
    const token = data.token || ''
    if (!token) {
      toast.error('登录失败：未获取到 token')
      return
    }

    if (!data.user?.is_merchant) {
      toast.error('该账号不是商家账号')
      return
    }

    merchantStore.setToken(token)
    merchantStore.setUsername(data.user?.username || '')
    toast.success('登录成功')
    router.push('/dashboard')
  } catch (error) {
    console.error('Login failed:', error)
    toast.error('登录失败，请检查账号密码')
  } finally {
    loading.value = false
  }
}
</script>
