<template>
  <div class="space-y-4">
    <!-- 修改密码 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-5">
        <LockClosedIcon class="w-5 h-5 text-gray-600" />
        <h3 class="text-base font-semibold text-gray-800">修改密码</h3>
      </div>

      <div class="space-y-4 max-w-md">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">当前密码</label>
          <UiInput
            v-model="passwordForm.old_password"
            type="password"
            placeholder="请输入当前密码"
          />
          <p v-if="pwdErrors.old_password" class="mt-1 text-xs text-red-500">{{ pwdErrors.old_password }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">新密码</label>
          <UiInput
            v-model="passwordForm.new_password"
            type="password"
            placeholder="请输入新密码（至少 6 位）"
          />
          <p v-if="pwdErrors.new_password" class="mt-1 text-xs text-red-500">{{ pwdErrors.new_password }}</p>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">确认密码</label>
          <UiInput
            v-model="passwordForm.confirm_password"
            type="password"
            placeholder="请再次输入新密码"
          />
          <p v-if="pwdErrors.confirm_password" class="mt-1 text-xs text-red-500">{{ pwdErrors.confirm_password }}</p>
        </div>
        <button
          @click="handleChangePassword"
          :disabled="changing"
          class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-white text-sm font-medium rounded-lg transition-colors"
        >
          {{ changing ? '保存中...' : '保存修改' }}
        </button>
      </div>
    </div>

    <!-- 登录日志 -->
    <div class="bg-white rounded-xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-5">
        <DocumentTextIcon class="w-5 h-5 text-gray-600" />
        <h3 class="text-base font-semibold text-gray-800">最近登录记录</h3>
      </div>

      <UiTable :columns="logColumns" :data="loginLogs" :loading="loading">
        <template #status="{ row }">
          <UiBadge :type="row.status === 1 ? 'success' : 'danger'" :text="row.status === 1 ? '成功' : '失败'" />
        </template>
      </UiTable>

      <!-- 空状态 -->
      <div v-if="!loading && loginLogs.length === 0" class="py-12 text-center">
        <div class="text-4xl mb-3">📋</div>
        <p class="text-gray-400 text-sm">暂无登录记录</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { LockClosedIcon, DocumentTextIcon } from '@heroicons/vue/24/outline'
import UiInput from '@/shared/components/ui/UiInput.vue'
import UiTable from '@/shared/components/ui/UiTable.vue'
import UiBadge from '@/shared/components/ui/UiBadge.vue'
import { useToast } from '@/shared/composables/useToast'
import { changePassword, getLoginLogs } from '@/shared/api/index.js'

const toast = useToast()
const changing = ref(false)
const loading = ref(false)
const loginLogs = ref([])

const passwordForm = reactive({
  old_password: '',
  new_password: '',
  confirm_password: '',
})

const pwdErrors = reactive({
  old_password: '',
  new_password: '',
  confirm_password: '',
})

const logColumns = [
  { prop: 'ip', label: '登录 IP', width: '160px' },
  { prop: 'user_agent', label: '设备/浏览器信息' },
  { prop: 'created_at', label: '登录时间', width: '180px' },
  { prop: 'status', label: '状态', width: '100px' },
]

const validate = () => {
  pwdErrors.old_password = passwordForm.old_password ? '' : '请输入当前密码'
  pwdErrors.new_password = passwordForm.new_password
    ? (passwordForm.new_password.length >= 6 ? '' : '密码长度不能少于 6 位')
    : '请输入新密码'
  pwdErrors.confirm_password = passwordForm.confirm_password
    ? (passwordForm.confirm_password === passwordForm.new_password ? '' : '两次输入的密码不一致')
    : '请确认新密码'
  return !pwdErrors.old_password && !pwdErrors.new_password && !pwdErrors.confirm_password
}

const handleChangePassword = async () => {
  if (!validate()) return
  changing.value = true
  try {
    const res = await changePassword({
      old_password: passwordForm.old_password,
      new_password: passwordForm.new_password,
    })
    if (res.data.code === 0) {
      toast.success('密码修改成功，请重新登录')
      passwordForm.old_password = ''
      passwordForm.new_password = ''
      passwordForm.confirm_password = ''
    } else {
      toast.error(res.data.message || '密码修改失败')
    }
  } catch (error) {
    console.error('Failed to change password:', error)
    toast.error('密码修改失败，请检查当前密码是否正确')
  } finally {
    changing.value = false
  }
}

onMounted(async () => {
  loading.value = true
  try {
    const res = await getLoginLogs()
    if (res.data.code === 0) {
      loginLogs.value = res.data.data || []
    }
  } catch (error) {
    console.error('Failed to load login logs:', error)
  } finally {
    loading.value = false
  }
})
</script>
