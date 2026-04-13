import axios from 'axios'
import { useToast } from '@/shared/composables/useToast'
import { useUserStore } from '@/shared/stores/user'
import router from '@/shared/router'

// 创建 axios 实例
// 在开发环境使用相对路径，通过 Vite 代理转发到后端
// 在生产环境使用完整 URL
const baseURL = import.meta.env.DEV ? '' : (import.meta.env.VITE_API_BASE_URL || 'http://www.ka.com')

const request = axios.create({
  baseURL,
  timeout: 30000,
})

// 请求拦截器
request.interceptors.request.use(
  (config) => {
    const pathname = window.location.pathname
    let token
    if (pathname.includes('/admin')) {
      token = localStorage.getItem('admin_token')
    } else if (pathname.includes('/merchant')) {
      token = localStorage.getItem('merchant_token')
    } else {
      token = useUserStore().token
    }
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// 标记是否正在处理 401，防止重复触发
let isHandling401 = false

function handleUnauthorized() {
  if (isHandling401) return
  isHandling401 = true

  // 根据入口分别清 token
  const pathname = window.location.pathname
  const isAdmin    = pathname.includes('/admin')
  const isMerchant = pathname.includes('/merchant')

  if (isAdmin) {
    localStorage.removeItem('admin_token')
  } else if (isMerchant) {
    localStorage.removeItem('merchant_token')
  } else {
    const userStore = useUserStore()
    userStore.clearToken()
  }

  useToast().error('请先登录')

  // admin / merchant 使用 hash 路由，直接改 hash 触发路由守卫跳转登录页
  // user/index 使用 history 路由，使用 shared router 跳转
  if (isAdmin || isMerchant) {
    window.location.hash = '#/login'
    isHandling401 = false
  } else {
    router.push('/login').finally(() => {
      isHandling401 = false
    })
  }
}

// 响应拦截器
// 保持返回完整 axios response，组件用 res.data.code / res.data.data / res.data.pagination 访问
request.interceptors.response.use(
  (response) => {
    const { code, msg } = response.data

    if (code === 401) {
      handleUnauthorized()
      return Promise.reject(new Error(msg || '未登录'))
    }

    // 返回完整 response，让各组件自行判断 res.data.code
    return response
  },
  (error) => {
    if (error.response?.status === 401) {
      handleUnauthorized()
    } else {
      useToast().error(error.message || '网络错误')
    }
    return Promise.reject(error)
  }
)

export default request
