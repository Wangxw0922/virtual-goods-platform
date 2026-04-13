/*
 Navicat Premium Dump SQL

 Source Server         : localhost
 Source Server Type    : MySQL
 Source Server Version : 50726 (5.7.26)
 Source Host           : localhost:3306
 Source Schema         : new-faka

 Target Server Type    : MySQL
 Target Server Version : 50726 (5.7.26)
 File Encoding         : 65001

 Date: 13/04/2026 15:47:15
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for admin_notices
-- ----------------------------
DROP TABLE IF EXISTS `admin_notices`;
CREATE TABLE `admin_notices`  (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` tinyint(4) NOT NULL DEFAULT 1,
  `merchant_id` int(11) NOT NULL,
  `goods_id` int(11) NULL DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_is_read`(`is_read`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 2 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '管理员通知' ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of admin_notices
-- ----------------------------
INSERT INTO `admin_notices` VALUES (1, 1, 1, 35, '商家「测试商铺」申请重新上架商品「123213」', '商家已提交重新上架申请，请前往商品管理进行审核。', 1, '2026-03-17 11:10:47', '2026-03-17 11:10:47');

-- ----------------------------
-- Table structure for admins
-- ----------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '用户名',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'bcrypt 加密密码',
  `real_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '真实姓名',
  `role` tinyint(1) NOT NULL DEFAULT 2 COMMENT '1=超级管理员 2=普通管理员',
  `last_login_at` datetime NULL DEFAULT NULL COMMENT '最后登录时间',
  `last_login_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '最后登录 IP',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 正常 0 禁用',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_username`(`username`) USING BTREE,
  INDEX `idx_role`(`role`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '管理员表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of admins
-- ----------------------------
INSERT INTO `admins` VALUES (1, 'admin', '$2y$10$46bT4ia0CFX5ICHdD9J65.L0X.znBQK9D0q3q4v0v4Jd3KQVcDxKC', '超级管理员', 1, '2026-03-19 14:00:31', '127.0.0.1', 1, '2026-03-12 17:37:01');
INSERT INTO `admins` VALUES (7, 'manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张运营', 2, '2026-03-13 15:20:00', '192.168.1.100', 1, '2026-03-14 12:46:34');
INSERT INTO `admins` VALUES (8, 'editor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李编辑', 2, '2026-03-12 09:45:00', '192.168.1.101', 1, '2026-03-14 12:46:34');
INSERT INTO `admins` VALUES (9, 'finance', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '赵财务', 2, '2026-03-14 08:00:00', '192.168.1.102', 1, '2026-03-14 12:46:34');
INSERT INTO `admins` VALUES (10, 'disabled', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '已禁用', 2, '2026-03-12 09:45:00', '192.168.1.101', 0, '2026-03-14 12:46:34');
INSERT INTO `admins` VALUES (11, 'user1', '$2y$10$LM0aMvODLQ9CsQsh6IDLquEjf/O00uUhciGRSjfMwOMuG5thUgjI.', '王新文', 1, '2026-03-14 08:00:00', '192.168.1.102', 1, '2026-03-16 11:34:59');

-- ----------------------------
-- Table structure for after_sale_messages
-- ----------------------------
DROP TABLE IF EXISTS `after_sale_messages`;
CREATE TABLE `after_sale_messages`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `after_sale_id` int(10) UNSIGNED NOT NULL,
  `sender_type` tinyint(1) NOT NULL COMMENT '1买家2商户3平台',
  `sender_id` int(10) UNSIGNED NULL DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `images` json NULL,
  `created_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_after_sale`(`after_sale_id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of after_sale_messages
-- ----------------------------

-- ----------------------------
-- Table structure for after_sales
-- ----------------------------
DROP TABLE IF EXISTS `after_sales`;
CREATE TABLE `after_sales`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) UNSIGNED NOT NULL COMMENT '订单 ID',
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID',
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '用户 ID',
  `buyer_email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '买家邮箱',
  `type` tinyint(1) NOT NULL DEFAULT 3 COMMENT '1 退款 2 换货 3 投诉',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '投诉原因',
  `images` json NULL COMMENT '凭证图片列表',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待处理 1 商家处理中 2 平台仲裁中 3 已完成 4 已拒绝',
  `merchant_reply` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '商家回复',
  `admin_remark` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '管理员备注',
  `arbitrated_by` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '仲裁管理员 ID',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deadline_at` datetime NULL DEFAULT NULL,
  `winner` tinyint(1) NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_after_sales_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_after_sales_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '投诉/售后表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of after_sales
-- ----------------------------

-- ----------------------------
-- Table structure for banned_goods
-- ----------------------------
DROP TABLE IF EXISTS `banned_goods`;
CREATE TABLE `banned_goods`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '禁售商品名称/关键词',
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '禁售原因',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 启用 0 禁用',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 13 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '禁售商品表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of banned_goods
-- ----------------------------
INSERT INTO `banned_goods` VALUES (1, '毒品', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (2, '武器', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (3, '假证件', '违法商品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (4, '色情内容', '违规内容', 0, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (5, '毒品', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (6, '武器', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (7, '假证件', '违法商品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (8, '色情内容', '违规内容', 0, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (9, '毒品', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (10, '武器', '违禁品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (11, '假证件', '违法商品', 1, '2025-01-01 00:00:00');
INSERT INTO `banned_goods` VALUES (12, '色情内容', '违规内容', 0, '2025-01-01 00:00:00');

-- ----------------------------
-- Table structure for blacklist_intercepts
-- ----------------------------
DROP TABLE IF EXISTS `blacklist_intercepts`;
CREATE TABLE `blacklist_intercepts`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `blacklist_id` int(10) UNSIGNED NULL DEFAULT NULL,
  `type` tinyint(1) NOT NULL,
  `value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `order_sn` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `intercepted_at` datetime NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_type_value`(`type`, `value`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of blacklist_intercepts
-- ----------------------------

-- ----------------------------
-- Table structure for buyer_blacklists
-- ----------------------------
DROP TABLE IF EXISTS `buyer_blacklists`;
CREATE TABLE `buyer_blacklists`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 邮箱 2 手机号 3 IP',
  `value` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '黑名单值',
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '封禁原因',
  `expires_at` datetime NULL DEFAULT NULL COMMENT '过期时间，NULL=永久',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 启用 0 禁用',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `is_whitelist` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_type_value`(`type`, `value`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '买家黑名单表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of buyer_blacklists
-- ----------------------------
INSERT INTO `buyer_blacklists` VALUES (1, 1, 'banned@email.com', '多次恶意退款', '2030-12-31 23:59:59', 1, '2026-01-01 00:00:00', 0);
INSERT INTO `buyer_blacklists` VALUES (2, 2, '13900000111', '诈骗行为', NULL, 1, '2026-02-01 00:00:00', 0);
INSERT INTO `buyer_blacklists` VALUES (3, 3, '10.0.0.100', '恶意下单', '2026-06-01 00:00:00', 1, '2026-03-01 00:00:00', 0);
INSERT INTO `buyer_blacklists` VALUES (4, 1, 'test@test.com', '测试', NULL, 0, '2025-12-01 00:00:00', 0);

-- ----------------------------
-- Table structure for card_items
-- ----------------------------
DROP TABLE IF EXISTS `card_items`;
CREATE TABLE `card_items`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `goods_id` bigint(20) UNSIGNED NOT NULL COMMENT '商品 ID',
  `goods_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '冗余商品类型 1=一次性 2=重复性',
  `card_no` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '卡密内容（AES 加密存储）',
  `card_secret` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '密码（AES 加密，可为空）',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 未售 1 已售 2 作废',
  `sold_count` int(11) NULL DEFAULT 0 COMMENT '重复性商品：累计被售出次数',
  `order_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '最后一次关联的订单 ID',
  `sold_at` datetime NULL DEFAULT NULL COMMENT '售出时间',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_goods_id`(`goods_id`) USING BTREE,
  INDEX `idx_goods_status`(`goods_id`, `status`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_card_items_goods` FOREIGN KEY (`goods_id`) REFERENCES `goods` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 86 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '卡密库表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of card_items
-- ----------------------------
INSERT INTO `card_items` VALUES (36, 1, 1, 'QUFBQS1CQkJCLUNDQ0MtRERERC1FRUVF', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (37, 1, 1, 'RkZGRi1HR0dHLUhISEgtSUlJSS1KSkpK', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (38, 1, 1, 'S0tLSy1MTExMLU1NTU0tT09PTy1QUFBQ', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (39, 1, 1, 'U0tLSy1UVFRULVVVVVUtV1dXVy1YWFhY', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (40, 1, 1, 'WlpaWi1hYWFhLWJiYmItY2NjYy1kZGRk', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (41, 1, 1, 'ZWVlZS1mZmZmLWdnZW4taGhoaC1paWlp', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (42, 1, 1, 'ampqai1ra2trLWxsbGwtbW1tbS1ubm5u', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (43, 1, 1, 'b29vby1wcHBwLXFxccEtcnJyci1zc3Nz', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (44, 1, 1, 'dHR0dC11dXV1LXh4eHgteXl5eS16enp6', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (45, 1, 1, 'MDAwMC0xMTExLTIyMjItMzMzMy00NDQ0', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (46, 2, 1, 'T2ZmaWNlLVhYWFgtWFlaWi1BQkNELTEyMzQ=', 'T2ZmaWNlLVBhc3N3b3JkLTEyMzQ1Ng==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (47, 2, 1, 'T2ZmaWNlLVlZWVktWlhYVy1aWkZaLTU0MzIx', 'T2ZmaWNlLVBhc3N3b3JkLTY1NDMyMQ==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (48, 2, 1, 'T2ZmaWNlLVpaWlotWVlZWS1YWlhYLTk4NzY1', 'T2ZmaWNlLVBhc3N3b3JkLTc4OTAxMg==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (49, 2, 1, 'T2ZmaWNlLVhYWFgtWlhYWi1aWkZaLTc2NTQz', 'T2ZmaWNlLVBhc3N3b3JkLTMyMTQ1Ng==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (50, 2, 1, 'T2ZmaWNlLVlZWVktWVlZWS1aWlpaLTU2Nz89', 'T2ZmaWNlLVBhc3N3b3JkLTkwODc2NQ==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (51, 3, 1, 'VmlkZW8tQUFBQS1CQkJCLUNDQ0MtRERERA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (52, 3, 1, 'VmlkZW8tRUVFRS1GRkZGLUdHR0ctSEhISA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (53, 3, 1, 'VmlkZW8tSUlJSS1KSkpLLUtLS0wtTExMTA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (54, 3, 1, 'VmlkZW8tTUFOTi1PT09PLVBQUFAtUVFRUQ==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (55, 3, 1, 'VmlkZW8tUlJTUy1UVFRULVVVVVUtV1dXVw==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (56, 3, 1, 'VmlkZW8tWFhYWC1ZWVlZLVpaWlotMDAwMA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (57, 3, 1, 'VmlkZW8tMTExMS0yMjIyLTMzMzMtNDQ0NA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (58, 3, 1, 'VmlkZW8tNTU1NS02NjY2LTc3NzctODg4OA==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (59, 3, 1, 'VmlkZW8tOTk5OS0wMDAwLTExMTEtMjIyMg==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (60, 3, 1, 'VmlkZW8tMzMzMy00NDQ0LTU1NTUtNjY2Ng==', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (61, 4, 2, 'Q2xvdWQtN2RheXMtU2hhcmUtQ29kZS0wMDE=', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (62, 4, 2, 'Q2xvdWQtN2RheXMtU2hhcmUtQ29kZS0wMDI=', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (63, 4, 2, 'Q2xvdWQtN2RheXMtU2hhcmUtQ29kZS0wMDM=', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (64, 4, 2, 'Q2xvdWQtN2RheXMtU2hhcmUtQ29kZS0wMDQ=', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (65, 4, 2, 'Q2xvdWQtN2RheXMtU2hhcmUtQ29kZS0wMDU=', NULL, 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (66, 5, 1, 'R2FtZS0xMDAtQ0FyZC0wMDAwMS1BQkNERQ==', 'R2FtZS1QYXNzd29yZC0xMjM0NTY3OA==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (67, 5, 1, 'R2FtZS0xMDAtQ0FyZC0wMDAwMi1FR0hJSg==', 'R2FtZS1QYXNzd29yZC04NzY1NDMyMQ==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (68, 5, 1, 'R2FtZS0xMDAtQ0FyZC0wMDAwMy1LS0xNTg=', 'R2FtZS1QYXNzd29yZC0xMjM0NTY3OA==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (69, 5, 1, 'R2FtZS0xMDAtQ0FyZC0wMDAwNC1NUE9SUw==', 'R2FtZS1QYXNzd29yZC01NjcxMjM0NQ==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (70, 5, 1, 'R2FtZS0xMDAtQ0FyZC0wMDAwNS1UVldYWV==', 'R2FtZS1QYXNzd29yZC05ODc2NTQzMg==', 0, 0, NULL, NULL, '2026-03-13 10:54:49');
INSERT INTO `card_items` VALUES (71, 1, 1, 'AQAAA111111', 'SECRET111', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (72, 1, 1, 'AQAAA222222', 'SECRET222', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (73, 1, 1, 'AQAAA333333', 'SECRET333', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (74, 1, 1, 'AQAAA444444', 'SECRET444', 0, 0, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (75, 1, 1, 'AQAAA555555', 'SECRET555', 0, 0, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (76, 5, 2, 'STEAM50USD-XXXXX', '', 0, 1250, NULL, NULL, '2025-10-01 10:00:00');
INSERT INTO `card_items` VALUES (79, 1, 1, 'AQAAA111111', 'SECRET111', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (80, 1, 1, 'AQAAA222222', 'SECRET222', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (81, 1, 1, 'AQAAA333333', 'SECRET333', 1, 1, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (82, 1, 1, 'AQAAA444444', 'SECRET444', 0, 0, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (83, 1, 1, 'AQAAA555555', 'SECRET555', 0, 0, NULL, NULL, '2025-06-10 10:00:00');
INSERT INTO `card_items` VALUES (84, 5, 2, 'STEAM50USD-XXXXX', '', 0, 1250, NULL, NULL, '2025-10-01 10:00:00');
INSERT INTO `card_items` VALUES (85, 34, 1, 'Ro/lum1o+MNey9xw+QuOBpL0+Y3SnK6PyNurBG1r+pVylrpka/DsySXGEpiKN3zG', NULL, 0, 0, NULL, NULL, '2026-03-16 22:39:44');

-- ----------------------------
-- Table structure for categories
-- ----------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) UNSIGNED NULL DEFAULT 0 COMMENT '父分类 ID，0 表示顶级',
  `merchant_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT 'NULL=平台默认，有值=商家自建',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '分类名称',
  `icon` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '分类图标',
  `sort` int(11) NULL DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 启用 0 禁用',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_parent_id`(`parent_id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 6 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '商品分类表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of categories
-- ----------------------------
INSERT INTO `categories` VALUES (1, 0, NULL, '卡密', NULL, 1, 1, '2026-03-17 19:10:08');
INSERT INTO `categories` VALUES (2, 0, NULL, '知识', NULL, 2, 1, '2026-03-17 19:10:08');
INSERT INTO `categories` VALUES (3, 0, NULL, '资源', NULL, 3, 1, '2026-03-17 19:10:08');
INSERT INTO `categories` VALUES (4, 0, NULL, '权益', NULL, 4, 1, '2026-03-17 19:10:08');
INSERT INTO `categories` VALUES (5, 1, 1, 'test', '', 0, 1, '2026-03-19 10:53:45');

-- ----------------------------
-- Table structure for coupon_uses
-- ----------------------------
DROP TABLE IF EXISTS `coupon_uses`;
CREATE TABLE `coupon_uses`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint(20) UNSIGNED NOT NULL COMMENT '优惠券 ID',
  `order_id` bigint(20) UNSIGNED NOT NULL COMMENT '订单 ID',
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '用户 ID，游客为 NULL',
  `buyer_email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '游客邮箱（防重用依据）',
  `discount_amount` decimal(10, 2) NOT NULL COMMENT '本次优惠金额',
  `used_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_coupon_id`(`coupon_id`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_buyer_email`(`buyer_email`) USING BTREE,
  CONSTRAINT `fk_coupon_uses_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_coupon_uses_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '优惠券使用记录表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of coupon_uses
-- ----------------------------

-- ----------------------------
-- Table structure for coupons
-- ----------------------------
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID（0=平台级）',
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '唯一优惠码',
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=满减 2=折扣 3=固定减免',
  `value` decimal(10, 2) NOT NULL COMMENT '优惠值',
  `min_amount` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '最低消费金额，0=无门槛',
  `total_count` int(11) NULL DEFAULT 1 COMMENT '发放总数，-1=不限',
  `used_count` int(11) NULL DEFAULT 0 COMMENT '已使用次数',
  `goods_ids` json NULL COMMENT '适用商品 ID 列表，NULL=全店通用',
  `start_at` datetime NOT NULL COMMENT '有效期开始',
  `end_at` datetime NOT NULL COMMENT '有效期结束',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1=有效 0=已停用',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `scope` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1全店2指定商品',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_code`(`code`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_coupons_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 10 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '优惠券表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of coupons
-- ----------------------------
INSERT INTO `coupons` VALUES (9, 1, 'GAME20', 2, 20.00, 100.00, 500, 89, NULL, '2025-06-01 00:00:00', '2026-05-31 23:59:59', 1, '2025-06-01 00:00:00', 1);

-- ----------------------------
-- Table structure for faqs
-- ----------------------------
DROP TABLE IF EXISTS `faqs`;
CREATE TABLE `faqs`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '分类 ID',
  `question` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '问题',
  `answer` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '答案',
  `sort` int(11) NULL DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 显示 0 隐藏',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_category_id`(`category_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 22 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '常见问题表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of faqs
-- ----------------------------
INSERT INTO `faqs` VALUES (1, 1, '如何购买商品？', '1. 浏览商品列表，选择心仪的商品<br>2. 点击\"立即购买\"，填写购买邮箱<br>3. 选择支付方式并完成支付<br>4. 系统自动发货，卡密将发送到您的邮箱', 1, 1, '2026-03-13 10:54:50', '2026-03-13 10:54:50');
INSERT INTO `faqs` VALUES (2, 1, '卡密没有收到怎么办？', '1. 请先检查您的垃圾邮件箱<br>2. 在订单查询页面输入订单号和邮箱查询<br>3. 如仍有问题，请联系平台客服', 2, 1, '2026-03-13 10:54:50', '2026-03-13 10:54:50');
INSERT INTO `faqs` VALUES (3, 1, '支持哪些支付方式？', '目前支持：支付宝、微信支付、易支付、USDT等多种支付方式。', 3, 1, '2026-03-13 10:54:50', '2026-03-13 10:54:50');
INSERT INTO `faqs` VALUES (4, 2, '如何成为商家？', '1. 注册平台账号<br>2. 进入商家申请页面提交资料<br>3. 等待管理员审核<br>4. 审核通过后即可上架商品', 1, 1, '2026-03-13 10:54:50', '2026-03-13 10:54:50');
INSERT INTO `faqs` VALUES (5, 2, '结算周期是多久？', '订单完成后次日自动结算，您可以随时申请提现。', 2, 1, '2026-03-13 10:54:50', '2026-03-13 10:54:50');
INSERT INTO `faqs` VALUES (6, 1, '如何购买商品？', '选择商品后点击购买，填写邮箱后选择支付方式完成支付即可。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:47:23');
INSERT INTO `faqs` VALUES (7, 1, '支付成功后多久发货？', '自动发货商品支付成功后1-3分钟内发货，手动发货商品24小时内发货。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:47:23');
INSERT INTO `faqs` VALUES (8, 1, '卡密无法使用怎么办？', '请联系客服或提交售后工单，我们会尽快为您处理。', 3, 1, '2025-01-01 00:00:00', '2026-03-14 12:47:23');
INSERT INTO `faqs` VALUES (9, 2, '如何成为商户？', '注册账号后进入商户中心提交入驻申请，审核通过后即可开店。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:47:23');
INSERT INTO `faqs` VALUES (10, 2, '结算周期是多久？', '每日23:55自动结算，结算后1-3个工作日到账。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:47:23');
INSERT INTO `faqs` VALUES (11, 1, '如何购买商品？', '选择商品后点击购买，填写邮箱后选择支付方式完成支付即可。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:56:36');
INSERT INTO `faqs` VALUES (12, 1, '支付成功后多久发货？', '自动发货商品支付成功后1-3分钟内发货，手动发货商品24小时内发货。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:56:36');
INSERT INTO `faqs` VALUES (13, 1, '卡密无法使用怎么办？', '请联系客服或提交售后工单，我们会尽快为您处理。', 3, 1, '2025-01-01 00:00:00', '2026-03-14 12:56:36');
INSERT INTO `faqs` VALUES (14, 2, '如何成为商户？', '注册账号后进入商户中心提交入驻申请，审核通过后即可开店。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:56:36');
INSERT INTO `faqs` VALUES (15, 2, '结算周期是多久？', '每日23:55自动结算，结算后1-3个工作日到账。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:56:36');
INSERT INTO `faqs` VALUES (16, 1, '如何购买商品？', '选择商品后点击购买，填写邮箱后选择支付方式完成支付即可。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:57:14');
INSERT INTO `faqs` VALUES (17, 1, '支付成功后多久发货？', '自动发货商品支付成功后1-3分钟内发货，手动发货商品24小时内发货。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:57:14');
INSERT INTO `faqs` VALUES (18, 1, '卡密无法使用怎么办？', '请联系客服或提交售后工单，我们会尽快为您处理。', 3, 1, '2025-01-01 00:00:00', '2026-03-14 12:57:14');
INSERT INTO `faqs` VALUES (19, 2, '如何成为商户？', '注册账号后进入商户中心提交入驻申请，审核通过后即可开店。', 1, 1, '2025-01-01 00:00:00', '2026-03-14 12:57:14');
INSERT INTO `faqs` VALUES (20, 2, '结算周期是多久？', '每日23:55自动结算，结算后1-3个工作日到账。', 2, 1, '2025-01-01 00:00:00', '2026-03-14 12:57:14');
INSERT INTO `faqs` VALUES (21, NULL, '怎么改密码？', '我还没有写这个功能', 0, 1, '2026-03-16 11:24:19', '2026-03-16 11:24:19');

-- ----------------------------
-- Table structure for flash_sales
-- ----------------------------
DROP TABLE IF EXISTS `flash_sales`;
CREATE TABLE `flash_sales`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` int(10) UNSIGNED NOT NULL,
  `goods_id` int(10) UNSIGNED NOT NULL,
  `original_price` decimal(10, 2) NOT NULL,
  `flash_price` decimal(10, 2) NOT NULL,
  `total_stock` int(11) NOT NULL DEFAULT 0,
  `sold_count` int(11) NOT NULL DEFAULT 0,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NULL DEFAULT NULL,
  `updated_at` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant`(`merchant_id`) USING BTREE,
  INDEX `idx_goods`(`goods_id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of flash_sales
-- ----------------------------

-- ----------------------------
-- Table structure for fund_flows
-- ----------------------------
DROP TABLE IF EXISTS `fund_flows`;
CREATE TABLE `fund_flows`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '商家 ID，NULL 表示平台账户',
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '用户 ID',
  `type` tinyint(1) NOT NULL COMMENT '1 销售收入 2 结算 3 提现 4 提现手续费 5 退款 6 充值',
  `amount` decimal(10, 2) NOT NULL COMMENT '正数收入，负数支出',
  `balance_before` decimal(10, 2) NOT NULL COMMENT '变动前余额',
  `balance_after` decimal(10, 2) NOT NULL COMMENT '变动后余额',
  `relation_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '关联订单/结算/提现 ID',
  `relation_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '关联类型',
  `remark` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '备注',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_created_at`(`created_at`) USING BTREE,
  INDEX `idx_merchant_created`(`merchant_id`, `created_at`) USING BTREE,
  INDEX `idx_user_created`(`user_id`, `created_at`) USING BTREE,
  CONSTRAINT `fk_fund_flows_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_fund_flows_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 20 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '资金流水表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of fund_flows
-- ----------------------------
INSERT INTO `fund_flows` VALUES (1, NULL, 1, 6, 500.00, 0.00, 500.00, 1, 'recharge', '余额充值', '2025-06-15 10:00:00');
INSERT INTO `fund_flows` VALUES (9, NULL, 1, 6, 500.00, 0.00, 500.00, 1, 'recharge', '余额充值', '2025-06-15 10:00:00');
INSERT INTO `fund_flows` VALUES (17, 1, NULL, 1, 45.80, 0.00, 45.80, 2, 'order', '订单收入', '2026-03-13 15:08:00');
INSERT INTO `fund_flows` VALUES (18, 1, NULL, 3, -100.00, 145.80, 45.80, 1, 'withdrawal', '提现', '2026-03-13 15:00:00');
INSERT INTO `fund_flows` VALUES (19, 1, NULL, 4, -2.00, 47.80, 45.80, 1, 'withdrawal', '提现手续费', '2026-03-13 15:00:00');

-- ----------------------------
-- Table structure for goods
-- ----------------------------
DROP TABLE IF EXISTS `goods`;
CREATE TABLE `goods`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID',
  `category_id` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '分类 ID',
  `name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '商品名称',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '商品描述',
  `cover_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '封面图片',
  `price` decimal(10, 2) NOT NULL COMMENT '销售价格',
  `original_price` decimal(10, 2) NULL DEFAULT NULL COMMENT '划线价/原价',
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=一次性卡密 2=重复性商品',
  `delivery_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=自动发货 2=手动发货',
  `stock` int(11) NULL DEFAULT 0 COMMENT '当前库存数量',
  `sales_count` int(11) NULL DEFAULT 0 COMMENT '已售数量',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待审核 1 上架 2 下架 3 审核拒绝',
  `sort` int(11) NULL DEFAULT 0 COMMENT '排序',
  `seo_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 标题',
  `seo_keywords` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 关键词',
  `seo_description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 描述',
  `offline_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '管理员下架原因',
  `relist_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '商户重新上架说明',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `card_send_order` tinyint(1) NOT NULL DEFAULT 1 COMMENT '发卡顺序 1顺序 2随机 3买家选号',
  `stock_deduct_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '减库存时机 1付款后 2拍下时',
  `stock_display_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '库存展示 1实际数量 2范围描述',
  `min_buy_qty` int(11) NOT NULL DEFAULT 1 COMMENT '起购数量',
  `limit_buy_qty` int(11) NOT NULL DEFAULT 0 COMMENT '每人限购 0不限',
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0 COMMENT '商品隐藏 0显示 1隐藏',
  `stock_warning` int(11) NOT NULL DEFAULT 0 COMMENT '库存预警阈值 0不预警',
  `cost_price` decimal(10, 2) NOT NULL DEFAULT 0.00 COMMENT '成本价',
  `fee_bear` tinyint(1) NOT NULL DEFAULT 0 COMMENT '手续费承担方 0商家 1买家',
  `coupon_disabled` tinyint(1) NOT NULL DEFAULT 0 COMMENT '禁用优惠券 0允许 1禁用',
  `sort_weight` int(11) NOT NULL DEFAULT 0 COMMENT '商品排序权重',
  `query_password` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT '' COMMENT '查单密码',
  `usage_guide` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '使用说明（富文本HTML）',
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_category_id`(`category_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  INDEX `idx_merchant_status`(`merchant_id`, `status`) USING BTREE,
  CONSTRAINT `fk_goods_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  CONSTRAINT `fk_goods_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 37 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '商品表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of goods
-- ----------------------------
INSERT INTO `goods` VALUES (1, 1, NULL, 'Steam 游戏激活码 - 随机游戏', '<p>随机获得一款 Steam 正版游戏激活码</p><p><strong>使用方法：</strong></p><ol><li>购买后获得激活码</li><li>打开 Steam 客户端</li><li>点击\"游戏\"->\"在 Steam 上激活产品\"</li><li>输入激活码即可</li></ol>', 'https://via.placeholder.com/400x300/409EFF/ffffff?text=Steam+Key', 9.90, 29.90, 1, 1, 500, 1250, 1, 1, 'Steam 游戏激活码', 'Steam,游戏,激活码', '低价购买 Steam 正版游戏激活码', NULL, NULL, '2026-03-13 10:54:49', '2026-03-14 13:07:07', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (2, 1, NULL, 'Office 365 永久激活密钥', '<p>Microsoft Office 365 永久激活密钥</p><p><strong>包含组件：</strong></p><ul><li>Word</li><li>Excel</li><li>PowerPoint</li><li>Outlook</li></ul><p>一人一号，永久使用</p>', 'https://via.placeholder.com/400x300/67C23A/ffffff?text=Office+365', 29.90, 99.00, 1, 1, 200, 580, 1, 2, 'Office 365 激活码', 'Office,激活码,微软', 'Office 365 永久激活密钥', NULL, NULL, '2026-03-13 10:54:49', '2026-03-14 13:07:07', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (3, 1, NULL, '视频会员月卡 - 随机平台', '<p>随机获得一个视频平台会员月卡</p><p>可能获得：</p><ul><li>爱奇艺会员</li><li>腾讯视频会员</li><li>优酷会员</li><li>B站大会员</li></ul>', 'https://via.placeholder.com/400x300/E6A23C/ffffff?text=Video+VIP', 5.90, 15.00, 1, 1, 1000, 3200, 0, 3, '视频会员月卡', '视频会员,爱奇艺,腾讯,优酷', '低价购买视频会员月卡', NULL, NULL, '2026-03-13 10:54:49', '2026-03-15 20:58:22', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (4, 1, NULL, '网盘超级会员 - 7天', '<p>网盘超级会员 7 天体验卡</p><p><strong>权益：</strong></p><ul><li>下载加速</li><li>大文件上传</li><li>云解压</li><li>视频高速播放</li></ul>', 'https://via.placeholder.com/400x300/909399/ffffff?text=Cloud+Drive', 2.90, 10.00, 2, 1, 300, 890, 1, 4, '网盘超级会员', '网盘,会员,下载加速', '网盘超级会员低价购买', NULL, NULL, '2026-03-13 10:54:49', '2026-03-17 19:09:45', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (5, 1, NULL, '游戏点卡 - 100元面值', '<p>游戏点卡充值卡密</p><p>支持多家游戏平台充值</p><p>面值：100元</p>', 'https://via.placeholder.com/400x300/F56C6C/ffffff?text=Game+Card', 95.00, 100.00, 1, 1, 9999, 5600, 0, 5, '游戏点卡充值', '游戏点卡,充值卡', '游戏点卡低价充值', NULL, NULL, '2026-03-13 10:54:49', '2026-03-17 19:09:45', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (32, 1, NULL, '测试待审核商品', '商品描述', 'https://via.placeholder.com/300x200', 9.90, 19.90, 1, 1, 100, 0, 1, 99, NULL, NULL, NULL, NULL, NULL, '2026-03-14 09:00:00', '2026-03-16 22:55:30', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (33, 1, NULL, '已下架激活码', '商品描述', 'https://via.placeholder.com/300x200', 19.90, 29.90, 1, 1, 0, 150, 1, 99, NULL, NULL, NULL, NULL, NULL, '2025-06-01 10:00:00', '2026-03-16 22:55:29', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (34, 1, NULL, '123123', '21312312', '', 111.00, 222.00, 1, 1, 1, 0, 2, 0, NULL, NULL, NULL, NULL, NULL, '2026-03-15 22:07:38', '2026-03-17 19:09:45', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (35, 1, NULL, '123213', '12312', '', 1.00, 2.00, 1, 1, 0, 0, 2, 0, NULL, NULL, NULL, '123123', NULL, '2026-03-16 22:32:30', '2026-03-17 13:49:51', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', NULL);
INSERT INTO `goods` VALUES (36, 1, 5, 'test', '<p>● 构建通过。全栈改动汇总：</p><p><br></p><p> &nbsp;后端（PHP）</p><p> &nbsp;- DashboardController::pendingCounts() — 新方法，一次查询4张表返回：after_sale(status 0/1/2)、withdrawal(status</p><p> &nbsp;0)、goods_review(status 0)、merchant_review(status 0)、total</p><p> &nbsp;- route/app.php — 新增 GET admin/api/dashboard/pendingCounts</p><p><br></p>', '/storage/uploads/merchant/20260319/a4c73c0ecc849bb2cdda48978a679be1.png', 1.00, 12.00, 1, 1, 0, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, '2026-03-19 10:54:49', '2026-03-19 10:54:49', 1, 1, 1, 1, 0, 0, 0, 0.00, 0, 0, 0, '', '<p> &nbsp;Admin Store</p><p> &nbsp;- 用 pendingCounts 对象替换原单一 unreadCount</p><p> &nbsp;- unreadCount 改为 computed 计算属性（= total），保持模板兼容</p><p> &nbsp;- fetchUnreadCount() 改为调用 pendingCounts 接口</p><p> &nbsp;- logout 时重置所有字段</p><p><br></p>');

-- ----------------------------
-- Table structure for goods_reviews
-- ----------------------------
DROP TABLE IF EXISTS `goods_reviews`;
CREATE TABLE `goods_reviews`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `goods_id` bigint(20) UNSIGNED NOT NULL COMMENT '商品 ID',
  `order_id` bigint(20) UNSIGNED NOT NULL COMMENT '订单 ID',
  `user_id` bigint(20) UNSIGNED NOT NULL COMMENT '用户 ID',
  `rating` tinyint(1) NOT NULL DEFAULT 5 COMMENT '评分 1-5 星',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '评价内容',
  `images` json NULL COMMENT '评价图片',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 显示 0 隐藏',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_goods_id`(`goods_id`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_goods_reviews_goods` FOREIGN KEY (`goods_id`) REFERENCES `goods` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_goods_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_goods_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '商品评价表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of goods_reviews
-- ----------------------------

-- ----------------------------
-- Table structure for login_logs
-- ----------------------------
DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE `login_logs`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '用户 ID',
  `admin_id` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '管理员 ID',
  `merchant_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '商家 ID',
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '登录 IP',
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'User-Agent',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 成功 0 失败',
  `fail_reason` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '失败原因',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_admin_id`(`admin_id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_created_at`(`created_at`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 106 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '登录日志表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of login_logs
-- ----------------------------
INSERT INTO `login_logs` VALUES (1, NULL, NULL, NULL, '127.0.0.1', 'curl/8.17.0', 0, '用户不存在', '2026-03-12 18:38:55');
INSERT INTO `login_logs` VALUES (2, NULL, 1, NULL, '127.0.0.1', 'curl/8.17.0', 0, '密码错误', '2026-03-12 18:40:45');
INSERT INTO `login_logs` VALUES (3, NULL, 1, NULL, '127.0.0.1', 'curl/8.17.0', 0, '密码错误', '2026-03-12 18:45:41');
INSERT INTO `login_logs` VALUES (4, NULL, 1, NULL, '127.0.0.1', 'curl/8.17.0', 1, '', '2026-03-12 18:53:00');
INSERT INTO `login_logs` VALUES (5, 1, NULL, NULL, '127.0.0.1', 'curl/8.17.0', 1, '', '2026-03-12 18:58:32');
INSERT INTO `login_logs` VALUES (6, 1, NULL, NULL, '127.0.0.1', 'curl/8.17.0', 1, '', '2026-03-12 19:01:51');
INSERT INTO `login_logs` VALUES (7, 1, NULL, NULL, '127.0.0.1', 'curl/8.17.0', 1, '', '2026-03-12 19:04:13');
INSERT INTO `login_logs` VALUES (8, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 0, '用户不存在', '2026-03-12 22:10:07');
INSERT INTO `login_logs` VALUES (9, NULL, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 0, '用户不存在', '2026-03-12 22:12:48');
INSERT INTO `login_logs` VALUES (10, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-13 08:55:42');
INSERT INTO `login_logs` VALUES (11, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 09:15:32');
INSERT INTO `login_logs` VALUES (12, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 09:34:26');
INSERT INTO `login_logs` VALUES (13, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 09:34:40');
INSERT INTO `login_logs` VALUES (14, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1 Edg/145.0.0.0', 1, '', '2026-03-13 09:41:49');
INSERT INTO `login_logs` VALUES (15, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 16:51:59');
INSERT INTO `login_logs` VALUES (16, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 16:53:54');
INSERT INTO `login_logs` VALUES (17, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', 1, '', '2026-03-13 17:02:19');
INSERT INTO `login_logs` VALUES (18, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-14 12:21:48');
INSERT INTO `login_logs` VALUES (19, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:30:00');
INSERT INTO `login_logs` VALUES (20, NULL, 2, NULL, '192.168.1.100', 'Mozilla/5.0', 1, NULL, '2026-03-13 15:20:00');
INSERT INTO `login_logs` VALUES (21, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 0, '密码错误', '2026-03-14 09:00:00');
INSERT INTO `login_logs` VALUES (22, 1, NULL, NULL, '192.168.1.10', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:00:00');
INSERT INTO `login_logs` VALUES (23, NULL, NULL, 1, '192.168.1.20', 'Mozilla/5.0', 1, NULL, '2026-03-13 14:00:00');
INSERT INTO `login_logs` VALUES (24, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:30:00');
INSERT INTO `login_logs` VALUES (25, NULL, 2, NULL, '192.168.1.100', 'Mozilla/5.0', 1, NULL, '2026-03-13 15:20:00');
INSERT INTO `login_logs` VALUES (26, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 0, '密码错误', '2026-03-14 09:00:00');
INSERT INTO `login_logs` VALUES (27, 1, NULL, NULL, '192.168.1.10', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:00:00');
INSERT INTO `login_logs` VALUES (28, NULL, NULL, 100, '192.168.1.20', 'Mozilla/5.0', 1, NULL, '2026-03-13 14:00:00');
INSERT INTO `login_logs` VALUES (29, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:30:00');
INSERT INTO `login_logs` VALUES (30, NULL, 2, NULL, '192.168.1.100', 'Mozilla/5.0', 1, NULL, '2026-03-13 15:20:00');
INSERT INTO `login_logs` VALUES (31, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 0, '密码错误', '2026-03-14 09:00:00');
INSERT INTO `login_logs` VALUES (32, 1, NULL, NULL, '192.168.1.10', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:00:00');
INSERT INTO `login_logs` VALUES (33, NULL, NULL, 100, '192.168.1.20', 'Mozilla/5.0', 1, NULL, '2026-03-13 14:00:00');
INSERT INTO `login_logs` VALUES (34, NULL, 2, NULL, '192.168.1.100', 'Mozilla/5.0', 1, NULL, '2026-03-13 15:20:00');
INSERT INTO `login_logs` VALUES (35, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0', 0, '密码错误', '2026-03-14 09:00:00');
INSERT INTO `login_logs` VALUES (36, 2, NULL, NULL, '192.168.1.11', 'Mozilla/5.0', 1, NULL, '2026-03-14 10:00:00');
INSERT INTO `login_logs` VALUES (37, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-14 16:44:29');
INSERT INTO `login_logs` VALUES (38, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-14 16:51:51');
INSERT INTO `login_logs` VALUES (39, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-14 18:48:12');
INSERT INTO `login_logs` VALUES (40, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 17:38:37');
INSERT INTO `login_logs` VALUES (41, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-15 18:36:06');
INSERT INTO `login_logs` VALUES (42, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/145.0.7632.6 Safari/537.36', 1, '', '2026-03-15 18:51:58');
INSERT INTO `login_logs` VALUES (43, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/145.0.7632.6 Safari/537.36', 1, '', '2026-03-15 18:52:48');
INSERT INTO `login_logs` VALUES (44, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-15 18:58:49');
INSERT INTO `login_logs` VALUES (45, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/145.0.7632.6 Safari/537.36', 1, '', '2026-03-15 20:06:12');
INSERT INTO `login_logs` VALUES (46, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 20:06:28');
INSERT INTO `login_logs` VALUES (47, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 22:07:28');
INSERT INTO `login_logs` VALUES (48, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 22:08:32');
INSERT INTO `login_logs` VALUES (49, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 22:08:37');
INSERT INTO `login_logs` VALUES (50, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 22:27:55');
INSERT INTO `login_logs` VALUES (51, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-15 22:32:01');
INSERT INTO `login_logs` VALUES (52, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 09:08:50');
INSERT INTO `login_logs` VALUES (53, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 09:12:20');
INSERT INTO `login_logs` VALUES (54, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 09:15:44');
INSERT INTO `login_logs` VALUES (55, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 11:20:59');
INSERT INTO `login_logs` VALUES (56, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 11:37:08');
INSERT INTO `login_logs` VALUES (57, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 11:57:35');
INSERT INTO `login_logs` VALUES (58, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:41:45');
INSERT INTO `login_logs` VALUES (59, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:41:56');
INSERT INTO `login_logs` VALUES (60, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:43:05');
INSERT INTO `login_logs` VALUES (61, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:43:36');
INSERT INTO `login_logs` VALUES (62, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:52:01');
INSERT INTO `login_logs` VALUES (63, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 14:52:27');
INSERT INTO `login_logs` VALUES (64, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 15:00:18');
INSERT INTO `login_logs` VALUES (65, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 15:01:01');
INSERT INTO `login_logs` VALUES (66, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 15:34:29');
INSERT INTO `login_logs` VALUES (67, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 15:35:31');
INSERT INTO `login_logs` VALUES (68, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 17:59:33');
INSERT INTO `login_logs` VALUES (69, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 18:00:15');
INSERT INTO `login_logs` VALUES (70, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:30:13');
INSERT INTO `login_logs` VALUES (71, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:32:16');
INSERT INTO `login_logs` VALUES (72, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:34:39');
INSERT INTO `login_logs` VALUES (73, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:35:19');
INSERT INTO `login_logs` VALUES (74, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:35:27');
INSERT INTO `login_logs` VALUES (75, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-16 22:47:28');
INSERT INTO `login_logs` VALUES (76, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', 1, '', '2026-03-16 22:53:05');
INSERT INTO `login_logs` VALUES (77, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 08:58:17');
INSERT INTO `login_logs` VALUES (78, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 08:58:23');
INSERT INTO `login_logs` VALUES (79, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 08:58:28');
INSERT INTO `login_logs` VALUES (80, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 08:58:49');
INSERT INTO `login_logs` VALUES (81, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:07:39');
INSERT INTO `login_logs` VALUES (82, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 0, '密码错误', '2026-03-17 09:07:45');
INSERT INTO `login_logs` VALUES (83, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:07:56');
INSERT INTO `login_logs` VALUES (84, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:20:07');
INSERT INTO `login_logs` VALUES (85, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:36:46');
INSERT INTO `login_logs` VALUES (86, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:37:05');
INSERT INTO `login_logs` VALUES (87, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:37:17');
INSERT INTO `login_logs` VALUES (88, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:37:31');
INSERT INTO `login_logs` VALUES (89, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:46:59');
INSERT INTO `login_logs` VALUES (90, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 09:48:22');
INSERT INTO `login_logs` VALUES (91, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 10:21:10');
INSERT INTO `login_logs` VALUES (92, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 13:50:00');
INSERT INTO `login_logs` VALUES (93, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 13:54:49');
INSERT INTO `login_logs` VALUES (94, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 17:04:15');
INSERT INTO `login_logs` VALUES (95, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-17 20:33:50');
INSERT INTO `login_logs` VALUES (96, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-18 09:12:24');
INSERT INTO `login_logs` VALUES (97, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-18 13:39:55');
INSERT INTO `login_logs` VALUES (98, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-18 13:40:25');
INSERT INTO `login_logs` VALUES (99, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-18 13:41:24');
INSERT INTO `login_logs` VALUES (100, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-19 08:41:06');
INSERT INTO `login_logs` VALUES (101, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-19 10:53:13');
INSERT INTO `login_logs` VALUES (102, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-19 14:00:23');
INSERT INTO `login_logs` VALUES (103, NULL, 1, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-19 14:00:31');
INSERT INTO `login_logs` VALUES (104, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-30 10:22:30');
INSERT INTO `login_logs` VALUES (105, 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', 1, '', '2026-03-30 16:25:52');

-- ----------------------------
-- Table structure for merchant_messages
-- ----------------------------
DROP TABLE IF EXISTS `merchant_messages`;
CREATE TABLE `merchant_messages`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=商品下架通知 2=管理员手动消息',
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `goods_id` bigint(20) UNSIGNED NULL DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_merchant_unread`(`merchant_id`, `is_read`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 6 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of merchant_messages
-- ----------------------------
INSERT INTO `merchant_messages` VALUES (1, 1, 1, 1, '您的商品「123123」已被管理员下架', '您好，您的商品已被下架，请查看下架原因并处理。', '12312321321', 34, 1, '2026-03-16 14:52:35', '2026-03-16 15:09:26');
INSERT INTO `merchant_messages` VALUES (2, 1, 1, 1, '您的商品「123213」已被管理员下架', '您好，您的商品已被下架，请查看下架原因并处理。', '111', 35, 1, '2026-03-17 11:10:38', '2026-03-17 11:10:45');
INSERT INTO `merchant_messages` VALUES (3, 1, 1, 1, '您的商品「123123」已被管理员下架', '您好，您的商品已被下架，请查看下架原因并处理。', '222', 34, 1, '2026-03-17 11:10:42', '2026-03-17 13:50:07');
INSERT INTO `merchant_messages` VALUES (4, 1, 1, 3, '您的商品「123213」已审核通过并上架', '恭喜！您提交的商品已通过审核，现已正式上架销售。', NULL, 35, 1, '2026-03-17 13:49:47', '2026-03-17 13:50:07');
INSERT INTO `merchant_messages` VALUES (5, 1, 1, 1, '您的商品「123213」已被管理员下架', '您好，您的商品已被下架，请查看下架原因并处理。', '123123', 35, 1, '2026-03-17 13:49:51', '2026-03-17 13:50:07');

-- ----------------------------
-- Table structure for merchants
-- ----------------------------
DROP TABLE IF EXISTS `merchants`;
CREATE TABLE `merchants`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL COMMENT '关联用户 ID',
  `shop_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '店铺名称',
  `shop_slug` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'URL 标识，/shop/bbb',
  `shop_logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '店铺 Logo',
  `shop_banner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '店铺 Banner',
  `shop_notice` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '店铺公告',
  `contact_qq` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '联系 QQ',
  `contact_wechat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '联系微信',
  `contact_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '联系电话',
  `template_id` int(11) NULL DEFAULT 1 COMMENT '店铺模板 ID',
  `template_config` json NULL COMMENT '模板参数配置',
  `seo_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 标题',
  `seo_keywords` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 关键词',
  `seo_description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'SEO 描述',
  `balance` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '可提现余额',
  `frozen_balance` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '冻结金额',
  `fee_rate` decimal(5, 2) NULL DEFAULT 5.00 COMMENT '手续费率（%）',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待审核 1 正常 2 禁用 3 审核拒绝',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_remark` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '管理员备注',
  `is_closed` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否打烊',
  `closed_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `contact_email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `social_weibo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `custom_btn_text` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `custom_btn_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL,
  `show_category` tinyint(1) NOT NULL DEFAULT 1,
  `show_sales` tinyint(1) NOT NULL DEFAULT 1,
  `fee_bearer_default` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_user_id`(`user_id`) USING BTREE,
  UNIQUE INDEX `uk_shop_slug`(`shop_slug`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_merchants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '商家表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of merchants
-- ----------------------------
INSERT INTO `merchants` VALUES (1, 1, '测试商铺', 'test-shop', NULL, NULL, '欢迎光临测试商铺！本店销售各类虚拟商品，自动发货，安全可靠。', '123456789', 'test_wechat', '13800138000', 1, '{\"bg_color\": \"#ffffff\", \"show_notice\": true, \"primary_color\": \"#409EFF\"}', '测试商铺 - 优质虚拟商品', '虚拟商品,游戏充值,软件激活', '测试商铺提供各类虚拟商品，自动发货，售后无忧', 0.00, 0.00, 5.00, 1, '2026-03-13 10:54:49', '2026-03-13 10:54:49', NULL, 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);
INSERT INTO `merchants` VALUES (2, 2, '游戏点卡专营店', 'gamecard', 'https://via.placeholder.com/200x80', NULL, '全场最低价，品质保证！', '123456789', 'wx_gamecard', '400-888-8888', 1, NULL, NULL, NULL, NULL, 1880.50, 200.00, 5.00, 1, '2025-06-01 10:00:00', '2026-03-14 12:46:34', NULL, 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);
INSERT INTO `merchants` VALUES (3, 3, '软件激活码商城', 'softkeys', 'https://via.placeholder.com/200x80', NULL, '正版软件，永久激活', '987654321', 'wx_softkeys', '400-666-6666', 1, NULL, NULL, NULL, NULL, 560.00, 0.00, 5.00, 1, '2025-07-15 14:30:00', '2026-03-14 12:46:34', NULL, 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);
INSERT INTO `merchants` VALUES (4, 4, '会员账号批发', 'vipaccounts', 'https://via.placeholder.com/200x80', NULL, '诚招代理，欢迎合作', '111222333', 'wx_vip', '400-111-2222', 2, NULL, NULL, NULL, NULL, 0.00, 100.00, NULL, 1, '2025-08-20 09:00:00', '2026-03-15 23:20:36', NULL, 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);
INSERT INTO `merchants` VALUES (5, 5, '待审核店铺', 'pending', 'https://via.placeholder.com/200x80', NULL, '新店开业', '444555666', 'wx_pending', '13800000005', 1, NULL, NULL, NULL, NULL, 0.00, 0.00, 5.00, 1, '2026-03-10 10:00:00', '2026-03-19 11:02:42', '12321', 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);
INSERT INTO `merchants` VALUES (6, 6, '已禁用店铺', 'bannedshop', 'https://via.placeholder.com/200x80', NULL, '店铺已禁用', '777888999', 'wx_banned', '13800000006', 1, NULL, NULL, NULL, NULL, 0.00, 0.00, 5.00, 2, '2025-05-01 10:00:00', '2026-03-14 12:46:34', NULL, 0, NULL, NULL, NULL, NULL, NULL, 1, 1, 0);

-- ----------------------------
-- Table structure for news
-- ----------------------------
DROP TABLE IF EXISTS `news`;
CREATE TABLE `news`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '新闻标题',
  `summary` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '摘要',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '内容',
  `cover_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '封面图',
  `author` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '作者',
  `view_count` int(11) NULL DEFAULT 0 COMMENT '浏览量',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 发布 0 草稿',
  `published_at` datetime NULL DEFAULT NULL COMMENT '发布时间',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  INDEX `idx_published_at`(`published_at`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 12 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '新闻表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of news
-- ----------------------------
INSERT INTO `news` VALUES (1, '平台月GMV突破100万', '恭喜平台月交易额突破100万大关', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '管理员', 1250, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `news` VALUES (2, '商户故事：第一家月入10万的店铺', '专访优秀商户分享经营心得', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '编辑小李', 890, 1, '2026-02-15 10:00:00', '2026-02-15 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `news` VALUES (3, '新功能预告：会员积分系统', '即将上线会员积分功能', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '产品经理', 560, 1, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-16 11:24:30');
INSERT INTO `news` VALUES (4, '平台月GMV突破100万', '恭喜平台月交易额突破100万大关', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '管理员', 1250, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `news` VALUES (5, '商户故事：第一家月入10万的店铺', '专访优秀商户分享经营心得', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '编辑小李', 890, 1, '2026-02-15 10:00:00', '2026-02-15 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `news` VALUES (6, '新功能预告：会员积分系统', '即将上线会员积分功能', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '产品经理', 560, 0, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `news` VALUES (7, '平台月GMV突破100万', '恭喜平台月交易额突破100万大关', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '管理员', 1250, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `news` VALUES (8, '商户故事：第一家月入10万的店铺', '专访优秀商户分享经营心得', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '编辑小李', 890, 1, '2026-02-15 10:00:00', '2026-02-15 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `news` VALUES (9, '新功能预告：会员积分系统', '即将上线会员积分功能', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '产品经理', 560, 0, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `news` VALUES (10, '平台月GMV突破100万', '恭喜平台月交易额突破100万大关', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '管理员', 1250, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 13:07:07');
INSERT INTO `news` VALUES (11, '商户故事：第一家月入10万的店铺', '专访优秀商户分享经营心得', '<p>详细内容...</p>', 'https://via.placeholder.com/800x400', '编辑小李', 890, 0, '2026-02-15 10:00:00', '2026-02-15 10:00:00', '2026-03-14 13:07:07');

-- ----------------------------
-- Table structure for notices
-- ----------------------------
DROP TABLE IF EXISTS `notices`;
CREATE TABLE `notices`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 平台公告 2 结算公告 3 商家公告',
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '标题',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '内容',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 发布 0 草稿',
  `sort` int(11) NULL DEFAULT 0 COMMENT '排序',
  `published_at` datetime NULL DEFAULT NULL COMMENT '发布时间',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_type`(`type`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 22 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '公告通知表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of notices
-- ----------------------------
INSERT INTO `notices` VALUES (1, 1, '平台新规：禁止销售任何违法商品', '为了维护良好的交易环境，平台严禁销售任何违法违规商品，包括但不限于：盗版软件、非法账号、违禁品等。违规商家将被永久封号。', 1, 1, '2026-03-13 10:54:49', '2026-03-13 10:54:49', '2026-03-13 10:54:49');
INSERT INTO `notices` VALUES (2, 1, '春节期间服务时间安排通知', '春节期间客服在线时间调整为：9:00-18:00，自动发货服务不受影响。', 1, 2, '2026-03-13 10:54:49', '2026-03-13 10:54:49', '2026-03-13 10:54:49');
INSERT INTO `notices` VALUES (3, 1, '新增 USDT 支付方式', '平台已支持 USDT 支付，欢迎使用加密货币进行支付。', 1, 3, '2026-03-13 10:54:49', '2026-03-13 10:54:49', '2026-03-13 10:54:49');
INSERT INTO `notices` VALUES (4, 3, '商家结算周期调整说明', '自本月起，商家结算周期调整为 T+1，即订单完成后次日结算。', 1, 1, '2026-03-13 10:54:49', '2026-03-13 10:54:49', '2026-03-13 10:54:49');
INSERT INTO `notices` VALUES (5, 1, '平台升级维护通知', '平台将于2026年3月15日凌晨2:00-4:00进行系统升级维护，届时部分功能可能不可用。', 1, 1, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `notices` VALUES (6, 1, '新增支付方式通知', '平台已支持USDT支付，欢迎大家使用。', 1, 2, '2026-02-01 10:00:00', '2026-02-01 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `notices` VALUES (7, 1, '春节放假公告', '春节期间客服正常值班，祝大家新年快乐！', 0, 3, '2026-01-25 10:00:00', '2026-01-25 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `notices` VALUES (8, 2, '2月结算通知', '2月结算已全部完成，请各位商户查收。', 1, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `notices` VALUES (9, 3, '新店入驻优惠', '新入驻商户首月手续费5折优惠！', 1, 1, '2026-01-01 10:00:00', '2026-01-01 10:00:00', '2026-03-14 12:47:23');
INSERT INTO `notices` VALUES (10, 1, '平台升级维护通知', '平台将于2026年3月15日凌晨2:00-4:00进行系统升级维护，届时部分功能可能不可用。', 1, 1, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `notices` VALUES (11, 1, '新增支付方式通知', '平台已支持USDT支付，欢迎大家使用。', 1, 2, '2026-02-01 10:00:00', '2026-02-01 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `notices` VALUES (12, 1, '春节放假公告', '春节期间客服正常值班，祝大家新年快乐！', 0, 3, '2026-01-25 10:00:00', '2026-01-25 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `notices` VALUES (13, 2, '2月结算通知', '2月结算已全部完成，请各位商户查收。', 1, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `notices` VALUES (14, 3, '新店入驻优惠', '新入驻商户首月手续费5折优惠！', 1, 1, '2026-01-01 10:00:00', '2026-01-01 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `notices` VALUES (15, 1, '平台升级维护通知1', '平台将于2026年3月15日凌晨2:00-4:00进行系统升级维护，届时部分功能可能不可用。1', 1, 1, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-16 11:23:45');
INSERT INTO `notices` VALUES (16, 1, '新增支付方式通知', '平台已支持USDT支付，欢迎大家使用。', 1, 2, '2026-02-01 10:00:00', '2026-02-01 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `notices` VALUES (17, 1, '春节放假公告', '春节期间客服正常值班，祝大家新年快乐！', 0, 3, '2026-01-25 10:00:00', '2026-01-25 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `notices` VALUES (18, 2, '2月结算通知', '2月结算已全部完成，请各位商户查收。', 1, 1, '2026-03-01 10:00:00', '2026-03-01 10:00:00', '2026-03-14 12:57:14');
INSERT INTO `notices` VALUES (19, 3, '新店入驻优惠123', '新入驻商户首月手续费5折优惠！123', 1, 1, '2026-01-01 10:00:00', '2026-01-01 10:00:00', '2026-03-16 11:31:43');
INSERT INTO `notices` VALUES (20, 1, '平台升级维护通知', '平台将于2026年3月15日凌晨2:00-4:00进行系统升级维护，届时部分功能可能不可用。', 1, 10, '2026-03-10 10:00:00', '2026-03-10 10:00:00', '2026-03-14 13:07:07');
INSERT INTO `notices` VALUES (21, 1, '今天316的测试', '今天316的测试今天316的测试今天316的测试', 1, 0, '2026-03-16 11:23:59', '2026-03-16 11:23:59', '2026-03-16 11:23:59');

-- ----------------------------
-- Table structure for operation_logs
-- ----------------------------
DROP TABLE IF EXISTS `operation_logs`;
CREATE TABLE `operation_logs`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '用户 ID',
  `admin_id` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '管理员 ID',
  `merchant_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '商家 ID',
  `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '操作类型',
  `target_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '目标类型',
  `target_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '目标 ID',
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '操作 IP',
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT 'User-Agent',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '备注',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_admin_id`(`admin_id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_action`(`action`) USING BTREE,
  INDEX `idx_created_at`(`created_at`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 19 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '操作日志表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of operation_logs
-- ----------------------------
INSERT INTO `operation_logs` VALUES (1, NULL, 1, NULL, 'update_settings', 'settings', NULL, '127.0.0.1', NULL, '更新网站设置', '2026-03-14 10:35:00');
INSERT INTO `operation_logs` VALUES (2, NULL, 1, NULL, 'create_admin', 'admin', 5, '127.0.0.1', NULL, '新增管理员', '2026-03-13 15:00:00');
INSERT INTO `operation_logs` VALUES (3, NULL, 2, NULL, 'update_goods', 'goods', 1, '192.168.1.100', NULL, '下架商品', '2026-03-12 11:00:00');
INSERT INTO `operation_logs` VALUES (4, NULL, 1, NULL, 'audit_merchant', 'merchant', 4, '127.0.0.1', NULL, '审核通过商户', '2026-03-11 10:00:00');
INSERT INTO `operation_logs` VALUES (5, NULL, 1, NULL, 'update_notice', 'notice', 1, '127.0.0.1', NULL, '发布公告', '2026-03-10 10:00:00');
INSERT INTO `operation_logs` VALUES (6, NULL, 1, NULL, 'update_settings', 'settings', NULL, '127.0.0.1', NULL, '更新网站设置', '2026-03-14 10:35:00');
INSERT INTO `operation_logs` VALUES (7, NULL, 1, NULL, 'create_admin', 'admin', 5, '127.0.0.1', NULL, '新增管理员', '2026-03-13 15:00:00');
INSERT INTO `operation_logs` VALUES (8, NULL, 2, NULL, 'update_goods', 'goods', 1, '192.168.1.100', NULL, '下架商品', '2026-03-12 11:00:00');
INSERT INTO `operation_logs` VALUES (9, NULL, 1, NULL, 'audit_merchant', 'merchant', 4, '127.0.0.1', NULL, '审核通过商户', '2026-03-11 10:00:00');
INSERT INTO `operation_logs` VALUES (10, NULL, 1, NULL, 'update_notice', 'notice', 1, '127.0.0.1', NULL, '发布公告', '2026-03-10 10:00:00');
INSERT INTO `operation_logs` VALUES (11, NULL, 1, NULL, 'update_settings', 'settings', NULL, '127.0.0.1', NULL, '更新网站设置', '2026-03-14 10:35:00');
INSERT INTO `operation_logs` VALUES (12, NULL, 1, NULL, 'create_admin', 'admin', 5, '127.0.0.1', NULL, '新增管理员', '2026-03-13 15:00:00');
INSERT INTO `operation_logs` VALUES (13, NULL, 2, NULL, 'update_goods', 'goods', 1, '192.168.1.100', NULL, '下架商品', '2026-03-12 11:00:00');
INSERT INTO `operation_logs` VALUES (14, NULL, 1, NULL, 'audit_merchant', 'merchant', 4, '127.0.0.1', NULL, '审核通过商户', '2026-03-11 10:00:00');
INSERT INTO `operation_logs` VALUES (15, NULL, 1, NULL, 'update_notice', 'notice', 1, '127.0.0.1', NULL, '发布公告', '2026-03-10 10:00:00');
INSERT INTO `operation_logs` VALUES (16, NULL, 1, NULL, 'update_settings', 'settings', NULL, '127.0.0.1', NULL, '更新网站设置', '2026-03-14 10:35:00');
INSERT INTO `operation_logs` VALUES (17, NULL, 1, NULL, 'create_admin', 'admin', 5, '127.0.0.1', NULL, '新增管理员', '2026-03-13 15:00:00');
INSERT INTO `operation_logs` VALUES (18, NULL, 2, NULL, 'update_goods', 'goods', 1, '192.168.1.100', NULL, '下架商品', '2026-03-12 11:00:00');

-- ----------------------------
-- Table structure for order_cards
-- ----------------------------
DROP TABLE IF EXISTS `order_cards`;
CREATE TABLE `order_cards`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) UNSIGNED NOT NULL COMMENT '订单 ID',
  `card_item_id` bigint(20) UNSIGNED NOT NULL COMMENT '卡密 ID',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_card_item_id`(`card_item_id`) USING BTREE,
  CONSTRAINT `fk_order_cards_card` FOREIGN KEY (`card_item_id`) REFERENCES `card_items` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `fk_order_cards_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '订单卡密关联表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of order_cards
-- ----------------------------

-- ----------------------------
-- Table structure for orders
-- ----------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_sn` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '订单号，系统生成',
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID',
  `goods_id` bigint(20) UNSIGNED NOT NULL COMMENT '商品 ID',
  `user_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '注册用户 ID，游客为 NULL',
  `buyer_email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '买家邮箱',
  `buyer_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '买家手机号',
  `quantity` int(11) NULL DEFAULT 1 COMMENT '购买数量',
  `unit_price` decimal(10, 2) NOT NULL COMMENT '单价',
  `total_amount` decimal(10, 2) NOT NULL COMMENT '总金额',
  `pay_amount` decimal(10, 2) NOT NULL COMMENT '实际支付金额（优惠后）',
  `coupon_id` bigint(20) UNSIGNED NULL DEFAULT NULL COMMENT '优惠券 ID',
  `coupon_discount` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '优惠券优惠金额',
  `payment_channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '支付渠道：alipay/wechat/epay/usdt',
  `out_trade_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '第三方支付流水号',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待支付 1 已支付待发货 2 已发货 3 已完成 4 已关闭 5 申诉中',
  `deliver_type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 自动 2 手动',
  `delivered_at` datetime NULL DEFAULT NULL COMMENT '发货时间',
  `paid_at` datetime NULL DEFAULT NULL COMMENT '支付时间',
  `closed_at` datetime NULL DEFAULT NULL COMMENT '关闭时间',
  `buyer_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '买家 IP',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '订单备注',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `refunded_at` datetime NULL DEFAULT NULL COMMENT '退款时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_order_sn`(`order_sn`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_goods_id`(`goods_id`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_buyer_email`(`buyer_email`) USING BTREE,
  INDEX `idx_out_trade_no`(`out_trade_no`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  INDEX `idx_merchant_status_created`(`merchant_id`, `status`, `created_at`) USING BTREE,
  CONSTRAINT `fk_orders_goods` FOREIGN KEY (`goods_id`) REFERENCES `goods` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_orders_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 27 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '订单表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of orders
-- ----------------------------
INSERT INTO `orders` VALUES (21, 'ORD202603140001', 1, 1, 1, 'user001@example.com', '13800000001', 1, 10.00, 10.00, 10.00, NULL, 0.00, 'alipay', 'ALI20260314001', 3, 1, '2026-03-14 10:05:00', '2026-03-14 10:04:00', NULL, '192.168.1.10', NULL, '2026-03-14 10:00:00', '2026-03-14 13:07:07', NULL);
INSERT INTO `orders` VALUES (22, 'ORD202603130002', 1, 2, 1, 'user001@example.com', '13800000001', 1, 29.90, 29.90, 29.90, NULL, 0.00, 'wechat', 'WX20260313002', 3, 1, '2026-03-13 15:10:00', '2026-03-13 15:08:00', NULL, '192.168.1.10', NULL, '2026-03-13 15:05:00', '2026-03-14 13:07:07', NULL);
INSERT INTO `orders` VALUES (23, 'ORD202603120003', 1, 3, 2, 'user002@example.com', '13800000002', 1, 5.90, 5.90, 5.90, NULL, 0.00, 'epay', 'EP20260312003', 3, 1, '2026-03-12 11:00:00', '2026-03-12 10:55:00', NULL, '192.168.1.11', NULL, '2026-03-12 10:50:00', '2026-03-14 13:07:07', NULL);
INSERT INTO `orders` VALUES (24, 'ORD202603140002', 1, 1, NULL, 'guest@email.com', NULL, 1, 10.00, 10.00, 10.00, NULL, 0.00, 'alipay', 'ALI20260314002', 2, 1, '2026-03-14 11:00:00', '2026-03-14 10:55:00', NULL, '10.0.0.55', NULL, '2026-03-14 10:52:00', '2026-03-14 13:07:07', NULL);
INSERT INTO `orders` VALUES (25, 'ORD202603140003', 1, 2, 1, 'user001@example.com', '13800000001', 1, 29.90, 29.90, 29.90, NULL, 0.00, 'wechat', 'WX20260314003', 1, 1, NULL, '2026-03-14 11:30:00', NULL, '192.168.1.10', NULL, '2026-03-14 11:25:00', '2026-03-14 13:07:07', NULL);
INSERT INTO `orders` VALUES (26, 'ORD202603140004', 1, 4, NULL, 'buyer@test.com', '13900000000', 1, 2.90, 2.90, 2.90, NULL, 0.00, 'alipay', NULL, 0, 1, NULL, NULL, NULL, '10.0.0.55', NULL, '2026-03-14 12:00:00', '2026-03-14 13:07:07', NULL);

-- ----------------------------
-- Table structure for payment_logs
-- ----------------------------
DROP TABLE IF EXISTS `payment_logs`;
CREATE TABLE `payment_logs`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) UNSIGNED NOT NULL COMMENT '订单 ID',
  `channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '支付渠道',
  `amount` decimal(10, 2) NOT NULL COMMENT '支付金额',
  `trade_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '第三方流水号',
  `notify_data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '回调原始数据',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 处理中 1 成功 2 失败',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_order_id`(`order_id`) USING BTREE,
  INDEX `idx_trade_no`(`trade_no`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_payment_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 1 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '支付记录表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of payment_logs
-- ----------------------------

-- ----------------------------
-- Table structure for recharge_orders
-- ----------------------------
DROP TABLE IF EXISTS `recharge_orders`;
CREATE TABLE `recharge_orders`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_sn` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '订单号',
  `user_id` bigint(20) UNSIGNED NOT NULL COMMENT '用户 ID',
  `amount` decimal(10, 2) NOT NULL COMMENT '充值金额',
  `payment_channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '支付渠道',
  `out_trade_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '第三方支付流水号',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待支付 1 已支付 2 已关闭',
  `paid_at` datetime NULL DEFAULT NULL COMMENT '支付时间',
  `closed_at` datetime NULL DEFAULT NULL COMMENT '关闭时间',
  `buyer_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '用户 IP',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_order_sn`(`order_sn`) USING BTREE,
  INDEX `idx_user_id`(`user_id`) USING BTREE,
  INDEX `idx_out_trade_no`(`out_trade_no`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_recharge_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '充值订单表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of recharge_orders
-- ----------------------------
INSERT INTO `recharge_orders` VALUES (1, 'RCH202603140001', 1, 100.00, 'alipay', 'ALI_RCH_001', 1, '2026-03-14 10:00:00', NULL, '192.168.1.10', '2026-03-14 09:55:00', '2026-03-14 12:47:24');
INSERT INTO `recharge_orders` VALUES (2, 'RCH202603130002', 1, 50.00, 'wechat', 'WX_RCH_002', 1, '2026-03-13 15:00:00', NULL, '192.168.1.10', '2026-03-13 14:55:00', '2026-03-14 12:47:24');
INSERT INTO `recharge_orders` VALUES (3, 'RCH202603120003', 2, 200.00, 'epay', 'EP_RCH_003', 1, '2026-03-12 11:00:00', NULL, '192.168.1.11', '2026-03-12 10:50:00', '2026-03-14 12:47:24');
INSERT INTO `recharge_orders` VALUES (4, 'RCH202603140004', 1, 30.00, 'alipay', 'aP_R123_059', 0, '2026-03-13 15:00:00', NULL, '192.168.1.10', '2026-03-14 12:00:00', '2026-03-16 11:27:18');

-- ----------------------------
-- Table structure for settings
-- ----------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `key_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '配置键名',
  `key_group` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT 'default' COMMENT '配置分组',
  `value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL COMMENT '配置值',
  `value_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT 'string' COMMENT '值类型：string/number/json/encrypted',
  `description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '配置说明',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_key_name`(`key_name`) USING BTREE,
  INDEX `idx_key_group`(`key_group`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 32 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '网站配置表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of settings
-- ----------------------------
INSERT INTO `settings` VALUES (1, 'site_name', 'basic', 'wangxw', 'string', '网站名称', '2026-03-12 17:37:01', '2026-03-16 11:36:43');
INSERT INTO `settings` VALUES (2, 'site_logo', 'basic', '', 'string', '网站 Logo', '2026-03-12 17:37:01', '2026-03-16 11:36:43');
INSERT INTO `settings` VALUES (3, 'site_icp', 'basic', '', 'string', 'ICP 备案号', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (4, 'site_status', 'basic', '1', 'number', '网站状态：1 开启 0 维护', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (5, 'maintenance_message', 'basic', '系统维护中，请稍后再试', 'string', '维护提示语', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (6, 'register_enabled', 'user', '1', 'number', '允许注册：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (7, 'withdrawal_enabled', 'finance', '1', 'number', '提现功能：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (8, 'min_withdrawal_amount', 'finance', '10.00', 'number', '最低提现金额', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (9, 'default_fee_rate', 'finance', '5.00', 'number', '默认手续费率（%）', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (10, 'auto_confirm_days', 'order', '7', 'number', '自动确认收货天数', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (11, 'order_timeout_minutes', 'order', '30', 'number', '订单超时关闭时间（分钟）', '2026-03-12 17:37:01', '2026-03-12 17:37:01');
INSERT INTO `settings` VALUES (12, 'alipay_enabled', 'payment', '1', 'number', '支付宝支付：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (13, 'wechat_enabled', 'payment', '1', 'number', '微信支付：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (14, 'epay_enabled', 'payment', '1', 'number', '易支付：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (15, 'usdt_enabled', 'payment', '1', 'number', 'USDT 支付：1 开启 0 关闭', '2026-03-12 17:37:01', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (16, 'site_keywords', 'website', '发卡,点卡,充值,虚拟商品', 'string', '网站关键词', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (17, 'site_description', 'website', '专业的虚拟商品发卡平台', 'string', '网站描述', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (18, 'icp_number', 'website', '京ICP备12345678号', 'string', 'ICP备案号', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (19, 'contact_email', 'website', 'support@faka.com', 'string', '联系邮箱', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (20, 'kf_qq', 'website', '123456789', 'string', '客服QQ', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (27, 'captcha_enabled', 'security', '1', 'number', '启用验证码', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (28, 'login_retry_limit', 'security', '5', 'number', '登录重试次数', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (29, 'lock_duration', 'security', '30', 'number', '锁定时长(分钟)', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (30, 'token_expire', 'security', '120', 'number', 'Token有效期(分钟)', '2026-03-14 12:47:24', '2026-03-14 12:47:24');
INSERT INTO `settings` VALUES (31, 'auto_close_minutes', 'order', '30', 'number', '订单超时时间(分钟)', '2026-03-14 12:47:24', '2026-03-14 12:47:24');

-- ----------------------------
-- Table structure for settlements
-- ----------------------------
DROP TABLE IF EXISTS `settlements`;
CREATE TABLE `settlements`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID',
  `period_date` date NOT NULL COMMENT '结算日期',
  `total_amount` decimal(10, 2) NOT NULL COMMENT '销售总额',
  `fee_amount` decimal(10, 2) NOT NULL COMMENT '手续费',
  `settle_amount` decimal(10, 2) NOT NULL COMMENT '实际到账',
  `order_count` int(11) NULL DEFAULT 0 COMMENT '订单数量',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待处理 1 已完成',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_period_date`(`period_date`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_settlements_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 15 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '结算记录表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of settlements
-- ----------------------------
INSERT INTO `settlements` VALUES (13, 1, '2026-03-13', 45.80, 2.29, 43.51, 2, 1, '2026-03-13 23:55:00');
INSERT INTO `settlements` VALUES (14, 1, '2026-03-14', 10.00, 0.50, 9.50, 1, 0, '2026-03-14 23:55:00');

-- ----------------------------
-- Table structure for shop_templates
-- ----------------------------
DROP TABLE IF EXISTS `shop_templates`;
CREATE TABLE `shop_templates`  (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '模板名称',
  `description` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '模板描述',
  `thumbnail` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '模板缩略图',
  `config_schema` json NULL COMMENT '配置参数 schema',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 启用 0 禁用',
  `sort` int(11) NULL DEFAULT 0 COMMENT '排序',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 3 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '店铺模板表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of shop_templates
-- ----------------------------
INSERT INTO `shop_templates` VALUES (1, '简约白', '白底、卡片式商品列表、清爽现代', NULL, '{\"bg_color\": {\"type\": \"color\", \"label\": \"背景色\", \"default\": \"#ffffff\"}, \"banner_text\": {\"type\": \"text\", \"label\": \"Banner 文案\"}, \"show_notice\": {\"type\": \"boolean\", \"label\": \"显示公告栏\", \"default\": true}, \"banner_image\": {\"type\": \"image\", \"label\": \"Banner 图片\"}, \"primary_color\": {\"type\": \"color\", \"label\": \"主色调\", \"default\": \"#409EFF\"}}', 1, 1, '2026-03-12 17:37:01');
INSERT INTO `shop_templates` VALUES (2, '暗黑风', '深色背景、高对比文字、科技感', NULL, '{\"bg_color\": {\"type\": \"color\", \"label\": \"背景色\", \"default\": \"#1a1a2e\"}, \"banner_text\": {\"type\": \"text\", \"label\": \"Banner 文案\"}, \"show_notice\": {\"type\": \"boolean\", \"label\": \"显示公告栏\", \"default\": true}, \"banner_image\": {\"type\": \"image\", \"label\": \"Banner 图片\"}, \"primary_color\": {\"type\": \"color\", \"label\": \"主色调\", \"default\": \"#00d9ff\"}}', 1, 2, '2026-03-12 17:37:01');

-- ----------------------------
-- Table structure for users
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '用户名',
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '邮箱',
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '手机号',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'bcrypt 加密密码',
  `avatar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '头像 URL',
  `balance` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '账户余额',
  `status` tinyint(1) NULL DEFAULT 1 COMMENT '1 正常 0 禁用',
  `register_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '注册 IP',
  `last_login_at` datetime NULL DEFAULT NULL COMMENT '最后登录时间',
  `last_login_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '最后登录 IP',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `uk_username`(`username`) USING BTREE,
  UNIQUE INDEX `uk_email`(`email`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 105 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '用户表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of users
-- ----------------------------
INSERT INTO `users` VALUES (1, 'admin', 'test@example.com', '13800138000', '$2y$10$46bT4ia0CFX5ICHdD9J65.L0X.znBQK9D0q3q4v0v4Jd3KQVcDxKC', NULL, 100.00, 1, '127.0.0.1', '2026-03-30 16:25:52', '127.0.0.1', '2026-03-13 10:54:49', '2026-03-30 16:25:52');
INSERT INTO `users` VALUES (2, 'user001', 'user001@example.com', '13800000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 500.00, 1, '192.168.1.10', '2026-03-14 10:00:00', '192.168.1.10', '2025-06-15 10:00:00', '2026-03-14 12:46:34');
INSERT INTO `users` VALUES (3, 'user002', 'user002@example.com', '13800000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 120.50, 1, '192.168.1.11', '2026-03-13 14:30:00', '192.168.1.11', '2025-07-20 11:20:00', '2026-03-14 12:46:34');
INSERT INTO `users` VALUES (4, 'user003', 'user003@example.com', '13800000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 1, '192.168.1.12', '2026-03-10 09:15:00', '192.168.1.12', '2025-08-05 16:45:00', '2026-03-14 12:46:34');
INSERT INTO `users` VALUES (5, 'user004', 'user004@example.com', '13800000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 88.00, 1, '192.168.1.13', '2026-03-01 20:00:00', '192.168.1.13', '2025-09-10 08:30:00', '2026-03-15 23:43:28');
INSERT INTO `users` VALUES (6, 'testbuyer', 'buyer@test.com', '13900000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 50.00, 1, '10.0.0.55', '2026-03-12 18:00:00', '10.0.0.55', '2026-01-01 00:00:00', '2026-03-14 12:46:34');
INSERT INTO `users` VALUES (100, 'merchant001', 'm001@example.com', '13900000001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 1, '192.168.1.20', NULL, NULL, '2025-06-01 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `users` VALUES (101, 'merchant002', 'm002@example.com', '13900000002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 1, '192.168.1.21', NULL, NULL, '2025-07-15 14:30:00', '2026-03-14 12:56:36');
INSERT INTO `users` VALUES (102, 'merchant003', 'm003@example.com', '13900000003', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 1, '192.168.1.22', NULL, NULL, '2025-08-20 09:00:00', '2026-03-14 12:56:36');
INSERT INTO `users` VALUES (103, 'merchant004', 'm004@example.com', '13900000004', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 1, '192.168.1.23', NULL, NULL, '2026-03-10 10:00:00', '2026-03-14 12:56:36');
INSERT INTO `users` VALUES (104, 'merchant005', 'm005@example.com', '13900000005', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 0.00, 0, '192.168.1.24', NULL, NULL, '2025-05-01 10:00:00', '2026-03-16 22:57:01');

-- ----------------------------
-- Table structure for withdrawals
-- ----------------------------
DROP TABLE IF EXISTS `withdrawals`;
CREATE TABLE `withdrawals`  (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `merchant_id` bigint(20) UNSIGNED NOT NULL COMMENT '商家 ID',
  `amount` decimal(10, 2) NOT NULL COMMENT '提现金额',
  `fee_amount` decimal(10, 2) NULL DEFAULT 0.00 COMMENT '手续费',
  `actual_amount` decimal(10, 2) NOT NULL COMMENT '实际到账金额',
  `channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '提现渠道：alipay/bank/usdt',
  `account_info` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT '收款账户（AES 加密存储）',
  `status` tinyint(1) NULL DEFAULT 0 COMMENT '0 待审核 1 已打款 2 拒绝',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL COMMENT '备注',
  `reviewed_by` int(10) UNSIGNED NULL DEFAULT NULL COMMENT '操作管理员 ID',
  `reviewed_at` datetime NULL DEFAULT NULL COMMENT '审核时间',
  `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `idx_merchant_id`(`merchant_id`) USING BTREE,
  INDEX `idx_status`(`status`) USING BTREE,
  CONSTRAINT `fk_withdrawals_merchant` FOREIGN KEY (`merchant_id`) REFERENCES `merchants` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_general_ci COMMENT = '提现申请表' ROW_FORMAT = DYNAMIC;

-- ----------------------------
-- Records of withdrawals
-- ----------------------------
INSERT INTO `withdrawals` VALUES (9, 1, 100.00, 2.00, 98.00, 'alipay', '{\"account\":\"account@email.com\",\"name\":\"张三\"}', 1, '审核通过', 1, '2026-03-14 10:00:00', '2026-03-13 15:00:00');
INSERT INTO `withdrawals` VALUES (10, 1, 50.00, 1.00, 49.00, 'usdt', '{\"address\":\"TXn12...abc\"}', 1, '审核通过', 1, '2026-03-12 14:00:00', '2026-03-11 10:00:00');

SET FOREIGN_KEY_CHECKS = 1;
