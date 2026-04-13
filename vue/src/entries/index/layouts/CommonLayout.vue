<template>
  <div class="common-layout">
    <header class="site-header">
      <div class="header-content">
        <div class="logo">
          <router-link to="/">
            <span class="logo-icon">🐳</span>
            <span class="logo-text">发卡平台</span>
          </router-link>
        </div>
        <nav class="desktop-nav">
          <router-link to="/" class="nav-link" :class="{ active: $route.path === '/' }">网站首页</router-link>
          <router-link to="/orders" class="nav-link">订单查询</router-link>
          <router-link to="/banned" class="nav-link">禁售目录</router-link>
          <router-link to="/faq" class="nav-link">常见问题</router-link>
        </nav>
        <button class="mobile-menu-btn" @click="showMobileMenu = !showMobileMenu" aria-label="菜单">
          <span v-if="showMobileMenu">✕</span>
          <span v-else>☰</span>
        </button>
        <div class="user-actions desktop-actions">
          <a href="/merchant" class="merchant-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:5px"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            商家中心
          </a>
        </div>
      </div>
    </header>

    <!-- 移动端菜单 -->
    <div v-if="showMobileMenu" class="mobile-menu">
      <div class="mobile-nav-links">
        <router-link to="/" class="mobile-nav-link" @click="showMobileMenu = false">网站首页</router-link>
        <router-link to="/orders" class="mobile-nav-link" @click="showMobileMenu = false">订单查询</router-link>
        <router-link to="/banned" class="mobile-nav-link" @click="showMobileMenu = false">禁售目录</router-link>
        <router-link to="/faq" class="mobile-nav-link" @click="showMobileMenu = false">常见问题</router-link>
      </div>
      <div class="mobile-user-actions">
        <a href="/merchant" class="merchant-btn-mobile">商家中心</a>
      </div>
    </div>

    <main class="site-main">
      <router-view />
    </main>

    <footer class="site-footer">
      <div class="footer-main">
        <div class="footer-col">
          <h4 class="footer-col-title">入驻服务</h4>
          <ul class="footer-links">
            <li><a href="/merchant">商家入驻</a></li>
            <li><a href="#">入驻咨询</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4 class="footer-col-title">联系我们</h4>
          <ul class="footer-links">
            <li>客服QQ：<a href="#">76889352</a></li>
            <li>客服微信：xxxxxx</li>
            <li>客服电话：18888888888</li>
          </ul>
        </div>
        <div class="footer-col">
          <h4 class="footer-col-title">平台公示</h4>
          <ul class="footer-links">
            <li><a href="/banned">禁售商品</a></li>
            <li><a href="#">违规商品举报</a></li>
          </ul>
        </div>
        <div class="footer-col">
          <h4 class="footer-col-title">法律条款</h4>
          <ul class="footer-links">
            <li><a href="#">服务协议</a></li>
            <li><a href="#">隐私政策</a></li>
            <li><a href="#">商品发布条例</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© 2026 发卡平台 版权所有</p>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const showMobileMenu = ref(false)
</script>

<style scoped>
.common-layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* ===== HEADER ===== */
.site-header {
  background: #fff;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
  padding: 0;
  height: 60px;
  position: sticky;
  top: 0;
  z-index: 1000;
}

.header-content {
  max-width: 1200px;
  margin: 0 auto;
  height: 100%;
  display: flex;
  align-items: center;
  gap: 32px;
  padding: 0 20px;
}

.logo a {
  display: flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
  flex-shrink: 0;
}

.logo-icon {
  font-size: 22px;
}

.logo-text {
  font-size: 18px;
  font-weight: 700;
  color: #1a1f3c;
  letter-spacing: -0.3px;
}

/* Desktop nav */
.desktop-nav {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 1;
}

.nav-link {
  padding: 6px 14px;
  font-size: 14px;
  color: #4b5563;
  text-decoration: none;
  border-radius: 6px;
  transition: color 0.2s, background 0.2s;
}

.nav-link:hover,
.nav-link.active {
  color: #3b7fef;
  background: #eff6ff;
}

.nav-link.router-link-exact-active {
  color: #3b7fef;
  background: #eff6ff;
}

/* Merchant button */
.user-actions {
  display: flex;
  align-items: center;
  flex-shrink: 0;
}

.merchant-btn {
  display: inline-flex;
  align-items: center;
  padding: 7px 18px;
  background: #3b7fef;
  color: #fff;
  border-radius: 20px;
  font-size: 14px;
  font-weight: 500;
  text-decoration: none;
  transition: background 0.2s, transform 0.15s;
  cursor: pointer;
}

.merchant-btn:hover {
  background: #2d6fd9;
  transform: translateY(-1px);
}

/* Mobile menu toggle */
.mobile-menu-btn {
  font-size: 20px;
  cursor: pointer;
  display: none;
  color: #4b5563;
  margin-left: auto;
  background: none;
  border: none;
  padding: 4px 8px;
  line-height: 1;
}

/* Mobile menu */
.mobile-menu {
  background: #fff;
  border-bottom: 1px solid #f0f0f0;
  padding: 8px 0;
  display: none;
}

.mobile-nav-links {
  display: flex;
  flex-direction: column;
}

.mobile-nav-link {
  display: block;
  padding: 12px 20px;
  color: #4b5563;
  text-decoration: none;
  font-size: 14px;
  border-bottom: 1px solid #f7f7f7;
}

.mobile-nav-link:hover {
  background: #f5f7fa;
  color: #3b7fef;
}

.mobile-user-actions {
  padding: 12px 20px;
}

.merchant-btn-mobile {
  display: inline-flex;
  align-items: center;
  padding: 8px 20px;
  background: #3b7fef;
  color: #fff;
  border-radius: 20px;
  font-size: 14px;
  text-decoration: none;
  font-weight: 500;
}

/* ===== MAIN ===== */
.site-main {
  flex: 1;
  min-height: calc(100vh - 60px - 220px);
  padding: 0;
}

/* ===== FOOTER ===== */
.site-footer {
  background: #1a1f3c;
  color: #9ca3af;
}

.footer-main {
  max-width: 1200px;
  margin: 0 auto;
  padding: 48px 20px 32px;
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 40px;
}

.footer-col-title {
  color: #f3f4f6;
  font-size: 15px;
  font-weight: 600;
  margin-bottom: 16px;
}

.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
}

.footer-links li {
  margin-bottom: 10px;
  font-size: 13px;
  line-height: 1.5;
}

.footer-links a {
  color: #9ca3af;
  text-decoration: none;
  transition: color 0.2s;
}

.footer-links a:hover {
  color: #e5e7eb;
}

.footer-bottom {
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  text-align: center;
  padding: 16px 20px;
  font-size: 12px;
  color: #6b7280;
}

/* ===== RESPONSIVE ===== */
@media screen and (max-width: 768px) {
  .desktop-nav,
  .desktop-actions {
    display: none;
  }

  .mobile-menu-btn {
    display: block;
  }

  .mobile-menu {
    display: block;
  }

  .header-content {
    padding: 0 12px;
    gap: 12px;
  }

  .footer-main {
    grid-template-columns: repeat(2, 1fr);
    gap: 28px;
    padding: 32px 16px 24px;
  }

  .site-main {
    min-height: calc(100vh - 60px - 280px);
  }
}

@media screen and (max-width: 480px) {
  .footer-main {
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }
}
</style>
