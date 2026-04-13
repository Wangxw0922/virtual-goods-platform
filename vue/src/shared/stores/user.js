import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { getUserInfo, logout as apiLogout } from '@/shared/api'

export const useUserStore = defineStore('user', () => {
  const token = ref(localStorage.getItem('token') || '')
  const userInfo = ref(null)

  const isLoggedIn = computed(() => !!token.value)
  const isMerchant = computed(() => {
    const merchant = userInfo.value?.merchant
    return !!merchant && merchant.status === 1
  })

  function setToken(newToken) {
    token.value = newToken
    localStorage.setItem('token', newToken)
  }

  function clearToken() {
    token.value = ''
    localStorage.removeItem('token')
  }

  async function fetchUserInfo() {
    try {
      const res = await getUserInfo()
      userInfo.value = res.data?.data || {}
      return userInfo.value
    } catch (error) {
      clearToken()
      throw error
    }
  }

  async function logout() {
    try {
      await apiLogout()
    } finally {
      clearToken()
      userInfo.value = null
    }
  }

  return {
    token,
    userInfo,
    isLoggedIn,
    isMerchant,
    setToken,
    clearToken,
    fetchUserInfo,
    logout,
  }
})
