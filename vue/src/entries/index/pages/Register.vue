<template>
  <div class="register-page">
    <div class="register-card">
      <h2 class="register-title">用户注册</h2>

      <div class="form-group">
        <label class="form-label">用户名</label>
        <input v-model="form.username" class="form-input" placeholder="请输入用户名（3-20个字符）" />
        <p class="form-error" v-if="errors.username">{{ errors.username }}</p>
      </div>
      <div class="form-group">
        <label class="form-label">邮箱</label>
        <input v-model="form.email" class="form-input" placeholder="请输入邮箱" />
        <p class="form-error" v-if="errors.email">{{ errors.email }}</p>
      </div>
      <div class="form-group">
        <label class="form-label">验证码</label>
        <div class="code-row">
          <input v-model="form.verifyCode" class="form-input" placeholder="请输入邮箱验证码" />
          <button class="btn-send" :disabled="sendingCode || countdown > 0" @click="handleSendCode">
            {{ countdown > 0 ? `${countdown}秒后重发` : (sendingCode ? '发送中...' : '获取验证码') }}
          </button>
        </div>
        <p class="form-error" v-if="errors.verifyCode">{{ errors.verifyCode }}</p>
      </div>
      <div class="form-group">
        <label class="form-label">密码</label>
        <input v-model="form.password" class="form-input" type="password" placeholder="请输入密码（至少6位）" />
        <p class="form-error" v-if="errors.password">{{ errors.password }}</p>
      </div>
      <div class="form-group">
        <label class="form-label">确认密码</label>
        <input v-model="form.confirmPassword" class="form-input" type="password" placeholder="请再次输入密码" />
        <p class="form-error" v-if="errors.confirmPassword">{{ errors.confirmPassword }}</p>
      </div>

      <button class="btn-primary" :disabled="loading" @click="handleSubmit">
        {{ loading ? '注册中...' : '注册' }}
      </button>
      <div class="register-links">
        已有账号？<router-link to="/login">立即登录</router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { register, sendVerifyCode } from '@/shared/api'
import { useUserStore } from '@/shared/stores/user'

const loading = ref(false)
const sendingCode = ref(false)
const countdown = ref(0)
const router = useRouter()
const userStore = useUserStore()
const toast = useToast()

const form = reactive({ username: '', email: '', verifyCode: '', password: '', confirmPassword: '' })
const errors = reactive({ username: '', email: '', verifyCode: '', password: '', confirmPassword: '' })

let timer = null

const validate = () => {
  errors.username = !form.username ? '请输入用户名' :
    (form.username.length < 3 || form.username.length > 20) ? '用户名长度在 3-20 个字符' : ''
  const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  errors.email = !form.email ? '请输入邮箱' : (!emailRe.test(form.email) ? '邮箱格式不正确' : '')
  errors.verifyCode = form.verifyCode ? '' : '请输入验证码'
  errors.password = !form.password ? '请输入密码' : (form.password.length < 6 ? '密码长度至少 6 位' : '')
  errors.confirmPassword = !form.confirmPassword ? '请再次输入密码' :
    (form.confirmPassword !== form.password ? '两次输入的密码不一致' : '')
  return !Object.values(errors).some(Boolean)
}

const handleSendCode = async () => {
  if (!form.email) { toast.warning('请先输入邮箱'); return }
  sendingCode.value = true
  try {
    await sendVerifyCode(form.email)
    toast.success('验证码已发送')
    countdown.value = 60
    timer = setInterval(() => {
      countdown.value--
      if (countdown.value <= 0) clearInterval(timer)
    }, 1000)
  } catch (error) {
    console.error('Send code failed:', error)
  } finally {
    sendingCode.value = false
  }
}

const handleSubmit = async () => {
  if (!validate()) return
  loading.value = true
  try {
    const res = await register(form.username, form.email, form.password)
    const token = res?.data?.data?.token || res?.data?.token || ''
    if (!token) throw new Error('注册失败：未获取到 token')
    userStore.setToken(token)
    await userStore.fetchUserInfo()
    toast.success('注册成功')
    router.push('/user')
  } catch (error) {
    console.error('Register failed:', error)
  } finally {
    loading.value = false
  }
}

onUnmounted(() => { if (timer) clearInterval(timer) })
</script>

<style scoped>
.register-page {
  min-height: calc(100vh - 120px);
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f5f7fa;
  padding: 40px 20px;
}

.register-card {
  width: 100%;
  max-width: 460px;
  background: #fff;
  border-radius: 12px;
  padding: 36px 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.register-title {
  text-align: center;
  margin-bottom: 28px;
  font-size: 22px;
  font-weight: 700;
  color: #1a1f3c;
}

.form-group {
  margin-bottom: 16px;
}

.form-label {
  display: block;
  font-size: 14px;
  color: #374151;
  margin-bottom: 6px;
  font-weight: 500;
}

.form-input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  color: #1a1f3c;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s;
}

.form-input:focus {
  border-color: #3b7fef;
}

.form-error {
  font-size: 12px;
  color: #ef4444;
  margin-top: 4px;
}

.code-row {
  display: flex;
  gap: 10px;
}

.code-row .form-input {
  flex: 1;
}

.btn-send {
  flex-shrink: 0;
  padding: 0 14px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  font-size: 13px;
  color: #374151;
  cursor: pointer;
  white-space: nowrap;
  transition: border-color 0.2s, color 0.2s;
}

.btn-send:hover:not(:disabled) {
  border-color: #3b7fef;
  color: #3b7fef;
}

.btn-send:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-primary {
  width: 100%;
  padding: 11px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
  margin-top: 8px;
}

.btn-primary:hover:not(:disabled) {
  background: #2d6fd9;
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.register-links {
  text-align: center;
  margin-top: 18px;
  font-size: 13px;
  color: #6b7280;
}

.register-links a {
  color: #3b7fef;
  text-decoration: none;
}

.register-links a:hover {
  text-decoration: underline;
}
</style>
