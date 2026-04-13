<script setup>
import ToastContainer from '@/shared/components/ui/ToastContainer.vue'
import ConfirmDialog from '@/shared/components/ui/ConfirmDialog.vue'
</script>

<template>
  <router-view />
  <ToastContainer />
  <ConfirmDialog />
</template>

<style>
#app {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  min-height: 100vh;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  margin: 0;
  padding: 0;
  background-color: #f5f7fa;
}
</style>
