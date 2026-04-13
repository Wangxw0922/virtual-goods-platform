<template>
  <div class="banned-page">
    <div class="page-card">
      <h2 class="page-title">禁售商品目录</h2>
      <p class="page-desc">为保障用户安全和合规经营，平台禁止销售以下类型的商品</p>

      <div class="faq-list">
        <details class="faq-item" v-for="item in bannedItems" :key="item.title">
          <summary class="faq-q">{{ item.title }}</summary>
          <ul class="banned-list">
            <li v-for="(li, i) in item.items" :key="i">{{ li }}</li>
          </ul>
        </details>
      </div>

      <div class="warn-alert">
        <span class="alert-icon">⚠️</span>
        <div>
          <strong>举报违规商品</strong>
          <p>如您发现平台有商家销售上述禁售商品，请立即向平台举报。举报邮箱：report@faka.com</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const bannedItems = [
  {
    title: '法律法规禁止类',
    items: [
      '任何违反国家法律法规的商品或服务',
      '涉及政治敏感、色情、暴力、赌博内容的商品',
      '侵犯知识产权的商品（盗版软件、影视资源等）',
      '虚拟货币、代币发行相关商品',
    ],
  },
  {
    title: '虚拟账号类',
    items: [
      '各类非法获取的账号（被盗账号、黑号等）',
      '涉及实名认证的账号（银行卡、电话卡等）',
      '政府、企业官方平台账号（政务号、公众号等）',
      '涉及个人隐私的账号服务',
    ],
  },
  {
    title: '卡密激活码类',
    items: [
      '来源不明的激活码、兑换码',
      '通过非法手段获取的礼品卡、充值卡',
      '破解版、注册机生成的序列号',
      '试用版、教育版转商用授权',
    ],
  },
  {
    title: '其他禁止类',
    items: [
      '任何形式的刷单、虚假交易服务',
      '涉及传销、资金盘的商品',
      '代开发票、假发票等财税违法商品',
      '其他平台认为不适宜销售的商品',
    ],
  },
]
</script>

<style scoped>
.banned-page {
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

.faq-q::-webkit-details-marker { display: none; }

.faq-q::after {
  content: '▼';
  font-size: 11px;
  color: #9ca3af;
  transition: transform 0.2s;
}

details[open] .faq-q::after { transform: rotate(180deg); }

.faq-item[open] .faq-q {
  background: #fef3c7;
  color: #92400e;
}

.banned-list {
  list-style: disc;
  padding: 14px 18px 14px 36px;
  border-top: 1px solid #e5e7eb;
  line-height: 2;
  color: #4b5563;
  font-size: 14px;
}

.banned-list li {
  margin-bottom: 4px;
}

.warn-alert {
  display: flex;
  gap: 12px;
  align-items: flex-start;
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 8px;
  padding: 14px 16px;
}

.alert-icon {
  font-size: 18px;
  flex-shrink: 0;
}

.warn-alert strong {
  font-size: 14px;
  color: #92400e;
  display: block;
  margin-bottom: 4px;
}

.warn-alert p {
  font-size: 13px;
  color: #78350f;
  margin: 0;
}
</style>
