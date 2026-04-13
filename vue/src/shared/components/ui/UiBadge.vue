<script setup>
import { computed } from 'vue'

const props = defineProps({
  type: {
    type: String,
    default: 'default',
    validator: (val) => ['success', 'warning', 'danger', 'info', 'default'].includes(val)
  },
  text: String
})

const badgeClass = computed(() => {
  const classes = {
    success: 'bg-green-100 text-green-700',
    warning: 'bg-amber-100 text-amber-700',
    danger: 'bg-red-100 text-red-700',
    info: 'bg-blue-100 text-blue-700',
    default: 'bg-gray-100 text-gray-600'
  }
  return classes[props.type] || classes.default
})
</script>

<template>
  <span :class="['inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium', badgeClass]">
    {{ text }}
  </span>
</template>