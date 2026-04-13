import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { getMerchantInfo, getUserInfo, logout as logoutApi, getUnreadMessageCount } from '@/shared/api'

export const useMerchantStore = defineStore('merchant', () => {
  const token = ref(localStorage.getItem('merchant_token') || '')
  const merchantInfo = ref(null)
  const username = ref(localStorage.getItem('merchant_username') || '')
  const unreadCount = ref(0)

  const isLoggedIn = computed(() => !!token.value)

  function setToken(newToken) {
    token.value = newToken
    localStorage.setItem('merchant_token', newToken)
  }

  function setUsername(name) {
    username.value = name
    localStorage.setItem('merchant_username', name)
  }

  function clearToken() {
    token.value = ''
    username.value = ''
    localStorage.removeItem('merchant_token')
    localStorage.removeItem('merchant_username')
  }

  async function fetchMerchantInfo() {
    try {
      const res = await getMerchantInfo()
      merchantInfo.value = res.data?.data || res.data
      return merchantInfo.value
    } catch (error) {
      clearToken()
      throw error
    }
  }

  async function fetchUsername() {
    try {
      const res = await getUserInfo()
      const name = res.data?.data?.username || ''
      if (name) setUsername(name)
    } catch {}
  }

  async function fetchUnreadCount() {
    try {
      const res = await getUnreadMessageCount()
      if (res.data.code === 0) {
        unreadCount.value = res.data.data.count
      }
    } catch {}
  }

  async function logout() {
    try {
      await logoutApi()
    } finally {
      clearToken()
      merchantInfo.value = null
      unreadCount.value = 0
    }
  }

  return {
    token,
    merchantInfo,
    username,
    unreadCount,
    isLoggedIn,
    setToken,
    setUsername,
    clearToken,
    fetchMerchantInfo,
    fetchUsername,
    fetchUnreadCount,
    logout,
  }
})
