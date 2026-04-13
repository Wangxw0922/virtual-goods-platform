<template>
  <div class="shop-page">
    <div class="shop-card" v-if="shopInfo">
      <div class="shop-header">
        <div class="shop-logo">
          <img v-if="shopInfo.shop_logo" :src="shopInfo.shop_logo" alt="店铺logo" />
          <div v-else class="shop-logo-placeholder">🏪</div>
        </div>
        <div class="shop-info">
          <h1 class="shop-name">{{ shopInfo.shop_name }}</h1>
          <p class="shop-notice" v-if="shopInfo.shop_notice">{{ shopInfo.shop_notice }}</p>
          <div class="shop-contact">
            <span v-if="shopInfo.contact_qq">QQ: {{ shopInfo.contact_qq }}</span>
            <span v-if="shopInfo.contact_wechat">微信：{{ shopInfo.contact_wechat }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="goods-filter">
      <div class="search-wrap">
        <input
          v-model="keyword"
          class="search-input"
          placeholder="搜索商品"
          @input="handleSearch"
        />
      </div>
      <select v-model="categoryId" class="category-select" @change="loadGoods">
        <option value="">全部分类</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
      </select>
    </div>

    <div class="goods-grid" v-if="goodsList.length > 0">
      <div class="goods-card" v-for="item in goodsList" :key="item.id" @click="$router.push(`/goods/${item.id}`)">
        <div class="goods-cover">
          <img v-if="item.cover_image" :src="item.cover_image" alt="" />
          <div v-else class="goods-cover-placeholder">📦</div>
        </div>
        <div class="goods-info">
          <h3 class="goods-name">{{ item.name }}</h3>
          <p class="goods-desc">{{ item.description }}</p>
          <div class="goods-price">
            <span class="current-price">¥{{ item.price }}</span>
            <span class="original-price" v-if="item.original_price">¥{{ item.original_price }}</span>
          </div>
          <div class="goods-meta">
            <span>销量：{{ item.sales_count }}</span>
            <span>库存：{{ item.stock }}</span>
          </div>
        </div>
      </div>
    </div>

    <div v-if="goodsList.length === 0" class="empty-state">
      <span class="empty-icon">📦</span>
      <p>暂无商品</p>
    </div>

    <div class="pagination-wrap" v-if="total > pageSize">
      <UiPagination
        v-model:currentPage="page"
        v-model:pageSize="pageSize"
        :total="total"
        @update:currentPage="loadGoods"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { getShopInfo, getGoodsList, getCategories, searchGoods } from '@/shared/api'
import UiPagination from '@/shared/components/ui/UiPagination.vue'

const route = useRoute()
const shopInfo = ref(null)
const goodsList = ref([])
const categories = ref([])
const keyword = ref('')
const categoryId = ref('')
const page = ref(1)
const pageSize = ref(12)
const total = ref(0)

const loadShopInfo = async () => {
  try {
    shopInfo.value = await getShopInfo(route.params.slug)
  } catch (error) {
    console.error('Failed to load shop:', error)
  }
}

const loadCategories = async () => {
  try {
    categories.value = await getCategories()
  } catch (error) {
    console.error('Failed to load categories:', error)
  }
}

const loadGoods = async () => {
  try {
    let data
    if (keyword.value) {
      data = await searchGoods(keyword.value)
    } else {
      data = await getGoodsList({
        page: page.value,
        page_size: pageSize.value,
        category_id: categoryId.value || undefined,
      })
    }
    goodsList.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    console.error('Failed to load goods:', error)
  }
}

const handleSearch = () => {
  page.value = 1
  loadGoods()
}

onMounted(() => {
  loadShopInfo()
  loadCategories()
  loadGoods()
})
</script>

<style scoped>
.shop-page {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

.shop-card {
  background: #fff;
  border-radius: 10px;
  padding: 24px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.shop-header {
  display: flex;
  align-items: center;
  gap: 24px;
}

.shop-logo {
  width: 100px;
  height: 100px;
  flex-shrink: 0;
  border-radius: 8px;
  overflow: hidden;
  background: #f3f4f6;
  display: flex;
  align-items: center;
  justify-content: center;
}

.shop-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.shop-logo-placeholder {
  font-size: 40px;
}

.shop-info {
  flex: 1;
}

.shop-name {
  font-size: 24px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 8px;
}

.shop-notice {
  color: #6b7280;
  margin-bottom: 8px;
  font-size: 14px;
}

.shop-contact {
  color: #9ca3af;
  font-size: 13px;
  display: flex;
  gap: 16px;
}

.goods-filter {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}

.search-wrap {
  display: flex;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  overflow: hidden;
  background: #fff;
}

.search-input {
  padding: 8px 12px;
  border: none;
  outline: none;
  font-size: 14px;
  color: #374151;
  width: 280px;
}

.search-input::placeholder {
  color: #9ca3af;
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

.goods-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 24px;
}

.goods-card {
  background: #fff;
  border-radius: 8px;
  overflow: hidden;
  cursor: pointer;
  transition: transform 0.3s, box-shadow 0.3s;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.goods-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.goods-cover {
  height: 200px;
  overflow: hidden;
  background: #f3f4f6;
  display: flex;
  align-items: center;
  justify-content: center;
}

.goods-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.goods-cover-placeholder {
  font-size: 48px;
  color: #d1d5db;
}

.goods-info {
  padding: 16px;
}

.goods-name {
  font-size: 16px;
  font-weight: 600;
  color: #1a1f3c;
  margin-bottom: 8px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.goods-desc {
  font-size: 14px;
  color: #6b7280;
  margin-bottom: 12px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.goods-price {
  margin-bottom: 12px;
}

.current-price {
  font-size: 20px;
  color: #ef4444;
  font-weight: 700;
}

.original-price {
  font-size: 14px;
  color: #9ca3af;
  text-decoration: line-through;
  margin-left: 8px;
}

.goods-meta {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  color: #9ca3af;
}

.empty-state {
  text-align: center;
  padding: 60px 0;
  color: #9ca3af;
}

.empty-icon {
  font-size: 48px;
  display: block;
  margin-bottom: 12px;
}

.pagination-wrap {
  margin-top: 24px;
  display: flex;
  justify-content: center;
}

@media screen and (max-width: 1024px) {
  .goods-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media screen and (max-width: 768px) {
  .goods-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .search-input {
    width: 100%;
  }

  .goods-filter {
    flex-direction: column;
    align-items: stretch;
  }

  .category-select {
    width: 100%;
  }

  .shop-header {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
