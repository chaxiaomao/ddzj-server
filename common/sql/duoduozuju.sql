-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- 主機： mysql
-- 產生時間： 2026 年 12 月 15 日 12:48
-- 伺服器版本： 5.7.44
-- PHP 版本： 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 資料庫： `uzbda`
--

-- --------------------------------------------------------

--
-- 資料表結構 `c2_auth_assignment`
--

CREATE TABLE `c2_auth_assignment` (
  `item_name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='授权分配';

--
-- 傾印資料表的資料 `c2_auth_assignment`
--

INSERT INTO `c2_auth_assignment` (`item_name`, `user_id`, `created_at`) VALUES
('/*', '1', 1762252273),
('超级管理员A', '1', 1762252273);

-- --------------------------------------------------------

--
-- 資料表結構 `c2_auth_item`
--

CREATE TABLE `c2_auth_item` (
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` int(11) NOT NULL COMMENT '1=角色 2=权限',
  `description` text COLLATE utf8mb4_unicode_ci,
  `rule_name` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` text COLLATE utf8mb4_unicode_ci,
  `created_at` int(11) DEFAULT NULL,
  `updated_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='授权表';

--
-- 傾印資料表的資料 `c2_auth_item`
--

INSERT INTO `c2_auth_item` (`name`, `type`, `description`, `rule_name`, `data`, `created_at`, `updated_at`) VALUES
('/*', 2, '超级管理员权限', NULL, NULL, 1698642932, 1698642932),
('/project/*', 2, '项目发布权限', NULL, NULL, 1762252205, 1762252205),
('管理员A', 1, NULL, NULL, NULL, 1762252228, 1762252228),
('超级管理员A', 1, NULL, NULL, NULL, 1692082706, 1762252098);

-- --------------------------------------------------------

--
-- 資料表結構 `c2_auth_item_child`
--

CREATE TABLE `c2_auth_item_child` (
  `parent` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `child` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='子授权';

--
-- 傾印資料表的資料 `c2_auth_item_child`
--

INSERT INTO `c2_auth_item_child` (`parent`, `child`) VALUES
('超级管理员A', '/*'),
('管理员A', '/project/*');

-- --------------------------------------------------------

--
-- 資料表結構 `c2_auth_rule`
--

CREATE TABLE `c2_auth_rule` (
  `name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci,
  `created_at` int(11) DEFAULT NULL,
  `updated_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `c2_be_user`
--

CREATE TABLE `c2_be_user` (
  `id` bigint(20) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `auth_key` varchar(255) DEFAULT NULL,
  `verification_token` varchar(255) DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `unconfirmed_email` varchar(255) DEFAULT NULL,
  `blocked_at` datetime DEFAULT NULL,
  `registration_ip` varchar(255) DEFAULT NULL,
  `registration_src_type` tinyint(4) NOT NULL DEFAULT '0',
  `registration_from` tinyint(4) NOT NULL DEFAULT '0',
  `access_token` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT '0',
  `updated_by` bigint(20) DEFAULT '0',
  `status` tinyint(4) DEFAULT '1',
  `position` int(11) DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员';

--
-- 傾印資料表的資料 `c2_be_user`
--

INSERT INTO `c2_be_user` (`id`, `username`, `email`, `title`, `password_hash`, `auth_key`, `verification_token`, `confirmed_at`, `unconfirmed_email`, `blocked_at`, `registration_ip`, `registration_src_type`, `registration_from`, `access_token`, `avatar`, `last_login_at`, `last_login_ip`, `created_by`, `updated_by`, `status`, `position`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@uzbda.com', NULL, '$2y$13$UZ0yufsbmUt3rgB9MuzpAejMgx63liZc7UaoltRojzF1aqrcJKnyS', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 'S8H_fd0-i7TZ4nGSjvuegq9IP3HC84gs', NULL, '2025-11-30 08:54:37', '90.156.165.181', 0, 0, 1, 0, '2025-11-04 15:53:18', '2025-11-30 16:54:37');

-- --------------------------------------------------------

--
-- 資料表結構 `c2_be_user_profile`
--

CREATE TABLE `c2_be_user_profile` (
  `id` bigint(20) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `nickname` varchar(255) DEFAULT NULL,
  `gender` tinyint(4) NOT NULL DEFAULT '0',
  `telegram` varchar(255) DEFAULT NULL,
  `public_email` varchar(255) DEFAULT NULL,
  `gravatar_email` varchar(255) DEFAULT NULL,
  `gravatar_id` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `bio` text,
  `timezone` varchar(255) DEFAULT NULL,
  `firstname` varchar(255) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `birthday` datetime DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `education` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='管理员简介';

-- --------------------------------------------------------

--
-- 資料表結構 `c2_config`
--

CREATE TABLE `c2_config` (
  `id` bigint(20) NOT NULL,
  `code` varchar(255) DEFAULT NULL COMMENT '编码',
  `label` varchar(255) NOT NULL COMMENT '标签',
  `default_value` text COMMENT '默认值',
  `custom_value` text COMMENT '自定义值',
  `memo` tinytext,
  `status` tinyint(4) DEFAULT '1',
  `position` int(11) DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='全局配置';

-- --------------------------------------------------------

--
-- 資料表結構 `c2_entity_attachment`
--

CREATE TABLE `c2_entity_attachment` (
  `id` bigint(20) NOT NULL,
  `entity_id` bigint(20) DEFAULT '0',
  `entity_class` varchar(255) DEFAULT NULL,
  `entity_attribute` varchar(255) DEFAULT NULL,
  `type` int(11) DEFAULT '0',
  `name` varchar(255) DEFAULT NULL,
  `label` varchar(255) DEFAULT NULL,
  `content` text,
  `url` varchar(255) DEFAULT NULL,
  `hash` varchar(255) DEFAULT NULL,
  `extension` varchar(255) DEFAULT NULL,
  `size` int(11) DEFAULT '0',
  `mime_type` varchar(255) DEFAULT NULL,
  `logic_path` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT '1',
  `position` int(11) DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='附件表';

--
-- 傾印資料表的資料 `c2_entity_attachment`
--

INSERT INTO `c2_entity_attachment` (`id`, `entity_id`, `entity_class`, `entity_attribute`, `type`, `name`, `label`, `content`, `url`, `hash`, `extension`, `size`, `mime_type`, `logic_path`, `status`, `position`, `created_at`, `updated_at`) VALUES
(1, 0, '', '', 0, 'IMG_2968-615x340.jpg', NULL, '', 'http://localhost:22085/store/files/20251112/IMG_2968-615x340.jpg', 'f2a51dcbc52c0e14465d2f937e9bb845', 'image/jpeg', 57462, 'image/jpeg', '/files/20251112/IMG_2968-615x340.jpg', 1, 0, '2025-11-12 18:10:12', '2025-11-12 18:10:12'),
(2, 0, '', '', 0, 'IMG_2968-615x340.jpg', NULL, '', 'http://localhost:22085/store/files/20251112/IMG_2968-615x340_1.jpg', '593d58d1962d0743125c79ccbb0d814a', 'image/jpeg', 57462, 'image/jpeg', '/files/20251112/IMG_2968-615x340_1.jpg', 1, 0, '2025-11-12 18:10:23', '2025-11-12 18:10:23'),
(3, 0, '', '', 0, 'IMG_2968-615x340.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251112/IMG_2968-615x340_2.jpg', '510b3b3b898052fee670a37f9d65161b', 'image/jpeg', 57462, 'image/jpeg', '/files/20251112/IMG_2968-615x340_2.jpg', 1, 0, '2025-11-12 18:11:32', '2025-11-12 18:11:32'),
(4, 0, '', '', 0, 'mxd.txt', NULL, '', 'https://appimg.uzbda.uz/store/files/20251112/mxd.txt', '399da559dd99fd37cc99cb87d7caae0b', 'text/plain', 4378, 'text/plain', '/files/20251112/mxd.txt', 1, 0, '2025-11-12 18:56:46', '2025-11-12 18:56:46'),
(5, 1, 'common\\models\\c2\\entity\\TenderProject', 'tender_documents', 1, '_документация уборка банкоматов обявление', '', '', NULL, '8e59d8b5b034c61341341cf43e38fd8a', 'doc', 218624, 'application/msword', 'TenderProject/1/8e/', 1, 0, '2025-11-15 18:59:36', '2025-11-15 18:59:36'),
(6, 3, 'common\\models\\c2\\entity\\TenderProject', 'tender_documents', 1, 'RFQ № ATG-CP-MT-LO-25-402', '', '', NULL, '7ddf33688b9defc0e351d465b7d786c8', 'pdf', 1345122, 'application/pdf', 'TenderProject/3/7d/', 1, 0, '2025-11-15 20:37:09', '2025-11-15 20:37:09'),
(7, 0, '', '', 0, '1.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/1.jpg', '1a91ce663a4eca5b43b8177d18c30c59', 'image/jpeg', 179087, 'image/jpeg', '/files/20251115/1.jpg', 1, 0, '2025-11-15 20:46:04', '2025-11-15 20:46:04'),
(8, 0, '', '', 0, 'project_file_85_1761218041.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/project_file_85_1761218041.jpg', 'bf4c483cacc6eec12b11cfeeadd88060', 'image/jpeg', 87267, 'image/jpeg', '/files/20251115/project_file_85_1761218041.jpg', 1, 0, '2025-11-15 20:48:45', '2025-11-15 20:48:45'),
(9, 0, '', '', 0, 'project_file_48_1761137161.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/project_file_48_1761137161.jpg', '0d31717417858308ec032db7661d121c', 'image/jpeg', 258526, 'image/jpeg', '/files/20251115/project_file_48_1761137161.jpg', 1, 0, '2025-11-15 20:51:01', '2025-11-15 20:51:01'),
(10, 0, '', '', 0, 'project_file_26_1745844353.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/project_file_26_1745844353.jpg', '1d2f8b8a1cc8aab868991547c8b66a06', 'image/jpeg', 122124, 'image/jpeg', '/files/20251115/project_file_26_1745844353.jpg', 1, 0, '2025-11-15 20:53:20', '2025-11-15 20:53:20'),
(11, 0, '', '', 0, 'project_file_85_1761218041.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/project_file_85_1761218041_1.jpg', '2d95e1252c3d6422c54821eaf761c076', 'image/jpeg', 87267, 'image/jpeg', '/files/20251115/project_file_85_1761218041_1.jpg', 1, 0, '2025-11-15 20:55:05', '2025-11-15 20:55:05'),
(12, 0, '', '', 0, 'project_file_34_1736762122.jpg', NULL, '', 'https://appimg.uzbda.uz/store/files/20251115/project_file_34_1736762122.jpg', '3789f4a34948711c1ef630ec09b870f5', 'image/jpeg', 174491, 'image/jpeg', '/files/20251115/project_file_34_1736762122.jpg', 1, 0, '2025-11-15 21:00:51', '2025-11-15 21:00:51'),
(13, 0, '', '', 0, '中国烟草.png', NULL, '', 'https://appimg.uzbda.uz/store/files/20251116/中国烟草.png', 'f8993b0d62bc05132813de7a156ea131', 'image/png', 45288, 'image/png', '/files/20251116/中国烟草.png', 1, 0, '2025-11-16 19:31:00', '2025-11-16 19:31:00'),
(14, 0, '', '', 0, '中国烟草.png', NULL, '', 'https://appimg.uzbda.uz/store/files/20251116/中国烟草_1.png', '2aacb2a91882d5e6f8d362f03c670553', 'image/png', 45288, 'image/png', '/files/20251116/中国烟草_1.png', 1, 0, '2025-11-16 19:37:15', '2025-11-16 19:37:15'),
(15, 0, '', '', 0, 'favicon.ico', NULL, '', 'https://appimg.uzbda.uz/store/files/20251116/favicon.ico', '3c76e3a85185c2966cc7ec55880a37c2', 'image/x-icon', 17542, 'image/vnd.microsoft.icon', '/files/20251116/favicon.ico', 1, 0, '2025-11-16 19:55:17', '2025-11-16 19:55:17');

-- --------------------------------------------------------

--
-- 資料表結構 `c2_fe_user`
--

CREATE TABLE `c2_fe_user` (
  `id` bigint(20) NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '名称',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手机号码',
  `verification_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unconfirmed_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auth_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_reset_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '头像',
  `display_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '昵称',
  `user_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'user url',
  `registered_at` datetime DEFAULT NULL COMMENT '注册时间',
  `registration_ip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '注册IP',
  `last_login_at` datetime DEFAULT NULL COMMENT '上次登录时间',
  `last_login_ip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '上次登录IP',
  `registration_src_type` tinyint(4) NOT NULL DEFAULT '0' COMMENT '注册设备',
  `registration_from` tinyint(4) NOT NULL DEFAULT '0',
  `position` int(11) NOT NULL DEFAULT '0',
  `status` tinyint(3) NOT NULL DEFAULT '0' COMMENT '状态1：正常2：暂停',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- --------------------------------------------------------

--
-- 資料表結構 `c2_fe_user_meta`
--

CREATE TABLE `c2_fe_user_meta` (
  `id` bigint(20) NOT NULL,
  `fe_uid` bigint(20) NOT NULL DEFAULT '0',
  `meta_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_value` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- 資料表結構 `c2_file_download_log`
--

CREATE TABLE `c2_file_download_log` (
  `id` bigint(20) NOT NULL,
  `uid` bigint(20) NOT NULL DEFAULT '0',
  `entity_id` bigint(20) DEFAULT '0',
  `attachment_id` bigint(20) NOT NULL DEFAULT '0',
  `access_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `key_expiry` datetime DEFAULT NULL,
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `c2_file_download_log`
--

INSERT INTO `c2_file_download_log` (`id`, `uid`, `entity_id`, `attachment_id`, `access_key`, `key_expiry`, `memo`, `created_at`, `updated_at`) VALUES
(1, 0, 4, 4, 'c265017a978561ed20c68512034f0233', '2025-11-11 21:54:41', '', '2025-11-11 21:53:41', '2025-11-11 21:53:41'),
(2, 0, 4, 4, '1a86dfbed820ea7baa404f36700d1cbe', '2025-11-11 21:55:37', '', '2025-11-11 21:54:37', '2025-11-11 21:54:37'),
(3, 0, 4, 4, '6f54722fd5e9071bfd86c605f050e3be', '2025-11-11 21:57:52', '', '2025-11-11 21:56:52', '2025-11-11 21:56:52');

-- --------------------------------------------------------

--
-- 資料表結構 `c2_log`
--

CREATE TABLE `c2_log` (
  `id` bigint(20) NOT NULL,
  `level` int(11) DEFAULT NULL,
  `category` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `log_time` double DEFAULT NULL,
  `prefix` text COLLATE utf8_unicode_ci,
  `message` text COLLATE utf8_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


--
-- 資料表結構 `c2_terms`
--

CREATE TABLE `c2_terms` (
  `id` bigint(20) NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` int(11) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `c2_terms`
--

INSERT INTO `c2_terms` (`id`, `name`, `slug`, `position`) VALUES
(1, '采购类', 'caigoulei', 0),
(2, '农业机械出售', 'lhfl', 0),
(3, '工程建设', 'gongchengjianshe', 0),
(4, '服务类', 'fuwulei', 0),
(5, '农业信息', '农业信息', 0),
(6, '大农业', '大农业', 0);

-- --------------------------------------------------------

--
-- 資料表結構 `c2_term_taxonomy`
--

CREATE TABLE `c2_term_taxonomy` (
  `id` bigint(20) NOT NULL,
  `term_id` bigint(20) NOT NULL DEFAULT '0',
  `taxonomy` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent` bigint(20) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 傾印資料表的資料 `c2_term_taxonomy`
--

INSERT INTO `c2_term_taxonomy` (`id`, `term_id`, `taxonomy`, `description`, `parent`) VALUES
(5, 3, 'cooperation_cate', '项目案例分类', 0),
(6, 4, 'cooperation_cate', '项目案例分类', 0),
(7, 1, 'cooperation_cate', '项目案例分类', 0),
(8, 2, 'posts_tag', '文章标签', 0),
(9, 5, 'posts_tag', '文章标签', 0),
(10, 6, 'company_industry', '企业行业', 0);

--
-- 已傾印資料表的索引
--

--
-- 資料表索引 `c2_auth_assignment`
--
ALTER TABLE `c2_auth_assignment`
  ADD PRIMARY KEY (`item_name`,`user_id`);

--
-- 資料表索引 `c2_auth_item`
--
ALTER TABLE `c2_auth_item`
  ADD PRIMARY KEY (`name`),
  ADD KEY `idx-auth_item-type` (`type`),
  ADD KEY `rule_name` (`rule_name`);

--
-- 資料表索引 `c2_auth_item_child`
--
ALTER TABLE `c2_auth_item_child`
  ADD PRIMARY KEY (`parent`,`child`),
  ADD KEY `child` (`child`);

--
-- 資料表索引 `c2_auth_rule`
--
ALTER TABLE `c2_auth_rule`
  ADD PRIMARY KEY (`name`);

--
-- 資料表索引 `c2_be_user`
--
ALTER TABLE `c2_be_user`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Index_1` (`username`),
  ADD KEY `Index_2` (`email`);

--
-- 資料表索引 `c2_be_user_profile`
--
ALTER TABLE `c2_be_user_profile`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Index_1` (`user_id`);

--
-- 資料表索引 `c2_config`
--
ALTER TABLE `c2_config`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_index_1` (`code`);

--
-- 資料表索引 `c2_entity_attachment`
--
ALTER TABLE `c2_entity_attachment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `Index_1` (`entity_id`,`entity_class`(191),`entity_attribute`(191),`type`);

--
-- 資料表索引 `c2_fe_user`
--
ALTER TABLE `c2_fe_user`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_fe_user_access_token_index` (`access_token`);

--
-- 資料表索引 `c2_fe_user_meta`
--
ALTER TABLE `c2_fe_user_meta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_fe_user_meta_meta_key_index` (`meta_key`),
  ADD KEY `c2_fe_user_meta_uid_index` (`fe_uid`);

--
-- 資料表索引 `c2_file_download_log`
--
ALTER TABLE `c2_file_download_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_file_download_log_access_key_index` (`access_key`);

--
-- 資料表索引 `c2_log`
--
ALTER TABLE `c2_log`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `c2_terms`
--
ALTER TABLE `c2_terms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_term_slug_name_index` (`slug`,`name`);

--
-- 資料表索引 `c2_term_taxonomy`
--
ALTER TABLE `c2_term_taxonomy`
  ADD PRIMARY KEY (`id`),
  ADD KEY `c2_term_taxonomy_taxonomy_index` (`taxonomy`),
  ADD KEY `c2_term_taxonomy_term_id_taxonomy_index` (`term_id`,`taxonomy`);

--
-- 在傾印的資料表使用自動遞增(AUTO_INCREMENT)
--

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_be_user`
--
ALTER TABLE `c2_be_user`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_be_user_profile`
--
ALTER TABLE `c2_be_user_profile`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_config`
--
ALTER TABLE `c2_config`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_entity_attachment`
--
ALTER TABLE `c2_entity_attachment`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_fe_user`
--
ALTER TABLE `c2_fe_user`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_fe_user_meta`
--
ALTER TABLE `c2_fe_user_meta`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_file_download_log`
--
ALTER TABLE `c2_file_download_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_log`
--
ALTER TABLE `c2_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4189;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_terms`
--
ALTER TABLE `c2_terms`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `c2_term_taxonomy`
--
ALTER TABLE `c2_term_taxonomy`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `c2_auth_assignment`
--
ALTER TABLE `c2_auth_assignment`
  ADD CONSTRAINT `c2_auth_assignment_ibfk_1` FOREIGN KEY (`item_name`) REFERENCES `c2_auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `c2_auth_item`
--
ALTER TABLE `c2_auth_item`
  ADD CONSTRAINT `c2_auth_item_ibfk_1` FOREIGN KEY (`rule_name`) REFERENCES `c2_auth_rule` (`name`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- 資料表的限制式 `c2_auth_item_child`
--
ALTER TABLE `c2_auth_item_child`
  ADD CONSTRAINT `c2_auth_item_child_ibfk_1` FOREIGN KEY (`parent`) REFERENCES `c2_auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `c2_auth_item_child_ibfk_2` FOREIGN KEY (`child`) REFERENCES `c2_auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
