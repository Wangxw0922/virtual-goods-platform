<!-- vue/src/shared/components/ui/RichEditor.vue -->
<template>
  <div class="rich-editor-wrapper border border-gray-300 rounded-lg overflow-hidden">
    <Toolbar
      :editor="editorRef"
      :defaultConfig="toolbarConfig"
      mode="default"
      class="border-b border-gray-200"
    />
    <Editor
      v-model="htmlContent"
      :defaultConfig="editorConfig"
      mode="default"
      style="min-height: 200px; overflow-y: hidden"
      @onCreated="handleCreated"
    />
  </div>
</template>

<script setup>
import '@wangeditor/editor/dist/css/style.css'
import { ref, shallowRef, onBeforeUnmount, watch } from 'vue'
import { Editor, Toolbar } from '@wangeditor/editor-for-vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: '请输入内容...' },
})
const emit = defineEmits(['update:modelValue'])

const editorRef = shallowRef(null)
const htmlContent = ref(props.modelValue)

const toolbarConfig = {}
const editorConfig = { placeholder: props.placeholder }

const handleCreated = (editor) => {
  editorRef.value = editor
}

// 用 isUpdatingFromParent 标志防止两个 watcher 互相触发的循环
let isUpdatingFromParent = false

watch(() => props.modelValue, (val) => {
  if (val !== htmlContent.value) {
    isUpdatingFromParent = true
    htmlContent.value = val
    isUpdatingFromParent = false
  }
})

watch(htmlContent, (val) => {
  if (!isUpdatingFromParent) {
    emit('update:modelValue', val)
  }
})

onBeforeUnmount(() => {
  if (editorRef.value) editorRef.value.destroy()
})
</script>
