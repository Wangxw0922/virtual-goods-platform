import request from './request'

/**
 * 认证相关 API
 */
export function login(username, password) {
  return request({
    url: '/api/auth/login',
    method: 'post',
    data: { username, password },
  })
}

export function register(username, email, password) {
  return request({
    url: '/api/auth/register',
    method: 'post',
    data: { username, email, password },
  })
}

export function sendVerifyCode(email) {
  return request({
    url: '/api/auth/sendVerifyCode',
    method: 'post',
    data: { email },
  })
}

export function getUserInfo() {
  return request({
    url: '/api/auth/userInfo',
    method: 'get',
  })
}

export function logout() {
  return request({
    url: '/api/auth/logout',
    method: 'post',
  })
}

/**
 * 验证码
 */
export function getCaptcha() {
  return request({
    url: '/api/captcha',
    method: 'get',
  })
}

export function verifyCaptcha(key, code) {
  return request({
    url: '/api/captcha/verify',
    method: 'post',
    data: { key, code },
  })
}

/**
 * 商品相关 API
 */
export function getGoodsList(params = {}) {
  return request({
    url: '/api/goods/index',
    method: 'get',
    params,
  })
}

export function getGoodsDetail(id) {
  return request({
    url: `/api/goods/detail/${id}`,
    method: 'get',
  })
}

export function getCategories() {
  return request({
    url: '/api/goods/categories',
    method: 'get',
  })
}

export function searchGoods(keyword, merchantId = 0) {
  return request({
    url: '/api/goods/search',
    method: 'get',
    params: { keyword, merchant_id: merchantId },
  })
}

export function getShopInfo(slug) {
  return request({
    url: `/api/goods/shop/${slug}`,
    method: 'get',
  })
}

/**
 * 订单相关 API
 */
export function createOrder(data) {
  return request({
    url: '/api/order/create',
    method: 'post',
    data,
  })
}

export function getOrderDetail(id) {
  return request({
    url: `/api/order/detail/${id}`,
    method: 'get',
  })
}

export function queryOrderBySn(orderSn, email) {
  return request({
    url: '/api/order/queryBySn',
    method: 'post',
    data: { order_sn: orderSn, email },
  })
}

export function getMyOrders(params = {}) {
  return request({
    url: '/api/order/myOrders',
    method: 'get',
    params,
  })
}

export function cancelOrder(id) {
  return request({
    url: `/api/order/cancel/${id}`,
    method: 'post',
  })
}

export function queryOrderByEmail(email) {
  return request({
    url: '/api/order/queryByEmail',
    method: 'post',
    data: { email },
  })
}

/**
 * 支付相关 API
 */
export function createPayment(orderId, channel) {
  return request({
    url: '/api/payment/create',
    method: 'post',
    data: { order_id: orderId, channel },
  })
}

export function checkPaymentStatus(orderSn) {
  return request({
    url: `/api/payment/checkStatus/${orderSn}`,
    method: 'post',
  })
}

/**
 * 商家相关 API
 */
export function applyMerchant(data) {
  return request({
    url: '/api/merchant/apply',
    method: 'post',
    data,
  })
}

export function getMerchantInfo() {
  return request({
    url: '/api/merchant/info',
    method: 'get',
  })
}

export function updateMerchant(data) {
  return request({
    url: '/api/merchant/update',
    method: 'post',
    data,
  })
}

export function uploadMerchantImage(file) {
  const formData = new FormData()
  formData.append('file', file)

  return request({
    url: '/api/merchant/upload-image',
    method: 'post',
    data: formData,
    headers: {
      'Content-Type': 'multipart/form-data',
    },
  })
}

export function getMerchantDashboard() {
  return request({
    url: '/api/merchant/dashboard',
    method: 'get',
  })
}

export function getMerchantOrders(params = {}) {
  return request({
    url: '/api/merchant/orders',
    method: 'get',
    params,
  })
}

export function manualDeliver(orderId, cardNo, remark = '') {
  return request({
    url: '/api/merchant/manualDeliver',
    method: 'post',
    data: { order_id: orderId, card_no: cardNo, remark },
  })
}

export function exportMerchantCards(params = {}) {
  return request({
    url: '/api/merchant/orders/exportCards',
    method: 'get',
    params,
    responseType: 'blob',
  })
}

/**
 * 商品管理 API（商家后台）
 */
export function getGoodsManageList(params = {}) {
  return request({
    url: '/api/goods/manage/index',
    method: 'get',
    params,
  })
}

export function getGoodsManageDetail(id) {
  return request({
    url: `/api/goods/manage/detail/${id}`,
    method: 'get',
  })
}

export function updateGoodsStatus(id, status, extra = {}) {
  return request({
    url: `/api/goods/manage/updateStatus/${id}`,
    method: 'post',
    data: { status, ...extra },
  })
}

export function createGoods(data) {
  return request({
    url: '/api/goods/manage/create',
    method: 'post',
    data,
  })
}

export function updateGoods(id, data) {
  return request({
    url: `/api/goods/manage/update/${id}`,
    method: 'post',
    data,
  })
}

export function deleteGoods(id) {
  return request({
    url: `/api/goods/manage/delete/${id}`,
    method: 'post',
  })
}

export function importCards(goodsId, cardsText) {
  return request({
    url: '/api/goods/manage/importCards',
    method: 'post',
    data: { goods_id: goodsId, cards_text: cardsText },
  })
}

export function getCardList(params = {}) {
  return request({
    url: '/api/goods/manage/cardList',
    method: 'get',
    params,
  })
}

export function deleteCard(id) {
  return request({
    url: `/api/goods/manage/deleteCard/${id}`,
    method: 'post',
  })
}

/**
 * 用户充值 API
 */
export function createRecharge(amount, channel) {
  return request({
    url: '/api/recharge/create',
    method: 'post',
    data: { amount, channel },
  })
}

export function checkRechargeStatus(orderSn) {
  return request({
    url: `/api/recharge/checkStatus/${orderSn}`,
    method: 'get',
  })
}

export function getRechargeList(params = {}) {
  return request({
    url: '/api/recharge/list',
    method: 'get',
    params,
  })
}

/**
 * 提现 API（商家）
 */
export function applyWithdrawal(data) {
  return request({
    url: '/api/merchant/withdrawal/apply',
    method: 'post',
    data,
  })
}

export function getWithdrawalList(params = {}) {
  return request({
    url: '/api/merchant/withdrawal/list',
    method: 'get',
    params,
  })
}

export function getWithdrawalDetail(id) {
  return request({
    url: `/api/merchant/withdrawal/detail/${id}`,
    method: 'get',
  })
}

/**
 * 售后 API
 */
export function createAfterSale(data) {
  return request({
    url: '/api/after-sale/create',
    method: 'post',
    data,
  })
}

export function getMerchantAfterSaleList(params = {}) {
  return request({
    url: '/api/after-sale/merchant/list',
    method: 'get',
    params,
  })
}

export function getAfterSaleDetail(id) {
  return request({
    url: `/api/after-sale/detail/${id}`,
    method: 'get',
  })
}

export function replyAfterSale(id, reply) {
  return request({
    url: `/api/after-sale/reply/${id}`,
    method: 'post',
    data: { reply },
  })
}

export function closeAfterSale(id) {
  return request({
    url: `/api/after-sale/close/${id}`,
    method: 'post',
  })
}

export function cancelAfterSale(id) {
  return request({
    url: `/api/after-sale/cancel/${id}`,
    method: 'post',
  })
}

/**
 * 优惠券 API（商家）
 */
export function getCouponList(params = {}) {
  return request({ url: '/api/merchant/coupon/index', method: 'get', params })
}

export function createCoupon(data) {
  return request({ url: '/api/merchant/coupon/create', method: 'post', data })
}

export function toggleCouponStatus(id) {
  return request({ url: `/api/merchant/coupon/toggle/${id}`, method: 'post' })
}

export function deleteCoupon(id) {
  return request({ url: `/api/merchant/coupon/delete/${id}`, method: 'post' })
}

/**
 * 资金流水 API（商家）
 */
export function getMerchantFundFlows(params = {}) {
  return request({ url: '/api/merchant/fund-flow/index', method: 'get', params })
}

/**
 * 管理后台 API
 */
export function adminLogin(username, password, captcha = '', captchaKey = '') {
  return request({
    url: '/admin/api/auth/login',
    method: 'post',
    data: { username, password, captcha, captcha_key: captchaKey },
  })
}

export function getAdminInfo() {
  return request({
    url: '/admin/api/auth/info',
    method: 'get',
  })
}

export function getDashboard() {
  return request({
    url: '/admin/api/dashboard',
    method: 'get',
  })
}

export function getAdminPendingCounts() {
  return request({ url: '/admin/api/dashboard/pendingCounts', method: 'get' })
}

export function getTransactionStats(params = {}) {
  return request({ url: '/admin/api/dashboard/transactionStats', method: 'get', params })
}

export function getMerchantStats(params = {}) {
  return request({ url: '/admin/api/dashboard/merchantStats', method: 'get', params })
}

export function getGoodsStats(params = {}) {
  return request({ url: '/admin/api/dashboard/goodsStats', method: 'get', params })
}

export function getMerchants(params = {}) {
  return request({
    url: '/admin/api/merchants',
    method: 'get',
    params,
  })
}

export function getMerchantDetail(id) {
  return request({
    url: `/admin/api/merchants/${id}`,
    method: 'get',
  })
}

export function auditMerchant(id, status) {
  return request({
    url: '/admin/api/merchants/audit',
    method: 'post',
    data: { id, status },
  })
}

export function disableMerchant(id) {
  return request({
    url: `/admin/api/merchants/${id}/disable`,
    method: 'post',
  })
}

export function enableMerchant(id) {
  return request({ url: `/admin/api/merchants/${id}/enable`, method: 'post' })
}

export function loginAsMerchant(id) {
  return request({ url: `/admin/api/merchants/${id}/loginAs`, method: 'post' })
}

export function updateMerchantRemark(id, remark) {
  return request({ url: `/admin/api/merchants/${id}/remark`, method: 'post', data: { remark } })
}

export function getGoodsListAdmin(params = {}) {
  return request({
    url: '/admin/api/goods',
    method: 'get',
    params,
  })
}

export function getGoodsDetailAdmin(id) {
  return request({
    url: `/admin/api/goods/${id}`,
    method: 'get',
  })
}

export function approveGoods(id) {
  return request({
    url: `/admin/api/goods/${id}/approve`,
    method: 'post',
  })
}

export function rejectGoods(id, reason = '') {
  return request({
    url: `/admin/api/goods/${id}/reject`,
    method: 'post',
    data: { reason },
  })
}

export function offlineGoods(id, reason) {
  return request({
    url: `/admin/api/goods/${id}/offline`,
    method: 'post',
    data: { reason },
  })
}

// 管理后台：订单
export function getAdminOrders(params = {}) {
  return request({ url: '/admin/api/orders', method: 'get', params })
}

export function getAdminOrderDetail(id) {
  return request({ url: `/admin/api/orders/${id}`, method: 'get' })
}

export function adminReDeliver(id) {
  return request({ url: `/admin/api/orders/${id}/reDeliver`, method: 'post' })
}

export function adminRefundOrder(id, remark = '') {
  return request({ url: `/admin/api/orders/${id}/refund`, method: 'post', data: { remark } })
}

// 管理后台：用户
export function getAdminUsers(params = {}) {
  return request({ url: '/admin/api/users', method: 'get', params })
}

export function updateUserStatus(id, status) {
  return request({ url: '/admin/api/users/updateStatus', method: 'post', data: { id, status } })
}

// 管理后台：提现
export function getAdminWithdrawals(params = {}) {
  return request({ url: '/admin/api/withdrawals', method: 'get', params })
}

export function auditWithdrawal(id, action, remark = '') {
  return request({ url: '/admin/api/withdrawals/audit', method: 'post', data: { id, action, remark } })
}

export function getWithdrawalPlatformBalance() {
  return request({ url: '/admin/api/withdrawals/platformBalance', method: 'get' })
}

export function exportWithdrawalAlipay(ids = '') {
  return request({ url: '/admin/api/withdrawals/exportAlipay', method: 'get', params: { ids }, responseType: 'blob' })
}

export function exportWithdrawalBank(ids = '') {
  return request({ url: '/admin/api/withdrawals/exportBank', method: 'get', params: { ids }, responseType: 'blob' })
}

// 管理后台：售后投诉
export function getAdminAfterSales(params = {}) {
  return request({ url: '/admin/api/after-sales', method: 'get', params })
}

export function getAdminAfterSaleDetail(id) {
  return request({ url: `/admin/api/after-sales/${id}`, method: 'get' })
}

export function arbitrateAfterSale(id, supportBuyer, remark) {
  return request({ url: '/admin/api/after-sales/arbitrate', method: 'post', data: { id, support_buyer: supportBuyer, remark } })
}

// 管理后台：运营管理 - 公告
export function getAdminNotices(params = {}) {
  return request({ url: '/admin/api/notices', method: 'get', params })
}
export function createAdminNotice(data) {
  return request({ url: '/admin/api/notices/create', method: 'post', data })
}
export function updateAdminNotice(id, data) {
  return request({ url: `/admin/api/notices/update/${id}`, method: 'post', data })
}
export function deleteAdminNotice(id) {
  return request({ url: `/admin/api/notices/delete/${id}`, method: 'post' })
}

// 管理后台：运营管理 - FAQ
export function getAdminFaqs(params = {}) {
  return request({ url: '/admin/api/faqs', method: 'get', params })
}
export function createAdminFaq(data) {
  return request({ url: '/admin/api/faqs/create', method: 'post', data })
}
export function updateAdminFaq(id, data) {
  return request({ url: `/admin/api/faqs/update/${id}`, method: 'post', data })
}
export function deleteAdminFaq(id) {
  return request({ url: `/admin/api/faqs/delete/${id}`, method: 'post' })
}

// 管理后台：运营管理 - 新闻
export function getAdminNews(params = {}) {
  return request({ url: '/admin/api/news', method: 'get', params })
}
export function createAdminNews(data) {
  return request({ url: '/admin/api/news/create', method: 'post', data })
}
export function updateAdminNews(id, data) {
  return request({ url: `/admin/api/news/update/${id}`, method: 'post', data })
}
export function deleteAdminNews(id) {
  return request({ url: `/admin/api/news/delete/${id}`, method: 'post' })
}

// 管理后台：充值记录
export function getAdminRechargeOrders(params = {}) {
  return request({ url: '/admin/api/recharge', method: 'get', params })
}

// 管理后台：管理员管理
export function getAdmins(params = {}) {
  return request({ url: '/admin/api/admins', method: 'get', params })
}
export function createAdmin(data) {
  return request({ url: '/admin/api/admins/create', method: 'post', data })
}
export function updateAdmin(id, data) {
  return request({ url: `/admin/api/admins/update/${id}`, method: 'post', data })
}
export function toggleAdminStatus(id) {
  return request({ url: `/admin/api/admins/toggleStatus/${id}`, method: 'post' })
}
export function deleteAdmin(id) {
  return request({ url: `/admin/api/admins/delete/${id}`, method: 'post' })
}

// 管理后台：系统设置
export function getAdminSettings(group = 'website') {
  return request({ url: '/admin/api/settings', method: 'get', params: { group } })
}
export function saveAdminSettings(group, settings) {
  const normalizedSettings = Object.entries(settings || {}).map(([key, value]) => ({
    key,
    value,
    type: typeof value === 'number' || typeof value === 'boolean' ? 'number' : 'string',
  }))

  return request({
    url: '/admin/api/settings/save',
    method: 'post',
    data: { group, settings: normalizedSettings },
  })
}

// 管理后台：佣金费率
export function getGlobalFeeRate() {
  return request({ url: '/admin/api/fee-rate/global', method: 'get' })
}
export function saveGlobalFeeRate(rate) {
  return request({ url: '/admin/api/fee-rate/saveGlobal', method: 'post', data: { rate } })
}
export function saveFeeRateRules(rules) {
  return request({ url: '/admin/api/fee-rate/saveRules', method: 'post', data: { rules } })
}
export function getMerchantFeeRates(params = {}) {
  return request({ url: '/admin/api/fee-rate/merchants', method: 'get', params })
}
export function saveMerchantFeeRate(merchantId, rate) {
  return request({ url: '/admin/api/fee-rate/saveMerchantRate', method: 'post', data: { merchant_id: merchantId, rate } })
}

// 管理后台：买家黑名单
export function getBlacklist(params = {}) {
  return request({ url: '/admin/api/blacklist', method: 'get', params })
}
export function createBlacklist(data) {
  return request({ url: '/admin/api/blacklist/create', method: 'post', data })
}
export function deleteBlacklist(id) {
  return request({ url: `/admin/api/blacklist/delete/${id}`, method: 'post' })
}
export function toggleBlacklist(id) {
  return request({ url: `/admin/api/blacklist/toggle/${id}`, method: 'post' })
}

// 管理后台：全平台资金流水
export function getAdminFundFlows(params = {}) {
  return request({ url: '/admin/api/fund-flows', method: 'get', params })
}

// 管理后台：结算记录
export function getAdminSettlements(params = {}) {
  return request({ url: '/admin/api/settlements', method: 'get', params })
}
export function getAdminSettlementDetail(id) {
  return request({ url: `/admin/api/settlements/${id}`, method: 'get' })
}

// 用户：修改密码 & 登录日志
export function changePassword(data) {
  return request({ url: '/api/auth/changePassword', method: 'post', data })
}
export function getLoginLogs(params = {}) {
  return request({ url: '/api/auth/loginLogs', method: 'get', params })
}

// 平台固定分类
export function getPlatformCategories() {
  return request({ url: '/api/categories/platform', method: 'get' })
}

// 商家分类管理
export function getMerchantCategories(params = {}) {
  return request({ url: '/api/merchant/categories/index', method: 'get', params })
}
export function createMerchantCategory(data) {
  return request({ url: '/api/merchant/categories/create', method: 'post', data })
}
export function updateMerchantCategory(id, data) {
  return request({ url: `/api/merchant/categories/update/${id}`, method: 'post', data })
}
export function deleteMerchantCategory(id) {
  return request({ url: `/api/merchant/categories/delete/${id}`, method: 'post' })
}

// 商家店铺模板
export function getMerchantTemplate() {
  return request({ url: '/api/merchant/template/get', method: 'get' })
}
export function saveMerchantTemplate(data) {
  return request({ url: '/api/merchant/template/save', method: 'post', data })
}

// 商品评价
export function createReview(data) {
  return request({ url: '/api/review/create', method: 'post', data })
}
export function getMyReviews(params = {}) {
  return request({ url: '/api/review/myReviews', method: 'get', params })
}
export function getGoodsReviews(goodsId, params = {}) {
  return request({ url: '/api/review/goodsReviews', method: 'get', params: { goods_id: goodsId, ...params } })
}

// ========== 商户站内信 ==========
export function getMerchantMessages(params = {}) {
  return request({ url: '/api/merchant/messages', method: 'get', params })
}
export function getUnreadMessageCount() {
  return request({ url: '/api/merchant/messages/unread-count', method: 'get' })
}
export function markMessagesRead(ids) {
  return request({ url: '/api/merchant/messages/read', method: 'post', data: { ids } })
}
export function deleteMerchantMessages(ids) {
  return request({ url: '/api/merchant/messages/delete', method: 'post', data: { ids } })
}

// ========== 管理员站内信 ==========
export function getAdminMessages(params = {}) {
  return request({ url: '/admin/api/messages', method: 'get', params })
}
export function sendAdminMessage(data) {
  return request({ url: '/admin/api/messages/send', method: 'post', data })
}
export function searchMerchantsForMessage(keyword) {
  return request({ url: '/admin/api/messages/merchant-search', method: 'get', params: { keyword } })
}

// ========== 管理员通知（上架申请） ==========
export function getAdminRelistNotices(params = {}) {
  return request({ url: '/admin/api/admin-notices', method: 'get', params })
}
export function getAdminNoticeUnreadCount() {
  return request({ url: '/admin/api/admin-notices/unread-count', method: 'get' })
}
export function markAdminNoticesRead(ids = []) {
  return request({ url: '/admin/api/admin-notices/mark-read', method: 'post', data: { ids } })
}

// ========== 限时折扣 ==========
export function getFlashSales(params = {}) {
  return request({ url: '/api/merchant/flash-sales/index', method: 'get', params })
}
export function createFlashSale(data) {
  return request({ url: '/api/merchant/flash-sales/create', method: 'post', data })
}
export function stopFlashSale(id) {
  return request({ url: `/api/merchant/flash-sales/stop/${id}`, method: 'post' })
}
export function deleteFlashSale(id) {
  return request({ url: `/api/merchant/flash-sales/delete/${id}`, method: 'post' })
}

// ========== 售后消息协商 ==========
export function getAfterSaleMessages(id) {
  return request({ url: `/api/after-sale/${id}/messages`, method: 'get' })
}
export function sendAfterSaleMessage(id, data) {
  return request({ url: `/api/after-sale/${id}/messages`, method: 'post', data })
}

// ========== 店铺打烊 ==========
export function closeShop(reason = '') {
  return request({ url: '/api/merchant/shop/close', method: 'post', data: { reason } })
}
export function openShop() {
  return request({ url: '/api/merchant/shop/open', method: 'post' })
}

// ========== 白名单 ==========
export function getWhitelist(params = {}) {
  return request({ url: '/admin/api/whitelist', method: 'get', params })
}
export function createWhitelist(data) {
  return request({ url: '/admin/api/whitelist/create', method: 'post', data })
}
export function getBlacklistIntercepts(params = {}) {
  return request({ url: '/admin/api/blacklist/intercepts', method: 'get', params })
}
