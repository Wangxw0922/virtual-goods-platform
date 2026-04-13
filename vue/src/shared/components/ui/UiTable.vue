<script setup>
defineProps({
  columns: {
    type: Array,
    default: () => []
  },
  data: {
    type: Array,
    default: () => []
  },
  loading: {
    type: Boolean,
    default: false
  }
})
</script>

<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th
            v-for="col in columns"
            :key="col.prop"
            :style="col.width ? { width: col.width } : {}"
            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
          >
            {{ col.label }}
          </th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-gray-200">
        <!-- Loading skeleton -->
        <template v-if="loading">
          <tr v-for="i in 5" :key="i">
            <td
              v-for="col in columns"
              :key="col.prop"
              class="px-6 py-4 whitespace-nowrap"
            >
              <div class="animate-pulse h-4 bg-gray-200 rounded w-3/4"></div>
            </td>
          </tr>
        </template>
        <!-- Empty state -->
        <tr v-else-if="!data || data.length === 0">
          <td :colspan="columns.length" class="px-6 py-12 text-center text-gray-500">
            暂无数据
          </td>
        </tr>
        <!-- Data rows -->
        <tr v-else v-for="(row, index) in data" :key="index" class="hover:bg-gray-50">
          <td
            v-for="col in columns"
            :key="col.prop"
            class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
          >
            <slot :name="col.prop" :row="row">
              {{ col.formatter ? col.formatter(row) : row[col.prop] }}
            </slot>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>