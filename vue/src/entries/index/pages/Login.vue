<template>
  <div class="login-page">
    <div class="login-card">
      <h2 class="login-title">用户登录</h2>
      <div class="form-group">
        <label class="form-label">账号</label>
        <input v-model="form.username" class="form-input" placeholder="请输入用户名/邮箱/手机号" />
        <p class="form-error" v-if="errors.username">{{ errors.username }}</p>
      </div>
      <div class="form-group">
        <label class="form-label">密码</label>
        <input v-model="form.password" class="form-input" type="password" placeholder="请输入密码" />
        <p class="form-error" v-if="errors.password">{{ errors.password }}</p>
      </div>
      <button class="btn-primary" :disabled="loading" @click="handleSubmit">
        {{ loading ? '登录中...' : '登录' }}
      </button>
      <div class="login-links">
        <router-link to="/register">还没有账号？立即注册</router-link>
        <span class="divider">|</span>
        <router-link to="/orders">游客订单查询</router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { login as apiLogin } from '@/shared/api'
import { useUserStore } from '@/shared/stores/user'

const loading = ref(false)
const route = useRoute()
const router = useRouter()
const userStore = useUserStore()
const toast = useToast()

const form = reactive({ username: '', password: '' })
const errors = reactive({ username: '', password: '' })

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
    const token = res?.data?.data?.token || res?.data?.token || ''
    if (!token) throw new Error('登录失败：未获取到 token')
    userStore.setToken(token)
    await userStore.fetchUserInfo()
    toast.success('登录成功')
    const redirect = route.query.redirect
    router.push(redirect || '/user')
  } catch (error) {
    console.error('Login failed:', error)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-page {
  min-height: calc(100vh - 120px);
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f5f7fa;
  padding: 40px 20px;
}

.login-card {
  width: 100%;
  max-width: 420px;
  background: #fff;
  border-radius: 12px;
  padding: 36px 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.login-title {
  text-align: center;
  margin-bottom: 28px;
  font-size: 22px;
  font-weight: 700;
  color: #1a1f3c;
}

.form-group {
  margin-bottom: 18px;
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

.login-links {
  text-align: center;
  margin-top: 18px;
  font-size: 13px;
  color: #6b7280;
}

.login-links a {
  color: #3b7fef;
  text-decoration: none;
}

.login-links a:hover {
  text-decoration: underline;
}

.divider {
  margin: 0 8px;
}
</style>
