import { reactive } from 'vue'

const state = reactive({
  visible: false,
  message: '',
  title: '',
  resolve: null,
  reject: null
})

export function useConfirm() {
  function show(message, title = '确认') {
    state.message = message
    state.title = title
    state.visible = true

    return new Promise((resolve, reject) => {
      state.resolve = resolve
      state.reject = reject
    })
  }

  function confirm() {
    state.visible = false
    if (state.resolve) {
      state.resolve(true)
      state.resolve = null
      state.reject = null
    }
  }

  function cancel() {
    state.visible = false
    if (state.reject) {
      state.reject(new Error('canceled'))
      state.resolve = null
      state.reject = null
    }
  }

  return {
    show,
    confirm,
    cancel,
    state
  }
}

export function getConfirmState() {
  return state
}