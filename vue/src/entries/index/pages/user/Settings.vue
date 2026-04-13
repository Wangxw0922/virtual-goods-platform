<template>
  <div class="page-card">
    <h2 class="page-title">账号设置</h2>

    <div class="settings-form">
      <div class="form-row">
        <label class="form-label">头像</label>
        <div class="avatar-wrap">
          <div class="avatar">{{ (userStore.userInfo?.username || '用')[0] }}</div>
          <span class="btn-link-disabled">暂不支持更换</span>
        </div>
      </div>
      <div class="form-row">
        <label class="form-label">用户名</label>
        <input class="form-input" :value="userStore.userInfo?.username" disabled />
      </div>
      <div class="form-row">
        <label class="form-label">邮箱</label>
        <input class="form-input" :value="userStore.userInfo?.email" disabled />
      </div>
      <div class="form-row">
        <label class="form-label">修改密码</label>
        <button class="btn-primary" @click="showPwdModal = true">修改密码</button>
      </div>
    </div>

    <!-- 修改密码弹窗 -->
    <div v-if="showPwdModal" class="modal-overlay" @click.self="closePwdModal">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">修改密码</span>
          <button class="modal-close" @click="closePwdModal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-row-v">
            <label class="form-label-v">当前密码</label>
            <input
              type="password"
              class="form-input"
              v-model="pwdForm.old_password"
              placeholder="请输入当前密码"
              autocomplete="current-password"
            />
          </div>
          <div class="form-row-v">
            <label class="form-label-v">新密码</label>
            <input
              type="password"
              class="form-input"
              v-model="pwdForm.new_password"
              placeholder="请输入新密码（至少6位）"
              autocomplete="new-password"
            />
          </div>
          <div class="form-row-v">
            <label class="form-label-v">确认新密码</label>
            <input
              type="password"
              class="form-input"
              v-model="pwdForm.confirm_password"
              placeholder="请再次输入新密码"
              autocomplete="new-password"
            />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-secondary" @click="closePwdModal">取消</button>
          <button class="btn-primary" :disabled="submitting" @click="handleChangePwd">
            {{ submitting ? '提交中...' : '确认修改' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useUserStore } from '@/shared/stores/user'
import { useToast } from '@/shared/composables/useToast'
import { changePassword } from '@/shared/api/index'

const userStore = useUserStore()
const toast = useToast()

const showPwdModal = ref(false)
const submitting = ref(false)

const pwdForm = reactive({ old_password: '', new_password: '', confirm_password: '' })

const closePwdModal = () => {
  showPwdModal.value = false
  pwdForm.old_password = ''
  pwdForm.new_password = ''
  pwdForm.confirm_password = ''
}

const handleChangePwd = async () => {
  if (!pwdForm.old_password) return toast.error('请输入当前密码')
  if (!pwdForm.new_password || pwdForm.new_password.length < 6) return toast.error('新密码至少6位')
  if (pwdForm.new_password !== pwdForm.confirm_password) return toast.error('两次输入的新密码不一致')

  submitting.value = true
  try {
    const res = await changePassword({ old_password: pwdForm.old_password, new_password: pwdForm.new_password })
    if (res.data.code === 0) {
      toast.success('密码修改成功，请重新登录')
      closePwdModal()
      setTimeout(() => {
        userStore.logout?.()
      }, 1500)
    } else {
      toast.error(res.data.msg || '修改失败')
    }
  } catch {
    toast.error('请求失败')
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.page-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.page-title {
  font-size: 18px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 24px;
}

.settings-form {
  max-width: 480px;
}

.form-row {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.form-label {
  flex: 0 0 80px;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  text-align: right;
}

.form-input {
  flex: 1;
  padding: 9px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  outline: none;
  background: #f9fafb;
  color: #374151;
  box-sizing: border-box;
  width: 100%;
}

.form-input:disabled {
  color: #9ca3af;
  cursor: not-allowed;
}

.form-input:focus { border-color: #3b7fef; background: #fff; }

.avatar-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.avatar {
  width: 56px;
  height: 56px;
  background: #3b7fef;
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  font-weight: 700;
}

.btn-link-disabled {
  font-size: 13px;
  color: #9ca3af;
}

.btn-primary {
  padding: 9px 20px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-primary:hover:not(:disabled) { background: #2d6fd9; }
.btn-primary:disabled { opacity: 0.65; cursor: not-allowed; }

.btn-secondary {
  padding: 9px 16px;
  background: #fff;
  color: #374151;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-secondary:hover { background: #f9fafb; }

/* 弹窗 */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-box {
  background: #fff;
  border-radius: 12px;
  width: 400px;
  max-width: 92vw;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 20px 14px;
  border-bottom: 1px solid #f3f4f6;
}

.modal-title {
  font-size: 16px;
  font-weight: 600;
  color: #1a1f3c;
}

.modal-close {
  background: none;
  border: none;
  font-size: 20px;
  color: #9ca3af;
  cursor: pointer;
  line-height: 1;
  padding: 0;
}

.modal-close:hover { color: #374151; }

.modal-body {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.form-row-v {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.form-label-v {
  font-size: 13px;
  font-weight: 500;
  color: #374151;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 14px 20px 18px;
  border-top: 1px solid #f3f4f6;
}
</style>
