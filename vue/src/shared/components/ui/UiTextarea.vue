<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  modelValue: String,
  label: String,
  rows: {
    type: Number,
    default: 4
  },
  placeholder: String,
  error: String
})

const emit = defineEmits(['update:modelValue'])

const textareaValue = ref(props.modelValue)

watch(() => props.modelValue, (val) => {
  textareaValue.value = val
})

function handleInput(e) {
  const value = e.target.value
  textareaValue.value = value
  emit('update:modelValue', value)
}
</script>

<template>
  <div class="mb-4">
    <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
    </label>
    <textarea
      :value="textareaValue"
      :rows="rows"
      :placeholder="placeholder"
      @input="handleInput"
      :class="[
        'w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 transition-colors resize-none',
        error ? 'border-red-500 focus:ring-red-500' : 'border-gray-300 focus:ring-blue-500'
      ]"
    />
    <p v-if="error" class="mt-1 text-xs text-red-500">{{ error }}</p>
  </div>
</template>