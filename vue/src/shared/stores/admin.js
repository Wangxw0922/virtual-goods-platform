import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { getAdminInfo, adminLogin, logout as apiLogout, getAdminPendingCounts } from '@/shared/api'

export const useAdminStore = defineStore('admin', () => {
  const token = ref(localStorage.getItem('admin_token') || '')
  const adminInfo = ref(null)

  // 结构化待处理数量，与商户端 unreadCount 对齐
  const pendingCounts = ref({
    after_sale: 0,
    withdrawal: 0,
    goods_review: 0,
    merchant_review: 0,
    total: 0,
  })

  // 兼容旧模板中直接用 adminStore.unreadCount 的地方
  const unreadCount = computed(() => pendingCounts.value.total)

  const isLoggedIn = computed(() => !!token.value)

  function setToken(newToken) {
    token.value = newToken
    localStorage.setItem('admin_token', newToken)
  }

  function clearToken() {
    token.value = ''
    localStorage.removeItem('admin_token')
  }

  async function login(username, password, captcha = '', captchaKey = '') {
    const res = await adminLogin(username, password, captcha, captchaKey)
    const t = res.data?.data?.token
    if (!t) throw new Error('登录失败：未获取到 token')
    setToken(t)
    await fetchAdminInfo()
    return res.data
  }

  async function fetchAdminInfo() {
    try {
      const res = await getAdminInfo()
      adminInfo.value = res.data?.data || res.data
      return adminInfo.value
    } catch (error) {
      if (error.response?.status === 401 || error.message === '未登录') {
        clearToken()
      }
      throw error
    }
  }

  async function fetchUnreadCount() {
    try {
      const res = await getAdminPendingCounts()
      if (res.data.code === 0) {
        pendingCounts.value = res.data.data
      }
    } catch {}
  }

  async function logout() {
    try {
      await apiLogout()
    } finally {
      clearToken()
      adminInfo.value = null
      pendingCounts.value = { after_sale: 0, withdrawal: 0, goods_review: 0, merchant_review: 0, total: 0 }
    }
  }

  return {
    token,
    adminInfo,
    pendingCounts,
    unreadCount,
    isLoggedIn,
    setToken,
    clearToken,
    login,
    fetchAdminInfo,
    fetchUnreadCount,
    logout,
  }
})
