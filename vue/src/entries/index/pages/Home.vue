<template>
  <div class="home-page">

    <!-- ===== HERO ===== -->
    <section class="hero-section">
      <div class="hero-container">
        <div class="hero-left">
          <h1 class="hero-title">
            为 <span class="hero-highlight">数字虚拟商品</span><br>
            量身打造的自动寄售平台
          </h1>
          <p class="hero-subtitle">
            数字卡密、课程、文章、绘画、创意作品、软件、电子书、音乐和游戏<br>
            等商品自动发货，将有价值的数字内容变现。
          </p>
          <a href="/merchant" class="hero-cta">开通小店</a>
        </div>
        <div class="hero-right">
          <div class="hero-visual">
            <!-- Shop card -->
            <div class="vis-card vis-shop-card">
              <div class="vis-shop-icon">🏪</div>
              <div class="vis-shop-info">
                <div class="vis-shop-name">我的小店</div>
                <div class="vis-stars">★★★★★</div>
              </div>
            </div>
            <!-- Revenue card -->
            <div class="vis-card vis-revenue-card">
              <div class="vis-rev-label">流水</div>
              <div class="vis-rev-amount">¥888,888,888</div>
              <div class="vis-progress">
                <div class="vis-progress-fill"></div>
              </div>
            </div>
            <!-- Products card -->
            <div class="vis-card vis-products-card">
              <div class="vis-prod-row" v-for="(c, i) in ['#fbbf24','#3b7fef','#10b981']" :key="i">
                <div class="vis-prod-thumb" :style="{ background: c }"></div>
                <div class="vis-prod-lines">
                  <div class="vis-line" :style="{ width: [72, 55, 80][i] + '%' }"></div>
                  <div class="vis-line vis-line-short"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== INDUSTRY ===== -->
    <section class="section-white">
      <div class="section-container">
        <h2 class="section-title">覆盖多元行业及品类</h2>
        <p class="section-sub">多品类覆盖，丰富的服务</p>
        <div class="industry-layout">
          <div class="industry-tabs">
            <div
              v-for="(tab, i) in industryTabs"
              :key="tab.key"
              :class="['ind-tab', { 'ind-tab-active': activeIndustry === i }]"
              @click="activeIndustry = i"
            >
              <span class="ind-tab-icon">{{ tab.icon }}</span>
              {{ tab.name }}
            </div>
          </div>
          <div class="industry-right">
            <div class="ind-cases">
              <div class="ind-case" v-for="c in industryTabs[activeIndustry].cases" :key="c.title">
                <span class="ind-case-tag">{{ c.tag }}</span>
                <div>
                  <p class="ind-case-title">{{ c.title }}</p>
                  <p class="ind-case-desc">{{ c.desc }}</p>
                </div>
              </div>
            </div>
            <div class="ind-visual">
              <div class="ind-visual-box">
                <span class="ind-visual-icon">{{ industryTabs[activeIndustry].visual }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== WHY CHOOSE US ===== -->
    <section class="section-gray">
      <div class="section-container">
        <h2 class="section-title">为什么选择我们</h2>
        <p class="section-sub">极速开通私域专属小店，一起探索更高效的交易方式</p>
        <div class="why-grid">
          <div class="why-card" v-for="w in whyItems" :key="w.title">
            <h3 class="why-card-title">
              <span class="why-dot" :style="{ background: w.color }"></span>
              {{ w.title }}
            </h3>
            <div class="why-points">
              <div class="why-point" v-for="p in w.points" :key="p.title">
                <div class="why-point-title">
                  <span class="why-check" :style="{ color: w.color }">✓</span>
                  {{ p.title }}
                </div>
                <p class="why-point-desc">{{ p.desc }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== THREE STEPS ===== -->
    <section class="section-white">
      <div class="section-container">
        <h2 class="section-title">三步开启售卖</h2>
        <p class="section-sub">简单操作，发布宝贝、分享链接，让您轻松获得收益。</p>
        <div class="steps-row">
          <div class="step-card" v-for="s in steps" :key="s.num">
            <p class="step-num-title">{{ s.num }}. {{ s.title }}</p>
            <div class="step-icon-wrap">
              <span class="step-icon">{{ s.icon }}</span>
            </div>
            <p class="step-desc">{{ s.desc }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ===== HOT GOODS ===== -->
    <section class="section-gray" id="goods-section">
      <div class="section-container">
        <h2 class="section-title">热门商品</h2>
        <div class="filter-bar">
          <div class="search-input-wrap">
            <input
              v-model="searchKeyword"
              class="search-input"
              placeholder="搜索商品"
              @keyup.enter="handleSearch"
            />
            <button class="search-btn" @click="handleSearch">🔍</button>
          </div>
          <select
            v-model="selectedCategory"
            class="category-select"
            @change="handleCategoryChange"
          >
            <option value="">全部分类</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
          </select>
        </div>
        <div v-if="loading" class="loading-wrap">
          <div class="skeleton-grid">
            <div class="skeleton-card" v-for="i in 8" :key="i">
              <div class="skeleton-cover skeleton-pulse"></div>
              <div class="skeleton-body">
                <div class="skeleton-line skeleton-pulse" style="width:70%"></div>
                <div class="skeleton-line skeleton-pulse" style="width:50%"></div>
                <div class="skeleton-line skeleton-pulse" style="width:40%"></div>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="goods-grid">
          <div class="goods-card" v-for="goods in goodsList" :key="goods.id" @click="goToGoodsDetail(goods.id)">
            <div class="goods-cover">
              <img :src="goods.cover_image || defaultCover" alt="" />
              <div class="goods-badge" v-if="goods.original_price">优惠</div>
            </div>
            <div class="goods-info">
              <h3 class="goods-name">{{ goods.name }}</h3>
              <p class="goods-desc">{{ truncateDesc(goods.description) }}</p>
              <div class="goods-price-row">
                <span class="price-cur">¥{{ goods.price }}</span>
                <span class="price-ori" v-if="goods.original_price">¥{{ goods.original_price }}</span>
              </div>
              <div class="goods-meta">
                <span>销量 {{ goods.sales_count || 0 }}</span>
                <span :class="{ 'stock-low': goods.stock < 10 }">
                  {{ goods.stock > 0 ? '库存 ' + goods.stock : '售罄' }}
                </span>
              </div>
            </div>
          </div>
        </div>
        <div v-if="!loading && goodsList.length === 0" class="empty-state">
          <span class="empty-icon">📦</span>
          <p>暂无商品</p>
        </div>
        <div class="pagination-wrap" v-if="pagination.total > pagination.per_page">
          <UiPagination
            v-model:currentPage="pagination.current_page"
            v-model:pageSize="pagination.per_page"
            :total="pagination.total"
            :pageSizes="[12, 24, 36]"
            @update:currentPage="handlePageChange"
            @update:pageSize="handleSizeChange"
          />
        </div>
      </div>
    </section>

    <!-- ===== LATEST NEWS ===== -->
    <section class="section-white">
      <div class="section-container">
        <h2 class="section-title">最新资讯</h2>
        <p class="section-sub">为您推荐最新的公告、营销活动、招商信息，帮助您快速了解我们</p>
        <div class="news-grid">
          <div class="news-col" v-for="col in newsColumns" :key="col.title">
            <div class="news-col-hdr">
              <span class="news-col-name">{{ col.title }}</span>
              <a class="news-more-link" href="#">查看更多</a>
            </div>
            <div class="news-list">
              <div
                class="news-item"
                v-for="(item, idx) in col.items"
                :key="idx"
                @click="handleNewsClick(item)"
              >
                <span class="news-idx">{{ idx + 1 }}.</span>
                <div class="news-body">
                  <p class="news-item-title">{{ item.title }}</p>
                  <p class="news-item-date">{{ item.date }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Notice Dialog -->
    <div v-if="noticeDialogVisible" class="modal-overlay" @click.self="noticeDialogVisible = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">{{ selectedNotice?.title }}</span>
          <button class="modal-close" @click="noticeDialogVisible = false">✕</button>
        </div>
        <div class="modal-body notice-content" v-html="selectedNotice?.content"></div>
        <div class="modal-footer">
          <button class="modal-close-btn" @click="noticeDialogVisible = false">关闭</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { getGoodsList, getCategories } from '@/shared/api'
import UiPagination from '@/shared/components/ui/UiPagination.vue'

const router = useRouter()
const toast = useToast()

// ---- Industry tabs ----
const activeIndustry = ref(0)
const industryTabs = [
  {
    key: 'knowledge', name: '知识付费', icon: '📖', visual: '📚',
    cases: [
      { tag: '案例一', title: '单图文/音视频', desc: '专业知识、自媒体知识、创业知识等各类知识付费内容，全面支持图文、音频、视频等内容服务形式。' },
      { tag: '案例二', title: '多章节知识内容', desc: '专业课程、小说、电子书等多章节内容，搭配组合形成你的专属内容产品变现体系。' },
    ]
  },
  {
    key: 'card', name: '虚拟卡密', icon: '💳', visual: '🎮',
    cases: [
      { tag: '案例一', title: '游戏点卡/充值码', desc: '各类游戏点卡、充值码、激活码等，支持批量导入，自动发货，高效便捷。' },
      { tag: '案例二', title: '软件激活码', desc: '正版软件激活码、会员兑换码等数字商品，安全加密存储，即购即用。' },
    ]
  },
  {
    key: 'resource', name: '数字资源', icon: '💾', visual: '🖥️',
    cases: [
      { tag: '案例一', title: '设计素材', desc: '字体、图标、UI素材、PS模板等设计资源，一键下载，即时交付。' },
      { tag: '案例二', title: '学习资料', desc: '电子书、学习笔记、考试资料等学习资源，高清版权保障。' },
    ]
  },
  {
    key: 'benefit', name: '数字权益', icon: '🎁', visual: '🎫',
    cases: [
      { tag: '案例一', title: '会员账号', desc: '各类平台会员账号、优惠券、权益码，批量管理，自动发卡。' },
      { tag: '案例二', title: '数字服务', desc: '云存储空间、流量包、服务订阅等数字服务权益，一键交付。' },
    ]
  },
]

// ---- Why items ----
const whyItems = [
  {
    title: '快速开店、轻松运营', color: '#3b7fef',
    points: [
      { title: '两步开通专属小店', desc: '10分钟快速开通，支持移动和PC端的展示曝光，助你获取全网流量' },
      { title: '高效率支付流程', desc: '极简支付跳转页面，优化支付流程的每个环节都提高转化率' },
    ]
  },
  {
    title: '虚拟电商全场景', color: '#06b6d4',
    points: [
      { title: '多种销售模板', desc: '知识付费、卡密、资源、权益等多种销售类型，专注虚拟电商' },
      { title: '全场景运营', desc: '优惠券/限时折扣/满折/满减等多种营销场景能力支持' },
    ]
  },
  {
    title: '高可靠性', color: '#10b981',
    points: [
      { title: '实时备份', desc: '实时备份，让您的数据免于丢失，保障数据安全' },
      { title: '高速体验', desc: '全网加速服务，让用户购买永无卡顿' },
    ]
  },
  {
    title: '多样支付渠道', color: '#f59e0b',
    points: [
      { title: '持牌机构清算', desc: '资金管理的一站式合规分账解决方案，为用户的资金安全保驾护航' },
      { title: '扫码支付、网银支付', desc: '支付宝、微信、云闪付等多种支付稳定高效支持超大流水' },
    ]
  },
]

// ---- Steps ----
const steps = [
  { num: '1', icon: '📦', title: '发布宝贝', desc: '你可以创建图文/资料/音频/视频链接。' },
  { num: '2', icon: '🔗', title: '分享链接', desc: '将链接分享至你的粉丝聚集地如微博、公众号等。' },
  { num: '3', icon: '💰', title: '获得收益', desc: '当你的宝贝被购买后当即获得收益。' },
]

// ---- News ----
const newsColumns = ref([
  {
    title: '公告',
    items: [
      { title: '平台新规：禁止销售任何违法商品', date: '2026-03-10', content: '为了维护良好的交易环境，平台严禁销售任何违法违规商品，违规商家将被永久封号。' },
      { title: '新增 USDT 支付方式', date: '2026-03-05', content: '平台已支持 USDT 支付，欢迎使用加密货币进行支付。' },
    ]
  },
  {
    title: '新闻动态',
    items: [
      { title: '虚拟电商平台引领个性化购物新潮流', date: '2026-03-07' },
      { title: '掌握私域运营技巧，打造强大的客户基础', date: '2026-03-05' },
    ]
  },
  {
    title: '常见问题',
    items: [
      { title: '用户下单使用疑问', date: '2026-03-01' },
      { title: '平台安全吗', date: '2026-02-28' },
    ]
  },
])

// ---- Goods ----
const goodsList = ref([])
const categories = ref([])
const loading = ref(false)
const searchKeyword = ref('')
const selectedCategory = ref('')
const pagination = ref({ current_page: 1, per_page: 12, total: 0 })
const defaultCover = 'https://via.placeholder.com/400x300/3b7fef/ffffff?text=商品'

const loadGoodsList = async () => {
  loading.value = true
  try {
    const params = {
      page: pagination.value.current_page,
      page_size: pagination.value.per_page,
    }
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (searchKeyword.value) params.keyword = searchKeyword.value
    const data = await getGoodsList(params)
    goodsList.value = data.data || []
    if (data.pagination) pagination.value = data.pagination
  } catch (e) {
    console.error(e)
    toast.error('加载商品失败')
  } finally {
    loading.value = false
  }
}

const loadCategories = async () => {
  try {
    const data = await getCategories()
    categories.value = data || []
  } catch (e) {
    console.error(e)
  }
}

const handleSearch = () => { pagination.value.current_page = 1; loadGoodsList() }
const handleCategoryChange = () => { pagination.value.current_page = 1; loadGoodsList() }
const handlePageChange = (p) => { pagination.value.current_page = p; loadGoodsList() }
const handleSizeChange = (s) => { pagination.value.per_page = s; pagination.value.current_page = 1; loadGoodsList() }
const goToGoodsDetail = (id) => router.push(`/goods/${id}`)
const truncateDesc = (desc) => {
  if (!desc) return ''
  const t = desc.replace(/<[^>]+>/g, '')
  return t.length > 50 ? t.substring(0, 50) + '...' : t
}

// ---- Notice dialog ----
const noticeDialogVisible = ref(false)
const selectedNotice = ref(null)
const handleNewsClick = (item) => {
  if (item.content) {
    selectedNotice.value = item
    noticeDialogVisible.value = true
  }
}

onMounted(() => {
  loadGoodsList()
  loadCategories()
})
</script>

<style scoped>
/* ========== SHARED ========== */
.home-page {
  background: #f5f7fa;
}

.section-white {
  background: #fff;
}

.section-gray {
  background: #f5f7fa;
}

.section-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 64px 20px;
}

.section-title {
  text-align: center;
  font-size: 28px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 10px;
}

.section-sub {
  text-align: center;
  font-size: 15px;
  color: #6b7280;
  margin-bottom: 44px;
}

/* ========== HERO ========== */
.hero-section {
  background: linear-gradient(135deg, #e8f1ff 0%, #f0f6ff 60%, #e8eeff 100%);
  padding: 80px 0 60px;
  overflow: hidden;
}

.hero-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
  display: flex;
  align-items: center;
  gap: 48px;
}

.hero-left {
  flex: 1;
  min-width: 0;
}

.hero-title {
  font-size: 38px;
  font-weight: 800;
  color: #1a1f3c;
  line-height: 1.3;
  margin-bottom: 18px;
}

.hero-highlight {
  color: #3b7fef;
}

.hero-subtitle {
  font-size: 15px;
  color: #6b7280;
  line-height: 1.8;
  margin-bottom: 32px;
}

.hero-cta {
  display: inline-block;
  padding: 12px 32px;
  background: #3b7fef;
  color: #fff;
  border-radius: 24px;
  font-size: 15px;
  font-weight: 600;
  text-decoration: none;
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
  box-shadow: 0 4px 14px rgba(59, 127, 239, 0.35);
}

.hero-cta:hover {
  background: #2d6fd9;
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(59, 127, 239, 0.45);
}

/* Hero visual mockup */
.hero-right {
  flex: 0 0 420px;
  position: relative;
}

.hero-visual {
  position: relative;
  height: 320px;
}

.vis-card {
  position: absolute;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  padding: 16px;
}

.vis-shop-card {
  top: 0;
  right: 20px;
  display: flex;
  align-items: center;
  gap: 12px;
  width: 160px;
}

.vis-shop-icon {
  font-size: 32px;
  flex-shrink: 0;
}

.vis-shop-name {
  font-size: 13px;
  font-weight: 600;
  color: #1a1f3c;
}

.vis-stars {
  font-size: 11px;
  color: #f59e0b;
  margin-top: 2px;
}

.vis-revenue-card {
  top: 90px;
  left: 0;
  width: 220px;
}

.vis-rev-label {
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 4px;
}

.vis-rev-amount {
  font-size: 22px;
  font-weight: 700;
  color: #3b7fef;
  margin-bottom: 10px;
}

.vis-progress {
  height: 6px;
  background: #e5e7eb;
  border-radius: 3px;
  overflow: hidden;
}

.vis-progress-fill {
  height: 100%;
  width: 70%;
  background: linear-gradient(90deg, #3b7fef, #06b6d4);
  border-radius: 3px;
}

.vis-products-card {
  bottom: 20px;
  right: 0;
  width: 200px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.vis-prod-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.vis-prod-thumb {
  width: 32px;
  height: 32px;
  border-radius: 6px;
  flex-shrink: 0;
}

.vis-prod-lines {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.vis-line {
  height: 7px;
  background: #e5e7eb;
  border-radius: 4px;
}

.vis-line-short {
  width: 40% !important;
  background: #f3f4f6;
}

/* ========== INDUSTRY ========== */
.industry-layout {
  display: flex;
  gap: 32px;
  align-items: flex-start;
}

.industry-tabs {
  flex-shrink: 0;
  width: 140px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.ind-tab {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  color: #4b5563;
  transition: all 0.2s;
}

.ind-tab:hover {
  background: #f5f7fa;
  color: #3b7fef;
}

.ind-tab-active {
  background: #eff6ff;
  color: #3b7fef;
  font-weight: 600;
}

.ind-tab-icon {
  font-size: 18px;
}

.industry-right {
  flex: 1;
  display: flex;
  gap: 24px;
  align-items: flex-start;
}

.ind-cases {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.ind-case {
  display: flex;
  gap: 14px;
  align-items: flex-start;
}

.ind-case-tag {
  flex-shrink: 0;
  font-size: 12px;
  background: #dbeafe;
  color: #3b7fef;
  padding: 2px 8px;
  border-radius: 4px;
  margin-top: 2px;
  font-weight: 500;
}

.ind-case-title {
  font-size: 15px;
  font-weight: 600;
  color: #1a1f3c;
  margin-bottom: 5px;
}

.ind-case-desc {
  font-size: 13px;
  color: #6b7280;
  line-height: 1.7;
}

.ind-visual {
  flex-shrink: 0;
  width: 220px;
}

.ind-visual-box {
  width: 100%;
  height: 200px;
  background: linear-gradient(135deg, #e8f1ff, #dbeafe);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.ind-visual-icon {
  font-size: 72px;
}

/* ========== WHY ========== */
.why-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
}

.why-card {
  background: #fff;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  transition: box-shadow 0.2s, transform 0.2s;
}

.why-card:hover {
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.09);
  transform: translateY(-2px);
}

.why-card-title {
  font-size: 15px;
  font-weight: 700;
  color: #1a1f3c;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
}

.why-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

.why-points {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.why-point-title {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 4px;
}

.why-check {
  font-size: 12px;
  font-weight: 700;
}

.why-point-desc {
  font-size: 12px;
  color: #6b7280;
  line-height: 1.6;
  padding-left: 18px;
}

/* ========== STEPS ========== */
.steps-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}

.step-card {
  background: #f8faff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 28px 24px;
  text-align: center;
  transition: box-shadow 0.2s;
}

.step-card:hover {
  box-shadow: 0 6px 20px rgba(59, 127, 239, 0.1);
}

.step-num-title {
  font-size: 15px;
  font-weight: 700;
  color: #3b7fef;
  margin-bottom: 16px;
}

.step-icon-wrap {
  width: 64px;
  height: 64px;
  background: #eff6ff;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 16px;
}

.step-icon {
  font-size: 30px;
}

.step-desc {
  font-size: 13px;
  color: #6b7280;
  line-height: 1.7;
}

/* ========== GOODS ========== */
.filter-bar {
  margin-bottom: 28px;
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 12px;
}

.search-input-wrap {
  display: flex;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  overflow: hidden;
  width: 300px;
  background: #fff;
}

.search-input {
  flex: 1;
  padding: 8px 12px;
  border: none;
  outline: none;
  font-size: 14px;
  color: #374151;
}

.search-input::placeholder {
  color: #9ca3af;
}

.search-btn {
  padding: 0 12px;
  background: #3b7fef;
  border: none;
  cursor: pointer;
  font-size: 14px;
  color: #fff;
  transition: background 0.2s;
}

.search-btn:hover {
  background: #2d6fd9;
}

.category-select {
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  color: #374151;
  background: #fff;
  outline: none;
  cursor: pointer;
  width: 150px;
}

.loading-wrap {
  padding: 20px 0;
}

.skeleton-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
}

.skeleton-card {
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
}

.skeleton-cover {
  height: 190px;
  background: #e5e7eb;
}

.skeleton-body {
  padding: 14px 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.skeleton-line {
  height: 12px;
  background: #e5e7eb;
  border-radius: 6px;
}

.skeleton-pulse {
  animation: skeleton-pulse 1.5s ease-in-out infinite;
}

@keyframes skeleton-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.goods-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
}

.goods-card {
  background: #fff;
  border-radius: 10px;
  overflow: hidden;
  cursor: pointer;
  transition: transform 0.25s, box-shadow 0.25s;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.goods-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}

.goods-cover {
  height: 190px;
  overflow: hidden;
  position: relative;
  background: #f3f4f6;
}

.goods-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.goods-badge {
  position: absolute;
  top: 8px;
  right: 8px;
  background: #ef4444;
  color: #fff;
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 4px;
  font-weight: 600;
}

.goods-info {
  padding: 14px 16px;
}

.goods-name {
  font-size: 15px;
  font-weight: 600;
  color: #1a1f3c;
  margin-bottom: 6px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.goods-desc {
  font-size: 13px;
  color: #9ca3af;
  margin-bottom: 10px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.goods-price-row {
  display: flex;
  align-items: baseline;
  gap: 8px;
  margin-bottom: 10px;
}

.price-cur {
  font-size: 20px;
  font-weight: 700;
  color: #ef4444;
}

.price-ori {
  font-size: 13px;
  color: #9ca3af;
  text-decoration: line-through;
}

.goods-meta {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: #9ca3af;
}

.stock-low {
  color: #ef4444;
}

.empty-state {
  text-align: center;
  padding: 48px 0;
  color: #9ca3af;
}

.empty-icon {
  font-size: 48px;
  display: block;
  margin-bottom: 12px;
}

.pagination-wrap {
  margin-top: 36px;
  display: flex;
  justify-content: center;
}

/* ========== MODAL ========== */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.modal-box {
  background: #fff;
  border-radius: 12px;
  width: 580px;
  max-width: calc(100vw - 32px);
  max-height: 80vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 20px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-title {
  font-size: 16px;
  font-weight: 600;
  color: #1a1f3c;
}

.modal-close {
  background: none;
  border: none;
  cursor: pointer;
  font-size: 16px;
  color: #9ca3af;
  padding: 4px;
  line-height: 1;
  transition: color 0.15s;
}

.modal-close:hover {
  color: #374151;
}

.modal-body {
  padding: 20px;
  overflow-y: auto;
  flex: 1;
}

.modal-footer {
  padding: 14px 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
}

.modal-close-btn {
  padding: 7px 20px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  background: #fff;
  font-size: 14px;
  color: #374151;
  cursor: pointer;
  transition: background 0.15s;
}

.modal-close-btn:hover {
  background: #f9fafb;
}

/* ========== NEWS ========== */
.news-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}

.news-col {
  background: #f8faff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  overflow: hidden;
}

.news-col-hdr {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 18px;
  border-bottom: 1px solid #e5e7eb;
  background: #fff;
}

.news-col-name {
  font-size: 15px;
  font-weight: 700;
  color: #1a1f3c;
}

.news-more-link {
  font-size: 12px;
  color: #3b7fef;
  text-decoration: none;
}

.news-more-link:hover {
  text-decoration: underline;
}

.news-list {
  padding: 8px 0;
}

.news-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 12px 18px;
  cursor: pointer;
  transition: background 0.15s;
}

.news-item:hover {
  background: #eff6ff;
}

.news-idx {
  font-size: 13px;
  color: #9ca3af;
  flex-shrink: 0;
  margin-top: 1px;
}

.news-body {
  flex: 1;
}

.news-item-title {
  font-size: 13px;
  color: #374151;
  margin-bottom: 3px;
  line-height: 1.5;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.news-item-date {
  font-size: 12px;
  color: #9ca3af;
}

/* ========== NOTICE DIALOG ========== */
.notice-content {
  line-height: 1.8;
  color: #4b5563;
}

/* ========== RESPONSIVE ========== */
@media screen and (max-width: 1024px) {
  .why-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .goods-grid {
    grid-template-columns: repeat(3, 1fr);
  }

  .skeleton-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media screen and (max-width: 768px) {
  .section-container {
    padding: 44px 16px;
  }

  .hero-section {
    padding: 48px 0 40px;
  }

  .hero-container {
    flex-direction: column;
    gap: 32px;
  }

  .hero-title {
    font-size: 26px;
  }

  .hero-right {
    flex: none;
    width: 100%;
  }

  .hero-visual {
    height: 240px;
  }

  .industry-layout {
    flex-direction: column;
  }

  .industry-tabs {
    width: 100%;
    flex-direction: row;
    overflow-x: auto;
    gap: 8px;
  }

  .ind-tab {
    flex-shrink: 0;
  }

  .industry-right {
    flex-direction: column;
  }

  .ind-visual {
    width: 100%;
  }

  .why-grid {
    grid-template-columns: 1fr;
  }

  .steps-row {
    grid-template-columns: 1fr;
  }

  .news-grid {
    grid-template-columns: 1fr;
  }

  .filter-bar {
    flex-direction: column;
    align-items: stretch;
  }

  .search-input-wrap {
    width: 100%;
  }

  .category-select {
    width: 100%;
  }

  .goods-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .skeleton-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .section-title {
    font-size: 22px;
  }
}
</style>
