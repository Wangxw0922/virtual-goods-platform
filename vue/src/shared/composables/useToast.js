import { reactive } from 'vue'

const state = reactive({
  toasts: []
})

let toastId = 0

function addToast(message, type) {
  const id = ++toastId
  state.toasts.push({ id, message, type })

  setTimeout(() => {
    removeToast(id)
  }, 3000)

  return id
}

function removeToast(id) {
  const index = state.toasts.findIndex(t => t.id === id)
  if (index > -1) {
    state.toasts.splice(index, 1)
  }
}

export function useToast() {
  return {
    success(message) {
      return addToast(message, 'success')
    },
    error(message) {
      return addToast(message, 'error')
    },
    warning(message) {
      return addToast(message, 'warning')
    },
    info(message) {
      return addToast(message, 'info')
    },
    state
  }
}

export function getToastState() {
  return state
}