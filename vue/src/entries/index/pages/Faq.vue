<template>
  <div class="faq-page">
    <div class="page-card">
      <h2 class="page-title">常见问题</h2>
      <p class="page-desc">了解平台使用相关的常见问题解答</p>

      <div class="tab-bar">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          class="tab-btn"
          :class="{ active: activeTab === tab.key }"
          @click="activeTab = tab.key"
        >{{ tab.label }}</button>
      </div>

      <div class="faq-list">
        <details class="faq-item" v-for="item in currentFaqs" :key="item.q">
          <summary class="faq-q">{{ item.q }}</summary>
          <div class="faq-answer" v-html="item.a"></div>
        </details>
      </div>

      <div class="info-alert">
        <span class="alert-icon">ℹ️</span>
        <div>
          <strong>还有其他问题？</strong>
          <p>联系客服：support@faka.com</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'

const activeTab = ref('purchase')

const tabs = [
  { key: 'purchase', label: '购买流程' },
  { key: 'after-sale', label: '订单售后' },
  { key: 'security', label: '账号安全' },
  { key: 'merchant', label: '商家入驻' },
]

const faqData = {
  purchase: [
    { q: '如何购买商品？', a: '<p>1. 在首页或商铺浏览商品，点击商品进入详情页</p><p>2. 选择商品规格，填写购买邮箱</p><p>3. 选择支付方式完成支付</p><p>4. 支付成功后，自动发货商品会立即显示卡密</p>' },
    { q: '游客可以购买吗？', a: '<p>可以。游客只需提供有效的邮箱地址即可完成购买，订单信息会发送到您的邮箱。但建议注册账号，方便管理订单和享受会员权益。</p>' },
    { q: '支持哪些支付方式？', a: '<p>平台支持支付宝、微信支付、易支付 (Epay)、USDT 等多种支付方式。具体以商家实际开通为准。</p>' },
  ],
  'after-sale': [
    { q: '卡密无法使用怎么办？', a: '<p>1. 首先检查卡密是否已过期或使用完毕</p><p>2. 联系商品页面显示的商家联系方式</p><p>3. 如商家未处理，可在订单页面发起投诉</p><p>4. 平台客服将介入处理</p>' },
    { q: '如何申请退款？', a: '<p>虚拟商品特殊性质，除以下情况外不支持退款：</p><p>1. 卡密无法使用且商家无法解决</p><p>2. 商品描述与实际不符</p><p>3. 重复扣款等系统错误</p><p>请在订单页面发起售后申请，平台将公正处理。</p>' },
    { q: '如何投诉商家？', a: '<p>在订单详情页点击"投诉"按钮，填写投诉原因和证据，平台将在 1-3 个工作日内处理。</p>' },
  ],
  security: [
    { q: '如何修改账号信息？', a: '<p>登录账号后，进入个人中心 - 账号设置，可以修改头像、昵称、绑定邮箱等信息。</p>' },
    { q: '忘记密码怎么办？', a: '<p>在登录页面点击"忘记密码"，通过注册邮箱接收验证码重置密码。</p>' },
    { q: '账号被盗如何处理？', a: '<p>立即联系平台客服（客服邮箱：support@faka.com），提供注册信息、历史订单等证据申请找回。</p>' },
  ],
  merchant: [
    { q: '如何申请成为商家？', a: '<p>1. 注册并登录账号</p><p>2. 进入商家入驻页面</p><p>3. 填写店铺信息和联系方式</p><p>4. 等待平台审核（1-3 个工作日）</p><p>5. 审核通过后即可发布商品</p>' },
    { q: '平台收费标准是什么？', a: '<p>平台按订单金额收取一定比例的手续费（具体费率见入驻页面）。无其他隐藏费用，提现不收费。</p>' },
    { q: '如何提现？', a: '<p>进入商家后台 - 财务管理，申请提现。平台每晚自动结算，提现申请将在 1-3 个工作日内处理。</p>' },
  ],
}

const currentFaqs = computed(() => faqData[activeTab.value] || [])
</script>

<style scoped>
.faq-page {
  max-width: 800px;
  margin: 0 auto;
  padding: 40px 20px;
}

.page-card {
  background: #fff;
  border-radius: 12px;
  padding: 32px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}

.page-title {
  text-align: center;
  margin-bottom: 8px;
  font-size: 22px;
  font-weight: 700;
  color: #1a1f3c;
}

.page-desc {
  text-align: center;
  color: #6b7280;
  margin-bottom: 24px;
  font-size: 14px;
}

.tab-bar {
  display: flex;
  gap: 4px;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.tab-btn {
  padding: 8px 16px;
  border: none;
  background: none;
  font-size: 14px;
  color: #6b7280;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
  transition: color 0.2s, border-color 0.2s;
}

.tab-btn:hover {
  color: #3b7fef;
}

.tab-btn.active {
  color: #3b7fef;
  border-bottom-color: #3b7fef;
  font-weight: 600;
}

.faq-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 24px;
}

.faq-item {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.faq-item[open] {
  border-color: #bfdbfe;
}

.faq-q {
  padding: 14px 18px;
  font-size: 14px;
  font-weight: 600;
  color: #1a1f3c;
  cursor: pointer;
  list-style: none;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #fafafa;
  user-select: none;
}

.faq-q::-webkit-details-marker {
  display: none;
}

.faq-q::after {
  content: '▼';
  font-size: 11px;
  color: #9ca3af;
  transition: transform 0.2s;
}

details[open] .faq-q::after {
  transform: rotate(180deg);
}

.faq-item[open] .faq-q {
  background: #eff6ff;
  color: #3b7fef;
}

.faq-answer {
  padding: 14px 18px;
  font-size: 14px;
  color: #4b5563;
  line-height: 1.8;
  border-top: 1px solid #e5e7eb;
}

.faq-answer :deep(p) {
  margin-bottom: 6px;
}

.info-alert {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  padding: 14px 16px;
}

.alert-icon {
  font-size: 18px;
  flex-shrink: 0;
}

.info-alert strong {
  font-size: 14px;
  color: #1a1f3c;
  display: block;
  margin-bottom: 2px;
}

.info-alert p {
  font-size: 13px;
  color: #3b7fef;
  margin: 0;
}
</style>
