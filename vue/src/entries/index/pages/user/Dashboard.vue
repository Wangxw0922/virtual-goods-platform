<template>
  <div class="user-dashboard">
    <div class="dashboard-layout">
      <!-- 左侧边栏 -->
      <aside class="user-sidebar">
        <div class="user-profile">
          <div class="avatar">{{ (userStore.userInfo?.username || '用')[0] }}</div>
          <h3 class="username">{{ userStore.userInfo?.username || '用户' }}</h3>
        </div>
        <nav class="sidebar-nav">
          <router-link class="nav-item" to="/user/dashboard" :class="{ active: $route.path === '/user/dashboard' }">
            🏠 概览
          </router-link>
          <router-link class="nav-item" to="/user/orders" :class="{ active: $route.path === '/user/orders' }">
            📋 我的订单
          </router-link>
          <router-link class="nav-item" to="/user/recharge" :class="{ active: $route.path === '/user/recharge' }">
            💰 充值
          </router-link>
          <router-link class="nav-item" to="/user/reviews" :class="{ active: $route.path === '/user/reviews' }">
            💬 我的评价
          </router-link>
          <router-link class="nav-item" to="/user/settings" :class="{ active: $route.path === '/user/settings' }">
            ⚙️ 账号设置
          </router-link>
        </nav>
      </aside>
      <!-- 右侧内容 -->
      <div class="user-content">
        <router-view />
      </div>
    </div>
  </div>
</template>

<script setup>
import { useUserStore } from '@/shared/stores/user'

const userStore = useUserStore()
</script>

<style scoped>
.user-dashboard {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

.dashboard-layout {
  display: flex;
  gap: 24px;
  align-items: flex-start;
}

.user-sidebar {
  flex: 0 0 220px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  position: sticky;
  top: 80px;
  overflow: hidden;
}

.user-profile {
  text-align: center;
  padding: 24px 16px 20px;
  border-bottom: 1px solid #e5e7eb;
}

.avatar {
  width: 64px;
  height: 64px;
  background: #3b7fef;
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  font-weight: 700;
  margin: 0 auto 12px;
}

.username {
  font-size: 15px;
  font-weight: 600;
  color: #1a1f3c;
}

.sidebar-nav {
  padding: 8px 0;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 11px 20px;
  font-size: 14px;
  color: #4b5563;
  text-decoration: none;
  transition: background 0.15s, color 0.15s;
  border-left: 3px solid transparent;
}

.nav-item:hover {
  background: #f5f7fa;
  color: #3b7fef;
}

.nav-item.active {
  background: #eff6ff;
  color: #3b7fef;
  border-left-color: #3b7fef;
  font-weight: 600;
}

.user-content {
  flex: 1;
  min-width: 0;
}

@media screen and (max-width: 768px) {
  .dashboard-layout {
    flex-direction: column;
  }

  .user-sidebar {
    flex: none;
    width: 100%;
    position: static;
  }

  .sidebar-nav {
    display: flex;
    flex-wrap: wrap;
    padding: 4px;
  }

  .nav-item {
    flex: 1;
    justify-content: center;
    text-align: center;
    padding: 10px 8px;
    border-left: none;
    border-bottom: 2px solid transparent;
    font-size: 13px;
  }

  .nav-item.active {
    border-left-color: transparent;
    border-bottom-color: #3b7fef;
  }
}
</style>
