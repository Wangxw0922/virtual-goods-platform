<template>
  <div class="goods-detail-page">
    <div v-if="goods" class="detail-card">
      <div class="detail-layout">
        <!-- 左侧图片 -->
        <div class="goods-cover">
          <img v-if="goods.cover_image" :src="goods.cover_image" alt="" />
          <div v-else class="cover-placeholder">📦</div>
        </div>

        <!-- 右侧信息 -->
        <div class="goods-right">
          <h1 class="goods-name">{{ goods.name }}</h1>
          <div class="goods-meta">
            <span class="category-tag" v-if="getCategoryName(goods.category_id)">{{ getCategoryName(goods.category_id) }}</span>
            <span class="sales">销量：{{ goods.sales_count }}</span>
          </div>
          <div class="goods-price-section">
            <span class="current-price">¥{{ goods.price }}</span>
            <span class="original-price" v-if="goods.original_price">¥{{ goods.original_price }}</span>
          </div>
          <div class="goods-stock">
            <span :class="['stock-badge', goods.stock > 0 ? 'stock-ok' : 'stock-out']">
              {{ goods.stock > 0 ? `库存充足：${goods.stock}` : '售罄' }}
            </span>
          </div>

          <div class="divider"></div>

          <div class="buy-section">
            <div class="form-group">
              <label class="form-label">购买邮箱</label>
              <input v-model="buyForm.email" class="form-input" placeholder="用于接收卡密和订单通知" />
              <p class="form-error" v-if="buyErrors.email">{{ buyErrors.email }}</p>
            </div>
            <div class="form-group">
              <label class="form-label">购买数量</label>
              <div class="qty-wrap">
                <button class="qty-btn" @click="buyForm.quantity = Math.max(1, buyForm.quantity - 1)">−</button>
                <input v-model.number="buyForm.quantity" class="qty-input" type="number" :min="1" :max="goods.stock" />
                <button class="qty-btn" @click="buyForm.quantity = Math.min(goods.stock, buyForm.quantity + 1)">＋</button>
              </div>
            </div>
            <button class="btn-buy" :disabled="buying || goods.stock === 0" @click="handleBuy">
              {{ buying ? '处理中...' : '立即购买' }}
            </button>
          </div>
        </div>
      </div>

      <div class="divider"></div>

      <div class="goods-detail">
        <h3>商品详情</h3>
        <div class="detail-content" v-html="goods.description"></div>
      </div>
    </div>

    <div v-else class="empty-state">
      <span class="empty-icon">🔍</span>
      <p>商品不存在</p>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from '@/shared/composables/useToast'
import { getGoodsDetail, getCategories, createOrder } from '@/shared/api'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const goods = ref(null)
const categories = ref([])
const buying = ref(false)

const buyForm = reactive({
  email: localStorage.getItem('buyer_email') || '',
  quantity: 1,
  couponId: '',
})
const buyErrors = reactive({ email: '' })

const getCategoryName = (id) => {
  const cat = categories.value.find(c => c.id === id)
  return cat ? cat.name : ''
}

const loadGoods = async () => {
  try {
    goods.value = await getGoodsDetail(route.params.id)
  } catch (error) {
    console.error('Failed to load goods:', error)
    toast.error('商品加载失败')
  }
}

const loadCategories = async () => {
  try {
    categories.value = await getCategories()
  } catch (error) {
    console.error('Failed to load categories:', error)
  }
}

const handleBuy = async () => {
  if (!buyForm.email) { buyErrors.email = '请填写购买邮箱'; return }
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  if (!emailRegex.test(buyForm.email)) { buyErrors.email = '请输入正确的邮箱格式'; return }
  buyErrors.email = ''

  buying.value = true
  try {
    const orderData = {
      goods_id: goods.value.id,
      quantity: buyForm.quantity,
      buyer_email: buyForm.email,
      coupon_code: buyForm.couponId || null,
    }
    const order = await createOrder(orderData)
    localStorage.setItem('buyer_email', buyForm.email)
    router.push({
      path: '/pay',
      query: { order_sn: order.order_sn, order_id: order.order_id, amount: order.pay_amount },
    })
  } catch (error) {
    console.error('Create order failed:', error)
    toast.error(error.message || '创建订单失败')
  } finally {
    buying.value = false
  }
}

onMounted(() => {
  loadGoods()
  loadCategories()
})
</script>

<style scoped>
.goods-detail-page {
  max-width: 1000px;
  margin: 0 auto;
  padding: 20px;
}

.detail-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
}

.detail-layout {
  display: flex;
  gap: 32px;
  align-items: flex-start;
}

.goods-cover {
  flex: 0 0 380px;
  border-radius: 10px;
  overflow: hidden;
  background: #f3f4f6;
  height: 340px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.goods-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cover-placeholder {
  font-size: 64px;
  color: #d1d5db;
}

.goods-right {
  flex: 1;
  min-width: 0;
}

.goods-name {
  font-size: 22px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 12px;
  line-height: 1.4;
}

.goods-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.category-tag {
  background: #eff6ff;
  color: #3b7fef;
  font-size: 12px;
  padding: 3px 10px;
  border-radius: 4px;
  font-weight: 500;
}

.sales {
  color: #9ca3af;
  font-size: 14px;
}

.goods-price-section {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-bottom: 14px;
}

.current-price {
  font-size: 32px;
  color: #ef4444;
  font-weight: 700;
}

.original-price {
  font-size: 18px;
  color: #9ca3af;
  text-decoration: line-through;
}

.goods-stock {
  margin-bottom: 16px;
}

.stock-badge {
  font-size: 13px;
  padding: 4px 10px;
  border-radius: 4px;
  font-weight: 500;
}

.stock-ok {
  background: #dcfce7;
  color: #15803d;
}

.stock-out {
  background: #fee2e2;
  color: #dc2626;
}

.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 20px 0;
}

.buy-section {
  margin-top: 4px;
}

.form-group {
  margin-bottom: 16px;
}

.form-label {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 6px;
}

.form-input {
  width: 100%;
  padding: 9px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s;
}

.form-input:focus {
  border-color: #3b7fef;
}

.form-error {
  font-size: 12px;
  color: #ef4444;
  margin-top: 4px;
}

.qty-wrap {
  display: flex;
  align-items: center;
  gap: 0;
  width: fit-content;
}

.qty-btn {
  width: 36px;
  height: 36px;
  border: 1px solid #d1d5db;
  background: #f9fafb;
  cursor: pointer;
  font-size: 16px;
  color: #374151;
  transition: background 0.15s;
}

.qty-btn:first-child {
  border-radius: 6px 0 0 6px;
}

.qty-btn:last-child {
  border-radius: 0 6px 6px 0;
}

.qty-btn:hover {
  background: #e5e7eb;
}

.qty-input {
  width: 64px;
  height: 36px;
  border: 1px solid #d1d5db;
  border-left: none;
  border-right: none;
  text-align: center;
  font-size: 14px;
  outline: none;
}

.qty-input::-webkit-inner-spin-button,
.qty-input::-webkit-outer-spin-button {
  -webkit-appearance: none;
}

.btn-buy {
  width: 100%;
  padding: 12px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-buy:hover:not(:disabled) {
  background: #2d6fd9;
}

.btn-buy:disabled {
  background: #9ca3af;
  cursor: not-allowed;
}

.goods-detail {
  margin-top: 4px;
}

.goods-detail h3 {
  margin-bottom: 16px;
  font-size: 16px;
  font-weight: 700;
  color: #1a1f3c;
}

.detail-content {
  line-height: 1.8;
  color: #4b5563;
  font-size: 14px;
}

.empty-state {
  text-align: center;
  padding: 80px 0;
  color: #9ca3af;
}

.empty-icon {
  font-size: 48px;
  display: block;
  margin-bottom: 12px;
}

@media screen and (max-width: 768px) {
  .detail-layout {
    flex-direction: column;
  }

  .goods-cover {
    flex: none;
    width: 100%;
    height: 240px;
  }
}
</style>
