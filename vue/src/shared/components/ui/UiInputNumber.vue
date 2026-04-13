<script setup>
import { ref, watch, computed } from 'vue'

const props = defineProps({
  modelValue: Number,
  min: Number,
  max: Number,
  precision: {
    type: Number,
    default: 0
  },
  step: {
    type: Number,
    default: 1
  },
  disabled: Boolean,
  label: String,
  error: String
})

const emit = defineEmits(['update:modelValue'])

const inputValue = ref(props.modelValue ?? 0)

watch(() => props.modelValue, (val) => {
  inputValue.value = val ?? 0
})

const canDecrease = computed(() => {
  if (props.disabled) return false
  if (props.min !== undefined && inputValue.value <= props.min) return false
  return true
})

const canIncrease = computed(() => {
  if (props.disabled) return false
  if (props.max !== undefined && inputValue.value >= props.max) return false
  return true
})

function formatValue(val) {
  if (props.precision === 0) {
    return Math.round(val)
  }
  return Number(val.toFixed(props.precision))
}

function handleInput(e) {
  let value = Number(e.target.value)
  if (isNaN(value)) value = 0

  if (props.min !== undefined && value < props.min) value = props.min
  if (props.max !== undefined && value > props.max) value = props.max

  inputValue.value = formatValue(value)
  emit('update:modelValue', inputValue.value)
}

function decrease() {
  if (!canDecrease.value) return
  const newValue = inputValue.value - props.step
  inputValue.value = formatValue(Math.max(newValue, props.min ?? -Infinity))
  emit('update:modelValue', inputValue.value)
}

function increase() {
  if (!canIncrease.value) return
  const newValue = inputValue.value + props.step
  inputValue.value = formatValue(Math.min(newValue, props.max ?? Infinity))
  emit('update:modelValue', inputValue.value)
}
</script>

<template>
  <div>
    <label v-if="label" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
    </label>
    <div class="flex">
      <button
        type="button"
        @click="decrease"
        :disabled="!canDecrease"
        :class="[
          'px-3 py-2 border rounded-l-lg focus:outline-none transition-colors',
          canDecrease ? 'bg-gray-50 hover:bg-gray-100 text-gray-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed'
        ]"
      >
        -
      </button>
      <input
        type="number"
        :value="inputValue"
        :disabled="disabled"
        @input="handleInput"
        :class="[
          'flex-1 px-3 py-2 border-t border-b focus:outline-none focus:ring-2 text-center',
          error ? 'border-red-500 focus:ring-red-500' : 'border-gray-300 focus:ring-blue-500',
          disabled ? 'bg-gray-100 cursor-not-allowed' : 'bg-white'
        ]"
      />
      <button
        type="button"
        @click="increase"
        :disabled="!canIncrease"
        :class="[
          'px-3 py-2 border rounded-r-lg focus:outline-none transition-colors',
          canIncrease ? 'bg-gray-50 hover:bg-gray-100 text-gray-700' : 'bg-gray-100 text-gray-400 cursor-not-allowed'
        ]"
      >
        +
      </button>
    </div>
    <p v-if="error" class="mt-1 text-xs text-red-500">{{ error }}</p>
  </div>
</template>