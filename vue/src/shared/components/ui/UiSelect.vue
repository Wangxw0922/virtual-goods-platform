<script setup>
import { ref, watch, computed } from 'vue'

const props = defineProps({
  modelValue: [String, Number],
  label: String,
  options: {
    type: Array,
    default: () => []
  },
  placeholder: {
    type: String,
    default: '请选择'
  },
  error: String,
  disabled: Boolean,
  clearable: Boolean
})

const emit = defineEmits(['update:modelValue'])

const selectedValue = ref(props.modelValue)

watch(() => props.modelValue, (val) => {
  selectedValue.value = val
})

const displayOptions = computed(() => {
  if (props.clearable && selectedValue.value) {
    return [{ label: props.placeholder, value: '' }, ...props.options]
  }
  return props.options
})

function handleChange(e) {
  const value = e.target.value
  selectedValue.value = value
  emit('update:modelValue', value)
}
</script>

<template>
  <div class="mb-4">
    <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
    </label>
    <select
      :value="selectedValue"
      :disabled="disabled"
      @change="handleChange"
      :class="[
        'w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 transition-colors bg-white',
        error ? 'border-red-500 focus:ring-red-500' : 'border-gray-300 focus:ring-blue-500',
        disabled ? 'bg-gray-100 cursor-not-allowed' : ''
      ]"
    >
      <option v-if="!clearable" value="" disabled>{{ placeholder }}</option>
      <option
        v-for="option in displayOptions"
        :key="option.value"
        :value="option.value"
      >
        {{ option.label }}
      </option>
    </select>
    <p v-if="error" class="mt-1 text-xs text-red-500">{{ error }}</p>
  </div>
</template>