<template>
  <div class="page-card">
    <h2 class="page-title">我的评价</h2>

    <div class="tab-bar">
      <button class="tab-btn" :class="{ active: activeTab === 'pending' }" @click="switchTab('pending')">待评价</button>
      <button class="tab-btn" :class="{ active: activeTab === 'completed' }" @click="switchTab('completed')">已评价</button>
    </div>

    <div v-if="loading" class="loading-tip">加载中...</div>

    <table class="data-table" v-else-if="reviews.length > 0">
      <thead>
        <tr>
          <th>商品</th>
          <th>订单号</th>
          <th style="width:120px">评分</th>
          <th>评价内容</th>
          <th style="width:150px">评价时间</th>
          <th style="width:80px">操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in reviews" :key="row.id">
          <td>{{ row.goods?.name || row.goods_name || '—' }}</td>
          <td class="mono text-sm">{{ row.order_sn }}</td>
          <td>
            <div class="star-rating" v-if="row.rating">
              <span v-for="i in 5" :key="i" :class="['star', i <= row.rating ? 'star-filled' : 'star-empty']">★</span>
            </div>
            <span v-else class="text-muted">—</span>
          </td>
          <td class="text-sm text-gray">{{ row.content || '—' }}</td>
          <td class="text-sm text-gray">{{ row.created_at || '—' }}</td>
          <td>
            <button class="btn-link" v-if="!row.rating && !row.content" @click="handleReview(row)">评价</button>
            <span v-else class="text-muted">已评价</span>
          </td>
        </tr>
      </tbody>
    </table>

    <div v-else-if="!loading" class="empty-state">
      <span>💬</span>
      <p>{{ activeTab === 'pending' ? '暂无待评价订单' : '暂无评价记录' }}</p>
    </div>

    <div class="pagination-wrap" v-if="total > pageSize">
      <UiPagination
        v-model:currentPage="page"
        :total="total"
        @update:currentPage="loadReviews"
      />
    </div>

    <!-- 评价弹窗 -->
    <div v-if="dialogVisible" class="modal-overlay" @click.self="dialogVisible = false">
      <div class="modal-box">
        <div class="modal-header">
          <span class="modal-title">发表评价</span>
          <button class="modal-close" @click="dialogVisible = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-row">
            <label class="form-label">商品</label>
            <span class="goods-name">{{ currentRow?.goods?.name || currentRow?.goods_name || '—' }}</span>
          </div>
          <div class="form-row">
            <label class="form-label">评分</label>
            <div class="star-input">
              <span
                v-for="i in 5"
                :key="i"
                :class="['star-btn', i <= reviewForm.rating ? 'star-filled' : 'star-empty']"
                @click="reviewForm.rating = i"
                @mouseover="hoverRating = i"
                @mouseleave="hoverRating = 0"
              >★</span>
            </div>
            <p class="form-error" v-if="reviewErrors.rating">{{ reviewErrors.rating }}</p>
          </div>
          <div class="form-row-col">
            <label class="form-label">评价内容</label>
            <textarea
              v-model="reviewForm.content"
              class="form-textarea"
              rows="4"
              placeholder="请分享您的购买体验（至少5个字符）"
              maxlength="500"
            ></textarea>
            <div class="char-count">{{ reviewForm.content.length }}/500</div>
            <p class="form-error" v-if="reviewErrors.content">{{ reviewErrors.content }}</p>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-secondary" @click="dialogVisible = false">取消</button>
          <button class="btn-primary" :disabled="submitting" @click="submitReview">
            {{ submitting ? '提交中...' : '提交评价' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { useToast } from '@/shared/composables/useToast'
import { getMyReviews, createReview } from '@/shared/api'
import UiPagination from '@/shared/components/ui/UiPagination.vue'

const toast = useToast()
const activeTab = ref('pending')
const reviews = ref([])
const loading = ref(false)
const page = ref(1)
const pageSize = ref(10)
const total = ref(0)

const dialogVisible = ref(false)
const submitting = ref(false)
const currentRow = ref(null)
const hoverRating = ref(0)
const reviewForm = reactive({ rating: 0, content: '' })
const reviewErrors = reactive({ rating: '', content: '' })

const loadReviews = async () => {
  loading.value = true
  try {
    const data = await getMyReviews({ page: page.value, page_size: pageSize.value, status: activeTab.value })
    reviews.value = data.list || []
    total.value = data.total || 0
  } catch (error) {
    console.error('Failed to load reviews:', error)
    toast.error('加载评价列表失败')
  } finally {
    loading.value = false
  }
}

const switchTab = (tab) => {
  activeTab.value = tab
  page.value = 1
  loadReviews()
}

const handleReview = (row) => {
  currentRow.value = row
  reviewForm.rating = 0
  reviewForm.content = ''
  reviewErrors.rating = ''
  reviewErrors.content = ''
  dialogVisible.value = true
}

const submitReview = async () => {
  reviewErrors.rating = reviewForm.rating < 1 ? '请选择评分' : ''
  reviewErrors.content = !reviewForm.content ? '请填写评价内容' : (reviewForm.content.length < 5 ? '评价内容不少于5个字符' : '')
  if (reviewErrors.rating || reviewErrors.content) return

  submitting.value = true
  try {
    await createReview({
      order_id: currentRow.value?.order_id || currentRow.value?.id,
      goods_id: currentRow.value?.goods?.id || currentRow.value?.goods_id,
      order_sn: currentRow.value?.order_sn,
      rating: reviewForm.rating,
      content: reviewForm.content,
    })
    toast.success('评价提交成功，感谢您的反馈！')
    dialogVisible.value = false
    loadReviews()
  } catch (error) {
    console.error('Submit review failed:', error)
    toast.error('评价提交失败，请稍后重试')
  } finally {
    submitting.value = false
  }
}

onMounted(() => loadReviews())
</script>

<style scoped>
.page-card {
  background: #fff;
  border-radius: 12px;
  padding: 28px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.page-title {
  font-size: 18px;
  font-weight: 700;
  color: #1a1f3c;
  margin-bottom: 20px;
}

.tab-bar {
  display: flex;
  gap: 4px;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 20px;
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
  transition: color 0.15s, border-color 0.15s;
}

.tab-btn:hover { color: #3b7fef; }
.tab-btn.active { color: #3b7fef; border-bottom-color: #3b7fef; font-weight: 600; }

.loading-tip {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.data-table th {
  background: #f9fafb;
  padding: 10px 12px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 1px solid #e5e7eb;
}

.data-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #f3f4f6;
  color: #374151;
  vertical-align: middle;
}

.data-table tr:last-child td { border-bottom: none; }

.mono { font-family: monospace; }
.text-sm { font-size: 12px; }
.text-gray { color: #6b7280; }
.text-muted { color: #9ca3af; font-size: 12px; }

.star-rating { display: flex; gap: 1px; }
.star { font-size: 16px; }
.star-filled { color: #f59e0b; }
.star-empty { color: #d1d5db; }

.btn-link {
  background: none;
  border: none;
  color: #3b7fef;
  cursor: pointer;
  font-size: 12px;
  padding: 0;
  text-decoration: underline;
}

.empty-state {
  text-align: center;
  padding: 40px;
  color: #9ca3af;
  font-size: 32px;
}

.empty-state p { font-size: 14px; margin-top: 8px; }

.pagination-wrap {
  margin-top: 20px;
  display: flex;
  justify-content: center;
}

/* Modal */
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
  border-radius: 10px;
  width: 480px;
  max-width: calc(100vw - 32px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-title { font-size: 15px; font-weight: 600; color: #1a1f3c; }

.modal-close {
  background: none;
  border: none;
  cursor: pointer;
  font-size: 15px;
  color: #9ca3af;
}

.modal-body { padding: 20px; }

.modal-footer {
  padding: 14px 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.form-row {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.form-row-col {
  margin-bottom: 16px;
}

.form-label {
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  flex-shrink: 0;
  width: 64px;
}

.goods-name {
  font-size: 14px;
  font-weight: 500;
  color: #1a1f3c;
}

.star-input {
  display: flex;
  gap: 4px;
}

.star-btn {
  font-size: 24px;
  cursor: pointer;
  transition: color 0.1s;
}

.star-btn.star-filled { color: #f59e0b; }
.star-btn.star-empty { color: #d1d5db; }

.form-textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  outline: none;
  resize: vertical;
  font-family: inherit;
  box-sizing: border-box;
  transition: border-color 0.2s;
  margin-top: 6px;
}

.form-textarea:focus { border-color: #3b7fef; }

.char-count {
  font-size: 12px;
  color: #9ca3af;
  text-align: right;
  margin-top: 4px;
}

.form-error { font-size: 12px; color: #ef4444; margin-top: 4px; }

.btn-primary {
  padding: 9px 20px;
  background: #3b7fef;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
}

.btn-primary:hover:not(:disabled) { background: #2d6fd9; }
.btn-primary:disabled { opacity: 0.65; cursor: not-allowed; }

.btn-secondary {
  padding: 9px 20px;
  background: #fff;
  color: #374151;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  cursor: pointer;
}

.btn-secondary:hover { background: #f9fafb; }
</style>
