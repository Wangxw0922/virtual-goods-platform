<script setup>
import { computed } from 'vue'

const props = defineProps({
  total: {
    type: Number,
    default: 0
  },
  pageSize: {
    type: Number,
    default: 10
  },
  currentPage: {
    type: Number,
    default: 1
  },
  pageSizes: {
    type: Array,
    default: () => [10, 20, 50]
  }
})

const emit = defineEmits(['update:currentPage', 'update:pageSize'])

const totalPages = computed(() => Math.ceil(props.total / props.pageSize))

const visiblePages = computed(() => {
  const pages = []
  const total = totalPages.value
  const current = props.currentPage

  if (total <= 7) {
    for (let i = 1; i <= total; i++) pages.push(i)
  } else {
    if (current <= 4) {
      for (let i = 1; i <= 5; i++) pages.push(i)
      pages.push('...')
      pages.push(total)
    } else if (current >= total - 3) {
      pages.push(1)
      pages.push('...')
      for (let i = total - 4; i <= total; i++) pages.push(i)
    } else {
      pages.push(1)
      pages.push('...')
      for (let i = current - 1; i <= current + 1; i++) pages.push(i)
      pages.push('...')
      pages.push(total)
    }
  }
  return pages
})

function goToPage(page) {
  if (page === '...' || page < 1 || page > totalPages.value) return
  emit('update:currentPage', page)
}

function handlePageSizeChange(e) {
  emit('update:pageSize', Number(e.target.value))
  emit('update:currentPage', 1)
}
</script>

<template>
  <div class="flex flex-col sm:flex-row items-center justify-between py-4 px-2 gap-2">
    <!-- Desktop: page size selector -->
    <div class="hidden sm:flex items-center gap-2">
      <span class="text-sm text-gray-700">每页</span>
      <select
        :value="pageSize"
        @change="handlePageSizeChange"
        class="border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
      >
        <option v-for="size in pageSizes" :key="size" :value="size">{{ size }}</option>
      </select>
      <span class="text-sm text-gray-700">条</span>
    </div>

    <!-- Pagination buttons -->
    <div class="flex items-center gap-1">
      <button
        @click="goToPage(currentPage - 1)"
        :disabled="currentPage <= 1"
        class="px-3 py-1 border rounded text-sm disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50"
      >
        上一页
      </button>

      <template v-for="page in visiblePages" :key="page">
        <span v-if="page === '...'" class="px-2 text-gray-400">...</span>
        <button
          v-else
          @click="goToPage(page)"
          :class="[
            'px-3 py-1 border rounded text-sm',
            page === currentPage
              ? 'bg-blue-600 text-white border-blue-600'
              : 'hover:bg-gray-50'
          ]"
        >
          {{ page }}
        </button>
      </template>

      <button
        @click="goToPage(currentPage + 1)"
        :disabled="currentPage >= totalPages"
        class="px-3 py-1 border rounded text-sm disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50"
      >
        下一页
      </button>
    </div>

    <!-- Mobile: simple info -->
    <div class="sm:hidden text-sm text-gray-600">
      第 {{ currentPage }} 页，共 {{ total }} 条
    </div>

    <!-- Desktop: total info -->
    <div class="hidden sm:block text-sm text-gray-600">
      共 {{ total }} 条
    </div>
  </div>
</template>